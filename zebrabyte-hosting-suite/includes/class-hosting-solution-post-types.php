<?php
/**
 * Custom Post Types for Hosting Solution
 *
 * @package Hosting_Solution
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ZebraByte_HS_Post_Types
 */
class ZebraByte_HS_Post_Types {

    /**
     * Init hooks.
     */
    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_post_types' ), 5 );
    }

    /**
     * Register custom post types.
     */
    public static function register_post_types() {
        if ( ! is_blog_installed() ) {
            return;
        }

        self::register_hosting_post_type();
        self::register_server_post_type();
        self::register_domain_post_type();
        self::register_wp_site_post_type();
    }


    /**
     * Register hosting post type.
     */
    private static function register_hosting_post_type() {
        register_post_type( 'zebrabyte_hs_hosting',
            array(
                'labels'              => array(
                    'name'               => __( 'Hostings', 'zebrabyte-hosting-suite' ),
                    'singular_name'      => __( 'Hosting', 'zebrabyte-hosting-suite' ),
                ),
                'public'              => false,
                'show_ui'             => false,
                'show_in_menu'        => false,
                'show_in_rest'        => false,
                'query_var'           => false,
                'rewrite'             => false,
                'capability_type'     => 'post',
                'hierarchical'        => false,
                'supports'            => array( 'title' ),
            )
        );
    }

    /**
     * Register server post type.
     */
    private static function register_server_post_type() {
        register_post_type( 'zebrabyte_hs_server',
            array(
                'labels'              => array(
                    'name'               => __( 'Servers', 'zebrabyte-hosting-suite' ),
                    'singular_name'      => __( 'Server', 'zebrabyte-hosting-suite' ),
                ),
                'public'              => false,
                'show_ui'             => false,
                'show_in_menu'        => false,
                'show_in_rest'        => false,
                'query_var'           => false,
                'rewrite'             => false,
                'capability_type'     => 'post',
                'hierarchical'        => false,
                'supports'            => array( 'title' ),
            )
        );
    }

    /**
     * Register domain post type.
     */
private static function register_domain_post_type() {
        register_post_type( 'zebrabyte_hs_domain',
            array(
                'labels'              => array(
                    'name'               => __( 'Domains', 'zebrabyte-hosting-suite' ),
                    'singular_name'      => __( 'Domain', 'zebrabyte-hosting-suite' ),
                    'add_new'            => __( 'Add New', 'zebrabyte-hosting-suite' ),
                    'add_new_item'       => __( 'Add New Domain', 'zebrabyte-hosting-suite' ),
                    'edit_item'          => __( 'Edit Domain', 'zebrabyte-hosting-suite' ),
                    'new_item'           => __( 'New Domain', 'zebrabyte-hosting-suite' ),
                    'view_item'          => __( 'View Domain', 'zebrabyte-hosting-suite' ),
                    'search_items'       => __( 'Search Domains', 'zebrabyte-hosting-suite' ),
                    'not_found'          => __( 'No domains found', 'zebrabyte-hosting-suite' ),
                    'not_found_in_trash' => __( 'No domains found in trash', 'zebrabyte-hosting-suite' ),
                ),
                'public'              => false,
                'show_ui'             => false,
                'show_in_menu'        => false,
                'show_in_rest'        => false,
                'query_var'           => false,
                'rewrite'             => false,
                'capability_type'     => 'post',
                'hierarchical'        => false,
                'menu_position'       => null,
                'supports'            => array( 'title' ),
            )
        );
    }

    /**
     * Register WordPress site post type.
     */
    private static function register_wp_site_post_type() {
        register_post_type( 'zebrabyte_hs_wp_site',
            array(
                'labels'              => array(
                    'name'               => __( 'WP Sites', 'zebrabyte-hosting-suite' ),
                    'singular_name'      => __( 'WP Site', 'zebrabyte-hosting-suite' ),
                ),
                'public'              => false,
                'show_ui'             => false,
                'show_in_menu'        => false,
                'show_in_rest'        => false,
                'query_var'           => false,
                'rewrite'             => false,
                'capability_type'     => 'post',
                'hierarchical'        => false,
                'supports'            => array( 'title' ),
            )
        );
    }

}
