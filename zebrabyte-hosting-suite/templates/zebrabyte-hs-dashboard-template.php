<?php
/**
 * Template Name: ZebraByte Cloud Dashboard Canvas
 * Description: An isolated canvas template for the ZebraByte Cloud Dashboard that prevents theme CSS overrides.
 *
 * @package Hosting_Solution
 */

defined( 'ABSPATH' ) || exit;

// 1. Check guest access setting
$guest_dashboard_enabled = ZebraByte_HS_Settings::is_guest_dashboard_enabled();

// Determine guest-accessible tabs (only when guest dashboard is enabled)
$guest_allowed = false;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'dashboard';

if ( $guest_dashboard_enabled ) {
    if ( 'dashboard' === $active_tab ) {
        $guest_allowed = true;
    } elseif ( 'zebrabyte_hs_hosting' === $active_tab && isset( $_GET['new_hosting'] ) ) {
        $guest_allowed = true;
    } elseif ( 'domains' === $active_tab && ( isset( $_GET['new_domain'] ) || isset( $_GET['transfer_domain'] ) ) ) {
        $guest_allowed = true;
    } elseif ( 'wp_sites' === $active_tab && isset( $_GET['new_wp_site'] ) ) {
        $guest_allowed = true;
    }
}

// If not logged in and not on a guest-allowed page, redirect to login.
if ( ! is_user_logged_in() && ! $guest_allowed ) {
    $current_url = home_url( add_query_arg( array(), $GLOBALS['wp']->request ) );
    $login_url   = add_query_arg( 'redirect', $current_url, wc_get_page_permalink( 'myaccount' ) );
    wp_safe_redirect( $login_url );
    exit;
}

$is_guest     = ! is_user_logged_in();
$current_user = $is_guest ? null : wp_get_current_user();
$display_name = $is_guest ? '' : ( $current_user->display_name ? $current_user->display_name : $current_user->user_login );

// 2. Ensure dashboard styles and scripts are loaded
wp_enqueue_style( 'zebrabyte-hs-dashboard' );
wp_enqueue_script( 'zebrabyte-hs-dashboard' );

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php esc_html_e( 'Client Dashboard', 'zebrabyte-hosting-suite' ); ?></title>
    
    <!-- Modern Typography Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <?php wp_head(); ?>

    <!-- Minimal premium styles for the standalone app frame -->
    <style>
        :root {
            /* Design Tokens (Color & Font Customization System Ready) */
            --zebrabyte-hs-primary: #2563eb;
            --zebrabyte-hs-primary-hover: #1d4ed8;
            --zebrabyte-hs-bg-main: #f8fafc;
            --zebrabyte-hs-font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;

            --app-bg: var(--zebrabyte-hs-bg-main);
            --header-bg: rgba(255, 255, 255, 0.95);
            --header-border: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --primary-color: var(--zebrabyte-hs-primary);
            --primary-hover: var(--zebrabyte-hs-primary-hover);
            --danger-color: #ef4444;
            --radius-md: 8px;
            --radius-lg: 12px;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
        }

        /* Set baseline styles on body to isolate from theme layout */
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            background-color: var(--app-bg) !important;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
            color: var(--text-main) !important;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .zebrabyte-hs-app-container {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Modern Premium Header Bar */
        .zebrabyte-hs-app-header {
            background: var(--header-bg);
            border-bottom: 1px solid var(--header-border);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: var(--shadow-sm);
        }

        .zebrabyte-hs-app-header-content {
            max-width: 1280px;
            margin: 0 auto;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .zebrabyte-hs-app-logo-area {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .zebrabyte-hs-app-logo-icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, var(--primary-color), #3b82f6);
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
        }

        .zebrabyte-hs-app-logo-text {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-main);
            letter-spacing: -0.5px;
        }

        .zebrabyte-hs-app-user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .zebrabyte-hs-app-nav-links {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .zebrabyte-hs-app-nav-btn {
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: var(--radius-md);
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .zebrabyte-hs-app-nav-btn-secondary {
            color: var(--text-muted);
            background: transparent;
        }

        .zebrabyte-hs-app-nav-btn-secondary:hover {
            color: var(--text-main);
            background: rgba(0, 0, 0, 0.03);
        }

        .zebrabyte-hs-app-nav-btn-primary {
            color: white;
            background: var(--primary-color);
            box-shadow: 0 2px 4px rgba(37, 99, 235, 0.1);
        }

        .zebrabyte-hs-app-nav-btn-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
        }

        .zebrabyte-hs-btn-icon-only {
            display: none;
        }

        /* Custom Header Navigation Menu */
        .zebrabyte-hs-header-nav-desktop {
            display: flex;
            align-items: center;
        }

        .zebrabyte-hs-header-menu-list {
            display: flex;
            align-items: center;
            gap: 24px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .zebrabyte-hs-header-menu-list li {
            position: relative;
        }

        .zebrabyte-hs-header-menu-list li a {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-muted);
            text-decoration: none;
            transition: all 0.2s ease;
            padding: 8px 0;
            display: inline-flex;
            align-items: center;
            position: relative;
        }

        .zebrabyte-hs-header-menu-list li a:hover {
            color: var(--primary-color);
        }

        .zebrabyte-hs-header-menu-list li.current-menu-item > a,
        .zebrabyte-hs-header-menu-list li.current-menu-ancestor > a {
            color: var(--primary-color);
        }

        /* Underline animation on hover/active */
        .zebrabyte-hs-header-menu-list li a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: var(--primary-color);
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.2s ease-in-out;
        }

        .zebrabyte-hs-header-menu-list li a:hover::after,
        .zebrabyte-hs-header-menu-list li.current-menu-item > a::after {
            transform: scaleX(1);
            transform-origin: left;
        }

        /* Nested Desktop Dropdowns (depth 2) */
        .zebrabyte-hs-header-menu-list li ul {
            position: absolute;
            top: 100%;
            left: 0;
            background: white;
            border: 1px solid var(--header-border);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-md);
            padding: 8px;
            list-style: none;
            min-width: 180px;
            display: none;
            flex-direction: column;
            gap: 4px;
            z-index: 1010;
            margin-top: 8px;
        }

        .zebrabyte-hs-header-menu-list li:hover > ul {
            display: flex;
        }

        .zebrabyte-hs-header-menu-list li ul li a {
            padding: 8px 12px;
            border-radius: var(--radius-md);
            color: var(--text-main);
            display: block;
            white-space: nowrap;
        }

        .zebrabyte-hs-header-menu-list li ul li a:hover {
            background: var(--zebrabyte-hs-bg-main);
            color: var(--primary-color);
        }

        .zebrabyte-hs-header-menu-list li ul li a::after {
            display: none;
        }

        /* Mobile Menu Toggle Button */
        .zebrabyte-hs-mobile-menu-toggle {
            display: none;
            background: transparent;
            border: 1px solid var(--header-border);
            border-radius: var(--radius-md);
            padding: 8px;
            color: var(--text-muted);
            cursor: pointer;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            outline: none;
        }

        .zebrabyte-hs-mobile-menu-toggle:hover,
        .zebrabyte-hs-mobile-menu-toggle:focus {
            color: var(--text-main);
            border-color: #cbd5e1;
            background: rgba(0, 0, 0, 0.02);
        }

        .zebrabyte-hs-mobile-menu-toggle svg {
            display: block;
        }

        /* Mobile Dropdown container */
        .zebrabyte-hs-mobile-menu-dropdown {
            background: white;
            border-top: 1px solid var(--header-border);
            border-bottom: 1px solid var(--header-border);
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            z-index: 999;
            box-shadow: var(--shadow-md);
            padding: 16px 24px;
            box-sizing: border-box;
            animation: zebrabyte-hs-fade-in 0.15s ease-out;
        }

        .zebrabyte-hs-mobile-menu-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .zebrabyte-hs-mobile-menu-list li {
            position: relative;
        }

        .zebrabyte-hs-mobile-menu-list li a {
            display: block;
            font-size: 15px;
            font-weight: 600;
            color: var(--text-main);
            text-decoration: none;
            padding: 8px 12px;
            border-radius: var(--radius-md);
            transition: all 0.15s ease;
        }

        .zebrabyte-hs-mobile-menu-list li a:hover,
        .zebrabyte-hs-mobile-menu-list li.current-menu-item > a {
            background: var(--zebrabyte-hs-bg-main);
            color: var(--primary-color);
        }

        /* Mobile submenus */
        .zebrabyte-hs-mobile-menu-list li ul {
            list-style: none;
            margin: 8px 0 0 16px;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 6px;
            border-left: 2px solid var(--header-border);
            padding-left: 12px;
        }

        .zebrabyte-hs-mobile-menu-list li ul li a {
            font-size: 14px;
            font-weight: 500;
            padding: 6px 10px;
        }

        /* Profile Dropdown Styling */
        .zebrabyte-hs-app-profile-container {
            position: relative;
            display: inline-block;
        }

        .zebrabyte-hs-app-profile-trigger {
            display: flex;
            align-items: center;
            gap: 8px;
            background: transparent;
            border: 1px solid var(--header-border);
            padding: 6px 14px;
            border-radius: 9999px;
            cursor: pointer;
            transition: all 0.2s ease;
            outline: none;
        }

        .zebrabyte-hs-app-profile-trigger:hover,
        .zebrabyte-hs-app-profile-trigger:focus {
            background: rgba(0, 0, 0, 0.02);
            border-color: #cbd5e1;
        }

        .zebrabyte-hs-app-user-icon {
            width: 20px;
            height: 20px;
            color: var(--text-muted);
            display: block;
            transition: color 0.2s ease;
        }

        .zebrabyte-hs-app-profile-trigger:hover .zebrabyte-hs-app-user-icon,
        .zebrabyte-hs-app-profile-trigger:focus .zebrabyte-hs-app-user-icon {
            color: var(--primary-color);
        }

        .zebrabyte-hs-app-profile-name {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-main);
        }

        .zebrabyte-hs-app-chevron {
            color: var(--text-muted);
            transition: transform 0.2s ease;
        }

        .zebrabyte-hs-app-profile-container.active .zebrabyte-hs-app-chevron {
            transform: rotate(180deg);
        }

        .zebrabyte-hs-app-profile-dropdown {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 200px;
            background: white;
            border: 1px solid var(--header-border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            padding: 8px;
            display: none;
            flex-direction: column;
            gap: 4px;
            z-index: 1001;
            transform-origin: top right;
            animation: zebrabyte-hs-fade-in 0.15s ease-out;
        }

        .zebrabyte-hs-app-profile-container.active .zebrabyte-hs-app-profile-dropdown {
            display: flex;
        }

        @keyframes zebrabyte-hs-fade-in {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .zebrabyte-hs-dropdown-header {
            padding: 8px 12px;
            display: flex;
            flex-direction: column;
            text-align: left;
        }

        .zebrabyte-hs-dropdown-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            font-weight: 500;
        }

        .zebrabyte-hs-dropdown-username {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-main);
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .zebrabyte-hs-dropdown-divider {
            height: 1px;
            background: var(--header-border);
            margin: 4px 0;
        }

        .zebrabyte-hs-dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-main);
            text-decoration: none;
            border-radius: var(--radius-md);
            transition: all 0.15s ease;
            text-align: left;
        }

        .zebrabyte-hs-dropdown-item:hover {
            background: var(--zebrabyte-hs-bg-main);
            color: var(--primary-color);
        }

        .zebrabyte-hs-dropdown-item svg {
            color: var(--text-muted);
            transition: color 0.15s ease;
            flex-shrink: 0;
        }

        .zebrabyte-hs-dropdown-item:hover svg {
            color: var(--primary-color);
        }

        .zebrabyte-hs-dropdown-item-danger {
            color: var(--danger-color);
        }

        .zebrabyte-hs-dropdown-item-danger:hover {
            background: #fef2f2;
            color: var(--danger-color);
        }

        .zebrabyte-hs-dropdown-item-danger svg {
            color: #fca5a5;
        }

        .zebrabyte-hs-dropdown-item-danger:hover svg {
            color: var(--danger-color);
        }

        /* Layout Body */
        .zebrabyte-hs-app-body {
            flex: 1;
            max-width: 1280px;
            width: 100%;
            margin: 0 auto;
            padding: 32px 24px;
            box-sizing: border-box;
        }

        /* Adjust dashboard margin settings to occupy page cleanly */
        .zebrabyte-hs-app-body .zebrabyte-hs-dashboard-container {
            margin-top: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            background: transparent !important;
        }

        /* Minimal clean footer */
        .zebrabyte-hs-app-footer {
            text-align: center;
            padding: 24px;
            font-size: 13px;
            color: var(--text-muted);
            border-top: 1px solid var(--header-border);
            background: white;
            margin-top: auto;
        }

        /* Responsive changes */
        @media (max-width: 768px) {
            .zebrabyte-hs-app-header-content {
                padding: 12px 16px;
            }
            .zebrabyte-hs-app-profile-name {
                display: none;
            }
            .zebrabyte-hs-app-profile-trigger {
                padding: 6px;
            }
            .zebrabyte-hs-app-body {
                padding: 16px;
            }
            .zebrabyte-hs-btn-text {
                display: none;
            }
            .zebrabyte-hs-btn-icon-only {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .zebrabyte-hs-app-nav-btn {
                padding: 8px;
                border-radius: 50%;
                width: 36px;
                height: 36px;
            }
            .zebrabyte-hs-header-nav-desktop {
                display: none;
            }
            .zebrabyte-hs-mobile-menu-toggle {
                display: inline-flex;
            }
        }
    </style>
</head>
<body <?php body_class( 'zebrabyte-hs-standalone-canvas' ); ?>>

<div class="zebrabyte-hs-app-container">

    <?php
    $options         = get_option( 'zebrabyte_hs_settings_group', array() );
    $custom_logo     = isset( $options['custom_logo'] ) ? $options['custom_logo'] : '';
    $custom_sitename = isset( $options['custom_sitename'] ) && '' !== $options['custom_sitename'] ? $options['custom_sitename'] : get_bloginfo( 'name' );
    $show_only_logo  = isset( $options['show_only_logo'] ) ? (bool) $options['show_only_logo'] : false;

    // Custom Header Navigation Menu Logic
    $header_menu_id  = isset( $options['header_menu_id'] ) ? $options['header_menu_id'] : '';
    $use_custom_menu = false;
    $menu_args       = false;

    if ( 'location' === $header_menu_id || ( empty( $header_menu_id ) && has_nav_menu( 'zebrabyte_hs_dashboard_header' ) ) ) {
        $use_custom_menu = true;
        $menu_args = array(
            'theme_location' => 'zebrabyte_hs_dashboard_header',
            'fallback_cb'    => false,
            'container'      => false,
            'menu_class'     => 'zebrabyte-hs-header-menu-list',
            'depth'          => 2,
        );
    } elseif ( ! empty( $header_menu_id ) && is_numeric( $header_menu_id ) ) {
        $use_custom_menu = true;
        $menu_args = array(
            'menu'        => (int) $header_menu_id,
            'fallback_cb' => false,
            'container'   => false,
            'menu_class'  => 'zebrabyte-hs-header-menu-list',
            'depth'          => 2,
        );
    }

    // Grab first letter of sitename for fallback logo icon
    $logo_fallback_letter = mb_strtoupper( mb_substr( $custom_sitename, 0, 1 ) );
    ?>

    <!-- Premium Header -->
    <header class="zebrabyte-hs-app-header">
        <div class="zebrabyte-hs-app-header-content">
            <!-- Logo Section -->
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="zebrabyte-hs-app-logo-area">
                <?php if ( ! empty( $custom_logo ) ) : ?>
                    <img class="zebrabyte-hs-app-logo-image" src="<?php echo esc_url( $custom_logo ); ?>" alt="<?php echo esc_attr( $custom_sitename ); ?>" style="max-height: 36px; width: auto; object-fit: contain; border-radius: var(--radius-md);" />
                <?php else : ?>
                    <div class="zebrabyte-hs-app-logo-icon"><?php echo esc_html( $logo_fallback_letter ); ?></div>
                <?php endif; ?>

                <?php if ( ! $show_only_logo ) : ?>
                    <span class="zebrabyte-hs-app-logo-text"><?php echo esc_html( $custom_sitename ); ?></span>
                <?php endif; ?>
            </a>

            <!-- Navigation Menu Section (Desktop) -->
            <?php if ( $use_custom_menu ) : ?>
                <nav class="zebrabyte-hs-header-nav-desktop" aria-label="<?php esc_attr_e( 'Header Navigation', 'zebrabyte-hosting-suite' ); ?>">
                    <?php wp_nav_menu( $menu_args ); ?>
                </nav>
            <?php endif; ?>

            <!-- User Menu Section -->
            <div class="zebrabyte-hs-app-user-menu">
                <?php if ( $is_guest ) : ?>
                    <div class="zebrabyte-hs-app-nav-links">
                        <?php if ( ! $use_custom_menu ) : ?>
                            <a href="<?php echo esc_url( ZebraByte_HS_Settings::get_back_to_site_url() ); ?>" class="zebrabyte-hs-app-nav-btn zebrabyte-hs-app-nav-btn-secondary" title="<?php esc_attr_e( 'Return to Site', 'zebrabyte-hosting-suite' ); ?>">
                                <span class="zebrabyte-hs-btn-icon-only">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                </span>
                                <span class="zebrabyte-hs-btn-text"><?php esc_html_e( 'Return to Site', 'zebrabyte-hosting-suite' ); ?></span>
                            </a>
                        <?php endif; ?>
                        <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="zebrabyte-hs-app-nav-btn zebrabyte-hs-app-nav-btn-primary" title="<?php esc_attr_e( 'Sign In', 'zebrabyte-hosting-suite' ); ?>">
                            <span class="zebrabyte-hs-btn-icon-only">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                            </span>
                            <span class="zebrabyte-hs-btn-text"><?php esc_html_e( 'Sign In', 'zebrabyte-hosting-suite' ); ?></span>
                        </a>
                    </div>
                <?php else : ?>
                    <div class="zebrabyte-hs-app-profile-container">
                        <button class="zebrabyte-hs-app-profile-trigger" aria-haspopup="true" aria-expanded="false">
                            <svg class="zebrabyte-hs-app-user-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span class="zebrabyte-hs-app-profile-name"><?php echo esc_html( $display_name ); ?></span>
                            <svg class="zebrabyte-hs-app-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="zebrabyte-hs-app-profile-dropdown">
                            <div class="zebrabyte-hs-dropdown-header">
                                <span class="zebrabyte-hs-dropdown-label"><?php esc_html_e( 'Logged in as', 'zebrabyte-hosting-suite' ); ?></span>
                                <span class="zebrabyte-hs-dropdown-username" title="<?php echo esc_attr( $display_name ); ?>"><?php echo esc_html( $display_name ); ?></span>
                            </div>
                            <div class="zebrabyte-hs-dropdown-divider"></div>
                            <a href="<?php echo esc_url( ZebraByte_HS_Settings::get_back_to_site_url() ); ?>" class="zebrabyte-hs-dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                <?php esc_html_e( 'Return to Site', 'zebrabyte-hosting-suite' ); ?>
                            </a>
                            <a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>" class="zebrabyte-hs-dropdown-item zebrabyte-hs-dropdown-item-danger">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1-2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                <?php esc_html_e( 'Log Out', 'zebrabyte-hosting-suite' ); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ( $use_custom_menu ) : ?>
                    <button class="zebrabyte-hs-mobile-menu-toggle" aria-label="<?php esc_attr_e( 'Toggle navigation menu', 'zebrabyte-hosting-suite' ); ?>" aria-expanded="false">
                        <svg class="zebrabyte-hs-menu-icon-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                        <svg class="zebrabyte-hs-menu-icon-close" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mobile Menu Section -->
        <?php if ( $use_custom_menu ) : ?>
            <div class="zebrabyte-hs-mobile-menu-dropdown" style="display: none;">
                <nav class="zebrabyte-hs-header-nav-mobile" aria-label="<?php esc_attr_e( 'Mobile Header Navigation', 'zebrabyte-hosting-suite' ); ?>">
                    <?php
                    wp_nav_menu( array_merge( $menu_args, array( 'menu_class' => 'zebrabyte-hs-mobile-menu-list' ) ) );
                    ?>
                </nav>
            </div>
        <?php endif; ?>
    </header>

    <!-- Main Content Canvas -->
    <main class="zebrabyte-hs-app-body">
        <?php
        // Loop posts to print the shortcode content of the dashboard page
        while ( have_posts() ) :
            the_post();
            the_content();
        endwhile;
        ?>
    </main>

    <!-- Footer Section -->
    <footer class="zebrabyte-hs-app-footer">
        <p>&copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php echo esc_html( $custom_sitename ); ?>. <?php esc_html_e( 'All rights reserved.', 'zebrabyte-hosting-suite' ); ?></p>
    </footer>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var trigger = document.querySelector('.zebrabyte-hs-app-profile-trigger');
    var container = document.querySelector('.zebrabyte-hs-app-profile-container');
    
    if (trigger && container) {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            var isActive = container.classList.contains('active');
            if (isActive) {
                container.classList.remove('active');
                trigger.setAttribute('aria-expanded', 'false');
            } else {
                container.classList.add('active');
                trigger.setAttribute('aria-expanded', 'true');
                
                // Close mobile navigation menu if open
                if (mobileToggle && mobileToggle.getAttribute('aria-expanded') === 'true') {
                    mobileToggle.setAttribute('aria-expanded', 'false');
                    mobileDropdown.style.display = 'none';
                    if (openIcon) openIcon.style.display = 'block';
                    if (closeIcon) closeIcon.style.display = 'none';
                }
            }
        });
        
        document.addEventListener('click', function(e) {
            if (!container.contains(e.target)) {
                container.classList.remove('active');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    var mobileToggle = document.querySelector('.zebrabyte-hs-mobile-menu-toggle');
    var mobileDropdown = document.querySelector('.zebrabyte-hs-mobile-menu-dropdown');
    var openIcon = document.querySelector('.zebrabyte-hs-menu-icon-open');
    var closeIcon = document.querySelector('.zebrabyte-hs-menu-icon-close');
    
    if (mobileToggle && mobileDropdown) {
        mobileToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            var isExpanded = mobileToggle.getAttribute('aria-expanded') === 'true';
            if (isExpanded) {
                mobileToggle.setAttribute('aria-expanded', 'false');
                mobileDropdown.style.display = 'none';
                if (openIcon) openIcon.style.display = 'block';
                if (closeIcon) closeIcon.style.display = 'none';
            } else {
                mobileToggle.setAttribute('aria-expanded', 'true');
                mobileDropdown.style.display = 'block';
                if (openIcon) openIcon.style.display = 'none';
                if (closeIcon) closeIcon.style.display = 'block';
                
                // Close user profile dropdown if open
                if (container && container.classList.contains('active')) {
                    container.classList.remove('active');
                    if (trigger) trigger.setAttribute('aria-expanded', 'false');
                }
            }
        });
        
        document.addEventListener('click', function(e) {
            if (!mobileDropdown.contains(e.target) && !mobileToggle.contains(e.target)) {
                mobileToggle.setAttribute('aria-expanded', 'false');
                mobileDropdown.style.display = 'none';
                if (openIcon) openIcon.style.display = 'block';
                if (closeIcon) closeIcon.style.display = 'none';
            }
        });
    }
});
</script>

<?php wp_footer(); ?>
</body>
</html>
