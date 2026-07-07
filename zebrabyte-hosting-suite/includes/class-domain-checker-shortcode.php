<?php

defined( 'ABSPATH' ) || exit;

class ZebraByte_HS_Domain_Checker_Shortcode {
    private static $instance = null;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_shortcode( 'zebrabyte_hs_domain_checker', array( $this, 'domain_checker_shortcode' ) );
        add_shortcode( 'zebrabyte_hs_domain_transfer_checker', array( $this, 'domain_transfer_checker_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
    }

    public function enqueue_scripts() {
        // Enqueue custom CSS instead of Bootstrap
        wp_enqueue_style( 'zebrabyte-hs-domain-checker', ZEBRABYTE_HS_PLUGIN_URL . 'assets/css/domain-checker.css', array(), ZEBRABYTE_HS_VERSION );
        wp_enqueue_script( 'wc-add-to-cart' );
        wp_enqueue_script( 'woocommerce' );
        wp_enqueue_script( 'zebrabyte-hs-domain-checker', ZEBRABYTE_HS_PLUGIN_URL . 'assets/js/domain-checker.js', array( 'jquery' ), ZEBRABYTE_HS_VERSION, true );
        wp_localize_script( 'zebrabyte-hs-domain-checker', 'zebrabyte_hs_domain_checker_vars', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'home_url'     => home_url(),
            'checkout_url' => wc_get_checkout_url(),
            'nonce'        => wp_create_nonce( 'zebrabyte_hs_check_zebrabyte_hs_domain_nonce' ),
            'add_to_cart_nonce' => wp_create_nonce( 'zebrabyte_hs_add_domain_to_cart_nonce' ),
            'i18n' => array(
                'enter_valid_domain' => __( 'Please enter a valid domain name.', 'zebrabyte-hosting-suite' ),
                'available' => __( 'Available', 'zebrabyte-hosting-suite' ),
                'not_available' => __( 'Not Available', 'zebrabyte-hosting-suite' ),
                'add_to_cart' => __( 'Add to Cart', 'zebrabyte-hosting-suite' ),
                'adding' => __( 'Adding...', 'zebrabyte-hosting-suite' ),
                'registration_price' => __( 'Registration Price', 'zebrabyte-hosting-suite' ),
                'renewal_price' => __( 'Renewal Price', 'zebrabyte-hosting-suite' ),
                'not_available_message' => __( 'This domain is not available for registration.', 'zebrabyte-hosting-suite' ),
                'error_occurred' => __( 'An error occurred. Please try again.', 'zebrabyte-hosting-suite' ),
                'load_more' => __( 'Load More Suggestions', 'zebrabyte-hosting-suite' ),
                'transfer_price' => __( 'Transfer Price', 'zebrabyte-hosting-suite' ),
                'renewal_price' => __( 'Renewal Price', 'zebrabyte-hosting-suite' ),
                'transferable' => __( 'Transferable', 'zebrabyte-hosting-suite' ),
                'not_transferable' => __( 'Not Transferable', 'zebrabyte-hosting-suite' ),
                'add_to_cart_transfer' => __( 'Add Transfer to Cart', 'zebrabyte-hosting-suite' ),
                'include_renewal' => __( 'Includes 1-year renewal', 'zebrabyte-hosting-suite' ),
                'auth_code_required' => __( 'Please enter the EPP authorization code.', 'zebrabyte-hosting-suite' ),
                'checking' => __( 'Checking...', 'zebrabyte-hosting-suite' ),
                'adding' => __( 'Adding...', 'zebrabyte-hosting-suite' ),
                'not_transferable_message' => __( 'This domain cannot be transferred.', 'zebrabyte-hosting-suite' ),
            ),
        ) );
    }

    public function domain_checker_shortcode() {
        if ( ZebraByte_HS_Settings::is_domain_registration_disabled() ) {
            return '<p>' . esc_html__( 'Domain registration is currently disabled.', 'zebrabyte-hosting-suite' ) . '</p>';
        }
        ob_start();
        ?>
        <div class="zebrabyte-hs-domain-checker-wrapper">
            <div class="zebrabyte-hs-domain-checker-container">
                <div class="zebrabyte-hs-domain-checker-card">
                    <h1 class="zebrabyte-hs-domain-checker-title"><?php esc_html_e( 'Domain Search', 'zebrabyte-hosting-suite' ); ?></h1>
                    <form id="domain-search-form" class="zebrabyte-hs-domain-checker-form zebrabyte-hs-domain-checker-mb-4">
                        <input type="text" id="newdomain" name="domain" required class="zebrabyte-hs-domain-checker-input" placeholder="<?php esc_attr_e( 'Enter domain name', 'zebrabyte-hosting-suite' ); ?>">
                        <button type="submit" class="zebrabyte-hs-domain-checker-button"><?php esc_html_e( 'Check Availability', 'zebrabyte-hosting-suite' ); ?></button>
                    </form>

                    <div id="search-results" class="zebrabyte-hs-domain-checker-hidden">
                        <div id="main-result" class="zebrabyte-hs-domain-checker-mb-4"></div>
                        <h2 class="zebrabyte-hs-domain-checker-mb-3"><?php esc_html_e( 'Popular Domain Suggestions', 'zebrabyte-hosting-suite' ); ?></h2>
                        <div id="suggestions"></div>
                    </div>

                    <div id="loading" class="zebrabyte-hs-domain-checker-text-center zebrabyte-hs-domain-checker-hidden">
                        <div class="zebrabyte-hs-domain-checker-spinner">
                            <span class="zebrabyte-hs-domain-checker-sr-only"><?php esc_html_e( 'Loading...', 'zebrabyte-hosting-suite' ); ?></span>
                        </div>
                    </div>

                    <div id="load-more-container" class="zebrabyte-hs-domain-checker-text-center zebrabyte-hs-domain-checker-mt-4 zebrabyte-hs-domain-checker-hidden">
                        <button id="load-more" class="zebrabyte-hs-domain-checker-button secondary"><?php esc_html_e( 'Load More Suggestions', 'zebrabyte-hosting-suite' ); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function domain_transfer_checker_shortcode() {
        if ( ZebraByte_HS_Settings::is_domain_registration_disabled() ) {
            return '<p>' . esc_html__( 'Domain transfers are currently disabled.', 'zebrabyte-hosting-suite' ) . '</p>';
        }
        ob_start();
        ?>
        <div class="zebrabyte-hs-domain-checker-wrapper">
            <div class="zebrabyte-hs-domain-checker-container">
                <div class="zebrabyte-hs-domain-checker-card">
                    <h1 class="zebrabyte-hs-domain-checker-title"><?php esc_html_e( 'Transfer Domain', 'zebrabyte-hosting-suite' ); ?></h1>
                    <p class="zebrabyte-hs-domain-checker-description"><?php esc_html_e( 'Enter the domain you want to transfer along with your EPP authorization code from your current registrar. The transfer includes a 1-year renewal.', 'zebrabyte-hosting-suite' ); ?></p>
                    <form id="domain-transfer-form" class="zebrabyte-hs-domain-checker-form zebrabyte-hs-domain-checker-mb-4">
                        <input type="text" id="transfer-domain" name="domain" required class="zebrabyte-hs-domain-checker-input" placeholder="<?php esc_attr_e( 'Enter domain name (e.g. example.com)', 'zebrabyte-hosting-suite' ); ?>">
                        <input type="text" id="transfer-auth-code" name="auth_code" required class="zebrabyte-hs-domain-checker-input" style="margin-top:10px;" placeholder="<?php esc_attr_e( 'EPP Authorization Code', 'zebrabyte-hosting-suite' ); ?>">
                        <button type="submit" class="zebrabyte-hs-domain-checker-button" style="margin-top:16px;"><?php esc_html_e( 'Check Transfer Eligibility', 'zebrabyte-hosting-suite' ); ?></button>
                    </form>

                    <div id="transfer-results" class="zebrabyte-hs-domain-checker-hidden"></div>

                    <div id="transfer-loading" class="zebrabyte-hs-domain-checker-text-center zebrabyte-hs-domain-checker-hidden">
                        <div class="zebrabyte-hs-domain-checker-spinner">
                            <span class="zebrabyte-hs-domain-checker-sr-only"><?php esc_html_e( 'Checking...', 'zebrabyte-hosting-suite' ); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

function ZebraByte_HS_Domain_Checker_Shortcode() {
    return ZebraByte_HS_Domain_Checker_Shortcode::instance();
}

ZebraByte_HS_Domain_Checker_Shortcode();