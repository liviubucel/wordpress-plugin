<?php
/**
 * ZebraByte GitHub Updater
 *
 * Hooks into WordPress's plugin update system to deliver
 * automatic updates directly from the GitHub repository
 * https://github.com/liviubucel/wordpress-plugin
 *
 * How it works:
 *  1. Every 12 hours (via WordPress transients) it calls the GitHub
 *     Releases API to find the latest published release tag.
 *  2. If the remote version is greater than the installed version,
 *     WordPress shows the standard "A new version is available" notice
 *     and the admin can update with a single click — exactly like a
 *     plugin from the official repository.
 *  3. The zip that WordPress downloads is the release asset
 *     (zebrabyte-hosting-suite.zip) attached to the GitHub release, so
 *     the folder name inside the archive must match the plugin slug
 *     (zebrabyte-hosting-suite).
 *
 * @package ZebraByte_Hosting_Suite
 */

defined( 'ABSPATH' ) || exit;

class ZebraByte_HS_GitHub_Updater {

    /** GitHub owner/repo */
    const GITHUB_REPO = 'liviubucel/wordpress-plugin';

    /** Transient key — version check cached for 12 hours */
    const TRANSIENT_KEY = 'zbr_hs_github_update_check';

    /** Plugin file relative to wp-content/plugins */
    private string $plugin_file;

    /** Plugin slug (folder name) */
    private string $slug;

    /** Current installed version */
    private string $current_version;

    public function __construct( string $plugin_file, string $current_version ) {
        $this->plugin_file     = $plugin_file;
        $this->slug            = dirname( plugin_basename( $plugin_file ) );
        $this->current_version = $current_version;

        add_filter( 'pre_set_site_transient_update_plugins', [ $this, 'check_for_update' ] );
        add_filter( 'plugins_api', [ $this, 'plugin_info' ], 20, 3 );
        add_filter( 'upgrader_post_install', [ $this, 'after_install' ], 10, 3 );
    }

    /**
     * Query the GitHub Releases API and return the latest release data,
     * cached in a WordPress transient for 12 hours.
     */
    private function get_latest_release(): ?array {
        $cached = get_transient( self::TRANSIENT_KEY );
        if ( is_array( $cached ) ) {
            return $cached;
        }

        $url      = 'https://api.github.com/repos/' . self::GITHUB_REPO . '/releases/latest';
        $response = wp_remote_get( $url, [
            'timeout' => 10,
            'headers' => [
                'Accept'     => 'application/vnd.github+json',
                'User-Agent' => 'ZebraByte-HS-Updater/' . $this->current_version,
            ],
        ] );

        if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
            // Cache a negative result for 1 hour to avoid hammering the API on errors
            set_transient( self::TRANSIENT_KEY, [], HOUR_IN_SECONDS );
            return null;
        }

        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
            set_transient( self::TRANSIENT_KEY, [], HOUR_IN_SECONDS );
            return null;
        }

        // Find the plugin zip asset attached to the release
        $zip_url = '';
        if ( ! empty( $data['assets'] ) ) {
            foreach ( $data['assets'] as $asset ) {
                if ( isset( $asset['name'] ) && str_ends_with( $asset['name'], '.zip' ) ) {
                    $zip_url = $asset['browser_download_url'];
                    break;
                }
            }
        }

        // Fallback to the auto-generated source zip
        if ( empty( $zip_url ) ) {
            $zip_url = 'https://github.com/' . self::GITHUB_REPO . '/archive/refs/tags/' . $data['tag_name'] . '.zip';
        }

        $release = [
            'version'     => ltrim( $data['tag_name'], 'v' ),
            'zip_url'     => $zip_url,
            'changelog'   => $data['body'] ?? '',
            'released_at' => $data['published_at'] ?? '',
        ];

        set_transient( self::TRANSIENT_KEY, $release, 12 * HOUR_IN_SECONDS );
        return $release;
    }

    /**
     * Inject update data into WordPress's plugin update transient.
     */
    public function check_for_update( $transient ) {
        if ( empty( $transient->checked ) ) {
            return $transient;
        }

        $release = $this->get_latest_release();
        if ( ! $release || empty( $release['version'] ) ) {
            return $transient;
        }

        if ( version_compare( $release['version'], $this->current_version, '>' ) ) {
            $transient->response[ $this->plugin_file ] = (object) [
                'slug'        => $this->slug,
                'plugin'      => $this->plugin_file,
                'new_version' => $release['version'],
                'url'         => 'https://github.com/' . self::GITHUB_REPO,
                'package'     => $release['zip_url'],
                'icons'       => [
                    '1x' => ZEBRABYTE_HS_PLUGIN_URL . 'assets/images/zebrabyte-icon-128.png',
                    '2x' => ZEBRABYTE_HS_PLUGIN_URL . 'assets/images/zebrabyte-icon-256.png',
                ],
            ];
        } else {
            // Plugin is up to date — tell WP so it doesn't show stale notices
            $transient->no_update[ $this->plugin_file ] = (object) [
                'slug'        => $this->slug,
                'plugin'      => $this->plugin_file,
                'new_version' => $this->current_version,
                'url'         => 'https://github.com/' . self::GITHUB_REPO,
                'package'     => '',
            ];
        }

        return $transient;
    }

    /**
     * Provide plugin details for the "View version X.X details" modal.
     */
    public function plugin_info( $result, $action, $args ) {
        if ( $action !== 'plugin_information' || ( $args->slug ?? '' ) !== $this->slug ) {
            return $result;
        }

        $release = $this->get_latest_release();
        if ( ! $release ) {
            return $result;
        }

        return (object) [
            'name'          => 'ZebraByte Cloud Suite',
            'slug'          => $this->slug,
            'version'       => $release['version'],
            'author'        => '<a href="https://zebrabyte.ro">ZebraByte</a>',
            'homepage'      => 'https://zebrabyte.ro',
            'requires'      => '6.0',
            'requires_php'  => '7.4',
            'download_link' => $release['zip_url'],
            'last_updated'  => $release['released_at'],
            'sections'      => [
                'description' => '<p>Complete cloud hosting &amp; domain business solution for WooCommerce, powered by ZebraByte Reseller API.</p>',
                'changelog'   => nl2br( esc_html( $release['changelog'] ) ) ?: '<p>See <a href="https://github.com/' . esc_attr( self::GITHUB_REPO ) . '/releases">GitHub Releases</a> for full changelog.</p>',
            ],
        ];
    }

    /**
     * After WordPress installs the update, rename the extracted folder
     * to match our plugin slug so WordPress can re-activate it correctly.
     */
    public function after_install( $response, $hook_extra, $result ) {
        global $wp_filesystem;

        if ( empty( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== $this->plugin_file ) {
            return $response;
        }

        $install_dir  = trailingslashit( WP_PLUGIN_DIR ) . $this->slug;
        $wp_filesystem->move( $result['destination'], $install_dir );
        $result['destination'] = $install_dir;

        // Re-activate plugin if it was active before the update
        if ( is_plugin_active( $this->plugin_file ) ) {
            activate_plugin( $this->plugin_file );
        }

        return $result;
    }

    /**
     * Force-clear the cached release data (e.g. right after you push a new release).
     * Called via the "Check for updates" link in the admin.
     */
    public static function flush_cache(): void {
        delete_transient( self::TRANSIENT_KEY );
    }
}
