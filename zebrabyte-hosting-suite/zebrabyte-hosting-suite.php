<?php
/**
 * Plugin Name: ZebraByte Cloud Suite — Complete Hosting & Subscriptions for WooCommerce
 * Description: A complete cloud hosting and domain business solution for WordPress and WooCommerce powered by ZebraByte. Includes built-in recurring subscription billing, client portal, automated autoscaling cloud provisioning, and single sign-on.
 * Version: 2.0.0
 * Author: ZebraByte
 * Author URI: https://zebrabyte.ro
 * Text Domain: zebrabyte-hosting-suite
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * Requires Plugins: woocommerce
 * WooCommerce: true
 *
 * @package ZebraByte_Hosting_Suite
 */

defined( 'ABSPATH' ) || exit;

// Define plugin constants
define( 'ZEBRABYTE_HS_VERSION', '2.0.0' );
define( 'ZEBRABYTE_HS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ZEBRABYTE_HS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Legacy constants for backwards compatibility with internal includes
// Legacy alias removed
// Legacy alias removed

// --------------------------------------------------------------------
// GitHub Auto-Updater
// Checks https://github.com/liviubucel/wordpress-plugin/releases for
// new versions and exposes them through the standard WP update system.
// --------------------------------------------------------------------
require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-github-updater.php';
new ZebraByte_HS_GitHub_Updater( __FILE__, ZEBRABYTE_HS_VERSION );

/**
 * The main plugin class
 */
final class ZebraByte_HS_Plugin {

    /**
     * Singleton instance
     *
     * @var ZebraByte_HS_Plugin
     */
    protected static $instance = null;

    /**
     * Main ZebraByte_HS_Plugin Instance.
     *
     * Ensures only one instance of ZebraByte_HS_Plugin is loaded or can be loaded.
     *
     * @return ZebraByte_HS_Plugin - Main instance.
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Enqueue plugin scripts and styles for admin pages
     */
    public function enqueue_admin_scripts_styles( $hook ) {
        $screen = get_current_screen();

        // Enqueue product fields JS on product edit pages
        if ( $screen && in_array( $screen->post_type, array( 'product' ), true ) ) {
            wp_enqueue_script(
                'zebrabyte-hs-product-fields',
                ZEBRABYTE_HS_PLUGIN_URL . 'assets/js/product-fields.js',
                array( 'jquery' ),
                ZEBRABYTE_HS_VERSION,
                true
            );
        }

    }


    /**
     * Hosting_Solution Constructor.
     */
    public function __construct() {
        $this->init_hooks();
        
        // Check if WooCommerce is active before proceeding
        if ($this->is_woocommerce_active()) {
            // Include plugin files
            $this->includes();
            
            // Initialize ZebraByte Cloud Menu Endpoints
            if (class_exists('ZebraByte_HS_Menu_Endpoints')) {
                new ZebraByte_HS_Menu_Endpoints();
            }
        }
    }

    /**
     * Hook into actions and filters.
     */
    private function init_hooks() {
        add_action( 'admin_init', array( $this, 'check_dependencies' ) );
        add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
        
        // Add plugin settings link
        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_plugin_action_links' ) );
        
        // Enqueue admin scripts and styles
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts_styles' ) );
        
        // Enqueue frontend styles
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_scripts' ) );

        // Register navigation menu locations
        add_action( 'init', array( $this, 'register_nav_menus' ) );

        // Register Google Fonts for the dashboard shortcode
        add_action( 'wp_enqueue_scripts', array( $this, 'register_dashboard_fonts' ) );

        // Auto-generate UUIDs for supported post types.
        add_action( 'save_post', array( $this, 'maybe_generate_uuid' ), 10, 2 );

        // Auto-generate UUIDs for subscription-related orders.
        add_action( 'woocommerce_new_order', array( $this, 'maybe_generate_order_uuid' ), 10, 1 );

        // Auto-generate UUIDs for newly created subscriptions.
        add_action( 'zebrabyte_hs_subscription_created', array( $this, 'maybe_generate_subscription_uuid' ), 5, 1 );

        // Force isolated dashboard page template
        add_filter( 'template_include', array( $this, 'force_dashboard_template' ), 99 );

        // Dequeue theme styles on the dashboard page template
        add_action( 'wp_enqueue_scripts', array( $this, 'isolate_dashboard_scripts' ), 9999 );
    }

    /**
     * Register navigation menus.
     */
    public function register_nav_menus() {
        register_nav_menu( 'zebrabyte_hs_dashboard_header', __( 'ZebraByte Cloud Dashboard Header Menu', 'zebrabyte-hosting-suite' ) );
    }



    /**
     * Include required files.
     */
    private function includes() {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-autoloader.php';

        // -----------------------------------------------------------------
        // Subscription system (must load before anything that calls zebrabyte_hs_*)
        // -----------------------------------------------------------------
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription-db.php';

        // Auto-create the DB table if it's missing (e.g. plugin was already active when the table was added).
        ZebraByte_HS_Subscription_DB::maybe_install();

        // UUID utility + import/export (loaded early so hooks can register).
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-uuid.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-export.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-import.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-import-export-admin.php';

        // Instantiate import/export admin early so admin_post_* hooks
        // register on admin-post.php requests (which skip admin_menu).
        ZebraByte_HS_Import_Export_Admin::instance();

        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-emails.php';

		// Activity log system (must load before cron/email classes that log to it).
		require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-activity-log.php';
		require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-logger.php';
        ZebraByte_HS_Activity_Log::maybe_install();

        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription-functions.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription-checkout.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription-cron.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription-admin.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-cart-display.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-extend-store-endpoint.php';

        // Initialize cart display hooks.
        ZebraByte_HS_Cart_Display::init();

        // Initialize Store API endpoint extension (for block cart/checkout).
        add_action( 'woocommerce_blocks_loaded', array( 'ZebraByte_HS_Extend_Store_Endpoint', 'init' ) );

        // -----------------------------------------------------------------
        // Admin Reports
        // -----------------------------------------------------------------
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/admin/class-zebrabyte-hs-admin-reports.php';

        // -----------------------------------------------------------------
        // Specific Managers
        // -----------------------------------------------------------------
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-manual-renewal-manager.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-drip-downloads-manager.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-zero-initial-payment-checkout-manager.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-limited-recurring-coupon-manager.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-backup-manager.php';

        // Initialize zero initial payment manager.
        ZebraByte_HS_Zero_Initial_Payment_Checkout_Manager::init();

        // Initialize drip downloads manager.
        ZebraByte_HS_Drip_Downloads_Manager::init();

        // Initialize manual renewal manager.
        ZebraByte_HS_Manual_Renewal_Manager::init();

        // Initialize limited recurring coupon manager.
        ZebraByte_HS_Limited_Recurring_Coupon_Manager::init();

        // Initialize backup manager.
        ZebraByte_HS_Backup_Manager::init();

        // -----------------------------------------------------------------
        // Early Renewal
        // -----------------------------------------------------------------
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-cart-renewal.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/early-renewal/zebrabyte-hs-early-renewal-functions.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/early-renewal/class-zebrabyte-hs-early-renewal-manager.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/early-renewal/class-zebrabyte-hs-cart-early-renewal.php';

        // Initialize early renewal.
        ZebraByte_HS_Early_Renewal_Manager::init();
        new ZebraByte_HS_Cart_Early_Renewal();

        // Force subscription_date_changes support for Stripe (needed for early renewal).
        add_filter( 'zebrabyte_hs_subscription_payment_gateway_supports', function( $supports, $feature, $subscription ) {
            if ( 'subscription_date_changes' === $feature ) {
                $payment_method = $subscription->get_payment_method();
                $gateways       = WC()->payment_gateways()->get_available_payment_gateways();
                $gateway        = isset( $gateways[ $payment_method ] ) ? $gateways[ $payment_method ] : null;
                if ( $gateway && false !== strpos( strtolower( get_class( $gateway ) ), 'stripe' ) ) {
                    $supports = true;
                }
            }
            return $supports;
        }, 10, 3 );

        // Allow Stripe gateway through the subscriptions support check.
        add_filter( 'zebrabyte_hs_available_payment_gateways', function( $supports, $gateway_id, $gateway ) {
            if ( false !== strpos( strtolower( get_class( $gateway ) ), 'stripe' ) ) {
                return true;
            }
            return $supports;
        }, 10, 3 );

        // -----------------------------------------------------------------
        // Subscription switching (upgrade/downgrade)
        // -----------------------------------------------------------------
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/zebrabyte-hs-switch-functions.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/class-zebrabyte-hs-switch-cart-item.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/class-zebrabyte-hs-add-cart-item.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/class-zebrabyte-hs-switch-totals-calculator.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/class-zebrabyte-hs-cart-switch.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/class-zebrabyte-hs-order-item-pending-switch.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/class-zebrabyte-hs-subscription-item-coupon-pending-switch.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/class-zebrabyte-hs-subscription-item-fee-pending-switch.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/class-zebrabyte-hs-subscription-line-item-switched.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/switching/class-zebrabyte-hs-subscriptions-switcher.php';

        // Initialize switcher.
        ZebraByte_HS_Subscriptions_Switcher::init();

        // Inline AJAX subscription variation switching (frontend dashboard dropdown).
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription-switch-ajax.php';
        ZebraByte_HS_Subscription_Switch_Ajax::init();

        // -----------------------------------------------------------------
        // Core plugin files
        // -----------------------------------------------------------------
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-hosting-solution-post-types.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-api-client.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-enom-integration.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-domain-cart.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-domain-checker-shortcode.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-product-fields.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-whm-integration.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-domain-meta-boxes.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/auto-complete-virtual-orders.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/wc-account-domains.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/dns-editor.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/whm-ajax-handlers.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-wordpress-manager.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-wp-site-handler.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/wc-account-collaborator.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-dashboard-shortcode.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-product-shortcode.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-hosting-detail.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-review-collector.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-onboarding-wizard.php';

        // Include settings class first
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-hosting-solution-settings.php';

        // Include role manager
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-role-manager.php';

        // Include menu organizer
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-menu-organizer.php';

        // Include customize page
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-customize.php';

        // Include product manager (guided product creation UI)
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-product-manager.php';

        // Include server manager (custom server admin page)
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-server-manager.php';

        // Include hosting manager (custom hosting admin page)
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-hosting-manager.php';

        // Include WP site manager (custom WP sites admin page)
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-wp-site-manager.php';

        // Include domain manager (custom domain admin page)
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-domain-manager.php';

        // Include email campaign system
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-email-campaign-db.php';
        ZebraByte_HS_Email_Campaign_DB::maybe_install();
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-email-campaign.php';
        ZebraByte_HS_Email_Campaign::instance();
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-email-campaign-admin.php';
        ZebraByte_HS_Email_Campaign_Admin::instance();

        // Register cron schedule and schedule events.
        add_filter( 'cron_schedules', array( 'ZebraByte_HS_Email_Campaign', 'add_cron_schedules' ) );
        ZebraByte_HS_Email_Campaign::schedule_events();

        // Include Enom domain sync (sync existing domains from Enom)
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-enom-domain-sync.php';

        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-cpanel-sync.php';

        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-woocommerce-subscription-handler.php';
        if ( ! ZebraByte_HS_Settings::is_subscription_processing_disabled() ) {
            ZebraByte_HS_Subscription_Handler();
        }

        // Include REST API filter class
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-rest-api-filter.php';

        // Include ZebraByte Cloud Menu Endpoints class
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-menu-endpoints.php';



        // Include invoice system.
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-invoice.php';
        ZebraByte_HS_Invoice::init();

        // -----------------------------------------------------------------
        // Gateway compatibility (payment gateway filter, PayPal, retry, change payment)
        // -----------------------------------------------------------------
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-payment-gateways.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/gateways/paypal/includes/zebrabyte-hs-paypal-functions.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/gateways/paypal/class-zebrabyte-hs-paypal.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/gateways/paypal/includes/class-zebrabyte-hs-paypal-supports.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/gateways/paypal/includes/class-zebrabyte-hs-paypal-status-manager.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/gateways/paypal/includes/class-zebrabyte-hs-paypal-standard-switcher.php';
        if ( is_admin() ) {
            require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/gateways/paypal/includes/admin/class-zebrabyte-hs-paypal-admin.php';
        }
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/gateways/paypal/includes/class-zebrabyte-hs-paypal-standard-ipn-failure-handler.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-change-payment-gateway.php';

        // Payment Retry Classes
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/class-zebrabyte-hs-retry.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/class-zebrabyte-hs-retry-rule.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/class-zebrabyte-hs-retry-rules.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/class-zebrabyte-hs-retry-manager.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/class-zebrabyte-hs-retry-table-maker.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/class-zebrabyte-hs-retry-migrator.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/class-zebrabyte-hs-retry-background-migrator.php';
        if ( is_admin() ) {
            require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/admin/class-zebrabyte-hs-retry-admin.php';
            require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/admin/class-zebrabyte-hs-meta-box-payment-retries.php';
        }
        // Payment Retry Data Stores
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/data-stores/abstract-zebrabyte-hs-retry-store.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/data-stores/class-zebrabyte-hs-retry-database-store.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/data-stores/class-zebrabyte-hs-retry-post-store.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/data-stores/class-zebrabyte-hs-retry-hybrid-store.php';
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/payment-retry/data-stores/class-zebrabyte-hs-retry-stores.php';

        // Initialize gateway modules.
        ZebraByte_HS_PayPal::init();
        ZebraByte_HS_Change_Payment_Gateway::init();
        ZebraByte_HS_Retry_Manager::init();

        // Initialize custom post types
        ZebraByte_HS_Post_Types::init();
    }

    /**
     * Check if dependencies are met.
     */
    public function check_dependencies() {
        // Only require WooCommerce - subscriptions is optional
        if ( ! $this->is_woocommerce_active() ) {
            deactivate_plugins( plugin_basename( __FILE__ ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Core WordPress 'activate' parameter in redirect.
            if ( isset( $_GET['activate'] ) && current_user_can( 'activate_plugins' ) ) {
                unset( $_GET['activate'] );
            }
        }
    }

    /**
     * Check if WooCommerce is active.
     *
     * @return bool
     */
    public function is_woocommerce_active() {
        // Check if WooCommerce class exists, which is the most reliable method
        if (class_exists('WooCommerce')) {
            return true;
        }
        
        // Standard location check
        if (in_array('woocommerce/woocommerce.php', apply_filters('zebrabyte_hs_active_plugins', get_option('active_plugins')))) {
            return true;
        }
        
        // Check for multisite network activation
        if (is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins', array()))) {
            return true;
        }
        
        return false;
    }
    
     /**
     * Display dependency notice.
     */
    public function dependency_notice() {
        // Only show notice if WooCommerce is missing (subscriptions is optional)
        if ( ! $this->is_woocommerce_active() ) {
            $message = __( 'ZebraByte Cloud Hosting Solution requires WooCommerce to be installed and activated.', 'zebrabyte-hosting-suite' );
            echo '<div class="error"><p>' . esc_html( $message ) . '</p></div>';
        }
    }
    /**
     * Initialize the plugin.
     */
    public function init() {
        // Only require WooCommerce - subscriptions is optional
        if ( $this->is_woocommerce_active() ) {
            $this->includes();
            $this->init_hooks();
        }
    }
    
    /**
     * Add settings link to plugins page
     *
     * @param array $links Existing links.
     * @return array Modified links.
     */
    public function add_plugin_action_links( $links ) {
        $settings_link = '<a href="' . admin_url( 'admin.php?page=zebrabyte-hs-settings' ) . '">' . __( 'Settings', 'zebrabyte-hosting-suite' ) . '</a>';
        $review_link   = '<a href="https://wordpress.org/support/plugin/zebrabyte-hosting-suite/reviews/#new-post" target="_blank">' . __( 'Rate Plugin', 'zebrabyte-hosting-suite' ) . '</a>';
        array_unshift( $links, $review_link );
        array_unshift( $links, $settings_link );
        return $links;
    }

    /**
     * Register Google Fonts for the dashboard shortcode
     */
    public function register_dashboard_fonts() {
        wp_enqueue_style(
            'zebrabyte-hs-dashboard-fonts',
            'https://fonts.googleapis.com/css2?display=swap&family=Inter:wght@400;500;700;900&family=Noto+Sans:wght@400;500;700;900',
            array(),
            ZEBRABYTE_HS_VERSION
        );
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_frontend_scripts() {
        // Enqueue dashboard CSS on account pages
        if ( function_exists( 'is_account_page' ) && is_account_page() ) {
            wp_enqueue_style(
                'zebrabyte-hs-dashboard',
                ZEBRABYTE_HS_PLUGIN_URL . 'assets/css/zebrabyte-hs-dashboard.css',
                array(),
                ZEBRABYTE_HS_VERSION
            );

            // Localize script data for frontend
            wp_localize_script(
                'jquery',
                'zebrabyte_hs_dashboard_data',
                array(
                    'ajax_url' => admin_url( 'admin-ajax.php' ),
                    'nonce'    => wp_create_nonce( 'zebrabyte_hs_dashboard_nonce' ),
                )
            );
        }

        // Enqueue cart display JS on block cart/checkout pages.
        if ( function_exists( 'has_block' ) && ( has_block( 'woocommerce/cart' ) || has_block( 'woocommerce/checkout' ) || is_cart() || is_checkout() ) ) {
            wp_enqueue_script(
                'zebrabyte-hs-cart-display',
                ZEBRABYTE_HS_PLUGIN_URL . 'assets/js/cart-display.js',
                array( 'wc-blocks-checkout' ),
                ZEBRABYTE_HS_VERSION,
                true
            );
        }
    }

    // -------------------------------------------------------------------------
    // UUID Auto-Generation Hooks
    // -------------------------------------------------------------------------

    /**
     * Auto-generate UUID for supported post types when saved.
     *
     * @param int     $post_id
     * @param WP_Post $post
     */
    public function maybe_generate_uuid( $post_id, $post ) {
        if ( ! in_array( $post->post_type, ZebraByte_HS_UUID::POST_TYPES, true ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( wp_is_post_revision( $post_id ) ) {
            return;
        }

        $uuid = get_post_meta( $post_id, ZebraByte_HS_UUID::META_KEY, true );
        if ( empty( $uuid ) ) {
            ZebraByte_HS_UUID::set_post_uuid( $post_id );
        }
    }

    /**
     * Auto-generate UUID for subscription-related orders.
     *
     * @param int $order_id
     */
    public function maybe_generate_order_uuid( $order_id ) {
        $has_renewal = get_post_meta( $order_id, '_zebrabyte_hs_renewal_subscription_id', true );
        $has_created = get_post_meta( $order_id, '_zebrabyte_hs_subscriptions_created', true );

        if ( empty( $has_renewal ) && empty( $has_created ) ) {
            return;
        }

        $uuid = get_post_meta( $order_id, ZebraByte_HS_UUID::META_KEY, true );
        if ( empty( $uuid ) ) {
            ZebraByte_HS_UUID::set_order_uuid( $order_id );
        }
    }

    /**
     * Auto-generate UUID for newly created subscriptions.
     *
     * @param ZebraByte_HS_Subscription $subscription
     */
    public function maybe_generate_subscription_uuid( $subscription ) {
        $uuid = ZebraByte_HS_UUID::get_subscription_uuid( $subscription->get_id() );
        if ( empty( $uuid ) ) {
            ZebraByte_HS_UUID::set_subscription_uuid( $subscription->get_id() );
        }
    }

    /**
     * Force the isolated dashboard canvas page template for the dashboard page.
     *
     * @param string $template Current template file path.
     * @return string Modified template file path.
     */
    public function force_dashboard_template( $template ) {
        $options = get_option( 'zebrabyte_hs_settings_group', array() );
        $dashboard_page = isset( $options['dashboard_page'] ) ? absint( $options['dashboard_page'] ) : 0;

        $is_dashboard = false;
        if ( $dashboard_page > 0 && is_page( $dashboard_page ) ) {
            $is_dashboard = true;
        } else {
            global $post;
            if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'zebrabyte_hs_dashboard' ) ) {
                $is_dashboard = true;
            }
        }

        if ( $is_dashboard ) {
            $plugin_template = ZEBRABYTE_HS_PLUGIN_DIR . 'templates/zebrabyte-hs-dashboard-template.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
        return $template;
    }

    /**
     * Dequeue theme-related stylesheets on the isolated dashboard page to prevent style conflicts.
     */
    public function isolate_dashboard_scripts() {
        $options = get_option( 'zebrabyte_hs_settings_group', array() );
        $dashboard_page = isset( $options['dashboard_page'] ) ? absint( $options['dashboard_page'] ) : 0;

        $is_dashboard = false;
        if ( $dashboard_page > 0 && is_page( $dashboard_page ) ) {
            $is_dashboard = true;
        } else {
            global $post;
            if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'zebrabyte_hs_dashboard' ) ) {
                $is_dashboard = true;
            }
        }

        if ( $is_dashboard ) {
            global $wp_styles;

            if ( ! empty( $wp_styles->queue ) ) {
                foreach ( $wp_styles->queue as $handle ) {
                    $src = isset( $wp_styles->registered[ $handle ] ) ? $wp_styles->registered[ $handle ]->src : '';
                    
                    // If style is loaded from the themes directory, dequeue it!
                    if ( $src && ( strpos( $src, '/themes/' ) !== false || strpos( $src, 'wp-includes/css/dist/block-library/' ) !== false ) ) {
                        wp_dequeue_style( $handle );
                    }
                }
            }
        }
    }
}

/**
 * Main instance of ZebraByte_HS_Plugin.
 *
 * Returns the main instance of ZebraByte_HS_Plugin to prevent the need to use globals.
 *
 * @return ZebraByte_HS_Plugin
 */
function ZebraByte_HS_Plugin() {
    return ZebraByte_HS_Plugin::instance();
}

// Initialize the plugin
add_action( 'plugins_loaded', 'ZebraByte_HS_Plugin', 10 );

// Declare HPOS compatibility
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

// Enable COD for subscription products.
add_filter( 'woocommerce_payment_gateway_supports', function( $is_supported, $feature, $gateway ) {
    if ( 'cod' === $gateway->id && 'subscriptions' === $feature ) {
        return true;
    }
    return $is_supported;
}, 10, 3 );

// Map subscription custom capabilities to check ownership or administrative access.
add_filter( 'map_meta_cap', function( $caps, $cap, $user_id, $args ) {
    switch ( $cap ) {
        case 'switch_shop_subscription':
        case 'edit_shop_subscription_status':
            $caps = array();
            $subscription_id = isset( $args[0] ) ? (int) $args[0] : 0;
            
            $subscription = false;
            if ( $subscription_id && function_exists( 'zebrabyte_hs_get_subscription' ) ) {
                $subscription = zebrabyte_hs_get_subscription( $subscription_id );
            }
            
            if ( $subscription ) {
                $customer_id = (int) $subscription->get_customer_id();
                
                if ( (int) $user_id === $customer_id ) {
                    // Owner is allowed
                    $caps[] = 'read';
                } elseif ( user_can( $user_id, 'manage_woocommerce' ) ) {
                    // Admin/Shop Manager is allowed
                    $caps[] = 'manage_woocommerce';
                } else {
                    // Not allowed
                    $caps[] = 'do_not_allow';
                }
            } else {
                $caps[] = 'do_not_allow';
            }
            break;
    }
    return $caps;
}, 10, 4 );

/**
 * Activation hook — create DB tables and schedule cron jobs.
 */
function zebrabyte_hs_hosting_solution_activate() {
    if ( ! ZebraByte_HS_Plugin()->is_woocommerce_active() ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( esc_html__( 'ZebraByte Cloud Hosting Solution requires WooCommerce to be installed and activated.', 'zebrabyte-hosting-suite' ) );
    }

    // Load DB class if not yet loaded (activation runs before plugins_loaded).
    if ( ! class_exists( 'ZebraByte_HS_Subscription_DB' ) ) {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription-db.php';
    }
    ZebraByte_HS_Subscription_DB::install();

    // Ensure UUID column exists (runs ALTER TABLE if needed).
    ZebraByte_HS_Subscription_DB::maybe_install();

    // Load UUID class and backfill existing records on upgrade.
    if ( ! class_exists( 'ZebraByte_HS_UUID' ) ) {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-uuid.php';
    }
    ZebraByte_HS_UUID::backfill_batch( 250 );

    // Install activity log table.
    if ( ! class_exists( 'ZebraByte_HS_Activity_Log' ) ) {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-activity-log.php';
    }
    ZebraByte_HS_Activity_Log::install();

    // Schedule cron events.
    if ( ! class_exists( 'ZebraByte_HS_Subscription_Cron' ) ) {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription-cron.php';
    }
    ZebraByte_HS_Subscription_Cron::schedule_events();

    // Install email campaign tables.
    if ( ! class_exists( 'ZebraByte_HS_Email_Campaign_DB' ) ) {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-email-campaign-db.php';
    }
    ZebraByte_HS_Email_Campaign_DB::install();

    // Schedule email campaign cron.
    if ( ! class_exists( 'ZebraByte_HS_Email_Campaign' ) ) {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-email-campaign.php';
    }
    add_filter( 'cron_schedules', array( 'ZebraByte_HS_Email_Campaign', 'add_cron_schedules' ) );
    ZebraByte_HS_Email_Campaign::schedule_events();
}
register_activation_hook( __FILE__, 'zebrabyte_hs_hosting_solution_activate' );

/**
 * Deactivation hook — unschedule cron jobs.
 */
function zebrabyte_hs_hosting_solution_deactivate() {
    if ( ! class_exists( 'ZebraByte_HS_Subscription_Cron' ) ) {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-subscription-cron.php';
    }
    ZebraByte_HS_Subscription_Cron::unschedule_events();

    if ( ! class_exists( 'ZebraByte_HS_Backup_Manager' ) ) {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-backup-manager.php';
    }
    ZebraByte_HS_Backup_Manager::unschedule_backup_cron();

    if ( ! class_exists( 'ZebraByte_HS_Email_Campaign' ) ) {
        require_once ZEBRABYTE_HS_PLUGIN_DIR . 'includes/class-zebrabyte-hs-email-campaign.php';
    }
    ZebraByte_HS_Email_Campaign::unschedule_events();
}
register_deactivation_hook( __FILE__, 'zebrabyte_hs_hosting_solution_deactivate' );

// Load plugin textdomain before any __() calls to avoid the
// "just in time" loading notice in WordPress 6.7+.
function zebrabyte_hs_load_textdomain() {
    load_plugin_textdomain( 'zebrabyte-hosting-suite', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'after_setup_theme', 'zebrabyte_hs_load_textdomain', 0 );
