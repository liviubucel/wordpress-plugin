<?php
/**
 * Menu Organizer for Hosting Solution
 *
 * @package Hosting_Solution
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ZebraByte_HS_Menu_Organizer
 */
class ZebraByte_HS_Menu_Organizer {

    /**
     * Constructor
     */
    public function __construct() {
        // Hook into admin_menu with a later priority to ensure we run after other menu registrations
        add_action( 'admin_menu', array( $this, 'organize_menus' ), 999 );
        
        // Add admin scripts
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
    }

    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts() {
        wp_enqueue_script(
            'hosting-solution-admin-menu',
            ZEBRABYTE_HS_PLUGIN_URL . 'assets/js/admin-menu.js',
            array('jquery'),
            ZEBRABYTE_HS_VERSION,
            true
        );
    }

    /**
     * Organize admin menus
     */
    public function organize_menus() {
        global $menu, $submenu;

        // Remove default post type menu items we'll be reorganizing
        $this->remove_default_menus();

        // Add main parent menu "ZEBRABYTE_HS"
        add_menu_page(
            __( 'ZEBRABYTE_HS', 'zebrabyte-hosting-suite' ),
            __( 'ZEBRABYTE_HS', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_view_dashboard',
            'zebrabyte-hs-dashboard',
            array( $this, 'render_dashboard' ),
            'dashicons-admin-generic'
        );

        // Add Dashboard submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Dashboard', 'zebrabyte-hosting-suite' ),
            __( 'Dashboard', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_view_dashboard',
            'zebrabyte-hs-dashboard',
            array( $this, 'render_dashboard' )
        );

        // Add Server submenu (custom page — no native WP post screen)
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Servers', 'zebrabyte-hosting-suite' ),
            __( 'Servers', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_servers',
            'zebrabyte-hs-servers',
            array( ZebraByte_HS_Server_Manager::instance(), 'render_page' )
        );

        // Add Products submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Products', 'zebrabyte-hosting-suite' ),
            __( 'Products', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_products',
            'zebrabyte-hs-products',
            array( ZebraByte_HS_Product_Manager::instance(), 'render_page' )
        );

        // Add Hosting submenu (Custom unified Manager Page)
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Hosting', 'zebrabyte-hosting-suite' ),
            __( 'Hosting', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_hosting',
            'zebrabyte-hs-hosting',
            array( ZebraByte_HS_Hosting_Manager::instance(), 'render_page' )
        );

        // Add WP Sites submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'WordPress Sites', 'zebrabyte-hosting-suite' ),
            __( 'WP Sites', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_hosting',
            'zebrabyte-hs-wp-sites',
            array( ZebraByte_HS_WP_Site_Manager::instance(), 'render_page' )
        );

        // Add Domain submenu (Custom unified Manager Page)
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Domains', 'zebrabyte-hosting-suite' ),
            __( 'Domains', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_domains',
            'zebrabyte-hs-domains',
            array( ZebraByte_HS_Domain_Manager::instance(), 'render_page' )
        );

        // Add Subscriptions submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Subscriptions', 'zebrabyte-hosting-suite' ),
            __( 'Subscriptions', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_subscriptions',
            'zebrabyte-hs-subscriptions',
            array( ZebraByte_HS_Subscription_Admin::instance(), 'render_page' )
        );

        // Add Cloud Panel Sync submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Cloud Panel Sync', 'zebrabyte-hosting-suite' ),
            __( 'Cloud Panel Sync', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_servers',
            'zebrabyte-hs-cpanel-sync',
            array( ZebraByte_HS_CPanel_Sync::instance(), 'render_page' )
        );

        // Add ENOM Manager submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Enom Manager', 'zebrabyte-hosting-suite' ),
            __( 'Enom Manager', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_enom_manager',
            'zebrabyte-hs-enom-sync',
            array( ZebraByte_HS_Enom_Domain_Sync::instance(), 'render_page' )
        );

        // Add ENOM Settings submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Enom Settings', 'zebrabyte-hosting-suite' ),
            __( 'Enom Settings', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_enom_settings',
            'zebrabyte-hs-enom-settings',
            array(ZebraByte_HS_Enom_Integration::instance(), 'zebrabyte_hs_render_enom_settings_page')
        );

        // Add Backup submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Backup', 'zebrabyte-hosting-suite' ),
            __( 'Backup', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_backups',
            'zebrabyte-hs-backups',
            array( 'ZebraByte_HS_Backup_Manager', 'render_page' )
        );

        // Add Customize submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Customize', 'zebrabyte-hosting-suite' ),
            __( 'Customize', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_settings',
            'zebrabyte-hs-customize',
            array( ZebraByte_HS_Customize::instance(), 'render_page' )
        );

        // Add ZEBRABYTE_HS Settings submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Skyhs Settings', 'zebrabyte-hosting-suite' ),
            __( 'Skyhs Settings', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_settings',
            'zebrabyte-hs-settings',
            array( $this, 'render_zebrabyte_hs_settings' )
        );

        // Add Import/Export submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Import/Export', 'zebrabyte-hosting-suite' ),
            __( 'Import/Export', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_import_export',
            'zebrabyte-hs-import-export',
            array( ZebraByte_HS_Import_Export_Admin::instance(), 'render_page' )
        );

        // Add Email Campaigns submenu
        add_submenu_page(
            'zebrabyte-hs-dashboard',
            __( 'Email Campaigns', 'zebrabyte-hosting-suite' ),
            __( 'Email Campaigns', 'zebrabyte-hosting-suite' ),
            'zebrabyte_hs_manage_email_campaigns',
            'zebrabyte-hs-email-campaigns',
            array( ZebraByte_HS_Email_Campaign_Admin::instance(), 'render_page' )
        );
    }

    /**
     * Remove default post type menu items
     */
    private function remove_default_menus() {
        global $menu;

        // Remove original Hosting Solution Settings from WooCommerce menu
        remove_submenu_page('woocommerce', 'hosting-solution-settings');
    }

    /**
     * Render dashboard page
     */
    public function render_dashboard() {
        $server_count = wp_count_posts('zebrabyte_hs_server')->publish ?? 0;
        $hosting_count = wp_count_posts('zebrabyte_hs_hosting')->publish ?? 0;
        $domain_count = wp_count_posts('zebrabyte_hs_domain')->publish ?? 0;
        
        ?>
        <div class="wrap zebrabyte-hs-admin-dashboard">
            <h1><?php echo esc_html__('ZEBRABYTE_HS Dashboard', 'zebrabyte-hosting-suite'); ?></h1>
            <p><?php echo esc_html__('Welcome to the ZEBRABYTE_HS Hosting Solution dashboard. Here is a quick overview of your hosting environment.', 'zebrabyte-hosting-suite'); ?></p>
            
            <div class="zebrabyte-hs-dashboard-widgets" style="display: flex; gap: 20px; margin-top: 30px; flex-wrap: wrap;">
                
                <!-- Servers Widget -->
                <div class="zebrabyte-hs-widget" style="background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 20px; flex: 1; min-width: 250px; box-shadow: 0 1px 1px rgba(0,0,0,0.04);">
                    <h3 style="margin-top: 0; color: #1d2327; font-size: 16px; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px;"><?php esc_html_e('Servers', 'zebrabyte-hosting-suite'); ?></h3>
                    <div style="font-size: 36px; font-weight: 600; color: #2271b1; margin: 15px 0;"><?php echo intval($server_count); ?></div>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=zebrabyte-hs-servers')); ?>" class="button"><?php esc_html_e('Manage Servers', 'zebrabyte-hosting-suite'); ?></a>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=zebrabyte-hs-servers')); ?>" class="button button-primary"><?php esc_html_e('Add New', 'zebrabyte-hosting-suite'); ?></a>
                </div>

                <!-- Hosting Accounts Widget -->
                <div class="zebrabyte-hs-widget" style="background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 20px; flex: 1; min-width: 250px; box-shadow: 0 1px 1px rgba(0,0,0,0.04);">
                    <h3 style="margin-top: 0; color: #1d2327; font-size: 16px; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px;"><?php esc_html_e('Hosting Accounts', 'zebrabyte-hosting-suite'); ?></h3>
                    <div style="font-size: 36px; font-weight: 600; color: #2271b1; margin: 15px 0;"><?php echo intval($hosting_count); ?></div>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=zebrabyte-hs-hosting')); ?>" class="button button-primary"><?php esc_html_e('Manage Hosting', 'zebrabyte-hosting-suite'); ?></a>
                </div>

                <!-- Domains Widget -->
                <div class="zebrabyte-hs-widget" style="background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 20px; flex: 1; min-width: 250px; box-shadow: 0 1px 1px rgba(0,0,0,0.04);">
                    <h3 style="margin-top: 0; color: #1d2327; font-size: 16px; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px;"><?php esc_html_e('Registered Domains', 'zebrabyte-hosting-suite'); ?></h3>
                    <div style="font-size: 36px; font-weight: 600; color: #2271b1; margin: 15px 0;"><?php echo intval($domain_count); ?></div>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=zebrabyte-hs-domains')); ?>" class="button button-primary"><?php esc_html_e('Manage Domains', 'zebrabyte-hosting-suite'); ?></a>
                </div>

            </div>
            
            <div style="margin-top: 30px;">
                <h2 style="font-size: 18px; color: #1d2327;"><?php esc_html_e('Quick Links', 'zebrabyte-hosting-suite'); ?></h2>
                <div style="background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,0.04);">
                    <ul style="margin: 0; padding-left: 20px; font-size: 14px;">
                        <li style="margin-bottom: 10px;"><a href="<?php echo esc_url(admin_url('admin.php?page=zebrabyte-hs-settings')); ?>"><?php esc_html_e('General Settings', 'zebrabyte-hosting-suite'); ?></a> - <?php esc_html_e('Configure your dashboard page and test mode.', 'zebrabyte-hosting-suite'); ?></li>
                        <li style="margin-bottom: 10px;"><a href="<?php echo esc_url(admin_url('admin.php?page=zebrabyte-hs-enom-settings')); ?>"><?php esc_html_e('eNom Settings', 'zebrabyte-hosting-suite'); ?></a> - <?php esc_html_e('Update your domain registrar API credentials and markup pricing.', 'zebrabyte-hosting-suite'); ?></li>
                        <?php if ( ! get_option( 'zebrabyte_hs_setup_completed', false ) ) : ?>
                        <li style="margin-bottom: 10px;"><a href="<?php echo esc_url(admin_url('admin.php?page=zebrabyte-hs-setup')); ?>"><?php esc_html_e('Run Setup Wizard', 'zebrabyte-hosting-suite'); ?></a> - <?php esc_html_e('Relaunch the initial onboarding wizard.', 'zebrabyte-hosting-suite'); ?></li>
                        <?php endif; ?>
                        <li><a href="<?php echo esc_url(admin_url('admin.php?page=zebrabyte-hs-products')); ?>"><?php esc_html_e('Create a Hosting Product', 'zebrabyte-hosting-suite'); ?></a> - <?php esc_html_e('Use the guided product creator — no WooCommerce knowledge needed.', 'zebrabyte-hosting-suite'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render ZEBRABYTE_HS settings page (incorporates test mode settings)
     */
    public function render_zebrabyte_hs_settings() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
        $tabs = array(
            'general' => __( 'General', 'zebrabyte-hosting-suite' ),
        );

        // Allow other tabs to be added via filter
        $tabs = apply_filters( 'zebrabyte_hs_settings_tabs', $tabs );

        ?>
        <div class="zebrabyte-hs-wizard-wrap">
            <div class="zebrabyte-hs-wizard-header">
                <h1><?php echo esc_html__('Skyhs Settings', 'zebrabyte-hosting-suite'); ?></h1>
                <p><?php esc_html_e( 'Configure general plugin settings like test mode and dashboard page.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-nav">
                <?php foreach ( $tabs as $tab_id => $tab_name ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=zebrabyte-hs-settings&tab=' . $tab_id ) ); ?>" class="zebrabyte-hs-wizard-step-link <?php echo $current_tab === $tab_id ? 'active' : ''; ?>" style="text-decoration:none;"><?php echo esc_html( $tab_name ); ?></a>
                <?php endforeach; ?>
            </div>

            <div class="zebrabyte-hs-wizard-content">
                <?php if ( $current_tab === 'general' ) : ?>
                    <?php $options = get_option( 'zebrabyte_hs_settings_group', array() ); ?>
                    <form method="post" action="options.php">
                        <?php settings_fields('zebrabyte_hs_settings_general'); ?>

                        <div class="zebrabyte-hs-wizard-form-group">
                            <label><?php esc_html_e( 'Test Mode', 'zebrabyte-hosting-suite' ); ?></label>
                            <label style="font-weight:400; display:block; margin-bottom:8px;">
                                <input type="hidden" name="zebrabyte_hs_settings_group[test_mode]" value="0">
                                <input type="checkbox" name="zebrabyte_hs_settings_group[test_mode]" value="1" <?php checked( 1, ! empty( $options['test_mode'] ) ); ?>>
                                <?php esc_html_e( 'Disable outgoing emails (test mode for emails)', 'zebrabyte-hosting-suite' ); ?>
                            </label>
                            <label style="font-weight:400; display:block;">
                                <input type="hidden" name="zebrabyte_hs_settings_group[disable_subscription_processing]" value="0">
                                <input type="checkbox" name="zebrabyte_hs_settings_group[disable_subscription_processing]" value="1" <?php checked( 1, ! empty( $options['disable_subscription_processing'] ) ); ?>>
                                <?php esc_html_e( 'Disable subscription processing (hosting and domain webhooks will not run)', 'zebrabyte-hosting-suite' ); ?>
                            </label>
                        </div>

                        <div class="zebrabyte-hs-wizard-form-group">
                            <label><?php esc_html_e( 'Disable Domain Registration', 'zebrabyte-hosting-suite' ); ?></label>
                            <label style="font-weight:400;">
                                <input type="hidden" name="zebrabyte_hs_settings_group[disable_domain_registration]" value="0">
                                <input type="checkbox" name="zebrabyte_hs_settings_group[disable_domain_registration]" value="1" <?php checked( 1, ! empty( $options['disable_domain_registration'] ) ); ?>>
                                <?php esc_html_e( 'Disable domain registration from both admin backend and frontend completely', 'zebrabyte-hosting-suite' ); ?>
                            </label>
                        </div>

                        <div class="zebrabyte-hs-wizard-form-group">
                            <label><?php esc_html_e( 'Dashboard Page', 'zebrabyte-hosting-suite' ); ?></label>
                            <?php
                            wp_dropdown_pages( array(
                                'name'              => 'zebrabyte_hs_settings_group[dashboard_page]',
                                'id'                => 'dashboard_page',
                                'echo'              => 1,
                                'show_option_none'  => esc_html__( '— Select —', 'zebrabyte-hosting-suite' ),
                                'option_none_value' => '0',
                                'selected'          => ! empty( $options['dashboard_page'] ) ? absint( $options['dashboard_page'] ) : 0,
                            ) );
                            ?>
                            <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'Select the page where your ZebraByte Cloud Dashboard shortcode [zebrabyte_hs_dashboard] is displayed.', 'zebrabyte-hosting-suite' ); ?></p>
                        </div>

                        <div class="zebrabyte-hs-wizard-form-group">
                            <label><?php esc_html_e( 'Enable WC Log', 'zebrabyte-hosting-suite' ); ?></label>
                            <label style="font-weight:400;">
                                <input type="hidden" name="zebrabyte_hs_settings_group[enable_wc_log]" value="0">
                                <input type="checkbox" name="zebrabyte_hs_settings_group[enable_wc_log]" value="1" <?php checked( 1, ! empty( $options['enable_wc_log'] ) ); ?>>
                                <?php esc_html_e( 'Log server, hosting, domain, WordPress, and subscription creation failures to WooCommerce logs (WooCommerce > Status > Logs)', 'zebrabyte-hosting-suite' ); ?>
                            </label>
                        </div>

                        <div class="zebrabyte-hs-wizard-actions">
                            <div></div>
                            <div>
                                <button type="submit" class="zebrabyte-hs-wizard-btn zebrabyte-hs-wizard-btn-primary"><?php esc_html_e( 'Save Settings', 'zebrabyte-hosting-suite' ); ?></button>
                            </div>
                        </div>
                    </form>
                <?php else : ?>
                    <?php do_action( 'zebrabyte_hs_settings_tab_' . $current_tab ); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

}

// Initialize the menu organizer
new ZebraByte_HS_Menu_Organizer();
