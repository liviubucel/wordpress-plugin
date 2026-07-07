<?php
/**
 * ZebraByte Reseller API Client for ZebraByte Hosting Suite
 *
 * @package ZebraByte_Hosting_Suite
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Wrapper around the ZebraByte reseller API's /api/site-deploy/{action}
 * endpoint. Every action (create/suspend/unsuspend/terminate/login/status/
 * list/domain-check/domain-search) goes through request().
 */
class ZebraByte_HS_Api_Client {

    const SITES_CACHE_KEY = 'zebrabyte_hs_sites_cache';
    const SITES_CACHE_TTL = 300; // 5 minutes

    /**
     * Best-effort encryption at rest for the API key, keyed off WP's own
     * salts. If OpenSSL is unavailable the key is stored plain (marked), so
     * nothing breaks on minimal hosts -- this protects against casual DB
     * dumps/backups being read, not against an attacker with code execution.
     */
    private static function crypto_key(): string {
        $material = (defined('AUTH_KEY') ? AUTH_KEY : '') . (defined('SECURE_AUTH_KEY') ? SECURE_AUTH_KEY : '');
        return hash('sha256', 'zebrabyte-hosting-suite' . $material, true);
    }

    public static function set_api_key(string $rawKey): void {
        $rawKey = trim($rawKey);
        if ($rawKey === '') {
            return;
        }

        if (function_exists('openssl_encrypt')) {
            $iv = random_bytes(16);
            $cipher = openssl_encrypt($rawKey, 'aes-256-cbc', self::crypto_key(), OPENSSL_RAW_DATA, $iv);
            if ($cipher !== false) {
                update_option('zebrabyte_api_key', 'enc:' . base64_encode($iv . $cipher), false);
                return;
            }
        }

        update_option('zebrabyte_api_key', 'plain:' . $rawKey, false);
    }

    public static function get_api_key(): string {
        $stored = get_option('zebrabyte_api_key', '');
        if (!is_string($stored) || $stored === '') {
            return '';
        }

        if (strpos($stored, 'enc:') === 0) {
            if (!function_exists('openssl_decrypt')) {
                return '';
            }
            $raw = base64_decode(substr($stored, 4), true);
            if ($raw === false || strlen($raw) <= 16) {
                return '';
            }
            $plain = openssl_decrypt(substr($raw, 16), 'aes-256-cbc', self::crypto_key(), OPENSSL_RAW_DATA, substr($raw, 0, 16));
            return $plain === false ? '' : $plain;
        }

        if (strpos($stored, 'plain:') === 0) {
            return substr($stored, 6);
        }

        // Legacy storage: the bare key.
        return $stored;
    }

    public static function has_api_key(): bool {
        return self::get_api_key() !== '';
    }

    public static function request(string $action, array $payload) {
        $baseUrl = rtrim(get_option('zebrabyte_api_base_url', 'https://reseller.zebrabyte.ro'), '/');
        $apiKey = self::get_api_key();

        if (empty($apiKey)) {
            return new WP_Error('zebrabyte_no_api_key', __('No ZebraByte API key configured. Set one under ZebraByte Hosting -> Settings.', 'zebrabyte-hosting-suite'));
        }

        $response = wp_remote_post($baseUrl . '/api/site-deploy/' . rawurlencode($action), [
            'timeout' => 30,
            'headers' => [
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode($payload),
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($body)) {
            return new WP_Error('zebrabyte_bad_response', __('Unexpected response from the ZebraByte API.', 'zebrabyte-hosting-suite'));
        }

        if ($status >= 400 || empty($body['success'])) {
            $message = $body['error'] ?? __('The ZebraByte API returned an error.', 'zebrabyte-hosting-suite');
            return new WP_Error('zebrabyte_api_error', $message, ['status' => $status]);
        }

        return $body;
    }

    /**
     * Provision a new hosting site.
     *
     * @param string $domain Domain name.
     * @param string $email Client email address.
     * @param string $package_type Package type: 'wordpress', 'linux', 'windows', or 'builder'.
     * @param string $name Optional site display name.
     * @return array|WP_Error Response containing 'reference'.
     */
    public static function create_site(string $domain, string $email, string $package_type, string $name = '') {
        return self::request('create', [
            'domain' => $domain,
            'client_email' => $email,
            'package_type' => $package_type,
            'name' => $name ?: $domain,
        ]);
    }

    /**
     * Suspend an active site.
     */
    public static function suspend_site(string $reference) {
        return self::request('suspend', ['reference' => $reference]);
    }

    /**
     * Unsuspend a suspended site.
     */
    public static function unsuspend_site(string $reference) {
        return self::request('unsuspend', ['reference' => $reference]);
    }

    /**
     * Terminate and delete a site permanently.
     */
    public static function terminate_site(string $reference) {
        return self::request('terminate', ['reference' => $reference]);
    }

    /**
     * Get unique single-sign-on login URL for StackCP control panel.
     */
    public static function get_login_url(string $reference) {
        return self::request('login', ['reference' => $reference]);
    }

    /**
     * Get live status of a site.
     */
    public static function get_status(string $reference) {
        return self::request('status', ['reference' => $reference]);
    }

    /**
     * All sites for this reseller account, cached for 5 minutes.
     */
    public static function get_sites(bool $force_refresh = false) {
        if (!$force_refresh) {
            $cached = get_transient(self::SITES_CACHE_KEY);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $result = self::request('list', []);
        if (is_wp_error($result)) {
            return $result;
        }

        $sites = isset($result['sites']) && is_array($result['sites']) ? $result['sites'] : [];
        set_transient(self::SITES_CACHE_KEY, $sites, self::SITES_CACHE_TTL);
        return $sites;
    }

    public static function flush_sites_cache(): void {
        delete_transient(self::SITES_CACHE_KEY);
    }

    public static function check_domain(string $domain) {
        return self::request('domain-check', ['domain' => $domain]);
    }

    /**
     * Multi-TLD availability + price search, cached 60s per query.
     */
    public static function search_domains(string $query) {
        $cacheKey = 'zbr_hs_ds_' . md5($query);
        $cached = get_transient($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $result = self::request('domain-search', ['query' => $query]);
        if (is_wp_error($result)) {
            return $result;
        }

        $results = isset($result['results']) && is_array($result['results']) ? $result['results'] : [];
        set_transient($cacheKey, $results, 60);
        return $results;
    }

    /**
     * Connection probe.
     */
    public static function test_connection() {
        $result = self::request('status', ['reference' => 'zebrabyte-hs-test-connection-probe']);

        if (is_wp_error($result)) {
            $status = $result->get_error_data()['status'] ?? null;
            if ($status === 404) {
                return true;
            }
            return $result;
        }

        return true;
    }
}

// Provide legacy compatibility alias
if (!class_exists('ZebraByte_Api_Client')) {
    class_alias('ZebraByte_HS_Api_Client', 'ZebraByte_Api_Client');
}
