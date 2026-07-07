<?php

defined( 'ABSPATH' ) || exit;

class ZebraByte_HS_Product_Fields {
    private static $instance = null;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        // Subscription & billing fields on the general product tab
        add_action( 'woocommerce_product_options_general_product_data', array( $this, 'add_subscription_fields' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'save_subscription_fields' ) );

        // Variation-level billing fields
        add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'add_variation_billing_fields' ), 10, 3 );
        add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation_billing_fields' ), 10, 2 );

        // Enqueue toggle script for subscription fields
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_toggle_script' ) );

        // Fix products stuck on old subscription product types — convert to normal WC types.
        add_filter( 'woocommerce_product_type_query', array( $this, 'fix_legacy_product_types' ), 10, 2 );

        // Filter WooCommerce admin product list table to exclude hosting and wp site products
        add_action( 'pre_get_posts', array( $this, 'exclude_custom_products_from_woocommerce_admin' ) );
    }

    /**
     * Exclude hosting and WP site products from the WooCommerce default products list table in admin.
     */
    public function exclude_custom_products_from_woocommerce_admin( $query ) {
        if ( ! is_admin() || ! $query->is_main_query() ) {
            return;
        }

        global $pagenow;
        if ( 'edit.php' === $pagenow && 'product' === $query->get( 'post_type' ) ) {
            $meta_query = $query->get( 'meta_query' );
            if ( ! is_array( $meta_query ) ) {
                $meta_query = array();
            }

            $meta_query[] = array(
                'relation' => 'OR',
                array(
                    'key'     => '_zebrabyte_hs_product_type',
                    'compare' => 'NOT EXISTS',
                ),
                array(
                    'key'     => '_zebrabyte_hs_product_type',
                    'value'   => array( 'zebrabyte_hs_hosting', 'zebrabyte_hs_wp_site' ),
                    'compare' => 'NOT IN',
                ),
            );

            $query->set( 'meta_query', $meta_query );
        }
    }

    /**
     * Fix products that were created as 'subscription' or 'variable-subscription'.
     * Without a subscription plugin those product types are unrecognized, which makes
     * WooCommerce unable to add them to cart. We transparently remap them.
     */
    public function fix_legacy_product_types( $type, $product_id ) {
        if ( $type === false ) {
            $terms = get_the_terms( $product_id, 'product_type' );
            if ( $terms && ! is_wp_error( $terms ) ) {
                $slugs = wp_list_pluck( $terms, 'slug' );
                if ( in_array( 'variable-subscription', $slugs, true ) ) {
                    // Reassign to 'variable' so WooCommerce handles it natively.
                    wp_set_object_terms( $product_id, 'variable', 'product_type' );
                    return 'variable';
                }
                if ( in_array( 'subscription', $slugs, true ) ) {
                    // Reassign to 'simple'.
                    wp_set_object_terms( $product_id, 'simple', 'product_type' );
                    return 'simple';
                }
            }
        }
        return $type;
    }

    /**
     * Enqueue toggle script for subscription billing fields on product edit page.
     */
    public function enqueue_toggle_script( $hook ) {
        $screen = get_current_screen();
        if ( ! $screen || 'product' !== $screen->post_type ) {
            return;
        }

        wp_add_inline_script( 'jquery', '
jQuery(function($) {
    function toggleBillingFields() {
        var isSub = $("#_zebrabyte_hs_is_subscription").is(":checked");
        var isSimple = $("#product-type").val() === "simple";
        $(".zebrabyte-hs-billing-fields-wrapper").toggle(isSub && isSimple);
        $(".zebrabyte-hs-variation-billing-fields").toggle(isSub);
    }
    $("#_zebrabyte_hs_is_subscription, #product-type").on("change", toggleBillingFields);
    $("body").on("woocommerce-product-type-change", toggleBillingFields);
    toggleBillingFields();
    $(document).on("woocommerce_variations_added woocommerce_variations_loaded", function() {
        $(".zebrabyte-hs-variation-billing-fields").toggle($("#_zebrabyte_hs_is_subscription").is(":checked"));
    });
});
' );
    }

    // -------------------------------------------------------------------------
    // Subscription & Billing fields (simple products)
    // -------------------------------------------------------------------------

    public function add_subscription_fields() {
        global $post;

        echo '<div class="options_group zebrabyte-hs-subscription-group">';

        $is_subscription = get_post_meta( $post->ID, '_zebrabyte_hs_is_subscription', true );
        woocommerce_wp_checkbox(array(
            'id'          => '_zebrabyte_hs_is_subscription',
            'label'       => __('Enable Subscription', 'zebrabyte-hosting-suite'),
            'description' => __('Check this to make this product a recurring subscription.', 'zebrabyte-hosting-suite'),
            'value'       => $is_subscription ? 'yes' : 'no',
            'cbvalue'     => 'yes',
        ));

        echo '<div class="zebrabyte-hs-billing-fields-wrapper show_if_simple" style="' . ( $is_subscription ? '' : 'display:none;' ) . '">';

        woocommerce_wp_select(array(
            'id'      => '_zebrabyte_hs_billing_period',
            'label'   => __('Billing Period', 'zebrabyte-hosting-suite'),
            'options' => array(
                'month' => __('Month', 'zebrabyte-hosting-suite'),
                'year'  => __('Year', 'zebrabyte-hosting-suite'),
                'week'  => __('Week', 'zebrabyte-hosting-suite'),
                'day'   => __('Day', 'zebrabyte-hosting-suite'),
            ),
            'value'   => get_post_meta($post->ID, '_zebrabyte_hs_billing_period', true) ?: 'month',
            'desc_tip' => true,
            'description' => __('How often the customer is billed.', 'zebrabyte-hosting-suite'),
        ));

        woocommerce_wp_text_input(array(
            'id'          => '_zebrabyte_hs_billing_interval',
            'label'       => __('Billing Interval', 'zebrabyte-hosting-suite'),
            'placeholder' => '1',
            'type'        => 'number',
            'custom_attributes' => array('min' => '1', 'step' => '1'),
            'value'       => get_post_meta($post->ID, '_zebrabyte_hs_billing_interval', true) ?: '1',
            'desc_tip'    => true,
            'description' => __('Bill every X billing periods (e.g. every 2 months).', 'zebrabyte-hosting-suite'),
        ));

        woocommerce_wp_text_input(array(
            'id'          => '_zebrabyte_hs_trial_length',
            'label'       => __('Trial Length', 'zebrabyte-hosting-suite'),
            'placeholder' => '0',
            'type'        => 'number',
            'custom_attributes' => array('min' => '0', 'step' => '1'),
            'value'       => get_post_meta($post->ID, '_zebrabyte_hs_trial_length', true) ?: '0',
            'desc_tip'    => true,
            'description' => __('Free trial length. 0 = no trial.', 'zebrabyte-hosting-suite'),
        ));

        woocommerce_wp_select(array(
            'id'      => '_zebrabyte_hs_trial_period',
            'label'   => __('Trial Period', 'zebrabyte-hosting-suite'),
            'options' => array(
                'day'   => __('Day(s)', 'zebrabyte-hosting-suite'),
                'week'  => __('Week(s)', 'zebrabyte-hosting-suite'),
                'month' => __('Month(s)', 'zebrabyte-hosting-suite'),
            ),
            'value'   => get_post_meta($post->ID, '_zebrabyte_hs_trial_period', true) ?: 'day',
        ));

        echo '</div>'; // .zebrabyte-hs-billing-fields-wrapper
        echo '</div>'; // .options_group
    }

    public function save_subscription_fields( $post_id ) {
        if ( ! isset( $_POST['woocommerce_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
            return;
        }

        $is_sub = isset( $_POST['_zebrabyte_hs_is_subscription'] ) && 'yes' === $_POST['_zebrabyte_hs_is_subscription'] ? 'yes' : '';
        update_post_meta( $post_id, '_zebrabyte_hs_is_subscription', $is_sub );

        $billing_period   = isset( $_POST['_zebrabyte_hs_billing_period'] ) ? sanitize_text_field( wp_unslash( $_POST['_zebrabyte_hs_billing_period'] ) ) : '';
        update_post_meta( $post_id, '_zebrabyte_hs_billing_period', $billing_period );

        $billing_interval = isset( $_POST['_zebrabyte_hs_billing_interval'] ) ? absint( wp_unslash( $_POST['_zebrabyte_hs_billing_interval'] ) ) : 1;
        update_post_meta( $post_id, '_zebrabyte_hs_billing_interval', max( 1, $billing_interval ) );

        $trial_length = isset( $_POST['_zebrabyte_hs_trial_length'] ) ? absint( wp_unslash( $_POST['_zebrabyte_hs_trial_length'] ) ) : 0;
        update_post_meta( $post_id, '_zebrabyte_hs_trial_length', $trial_length );

        $trial_period = isset( $_POST['_zebrabyte_hs_trial_period'] ) ? sanitize_text_field( wp_unslash( $_POST['_zebrabyte_hs_trial_period'] ) ) : 'day';
        update_post_meta( $post_id, '_zebrabyte_hs_trial_period', $trial_period );
    }

    // -------------------------------------------------------------------------
    // Variation-level billing fields
    // -------------------------------------------------------------------------

    public function add_variation_billing_fields( $loop, $variation_data, $variation ) {
        echo '<div class="zebrabyte-hs-variation-billing-fields">';

        woocommerce_wp_select(array(
            'id'      => "_zebrabyte_hs_billing_period{$loop}",
            'name'    => "_zebrabyte_hs_billing_period[{$loop}]",
            'label'   => __('Billing Period', 'zebrabyte-hosting-suite'),
            'options' => array(
                'day'   => __('Day', 'zebrabyte-hosting-suite'),
                'week'  => __('Week', 'zebrabyte-hosting-suite'),
                'month' => __('Month', 'zebrabyte-hosting-suite'),
                'year'  => __('Year', 'zebrabyte-hosting-suite'),
            ),
            'value'   => get_post_meta($variation->ID, '_zebrabyte_hs_billing_period', true) ?: 'month',
            'desc_tip' => true,
            'description' => __('How often the customer is billed.', 'zebrabyte-hosting-suite'),
        ));

        woocommerce_wp_text_input(array(
            'id'          => "_zebrabyte_hs_billing_interval{$loop}",
            'name'        => "_zebrabyte_hs_billing_interval[{$loop}]",
            'label'       => __('Billing Interval', 'zebrabyte-hosting-suite'),
            'placeholder' => '1',
            'type'        => 'number',
            'custom_attributes' => array('min' => '1', 'step' => '1'),
            'value'       => get_post_meta($variation->ID, '_zebrabyte_hs_billing_interval', true) ?: '1',
            'desc_tip'    => true,
            'description' => __('Every X billing periods.', 'zebrabyte-hosting-suite'),
        ));

        woocommerce_wp_text_input(array(
            'id'          => "_zebrabyte_hs_trial_length{$loop}",
            'name'        => "_zebrabyte_hs_trial_length[{$loop}]",
            'label'       => __('Trial Length', 'zebrabyte-hosting-suite'),
            'placeholder' => '0',
            'type'        => 'number',
            'custom_attributes' => array('min' => '0', 'step' => '1'),
            'value'       => get_post_meta($variation->ID, '_zebrabyte_hs_trial_length', true) ?: '0',
            'desc_tip'    => true,
            'description' => __('Free trial length. 0 = no trial.', 'zebrabyte-hosting-suite'),
        ));

        woocommerce_wp_select(array(
            'id'      => "_zebrabyte_hs_trial_period{$loop}",
            'name'    => "_zebrabyte_hs_trial_period[{$loop}]",
            'label'   => __('Trial Period', 'zebrabyte-hosting-suite'),
            'options' => array(
                'day'   => __('Day(s)', 'zebrabyte-hosting-suite'),
                'week'  => __('Week(s)', 'zebrabyte-hosting-suite'),
                'month' => __('Month(s)', 'zebrabyte-hosting-suite'),
            ),
            'value'   => get_post_meta($variation->ID, '_zebrabyte_hs_trial_period', true) ?: 'day',
        ));

        echo '</div>';
    }

    public function save_variation_billing_fields( $variation_id, $loop ) {
        $nonce_verified = false;
        if ( isset( $_POST['woocommerce_meta_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
            $nonce_verified = true;
        } elseif ( isset( $_POST['security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'save-variations' ) ) {
            $nonce_verified = true;
        }

        if ( ! $nonce_verified ) {
            return;
        }

        $billing_period = isset( $_POST['_zebrabyte_hs_billing_period'][$loop] ) ? sanitize_text_field( wp_unslash( $_POST['_zebrabyte_hs_billing_period'][$loop] ) ) : '';
        update_post_meta( $variation_id, '_zebrabyte_hs_billing_period', $billing_period );

        $billing_interval = isset( $_POST['_zebrabyte_hs_billing_interval'][$loop] ) ? absint( wp_unslash( $_POST['_zebrabyte_hs_billing_interval'][$loop] ) ) : 1;
        update_post_meta( $variation_id, '_zebrabyte_hs_billing_interval', max( 1, $billing_interval ) );

        $trial_length = isset( $_POST['_zebrabyte_hs_trial_length'][$loop] ) ? absint( wp_unslash( $_POST['_zebrabyte_hs_trial_length'][$loop] ) ) : 0;
        update_post_meta( $variation_id, '_zebrabyte_hs_trial_length', $trial_length );

        $trial_period = isset( $_POST['_zebrabyte_hs_trial_period'][$loop] ) ? sanitize_text_field( wp_unslash( $_POST['_zebrabyte_hs_trial_period'][$loop] ) ) : '';
        update_post_meta( $variation_id, '_zebrabyte_hs_trial_period', $trial_period );
    }
}

function ZebraByte_HS_Product_Fields() {
    return ZebraByte_HS_Product_Fields::instance();
}

ZebraByte_HS_Product_Fields();
