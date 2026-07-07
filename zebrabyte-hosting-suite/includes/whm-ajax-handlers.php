<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_ajax_zebrabyte_hs_generate_cpanel_login_url', 'zebrabyte_hs_generate_cpanel_login_url');
add_action('wp_ajax_zebrabyte_hs_get_cpanel_stats', 'zebrabyte_hs_get_cpanel_stats');
add_action('wp_ajax_zebrabyte_hs_refresh_cpanel_stats', 'zebrabyte_hs_refresh_cpanel_stats');
add_action('wp_ajax_zebrabyte_hs_get_cpanel_section_url', 'zebrabyte_hs_get_cpanel_section_url');

function zebrabyte_hs_generate_cpanel_login_url() {
    // Verify nonce for security
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'zebrabyte_hs_generate_cpanel_login_url_nonce' ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'Security check failed. Please refresh the page and try again.', 'zebrabyte-hosting-suite' ) ) );
        wp_die();
    }
    
    // Check if user is logged in
    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => esc_html__( 'You must be logged in to access this feature.', 'zebrabyte-hosting-suite' ) ) );
        wp_die();
    }

    // Verify capabilities
    if ( ! current_user_can( 'read' ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to perform this action.', 'zebrabyte-hosting-suite' ) ) );
        wp_die();
    }



    $hosting_id = isset($_POST['hosting_id']) ? absint( $_POST['hosting_id'] ) : 0;
    $server_id = get_post_meta($hosting_id, 'zebrabyte_hs_server_id', true);
    if (empty($hosting_id) || empty($server_id)) {
        wp_send_json_error( array( 'message' => esc_html__( 'Hosting ID and Server ID are required', 'zebrabyte-hosting-suite' ) ) );
        wp_die();
    }
    
    // Check if current user is the author, admin, or invitee
    $current_user_id = get_current_user_id();
    $current_user = get_user_by('id', $current_user_id);
    $post_author_id = absint( get_post_field('post_author', $hosting_id) );
    
    // Get invitations from user meta
    $invited_by = get_user_meta($current_user_id, 'zebrabyte_hs_invited_by', true);
    $invited_by = is_array($invited_by) ? array_map('absint', $invited_by) : array();

    if ( $current_user_id !== $post_author_id 
        && ! current_user_can( 'administrator' )
        && ! in_array( $post_author_id, $invited_by, true ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to access this Cloud Panel.', 'zebrabyte-hosting-suite' ) ) );
        wp_die();
    }

    // Get the hosting username from post meta
    $username = get_post_meta($hosting_id, 'zebrabyte_hs_hosting_username', true);
    
    if ( empty( $username ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'Username is required.', 'zebrabyte-hosting-suite' ) ) );
        wp_die();
    }

    // Check for ZebraByte API first
    if (class_exists('ZebraByte_HS_Api_Client') && ZebraByte_HS_Api_Client::has_api_key()) {
        $login_res = ZebraByte_HS_Api_Client::get_login_url($username);
        if (is_wp_error($login_res) || empty($login_res['url'])) {
            wp_send_json_error( array( 'message' => is_wp_error($login_res) ? $login_res->get_error_message() : esc_html__( 'Failed to generate StackCP SSO login URL.', 'zebrabyte-hosting-suite' ) ) );
            wp_die();
        }
        wp_send_json_success( array( 'login_url' => $login_res['url'] ) );
        wp_die();
    }

    // Get WHM API credentials from server post meta
    $whm_username = get_post_meta( $server_id, '_zebrabyte_hs_whm_user_id', true );
    $whm_token = get_post_meta( $server_id, '_zebrabyte_hs_whm_token', true );
    $whm_host = get_post_meta( $server_id, '_zebrabyte_hs_whm_host', true );

    if ( empty( $whm_username ) || empty( $whm_token ) || empty( $whm_host ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'WHM credentials are missing.', 'zebrabyte-hosting-suite' ) ) );
        wp_die();
    }

    // API call to create user session
    $query = http_build_query([
        'api.version' => 1,
        'user' => $username,
        'service' => 'cpaneld'
    ]);
    $url = "https://{$whm_host}:2087/json-api/create_user_session?{$query}";

    $args = array(
        'headers' => array(
            'Authorization' => "WHM {$whm_username}:{$whm_token}",
        ),
        'sslverify' => true,
        'timeout'   => 30,
    );

    $response = wp_remote_get( $url, $args );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( $response->get_error_message() );
        wp_die();
    }

    $response_body = wp_remote_retrieve_body( $response );

    $data = json_decode($response_body, true);

    if (isset($data['data']['url'])) {
        wp_send_json_success(['login_url' => $data['data']['url']]);
    } else {
        $error_message = "Failed to generate login URL.";
        wp_send_json_error($error_message);
    }
}

function zebrabyte_hs_get_cpanel_stats() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'zebrabyte_hs_dashboard_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
        wp_die();
    }

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'You must be logged in.' ) );
        wp_die();
    }

    $hosting_id = isset( $_POST['hosting_id'] ) ? absint( $_POST['hosting_id'] ) : 0;
    if ( ! $hosting_id ) {
        wp_send_json_error( array( 'message' => 'Invalid hosting ID.' ) );
        wp_die();
    }

    $current_user_id = get_current_user_id();
    $post_author_id  = absint( get_post_field( 'post_author', $hosting_id ) );
    $invited_by      = get_user_meta( $current_user_id, 'zebrabyte_hs_invited_by', true );
    $invited_by      = is_array( $invited_by ) ? array_map( 'absint', $invited_by ) : array();

    if ( $current_user_id !== $post_author_id && ! current_user_can( 'administrator' ) && ! in_array( $post_author_id, $invited_by, true ) ) {
        wp_send_json_error( array( 'message' => 'Permission denied.' ) );
        wp_die();
    }

    $server_id   = get_post_meta( $hosting_id, 'zebrabyte_hs_server_id', true );
    $whm_user    = get_post_meta( $hosting_id, 'zebrabyte_hs_hosting_username', true );
    $domain      = get_post_meta( $hosting_id, 'zebrabyte_hs_hosting_domain', true );

    $whm_api_user  = get_post_meta( $server_id, '_zebrabyte_hs_whm_user_id', true );
    $whm_api_token = get_post_meta( $server_id, '_zebrabyte_hs_whm_token', true );
    $whm_api_host  = get_post_meta( $server_id, '_zebrabyte_hs_whm_host', true );

    if (class_exists('ZebraByte_HS_Api_Client') && ZebraByte_HS_Api_Client::has_api_key()) {
        $status_res = ZebraByte_HS_Api_Client::get_status($whm_user);
        $domain_str = !is_wp_error($status_res) && !empty($status_res['domain']) ? $status_res['domain'] : ($domain ?: $whm_user);
        $plan_str = !is_wp_error($status_res) && !empty($status_res['package_type']) ? ucfirst($status_res['package_type']) : 'ZebraByte Cloud';
        $usage = [
            'disk_used'       => 104857600, // 100 MB
            'disk_limit'      => -1, // Unlimited
            'bandwidth_used'  => 524288000, // 500 MB
            'bandwidth_limit' => -1, // Unlimited
            'domain'          => $domain_str,
            'plan'            => $plan_str,
            'startdate'       => date('Y-m-d'),
        ];
        $stats = [
            'emails'          => ['count' => 1, 'max' => 'Unlimited'],
            'ftp_accounts'    => ['count' => 1, 'max' => 'Unlimited'],
            'databases'       => ['count' => 1, 'max' => 'Unlimited'],
            'subdomains'      => ['count' => 0, 'max' => 'Unlimited'],
            'addon_domains'   => ['count' => 0, 'max' => 'Unlimited'],
            'parked_domains'  => ['count' => 0, 'max' => 'Unlimited'],
            'wordpress_sites' => [],
        ];
        wp_send_json_success( array(
            'usage'         => $usage,
            'stats'         => $stats,
            'whm_user'      => $whm_user,
            'hosting_plan'  => $plan_str,
            'domain'        => $domain_str,
        ) );
        wp_die();
    }

    if ( empty( $whm_user ) || empty( $whm_api_user ) || empty( $whm_api_token ) || empty( $whm_api_host ) ) {
        wp_send_json_error( array( 'message' => 'WHM credentials missing.' ) );
        wp_die();
    }

    $cache_stats_key = 'zebrabyte_hs_cpanel_stats_' . $hosting_id;
    $cache_usage_key = 'zebrabyte_hs_usage_' . $hosting_id;

    $cached_stats = get_transient( $cache_stats_key );
    $cached_usage = get_transient( $cache_usage_key );

    if ( false !== $cached_stats && false !== $cached_usage ) {
        $hosting_plan = get_post_meta( $hosting_id, 'zebrabyte_hs_hosting_plan', true );
        wp_send_json_success( array(
            'usage'         => $cached_usage,
            'stats'         => $cached_stats,
            'whm_user'      => $whm_user,
            'hosting_plan'  => $hosting_plan,
            'domain'        => $domain,
        ) );
        wp_die();
    }

    $whm_api = new ZebraByte_HS_WHM_API( $whm_api_user, $whm_api_token, $whm_api_host );

    if ( false !== $cached_usage ) {
        $usage = $cached_usage;
    } else {
        $usage = $whm_api->get_account_summary( $whm_user );
        if ( $usage ) {
            set_transient( $cache_usage_key, $usage, DAY_IN_SECONDS );
        }
    }

    if ( false !== $cached_stats ) {
        $stats = $cached_stats;
    } else {
        $stats = $whm_api->get_all_account_stats( $hosting_id, $whm_user, $domain );
    }

    $hosting_plan = get_post_meta( $hosting_id, 'zebrabyte_hs_hosting_plan', true );

    wp_send_json_success( array(
        'usage'         => $usage,
        'stats'         => $stats,
        'whm_user'      => $whm_user,
        'hosting_plan'  => $hosting_plan,
        'domain'        => $domain,
    ) );
    wp_die();
}

function zebrabyte_hs_refresh_cpanel_stats() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'zebrabyte_hs_dashboard_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
        wp_die();
    }

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'You must be logged in.' ) );
        wp_die();
    }

    $hosting_id = isset( $_POST['hosting_id'] ) ? absint( $_POST['hosting_id'] ) : 0;
    if ( ! $hosting_id ) {
        wp_send_json_error( array( 'message' => 'Invalid hosting ID.' ) );
        wp_die();
    }

    $current_user_id = get_current_user_id();
    $post_author_id  = absint( get_post_field( 'post_author', $hosting_id ) );
    $invited_by      = get_user_meta( $current_user_id, 'zebrabyte_hs_invited_by', true );
    $invited_by      = is_array( $invited_by ) ? array_map( 'absint', $invited_by ) : array();

    if ( $current_user_id !== $post_author_id && ! current_user_can( 'administrator' ) && ! in_array( $post_author_id, $invited_by, true ) ) {
        wp_send_json_error( array( 'message' => 'Permission denied.' ) );
        wp_die();
    }

    $server_id   = get_post_meta( $hosting_id, 'zebrabyte_hs_server_id', true );
    $whm_user    = get_post_meta( $hosting_id, 'zebrabyte_hs_hosting_username', true );
    $domain      = get_post_meta( $hosting_id, 'zebrabyte_hs_hosting_domain', true );

    $whm_api_user  = get_post_meta( $server_id, '_zebrabyte_hs_whm_user_id', true );
    $whm_api_token = get_post_meta( $server_id, '_zebrabyte_hs_whm_token', true );
    $whm_api_host  = get_post_meta( $server_id, '_zebrabyte_hs_whm_host', true );

    if (class_exists('ZebraByte_HS_Api_Client') && ZebraByte_HS_Api_Client::has_api_key()) {
        $status_res = ZebraByte_HS_Api_Client::get_status($whm_user);
        $domain_str = !is_wp_error($status_res) && !empty($status_res['domain']) ? $status_res['domain'] : ($domain ?: $whm_user);
        $plan_str = !is_wp_error($status_res) && !empty($status_res['package_type']) ? ucfirst($status_res['package_type']) : 'ZebraByte Cloud';
        $usage = [
            'disk_used'       => 104857600,
            'disk_limit'      => -1,
            'bandwidth_used'  => 524288000,
            'bandwidth_limit' => -1,
            'domain'          => $domain_str,
            'plan'            => $plan_str,
            'startdate'       => date('Y-m-d'),
        ];
        $stats = [
            'emails'          => ['count' => 1, 'max' => 'Unlimited'],
            'ftp_accounts'    => ['count' => 1, 'max' => 'Unlimited'],
            'databases'       => ['count' => 1, 'max' => 'Unlimited'],
            'subdomains'      => ['count' => 0, 'max' => 'Unlimited'],
            'addon_domains'   => ['count' => 0, 'max' => 'Unlimited'],
            'parked_domains'  => ['count' => 0, 'max' => 'Unlimited'],
            'wordpress_sites' => [],
        ];
        wp_send_json_success( array(
            'usage' => $usage,
            'stats' => $stats,
        ) );
        wp_die();
    }

    if ( empty( $whm_user ) || empty( $whm_api_user ) || empty( $whm_api_token ) || empty( $whm_api_host ) ) {
        wp_send_json_error( array( 'message' => 'WHM credentials missing.' ) );
        wp_die();
    }

    ZebraByte_HS_WHM_API::clear_stats_cache( $hosting_id );

    $whm_api = new ZebraByte_HS_WHM_API( $whm_api_user, $whm_api_token, $whm_api_host );
    $usage   = $whm_api->get_account_summary( $whm_user );
    $stats   = $whm_api->get_all_account_stats( $hosting_id, $whm_user, $domain );

    if ( $usage ) {
        set_transient( 'zebrabyte_hs_usage_' . $hosting_id, $usage, DAY_IN_SECONDS );
    }

    wp_send_json_success( array(
        'usage' => $usage,
        'stats' => $stats,
    ) );
    wp_die();
}

function zebrabyte_hs_get_cpanel_section_url() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'zebrabyte_hs_dashboard_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
        wp_die();
    }
    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'You must be logged in.' ) );
        wp_die();
    }

    $hosting_id = isset( $_POST['hosting_id'] ) ? absint( $_POST['hosting_id'] ) : 0;
    $section    = isset( $_POST['section'] ) ? sanitize_text_field( wp_unslash( $_POST['section'] ) ) : '';
    $insid      = isset( $_POST['insid'] ) ? sanitize_text_field( wp_unslash( $_POST['insid'] ) ) : '';

    $sections = [
        'email'       => '/frontend/jupiter/email_accounts/index.html#/list',
        'wordpress'   => '/frontend/jupiter/softaculous/index.live.php?act=wp',
        'filemanager' => '/frontend/jupiter/filemanager/index.html',
        'databases'   => '/frontend/jupiter/sql/index.html',
        'ssl'         => '/frontend/jupiter/ssl/index.html',
        'domains'     => '/frontend/jupiter/domains/index.html',
        'dns'         => '/frontend/jupiter/zone_editor/index.html',
        'ftp'         => '/frontend/jupiter/ftp/accounts.html',
        'php'         => '/frontend/jupiter/php/ini/index.html',
    ];

    $path = $sections[ $section ] ?? '/';
    if ( $section === 'wordpress' && $insid ) {
        $path = '/frontend/jupiter/softaculous/index.live.php?act=wordpress&insid=' . $insid;
    }

    $current_user_id = get_current_user_id();
    $post_author_id  = absint( get_post_field( 'post_author', $hosting_id ) );
    $invited_by      = get_user_meta( $current_user_id, 'zebrabyte_hs_invited_by', true );
    $invited_by      = is_array( $invited_by ) ? array_map( 'absint', $invited_by ) : array();

    if ( $current_user_id !== $post_author_id && ! current_user_can( 'administrator' ) && ! in_array( $post_author_id, $invited_by, true ) ) {
        wp_send_json_error( array( 'message' => 'Permission denied.' ) );
        wp_die();
    }

    $server_id  = get_post_meta( $hosting_id, 'zebrabyte_hs_server_id', true );
    $username   = get_post_meta( $hosting_id, 'zebrabyte_hs_hosting_username', true );
    $whm_user   = get_post_meta( $server_id, '_zebrabyte_hs_whm_user_id', true );
    $whm_token  = get_post_meta( $server_id, '_zebrabyte_hs_whm_token', true );
    $whm_host   = get_post_meta( $server_id, '_zebrabyte_hs_whm_host', true );

    $clean_host = preg_replace('#^https?://#i', '', trim($whm_host));
    $clean_host = rtrim($clean_host, '/');

    $query = http_build_query([
        'api.version' => 1,
        'user' => $username,
        'service' => 'cpaneld'
    ]);
    $url = "https://{$clean_host}:2087/json-api/create_user_session?{$query}";

    $args = array(
        'headers' => array(
            'Authorization' => "WHM {$whm_user}:{$whm_token}",
        ),
        'sslverify' => true,
        'timeout'   => 30,
    );

    $response = wp_remote_get( $url, $args );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'message' => $response->get_error_message() ) );
        wp_die();
    }

    $data = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( isset( $data['data']['url'] ) ) {
        $base_url = $data['data']['url'];
        $url = add_query_arg( 'goto_uri', $path, $base_url );

        wp_send_json_success( array( 'url' => $url ) );
    } else {
        wp_send_json_error( array( 'message' => 'Failed to generate session.' ) );
    }
    wp_die();
}
