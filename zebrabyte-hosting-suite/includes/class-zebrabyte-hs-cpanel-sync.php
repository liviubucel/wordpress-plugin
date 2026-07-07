<?php

defined( 'ABSPATH' ) || exit;

class ZebraByte_HS_CPanel_Sync {

    private static $instance = null;

    const DB_TABLE = 'zebrabyte_hs_cpanel_cache';
    const DB_VERSION_KEY = 'zebrabyte_hs_cpanel_cache_db_version';
    const DB_VERSION = '1.0';

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'wp_ajax_zebrabyte_hs_cpanel_sync_fetch', array( $this, 'ajax_sync_fetch' ) );
        add_action( 'wp_ajax_zebrabyte_hs_cpanel_get_cached', array( $this, 'ajax_get_cached' ) );
        add_action( 'wp_ajax_zebrabyte_hs_cpanel_delete_cached', array( $this, 'ajax_delete_cached' ) );
        add_action( 'admin_init', array( $this, 'maybe_create_table' ) );
    }

    public function maybe_create_table() {
        global $wpdb;
        $current = get_option( self::DB_VERSION_KEY, '' );
        if ( $current !== self::DB_VERSION ) {
            $table_name = $wpdb->prefix . self::DB_TABLE;
            $charset_collate = $wpdb->get_charset_collate();

            $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                server_id bigint(20) unsigned NOT NULL DEFAULT 0,
                username varchar(64) NOT NULL,
                domain varchar(255) DEFAULT '',
                plan varchar(255) DEFAULT '',
                suspended tinyint(1) DEFAULT 0,
                disk_used decimal(12,2) DEFAULT 0,
                disk_limit decimal(12,2) DEFAULT 0,
                startdate varchar(32) DEFAULT '',
                email varchar(255) DEFAULT '',
                raw_data longtext DEFAULT '',
                last_updated datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY server_username (server_id, username),
                KEY server_id (server_id),
                KEY domain (domain)
            ) {$charset_collate};";

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta( $sql );

            update_option( self::DB_VERSION_KEY, self::DB_VERSION );
        }
    }

    public function enqueue_scripts( $hook ) {
        $page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
        if ( false === strpos( $hook, 'zebrabyte-hs-cpanel-sync' ) && 'zebrabyte-hs-cpanel-sync' !== $page ) {
            return;
        }

        wp_enqueue_style(
            'zebrabyte-hs-cpanel-sync',
            ZEBRABYTE_HS_PLUGIN_URL . 'assets/css/hosting-manager.css',
            array(),
            ZEBRABYTE_HS_VERSION
        );

        wp_enqueue_script(
            'zebrabyte-hs-cpanel-sync',
            ZEBRABYTE_HS_PLUGIN_URL . 'assets/js/cpanel-sync.js',
            array( 'jquery' ),
            ZEBRABYTE_HS_VERSION,
            true
        );

        $servers = get_posts( array(
            'post_type'      => 'zebrabyte_hs_server',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );

        $server_list = array();
        foreach ( $servers as $s ) {
            $host = get_post_meta( $s->ID, '_zebrabyte_hs_whm_host', true );
            $last_sync = get_post_meta( $s->ID, '_zebrabyte_hs_cpanel_last_sync_time', true );
            $server_list[] = array(
                'id'        => $s->ID,
                'name'      => $s->post_title,
                'host'      => $host ?: '',
                'last_sync' => $last_sync ?: '',
            );
        }

        wp_localize_script(
            'zebrabyte-hs-cpanel-sync',
            'zebrabyte_hs_cpanel_sync',
            array(
                'ajax_url'        => admin_url( 'admin-ajax.php' ),
                'nonce_fetch'     => wp_create_nonce( 'zebrabyte_hs_cpanel_sync_fetch' ),
                'nonce_cached'    => wp_create_nonce( 'zebrabyte_hs_cpanel_get_cached' ),
                'nonce_delete'    => wp_create_nonce( 'zebrabyte_hs_cpanel_delete_cached' ),
                'servers'         => $server_list,
                'strings'         => array(
                    'syncing'       => __( 'Syncing Cloud Panel accounts...', 'zebrabyte-hosting-suite' ),
                    'deleting'      => __( 'Deleting...', 'zebrabyte-hosting-suite' ),
                    'deleted'       => __( 'Account removed from cache.', 'zebrabyte-hosting-suite' ),
                    'synced'        => __( 'Sync complete!', 'zebrabyte-hosting-suite' ),
                    'error'         => __( 'An error occurred.', 'zebrabyte-hosting-suite' ),
                    'loading'       => __( 'Loading...', 'zebrabyte-hosting-suite' ),
                    'no_results'    => __( 'No cached accounts found for this server. Click "Sync from Server" to fetch Cloud Panel accounts.', 'zebrabyte-hosting-suite' ),
                    'select_server' => __( 'Select a server above to view its cached Cloud Panel accounts.', 'zebrabyte-hosting-suite' ),
                    'confirm_delete' => __( 'Delete this cached account entry? The actual Cloud Panel account on the server will not be affected.', 'zebrabyte-hosting-suite' ),
                    'never_synced'  => __( 'Never synced', 'zebrabyte-hosting-suite' ),
                    'account'       => __( 'account', 'zebrabyte-hosting-suite' ),
                    'accounts'      => __( 'accounts', 'zebrabyte-hosting-suite' ),
                ),
            )
        );
    }

    public function render_page() {
        ?>
        <div class="wrap zebrabyte-hs-hm-wrap">
            <h1><?php esc_html_e( 'Cloud Panel Accounts Sync', 'zebrabyte-hosting-suite' ); ?></h1>
            <p><?php esc_html_e( 'Sync Cloud Panel accounts from your WHM servers and view them in a local cache. Select a server below to manage its accounts.', 'zebrabyte-hosting-suite' ); ?></p>

            <div id="zebrabyte-hs-cpanel-notice" class="notice" style="display:none;"></div>

            <div id="zebrabyte-hs-cpanel-app">
                <!-- Toolbar: server selector + sync button + stats -->
                <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin-bottom:16px;padding:16px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;">
                    <div style="min-width:220px;flex:1;">
                        <label for="cpanel-server-select" style="display:block;font-weight:600;margin-bottom:4px;color:#374151;font-size:13px;">
                            <?php esc_html_e( 'Filter by Server', 'zebrabyte-hosting-suite' ); ?>
                        </label>
                        <select id="cpanel-server-select" style="width:100%;" class="hm-control-select">
                            <option value=""><?php esc_html_e( '— All Servers —', 'zebrabyte-hosting-suite' ); ?></option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-weight:600;margin-bottom:4px;color:#374151;font-size:13px;">&nbsp;</label>
                        <button type="button" id="cpanel-sync-btn" class="button button-primary" disabled>
                            <span class="dashicons dashicons-update" style="vertical-align:middle;margin-right:4px;font-size:16px;line-height:1.4;"></span>
                            <?php esc_html_e( 'Sync from Server', 'zebrabyte-hosting-suite' ); ?>
                        </button>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;margin-left:auto;">
                        <span id="cpanel-loader" class="spinner" style="float:none;margin:0;"></span>
                        <span id="cpanel-sync-status" style="font-size:13px;color:#6b7280;"></span>
                    </div>
                </div>

                <!-- Stats bar -->
                <div id="cpanel-stats-bar" style="display:none;padding:12px 16px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:16px;font-size:13px;color:#374151;">
                    <span id="cpanel-total-count" style="font-weight:600;"></span>
                    <span id="cpanel-last-sync" style="margin-left:20px;color:#6b7280;"></span>
                    <span id="cpanel-server-name" style="margin-left:20px;color:#6b7280;"></span>
                </div>

                <!-- Search -->
                <div style="margin-bottom:12px;">
                    <input type="text" id="cpanel-search-input" class="hm-control-input" placeholder="<?php esc_attr_e( 'Search by username, domain, or plan...', 'zebrabyte-hosting-suite' ); ?>" style="width:100%;max-width:400px;" />
                </div>

                <!-- Table -->
                <div id="cpanel-accounts-container">
                    <div class="zebrabyte-hs-hm-empty">
                        <p><?php esc_html_e( 'Select a server above to view cached Cloud Panel accounts, or click "Sync from Server" to fetch accounts for the first time.', 'zebrabyte-hosting-suite' ); ?></p>
                    </div>
                </div>

                <!-- Pagination -->
                <div class="zebrabyte-hs-hm-pagination" style="display:flex;justify-content:space-between;align-items:center;margin-top:15px;padding-top:15px;border-top:1px solid #eee;">
                    <button type="button" id="cpanel-prev-page" class="button" disabled>&laquo; <?php esc_html_e( 'Previous', 'zebrabyte-hosting-suite' ); ?></button>
                    <span id="cpanel-page-info"><?php esc_html_e( 'Page 1 of 1', 'zebrabyte-hosting-suite' ); ?></span>
                    <button type="button" id="cpanel-next-page" class="button" disabled><?php esc_html_e( 'Next', 'zebrabyte-hosting-suite' ); ?> &raquo;</button>
                </div>
            </div>
        </div>
        <?php
    }

    private function get_whm_for_server( $server_id ) {
        $whm_user  = get_post_meta( $server_id, '_zebrabyte_hs_whm_user_id', true );
        $whm_token = get_post_meta( $server_id, '_zebrabyte_hs_whm_token', true );
        $whm_host  = get_post_meta( $server_id, '_zebrabyte_hs_whm_host', true );

        if ( ! $whm_user || ! $whm_token || ! $whm_host ) {
            return false;
        }

        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-whm-integration.php';
        return new ZebraByte_HS_WHM_Integration( $whm_user, $whm_token, $whm_host );
    }

    public function sync_server_accounts( $server_id ) {
        $whm = $this->get_whm_for_server( $server_id );
        if ( ! $whm ) {
            return false;
        }

        $accounts = $whm->get_accounts();
        if ( is_wp_error( $accounts ) ) {
            return false;
        }

        global $wpdb;
        $table = $wpdb->prefix . self::DB_TABLE;

        foreach ( $accounts as $acct ) {
            $username = isset( $acct['user'] ) ? sanitize_text_field( $acct['user'] ) : '';
            if ( empty( $username ) ) {
                continue;
            }

            $domain     = isset( $acct['domain'] ) ? sanitize_text_field( $acct['domain'] ) : '';
            $plan       = isset( $acct['plan'] ) ? sanitize_text_field( $acct['plan'] ) : '';
            $suspended  = isset( $acct['suspended'] ) ? intval( $acct['suspended'] ) : 0;
            $startdate  = isset( $acct['startdate'] ) ? sanitize_text_field( $acct['startdate'] ) : '';
            $email      = isset( $acct['email'] ) ? sanitize_text_field( $acct['email'] ) : '';
            $disk_used  = isset( $acct['diskused'] ) ? floatval( $acct['diskused'] ) : 0;
            $disk_limit = isset( $acct['disklimit'] ) ? floatval( $acct['disklimit'] ) : 0;

            $existing = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$table} WHERE server_id = %d AND username = %s",
                $server_id,
                $username
            ) );

            $data = array(
                'server_id'   => $server_id,
                'username'    => $username,
                'domain'      => $domain,
                'plan'        => $plan,
                'suspended'   => $suspended,
                'disk_used'   => $disk_used,
                'disk_limit'  => $disk_limit,
                'startdate'   => $startdate,
                'email'       => $email,
                'raw_data'    => wp_json_encode( $acct ),
            );

            if ( $existing ) {
                $wpdb->update( $table, $data, array( 'id' => $existing ) );
            } else {
                $wpdb->insert( $table, $data );
            }
        }

        update_post_meta( $server_id, '_zebrabyte_hs_cpanel_last_sync_time', current_time( 'mysql' ) );
        return true;
    }

    public function ajax_sync_fetch() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'zebrabyte_hs_cpanel_sync_fetch' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'zebrabyte-hosting-suite' ) ) );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'zebrabyte-hosting-suite' ) ) );
        }

        $server_id = isset( $_POST['server_id'] ) ? intval( $_POST['server_id'] ) : 0;
        if ( ! $server_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid server.', 'zebrabyte-hosting-suite' ) ) );
        }

        $whm = $this->get_whm_for_server( $server_id );
        if ( ! $whm ) {
            wp_send_json_error( array( 'message' => __( 'Server WHM credentials not configured.', 'zebrabyte-hosting-suite' ) ) );
        }

        $accounts = $whm->get_accounts();
        if ( is_wp_error( $accounts ) ) {
            wp_send_json_error( array( 'message' => $accounts->get_error_message() ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . self::DB_TABLE;
        $inserted = 0;
        $updated = 0;

        foreach ( $accounts as $acct ) {
            $username = isset( $acct['user'] ) ? sanitize_text_field( $acct['user'] ) : '';
            if ( empty( $username ) ) {
                continue;
            }

            $domain     = isset( $acct['domain'] ) ? sanitize_text_field( $acct['domain'] ) : '';
            $plan       = isset( $acct['plan'] ) ? sanitize_text_field( $acct['plan'] ) : '';
            $suspended  = isset( $acct['suspended'] ) ? intval( $acct['suspended'] ) : 0;
            $startdate  = isset( $acct['startdate'] ) ? sanitize_text_field( $acct['startdate'] ) : '';
            $email      = isset( $acct['email'] ) ? sanitize_text_field( $acct['email'] ) : '';
            $disk_used  = isset( $acct['diskused'] ) ? floatval( $acct['diskused'] ) : 0;
            $disk_limit = isset( $acct['disklimit'] ) ? floatval( $acct['disklimit'] ) : 0;

            $existing = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$table} WHERE server_id = %d AND username = %s",
                $server_id,
                $username
            ) );

            $data = array(
                'server_id'   => $server_id,
                'username'    => $username,
                'domain'      => $domain,
                'plan'        => $plan,
                'suspended'   => $suspended,
                'disk_used'   => $disk_used,
                'disk_limit'  => $disk_limit,
                'startdate'   => $startdate,
                'email'       => $email,
                'raw_data'    => wp_json_encode( $acct ),
            );

            if ( $existing ) {
                $wpdb->update( $table, $data, array( 'id' => $existing ) );
                $updated++;
            } else {
                $wpdb->insert( $table, $data );
                $inserted++;
            }
        }

        update_post_meta( $server_id, '_zebrabyte_hs_cpanel_last_sync_time', current_time( 'mysql' ) );

        wp_send_json_success( array(
            'message'  => sprintf(
                __( 'Synced %d accounts — %d new, %d updated.', 'zebrabyte-hosting-suite' ),
                count( $accounts ),
                $inserted,
                $updated
            ),
            'inserted' => $inserted,
            'updated'  => $updated,
            'total'    => count( $accounts ),
        ) );
    }

    public function ajax_get_cached() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'zebrabyte_hs_cpanel_get_cached' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'zebrabyte-hosting-suite' ) ) );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'zebrabyte-hosting-suite' ) ) );
        }

        $server_id = isset( $_POST['server_id'] ) ? intval( $_POST['server_id'] ) : 0;

        global $wpdb;
        $table = $wpdb->prefix . self::DB_TABLE;

        $search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
        $limit  = isset( $_POST['limit'] ) ? intval( $_POST['limit'] ) : 20;
        $page   = isset( $_POST['paged'] ) ? intval( $_POST['paged'] ) : 1;
        if ( $page < 1 ) {
            $page = 1;
        }
        $offset = ( $page - 1 ) * $limit;

        $where = array();
        $params = array();

        if ( $server_id ) {
            $where[] = "server_id = %d";
            $params[] = $server_id;
        }

        if ( ! empty( $search ) ) {
            $like = '%' . $wpdb->esc_like( $search ) . '%';
            $where[] = "(username LIKE %s OR domain LIKE %s OR plan LIKE %s)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = ! empty( $where ) ? 'WHERE ' . implode( ' AND ', $where ) : '';

        $total = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} {$where_sql}",
                $params
            )
        );

        $total_pages = ceil( $total / $limit );
        if ( $total_pages < 1 ) {
            $total_pages = 1;
        }

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} {$where_sql} ORDER BY username ASC LIMIT %d OFFSET %d",
                array_merge( $params, array( $limit, $offset ) )
            )
        );

        $accounts = array();
        foreach ( $results as $row ) {
            $accounts[] = array(
                'id'           => intval( $row->id ),
                'server_id'    => intval( $row->server_id ),
                'username'     => $row->username,
                'domain'       => $row->domain,
                'plan'         => $row->plan,
                'suspended'    => intval( $row->suspended ),
                'disk_used'    => floatval( $row->disk_used ),
                'disk_limit'   => floatval( $row->disk_limit ),
                'startdate'    => $row->startdate,
                'email'        => $row->email,
                'last_updated' => $row->last_updated,
            );
        }

        // Attach server info
        $server_name = '';
        $last_sync = '';
        if ( $server_id ) {
            $server = get_post( $server_id );
            $server_name = $server ? $server->post_title : '';
            $last_sync = get_post_meta( $server_id, '_zebrabyte_hs_cpanel_last_sync_time', true );
        }

        wp_send_json_success( array(
            'accounts'      => $accounts,
            'total_records' => intval( $total ),
            'total_pages'   => intval( $total_pages ),
            'current_page'  => intval( $page ),
            'last_sync'     => $last_sync ?: '',
            'server_name'   => $server_name,
            'server_id'     => $server_id,
        ) );
    }

    public function ajax_delete_cached() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'zebrabyte_hs_cpanel_delete_cached' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'zebrabyte-hosting-suite' ) ) );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'zebrabyte-hosting-suite' ) ) );
        }

        $id = isset( $_POST['id'] ) ? intval( $_POST['id'] ) : 0;
        if ( ! $id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid ID.', 'zebrabyte-hosting-suite' ) ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . self::DB_TABLE;
        $wpdb->delete( $table, array( 'id' => $id ) );

        wp_send_json_success( array(
            'message' => __( 'Account removed from local cache.', 'zebrabyte-hosting-suite' ),
        ) );
    }
}

ZebraByte_HS_CPanel_Sync::instance();
