<?php
/**
 * Review Collector for ZebraByte Cloud Hosting Solution
 *
 * @package Hosting_Solution
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ZebraByte_HS_Review_Collector
 */
class ZebraByte_HS_Review_Collector {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'admin_notices', array( $this, 'maybe_display_review_notice' ) );
        add_action( 'wp_ajax_zebrabyte_hs_dismiss_review_notice', array( $this, 'dismiss_review_notice' ) );
        add_filter( 'admin_footer_text', array( $this, 'admin_footer_text' ) );
    }

    /**
     * Show review request in admin footer on ZebraByte Cloud pages
     */
    public function admin_footer_text( $footer_text ) {
        $screen = get_current_screen();

        if ( ! $screen ) {
            return $footer_text;
        }

        // List of ZebraByte Cloud related screens
        $zebrabyte_hs_screens = array(
            'toplevel_page_zebrabyte-hs-dashboard',
            'zebrabyte_hs_page_zebrabyte-hs-servers',
            'zebrabyte_hs_page_zebrabyte-hs-products',
            'edit-zebrabyte_hs_hosting',
            'zebrabyte_hs_hosting',
            'edit-zebrabyte_hs_domain',
            'zebrabyte_hs_domain',
            'zebrabyte_hs_page_zebrabyte-hs-subscriptions',
            'zebrabyte_hs_page_zebrabyte-hs-domain-registration',
            'zebrabyte_hs_page_zebrabyte-hs-enom-settings',
            'zebrabyte_hs_page_zebrabyte-hs-settings',
            'zebrabyte_hs_page_zebrabyte-hs-import-export',
            'zebrabyte_hs_page_zebrabyte-hs-setup',
        );

        if ( in_array( $screen->id, $zebrabyte_hs_screens, true ) ) {
            $review_url = 'https://wordpress.org/support/plugin/zebrabyte-hosting-suite/reviews/#new-post';
            $footer_text = sprintf(
                /* translators: %s: review link */
                __( 'If you like <strong>ZebraByte Cloud Hosting Solution</strong> please leave us a %s review. Thank you!', 'zebrabyte-hosting-suite' ),
                '<a href="' . esc_url( $review_url ) . '" target="_blank">&#9733;&#9733;&#9733;&#9733;&#9733;</a>'
            );
        }

        return $footer_text;
    }

    /**
     * Maybe display the review notice
     */
    public function maybe_display_review_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Only show if setup is complete
        if ( ! get_option( 'zebrabyte_hs_setup_completed', false ) ) {
            return;
        }

        // Only show if not dismissed
        if ( get_option( 'zebrabyte_hs_review_notice_dismissed', false ) ) {
            return;
        }

        // Only show after a short delay (e.g., 2 days after setup)
        $setup_completed_time = get_option( 'zebrabyte_hs_setup_completed_time', 0 );
        if ( ! $setup_completed_time ) {
            // If the time is not set, set it now (for users who already completed setup)
            $setup_completed_time = time();
            update_option( 'zebrabyte_hs_setup_completed_time', $setup_completed_time );
        }

        // Wait 2 days before showing (172800 seconds)
        if ( time() < $setup_completed_time + ( 2 * DAY_IN_SECONDS ) ) {
            return;
        }

        $review_url = 'https://wordpress.org/support/plugin/zebrabyte-hosting-suite/reviews/#new-post';
        ?>
        <div id="zebrabyte-hs-review-notice" class="notice notice-info is-dismissible" style="position: relative;">
            <p><strong><?php esc_html_e( 'Are you enjoying ZebraByte Cloud Hosting Solution?', 'zebrabyte-hosting-suite' ); ?></strong></p>
            <p><?php esc_html_e( 'We hope the plugin is helping you manage your hosting business! If you have a moment, please consider leaving us a 5-star review on WordPress.org. It helps us a lot!', 'zebrabyte-hosting-suite' ); ?></p>
            <p>
                <a href="<?php echo esc_url( $review_url ); ?>" class="button button-primary" target="_blank"><?php esc_html_e( 'Leave a Review', 'zebrabyte-hosting-suite' ); ?></a>
                <button type="button" class="button zebrabyte-hs-dismiss-review" style="margin-left: 10px;"><?php esc_html_e( 'Maybe later', 'zebrabyte-hosting-suite' ); ?></button>
            </p>
            <script type="text/javascript">
                jQuery(document).ready(function($) {
                    $(document).on('click', '#zebrabyte-hs-review-notice .notice-dismiss, .zebrabyte-hs-dismiss-review', function(e) {
                        e.preventDefault();
                        $('#zebrabyte-hs-review-notice').fadeOut();
                        $.post(ajaxurl, {
                            action: 'zebrabyte_hs_dismiss_review_notice',
                            nonce: '<?php echo esc_js( wp_create_nonce( 'zebrabyte_hs_review_dismiss' ) ); ?>'
                        });
                    });
                });
            </script>
        </div>
        <?php
    }

    /**
     * Dismiss the review notice via AJAX
     */
    public function dismiss_review_notice() {
        check_ajax_referer( 'zebrabyte_hs_review_dismiss', 'nonce' );
        update_option( 'zebrabyte_hs_review_notice_dismissed', true );
        wp_send_json_success();
    }
}

new ZebraByte_HS_Review_Collector();
