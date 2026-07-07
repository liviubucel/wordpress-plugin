<?php
declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

class ZebraByte_HS_Customize {

    private static $menu_option = 'zebrabyte_hs_dashboard_menu_items';

    private static $instance = null;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'wp_ajax_zebrabyte_hs_save_menu_items', array( $this, 'ajax_save_menu_items' ) );
        add_action( 'wp_ajax_zebrabyte_hs_get_default_menu', array( $this, 'ajax_get_default_menu' ) );
    }

    public function enqueue_scripts( $hook ) {
        if ( false === strpos( $hook, 'zebrabyte-hs-customize' ) ) {
            return;
        }

        wp_enqueue_media();

        wp_enqueue_style(
            'hosting-solution-admin-styles',
            ZEBRABYTE_HS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            ZEBRABYTE_HS_VERSION
        );

        wp_enqueue_style(
            'hosting-solution-admin-wizard-styles',
            ZEBRABYTE_HS_PLUGIN_URL . 'assets/css/admin-wizard.css',
            array(),
            ZEBRABYTE_HS_VERSION
        );

        wp_enqueue_style(
            'zebrabyte-hs-menu-builder',
            ZEBRABYTE_HS_PLUGIN_URL . 'assets/css/dashboard-menu-builder.css',
            array(),
            ZEBRABYTE_HS_VERSION
        );

        wp_enqueue_script(
            'zebrabyte-hs-menu-builder',
            ZEBRABYTE_HS_PLUGIN_URL . 'assets/js/dashboard-menu-builder.js',
            array( 'jquery', 'jquery-ui-sortable' ),
            ZEBRABYTE_HS_VERSION,
            true
        );

        wp_localize_script(
            'zebrabyte-hs-menu-builder',
            'zebrabyte_hsMenuBuilder',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'zebrabyte_hs_menu_builder' ),
                'i18n'    => array(
                    'deleteConfirm' => __( 'Delete this menu item?', 'zebrabyte-hosting-suite' ),
                    'saving'        => __( 'Saving...', 'zebrabyte-hosting-suite' ),
                    'saved'         => __( 'Menu saved!', 'zebrabyte-hosting-suite' ),
                    'error'         => __( 'Save failed.', 'zebrabyte-hosting-suite' ),
                ),
            )
        );

        wp_enqueue_script(
            'hosting-solution-admin-script',
            ZEBRABYTE_HS_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            ZEBRABYTE_HS_VERSION,
            true
        );

        wp_localize_script(
            'hosting-solution-admin-script',
            'zebrabyte_hs_admin_l10n',
            array(
                'preview_title' => __( 'Preview', 'zebrabyte-hosting-suite' ),
            )
        );
    }

    public function render_page() {
        $current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
        ?>
        <div class="zebrabyte-hs-wizard-wrap">
            <div class="zebrabyte-hs-wizard-header">
                <h1><?php echo esc_html__( 'Customize', 'zebrabyte-hosting-suite' ); ?></h1>
                <p><?php esc_html_e( 'Customize the client dashboard appearance and navigation menu.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-nav">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=zebrabyte-hs-customize&tab=general' ) ); ?>" class="zebrabyte-hs-wizard-step-link <?php echo $current_tab === 'general' ? 'active' : ''; ?>"><?php esc_html_e( 'General', 'zebrabyte-hosting-suite' ); ?></a>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=zebrabyte-hs-customize&tab=menu' ) ); ?>" class="zebrabyte-hs-wizard-step-link <?php echo $current_tab === 'menu' ? 'active' : ''; ?>"><?php esc_html_e( 'Menu', 'zebrabyte-hosting-suite' ); ?></a>
            </div>

            <div class="zebrabyte-hs-wizard-content">
                <?php if ( $current_tab === 'general' ) : ?>
                    <?php $this->render_general_tab(); ?>
                <?php elseif ( $current_tab === 'menu' ) : ?>
                    <?php $this->render_menu_tab(); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private function render_general_tab() {
        $options              = get_option( 'zebrabyte_hs_settings_group', array() );
        $custom_logo          = isset( $options['custom_logo'] ) ? $options['custom_logo'] : '';
        $custom_sitename      = isset( $options['custom_sitename'] ) ? $options['custom_sitename'] : '';
        $show_only_logo       = isset( $options['show_only_logo'] ) ? (bool) $options['show_only_logo'] : false;
        $guest_welcome_title  = isset( $options['guest_welcome_title'] ) ? $options['guest_welcome_title'] : '';
        $guest_welcome_subtitle = isset( $options['guest_welcome_subtitle'] ) ? $options['guest_welcome_subtitle'] : '';
        $guest_welcome_btn_text = isset( $options['guest_welcome_btn_text'] ) ? $options['guest_welcome_btn_text'] : '';
        $guest_welcome_btn_url  = isset( $options['guest_welcome_btn_url'] ) ? $options['guest_welcome_btn_url'] : '';
        $enable_guest_dashboard = isset( $options['enable_guest_dashboard'] ) ? (bool) $options['enable_guest_dashboard'] : false;
        $back_to_site_url     = isset( $options['back_to_site_url'] ) ? $options['back_to_site_url'] : '';
        $header_menu_id       = isset( $options['header_menu_id'] ) ? $options['header_menu_id'] : '';
        ?>
        <form method="post" action="options.php">
            <?php settings_fields( 'zebrabyte_hs_settings_customize' ); ?>

            <p style="margin:0 0 20px 0;font-size:13px;color:#50575e;">
                <?php esc_html_e( 'Customize the appearance of the client dashboard header, including the logo and site name display.', 'zebrabyte-hosting-suite' ); ?>
            </p>

            <div class="zebrabyte-hs-wizard-form-group">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Custom Logo', 'zebrabyte-hosting-suite' ); ?></label>
                <div style="display:flex; align-items:center; gap:12px; margin-top:8px;">
                    <input type="text" id="zebrabyte-hs-custom-logo-url" name="zebrabyte_hs_settings_group[custom_logo]" value="<?php echo esc_url( $custom_logo ); ?>" placeholder="<?php esc_attr_e( 'https://example.com/logo.png', 'zebrabyte-hosting-suite' ); ?>" style="width:100%; max-width:400px; height:36px;">
                    <button type="button" id="zebrabyte-hs-upload-logo-btn" class="button button-secondary" style="height:36px; padding:0 16px;"><?php esc_html_e( 'Upload Image', 'zebrabyte-hosting-suite' ); ?></button>
                    <button type="button" id="zebrabyte-hs-remove-logo-btn" class="button button-link-delete" style="height:36px; color:#d63638; text-decoration:none;"><?php esc_html_e( 'Remove', 'zebrabyte-hosting-suite' ); ?></button>
                </div>
                <div style="margin-top:12px;">
                    <img id="zebrabyte-hs-logo-preview" src="<?php echo esc_url( $custom_logo ); ?>" style="max-height:80px; width:auto; border:1px solid #dcdcde; border-radius:4px; padding:6px; background:#f6f7f7; display:<?php echo ! empty( $custom_logo ) ? 'block' : 'none'; ?>;" />
                </div>
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'Upload or enter the URL of a custom logo to display on the dashboard top-left header bar.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-form-group" style="margin-top: 20px;">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Custom Site Name', 'zebrabyte-hosting-suite' ); ?></label>
                <input type="text" name="zebrabyte_hs_settings_group[custom_sitename]" value="<?php echo esc_attr( $custom_sitename ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" style="width:100%;max-width:400px;">
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'Optionally override the site name display text next to the logo. Defaults to the WordPress site name.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-form-group" style="margin-top: 20px;">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Return to Site URL', 'zebrabyte-hosting-suite' ); ?></label>
                <input type="text" name="zebrabyte_hs_settings_group[back_to_site_url]" value="<?php echo esc_url( $back_to_site_url ); ?>" placeholder="<?php echo esc_url( home_url( '/' ) ); ?>" style="width:100%;max-width:400px;">
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'The custom URL the user will be sent to when they click the "Return to Site" button. Defaults to the home page URL.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-form-group" style="margin-top: 20px;">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Header Navigation Menu', 'zebrabyte-hosting-suite' ); ?></label>
                <select name="zebrabyte_hs_settings_group[header_menu_id]" style="width:100%;max-width:400px;height:36px;">
                    <option value=""><?php esc_html_e( 'None (Show default "Return to Site" button)', 'zebrabyte-hosting-suite' ); ?></option>
                    <option value="location" <?php selected( $header_menu_id, 'location' ); ?>><?php esc_html_e( 'Use assigned "ZebraByte Cloud Dashboard Header Menu" Location', 'zebrabyte-hosting-suite' ); ?></option>
                    <?php
                    $menus = wp_get_nav_menus();
                    if ( ! empty( $menus ) ) {
                        foreach ( $menus as $menu ) {
                            echo '<option value="' . esc_attr( $menu->term_id ) . '" ' . selected( $header_menu_id, (string) $menu->term_id, false ) . '>' . esc_html( $menu->name ) . '</option>';
                        }
                    }
                    ?>
                </select>
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;">
                    <?php 
                    echo sprintf(
                        /* translators: %s: menus admin url */
                        esc_html__( 'Assign a WordPress navigation menu to display in the client dashboard header. You can also assign it directly to the "ZebraByte Cloud Dashboard Header Menu" location under %s.', 'zebrabyte-hosting-suite' ),
                        '<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" target="_blank">' . esc_html__( 'Appearance > Menus', 'zebrabyte-hosting-suite' ) . '</a>'
                    ); 
                    ?>
                </p>
            </div>

            <div class="zebrabyte-hs-wizard-form-group" style="margin-top: 20px;">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Branding Display Options', 'zebrabyte-hosting-suite' ); ?></label>
                <label style="font-weight:400; display:block; margin-top:8px;">
                    <input type="hidden" name="zebrabyte_hs_settings_group[show_only_logo]" value="0">
                    <input type="checkbox" name="zebrabyte_hs_settings_group[show_only_logo]" value="1" <?php checked( $show_only_logo ); ?>>
                    <?php esc_html_e( 'Show only logo, do not show site name', 'zebrabyte-hosting-suite' ); ?>
                </label>
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'Check this to completely hide the text site name and only show the logo icon or image.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-form-group" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #dcdcde;">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Guest Dashboard Access', 'zebrabyte-hosting-suite' ); ?></label>
                <label style="font-weight:400; display:block; margin-top:8px;">
                    <input type="hidden" name="zebrabyte_hs_settings_group[enable_guest_dashboard]" value="0">
                    <input type="checkbox" name="zebrabyte_hs_settings_group[enable_guest_dashboard]" value="1" <?php checked( $enable_guest_dashboard ); ?>>
                    <?php esc_html_e( 'Allow non-logged-in users to access dashboard (shows welcome page)', 'zebrabyte-hosting-suite' ); ?>
                </label>
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'When unchecked, visitors will be redirected to the login page. When checked, guests can browse hosting plans, register/transfer domains, and see a welcome page.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-form-group" style="margin-top: 20px;">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Guest Welcome Heading', 'zebrabyte-hosting-suite' ); ?></label>
                <input type="text" name="zebrabyte_hs_settings_group[guest_welcome_title]" value="<?php echo esc_attr( $guest_welcome_title ); ?>" placeholder="<?php esc_attr_e( 'Welcome', 'zebrabyte-hosting-suite' ); ?>" style="width:100%;max-width:400px;">
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'The heading shown to non-logged-in visitors on the dashboard. Leave empty for default.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-form-group" style="margin-top: 20px;">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Guest Welcome Subtitle', 'zebrabyte-hosting-suite' ); ?></label>
                <textarea name="zebrabyte_hs_settings_group[guest_welcome_subtitle]" rows="3" style="width:100%;max-width:400px;" placeholder="<?php esc_attr_e( 'Explore our hosting plans and domain services. Sign in to manage your existing services.', 'zebrabyte-hosting-suite' ); ?>"><?php echo esc_textarea( $guest_welcome_subtitle ); ?></textarea>
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'The subtitle shown to non-logged-in visitors on the dashboard. Leave empty for default.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-form-group" style="margin-top: 20px;">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Promotional Button Text', 'zebrabyte-hosting-suite' ); ?></label>
                <input type="text" name="zebrabyte_hs_settings_group[guest_welcome_btn_text]" value="<?php echo esc_attr( $guest_welcome_btn_text ); ?>" placeholder="<?php esc_attr_e( 'e.g. Shop Now', 'zebrabyte-hosting-suite' ); ?>" style="width:100%;max-width:400px;">
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'The label for the promotional button shown to guests. Leave empty to hide the button.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-form-group" style="margin-top: 20px;">
                <label style="font-weight:600; display:block; margin-bottom:8px;"><?php esc_html_e( 'Promotional Button URL', 'zebrabyte-hosting-suite' ); ?></label>
                <input type="text" name="zebrabyte_hs_settings_group[guest_welcome_btn_url]" value="<?php echo esc_url( $guest_welcome_btn_url ); ?>" placeholder="https://example.com/sale" style="width:100%;max-width:400px;">
                <p style="font-size:12px;color:#646970;margin:8px 0 0 0;"><?php esc_html_e( 'The URL the promotional button links to.', 'zebrabyte-hosting-suite' ); ?></p>
            </div>

            <div class="zebrabyte-hs-wizard-actions" style="margin-top: 30px; border-top: 1px solid #dcdcde; padding-top: 20px;">
                <div></div>
                <div>
                    <button type="submit" class="zebrabyte-hs-wizard-btn zebrabyte-hs-wizard-btn-primary"><?php esc_html_e( 'Save Settings', 'zebrabyte-hosting-suite' ); ?></button>
                </div>
            </div>
        </form>
        <?php
    }

    private function render_menu_tab() {
        $menu_items = self::get_menu_items();
        ?>
        <div class="zebrabyte-hs-menu-builder-wrap">
            <p style="margin:0 0 16px 0;font-size:13px;color:#50575e;">
                <?php esc_html_e( 'Drag and drop to reorder the client dashboard navigation menu. Add custom endpoints, edit labels, and control visibility.', 'zebrabyte-hosting-suite' ); ?>
            </p>

            <div class="zebrabyte-hs-menu-builder-toolbar">
                <button type="button" class="button button-primary zebrabyte-hs-add-endpoint-btn">
                    <span class="dashicons dashicons-plus"></span> <?php esc_html_e( 'Add Custom Endpoint', 'zebrabyte-hosting-suite' ); ?>
                </button>
                <button type="button" class="button zebrabyte-hs-reset-menu-btn">
                    <?php esc_html_e( 'Reset to Default', 'zebrabyte-hosting-suite' ); ?>
                </button>
                <span class="zebrabyte-hs-menu-save-status"></span>
            </div>

            <div class="zebrabyte-hs-menu-builder-list" id="zebrabyte-hs-menu-items">
                <?php foreach ( $menu_items as $index => $item ) : ?>
                    <?php $is_builtin = isset( $item['default'] ) && $item['default']; ?>
                    <div class="zebrabyte-hs-menu-item <?php echo $is_builtin ? 'zebrabyte-hs-menu-item-builtin' : 'zebrabyte-hs-menu-item-custom'; ?> <?php echo ! empty( $item['enabled'] ) ? '' : 'zebrabyte-hs-menu-item-disabled'; ?>" data-id="<?php echo esc_attr( $item['id'] ); ?>">
                        <div class="zebrabyte-hs-menu-item-handle">
                            <span class="dashicons dashicons-menu"></span>
                        </div>
                        <div class="zebrabyte-hs-menu-item-icon">
                            <?php if ( ! empty( $item['icon'] ) ) : ?>
                                <span class="dashicons <?php echo esc_attr( $item['icon'] ); ?>"></span>
                            <?php else : ?>
                                <span class="dashicons dashicons-admin-links"></span>
                            <?php endif; ?>
                        </div>
                        <div class="zebrabyte-hs-menu-item-content">
                            <div class="zebrabyte-hs-menu-item-title-row">
                                <span class="zebrabyte-hs-menu-item-title"><?php echo esc_html( $item['title'] ); ?></span>
                                <span class="zebrabyte-hs-menu-item-badge">
                                    <?php echo $is_builtin ? esc_html__( 'Built-in', 'zebrabyte-hosting-suite' ) : esc_html__( 'Custom', 'zebrabyte-hosting-suite' ); ?>
                                </span>
                                <?php if ( ! $is_builtin ) : ?>
                                    <button type="button" class="button button-small zebrabyte-hs-delete-endpoint-btn" data-id="<?php echo esc_attr( $item['id'] ); ?>" title="<?php esc_attr_e( 'Delete', 'zebrabyte-hosting-suite' ); ?>">
                                        <span class="dashicons dashicons-trash"></span>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div class="zebrabyte-hs-menu-item-fields">
                                <input type="hidden" name="menu_items[<?php echo esc_attr( $index ); ?>][id]" value="<?php echo esc_attr( $item['id'] ); ?>">
                                <input type="hidden" name="menu_items[<?php echo esc_attr( $index ); ?>][default]" value="<?php echo $is_builtin ? '1' : '0'; ?>">
                                <input type="hidden" name="menu_items[<?php echo esc_attr( $index ); ?>][type]" value="<?php echo esc_attr( $item['type'] ); ?>">

                                <div class="zebrabyte-hs-menu-item-field">
                                    <label><?php esc_html_e( 'Label', 'zebrabyte-hosting-suite' ); ?></label>
                                    <input type="text" name="menu_items[<?php echo esc_attr( $index ); ?>][title]" value="<?php echo esc_attr( $item['title'] ); ?>" class="zebrabyte-hs-menu-input-title">
                                </div>

                                <?php if ( isset( $item['tab'] ) && $item['type'] === 'builtin' ) : ?>
                                    <div class="zebrabyte-hs-menu-item-field">
                                        <label><?php esc_html_e( 'Tab', 'zebrabyte-hosting-suite' ); ?></label>
                                        <input type="text" value="<?php echo esc_attr( $item['tab'] ); ?>" readonly class="zebrabyte-hs-menu-input-readonly">
                                        <input type="hidden" name="menu_items[<?php echo esc_attr( $index ); ?>][tab]" value="<?php echo esc_attr( $item['tab'] ); ?>">
                                    </div>
                                <?php else : ?>
                                    <div class="zebrabyte-hs-menu-item-field">
                                        <label><?php esc_html_e( 'URL', 'zebrabyte-hosting-suite' ); ?></label>
                                        <input type="text" name="menu_items[<?php echo esc_attr( $index ); ?>][url]" value="<?php echo esc_attr( $item['url'] ?? '' ); ?>" placeholder="https://example.com" class="zebrabyte-hs-menu-input-url">
                                    </div>
                                <?php endif; ?>

                                <div class="zebrabyte-hs-menu-item-field zebrabyte-hs-menu-item-field-inline">
                                    <label>
                                        <input type="checkbox" name="menu_items[<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( ! empty( $item['enabled'] ) ); ?>>
                                        <?php esc_html_e( 'Enabled', 'zebrabyte-hosting-suite' ); ?>
                                    </label>
                                    <label>
                                        <select name="menu_items[<?php echo esc_attr( $index ); ?>][visibility]">
                                            <option value="all" <?php selected( $item['visibility'] ?? 'all', 'all' ); ?>><?php esc_html_e( 'All Users', 'zebrabyte-hosting-suite' ); ?></option>
                                            <option value="logged_in" <?php selected( $item['visibility'] ?? 'all', 'logged_in' ); ?>><?php esc_html_e( 'Logged In Only', 'zebrabyte-hosting-suite' ); ?></option>
                                            <option value="guest" <?php selected( $item['visibility'] ?? 'all', 'guest' ); ?>><?php esc_html_e( 'Guests Only', 'zebrabyte-hosting-suite' ); ?></option>
                                        </select>
                                    </label>
                                    <label class="zebrabyte-hs-menu-item-icon-field">
                                        <span><?php esc_html_e( 'Icon', 'zebrabyte-hosting-suite' ); ?></span>
                                        <input type="text" name="menu_items[<?php echo esc_attr( $index ); ?>][icon]" value="<?php echo esc_attr( $item['icon'] ?? '' ); ?>" placeholder="dashicons-admin-generic" class="zebrabyte-hs-menu-input-icon">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="zebrabyte-hs-menu-actions">
                <button type="button" id="zebrabyte-hs-save-menu-btn" class="zebrabyte-hs-wizard-btn zebrabyte-hs-wizard-btn-primary">
                    <?php esc_html_e( 'Save Menu', 'zebrabyte-hosting-suite' ); ?>
                </button>
                <span class="zebrabyte-hs-menu-save-status-bottom"></span>
            </div>
        </div>

        <script type="text/template" id="zebrabyte-hs-endpoint-template">
            <div class="zebrabyte-hs-menu-item zebrabyte-hs-menu-item-custom" data-id="{id}">
                <div class="zebrabyte-hs-menu-item-handle">
                    <span class="dashicons dashicons-menu"></span>
                </div>
                <div class="zebrabyte-hs-menu-item-icon">
                    <span class="dashicons dashicons-admin-links"></span>
                </div>
                <div class="zebrabyte-hs-menu-item-content">
                    <div class="zebrabyte-hs-menu-item-title-row">
                        <span class="zebrabyte-hs-menu-item-title">{title}</span>
                        <span class="zebrabyte-hs-menu-item-badge"><?php esc_html_e( 'Custom', 'zebrabyte-hosting-suite' ); ?></span>
                        <button type="button" class="button button-small zebrabyte-hs-delete-endpoint-btn" data-id="{id}" title="<?php esc_attr_e( 'Delete', 'zebrabyte-hosting-suite' ); ?>">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </div>
                    <div class="zebrabyte-hs-menu-item-fields">
                        <input type="hidden" name="menu_items[{index}][id]" value="{id}">
                        <input type="hidden" name="menu_items[{index}][default]" value="0">
                        <input type="hidden" name="menu_items[{index}][type]" value="custom">
                        <div class="zebrabyte-hs-menu-item-field">
                            <label><?php esc_html_e( 'Label', 'zebrabyte-hosting-suite' ); ?></label>
                            <input type="text" name="menu_items[{index}][title]" value="{title}" class="zebrabyte-hs-menu-input-title">
                        </div>
                        <div class="zebrabyte-hs-menu-item-field">
                            <label><?php esc_html_e( 'URL', 'zebrabyte-hosting-suite' ); ?></label>
                            <input type="text" name="menu_items[{index}][url]" value="{url}" placeholder="https://example.com" class="zebrabyte-hs-menu-input-url">
                        </div>
                        <div class="zebrabyte-hs-menu-item-field zebrabyte-hs-menu-item-field-inline">
                            <label>
                                <input type="checkbox" name="menu_items[{index}][enabled]" value="1" checked>
                                <?php esc_html_e( 'Enabled', 'zebrabyte-hosting-suite' ); ?>
                            </label>
                            <label>
                                <select name="menu_items[{index}][visibility]">
                                    <option value="all" selected><?php esc_html_e( 'All Users', 'zebrabyte-hosting-suite' ); ?></option>
                                    <option value="logged_in"><?php esc_html_e( 'Logged In Only', 'zebrabyte-hosting-suite' ); ?></option>
                                    <option value="guest"><?php esc_html_e( 'Guests Only', 'zebrabyte-hosting-suite' ); ?></option>
                                </select>
                            </label>
                            <label class="zebrabyte-hs-menu-item-icon-field">
                                <span><?php esc_html_e( 'Icon', 'zebrabyte-hosting-suite' ); ?></span>
                                <input type="text" name="menu_items[{index}][icon]" value="" placeholder="dashicons-admin-generic" class="zebrabyte-hs-menu-input-icon">
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </script>

        <div id="zebrabyte-hs-add-endpoint-modal" class="zebrabyte-hs-modal" style="display:none;">
            <div class="zebrabyte-hs-modal-backdrop"></div>
            <div class="zebrabyte-hs-modal-content">
                <div class="zebrabyte-hs-modal-header">
                    <h3><?php esc_html_e( 'Add Custom Endpoint', 'zebrabyte-hosting-suite' ); ?></h3>
                    <button type="button" class="zebrabyte-hs-modal-close dashicons dashicons-no-alt"></button>
                </div>
                <div class="zebrabyte-hs-modal-body">
                    <div class="zebrabyte-hs-wizard-form-group">
                        <label><?php esc_html_e( 'Menu Label', 'zebrabyte-hosting-suite' ); ?></label>
                        <input type="text" id="zebrabyte-hs-new-endpoint-title" class="zebrabyte-hs-new-endpoint-title" value="" placeholder="<?php esc_attr_e( 'e.g. Support', 'zebrabyte-hosting-suite' ); ?>">
                    </div>
                    <div class="zebrabyte-hs-wizard-form-group">
                        <label><?php esc_html_e( 'URL', 'zebrabyte-hosting-suite' ); ?></label>
                        <input type="text" id="zebrabyte-hs-new-endpoint-url" class="zebrabyte-hs-new-endpoint-url" value="" placeholder="https://example.com/support">
                        <p style="font-size:12px;color:#646970;margin:4px 0 0 0;"><?php esc_html_e( 'Enter a full URL (https://...) or a relative path (/support-page).', 'zebrabyte-hosting-suite' ); ?></p>
                    </div>
                    <div class="zebrabyte-hs-wizard-form-group">
                        <label><?php esc_html_e( 'Visibility', 'zebrabyte-hosting-suite' ); ?></label>
                        <select id="zebrabyte-hs-new-endpoint-visibility">
                            <option value="all"><?php esc_html_e( 'All Users', 'zebrabyte-hosting-suite' ); ?></option>
                            <option value="logged_in"><?php esc_html_e( 'Logged In Only', 'zebrabyte-hosting-suite' ); ?></option>
                            <option value="guest"><?php esc_html_e( 'Guests Only', 'zebrabyte-hosting-suite' ); ?></option>
                        </select>
                    </div>
                    <div class="zebrabyte-hs-wizard-form-group">
                        <label><?php esc_html_e( 'Dashicon', 'zebrabyte-hosting-suite' ); ?></label>
                        <input type="text" id="zebrabyte-hs-new-endpoint-icon" class="zebrabyte-hs-new-endpoint-icon" value="" placeholder="dashicons-admin-generic">
                        <p style="font-size:12px;color:#646970;margin:4px 0 0 0;">
                            <?php esc_html_e( 'Enter a Dashicon class name. See', 'zebrabyte-hosting-suite' ); ?>
                            <a href="https://developer.wordpress.org/resource/dashicons/" target="_blank"><?php esc_html_e( 'Dashicons reference', 'zebrabyte-hosting-suite' ); ?></a>.
                        </p>
                    </div>
                </div>
                <div class="zebrabyte-hs-modal-footer">
                    <button type="button" class="button zebrabyte-hs-modal-close-btn"><?php esc_html_e( 'Cancel', 'zebrabyte-hosting-suite' ); ?></button>
                    <button type="button" class="button button-primary zebrabyte-hs-add-endpoint-confirm"><?php esc_html_e( 'Add Endpoint', 'zebrabyte-hosting-suite' ); ?></button>
                </div>
            </div>
        </div>
        <?php
    }

    public static function get_menu_items() {
        $saved = get_option( self::$menu_option, null );
        if ( is_array( $saved ) && ! empty( $saved ) ) {
            return $saved;
        }
        return self::get_default_menu_items();
    }

    public static function get_default_menu_items() {
        $dashboard_url = ZebraByte_HS_Settings::get_dashboard_url();
        $base_url = $dashboard_url ? $dashboard_url : home_url();

        return array(
            array(
                'id'         => 'dashboard',
                'title'      => __( 'Dashboard', 'zebrabyte-hosting-suite' ),
                'type'       => 'builtin',
                'tab'        => 'dashboard',
                'url'        => add_query_arg( 'tab', 'dashboard', $base_url ),
                'enabled'    => true,
                'visibility' => 'logged_in',
                'icon'       => 'dashicons-dashboard',
                'default'    => true,
            ),
            array(
                'id'         => 'hosting',
                'title'      => __( 'Hosting', 'zebrabyte-hosting-suite' ),
                'type'       => 'builtin',
                'tab'        => 'zebrabyte_hs_hosting',
                'url'        => add_query_arg( 'tab', 'zebrabyte_hs_hosting', $base_url ),
                'enabled'    => true,
                'visibility' => 'logged_in',
                'icon'       => 'dashicons-admin-home',
                'default'    => true,
            ),
            array(
                'id'         => 'domains',
                'title'      => __( 'Domains', 'zebrabyte-hosting-suite' ),
                'type'       => 'builtin',
                'tab'        => 'domains',
                'url'        => add_query_arg( 'tab', 'domains', $base_url ),
                'enabled'    => true,
                'visibility' => 'logged_in',
                'icon'       => 'dashicons-admin-site',
                'default'    => true,
            ),
            array(
                'id'         => 'wp_sites',
                'title'      => __( 'WordPress Sites', 'zebrabyte-hosting-suite' ),
                'type'       => 'builtin',
                'tab'        => 'wp_sites',
                'url'        => add_query_arg( 'tab', 'wp_sites', $base_url ),
                'enabled'    => true,
                'visibility' => 'logged_in',
                'icon'       => 'dashicons-wordpress',
                'default'    => true,
            ),
            array(
                'id'         => 'collaborators',
                'title'      => __( 'Collaborators', 'zebrabyte-hosting-suite' ),
                'type'       => 'builtin',
                'tab'        => 'collaborators',
                'url'        => add_query_arg( 'tab', 'collaborators', $base_url ),
                'enabled'    => true,
                'visibility' => 'logged_in',
                'icon'       => 'dashicons-groups',
                'default'    => true,
            ),
            array(
                'id'         => 'subscriptions',
                'title'      => __( 'Subscriptions', 'zebrabyte-hosting-suite' ),
                'type'       => 'builtin',
                'tab'        => 'subscriptions',
                'url'        => add_query_arg( 'tab', 'subscriptions', $base_url ),
                'enabled'    => true,
                'visibility' => 'logged_in',
                'icon'       => 'dashicons-update',
                'default'    => true,
            ),
            array(
                'id'         => 'account',
                'title'      => __( 'Account', 'zebrabyte-hosting-suite' ),
                'type'       => 'builtin',
                'tab'        => 'account',
                'url'        => wc_get_account_endpoint_url( 'dashboard' ),
                'enabled'    => true,
                'visibility' => 'logged_in',
                'icon'       => 'dashicons-admin-users',
                'default'    => true,
            ),
            array(
                'id'         => 'guest_home',
                'title'      => __( 'Home', 'zebrabyte-hosting-suite' ),
                'type'       => 'custom',
                'url'        => add_query_arg( 'tab', 'dashboard', $base_url ),
                'enabled'    => true,
                'visibility' => 'guest',
                'icon'       => 'dashicons-dashboard',
                'default'    => true,
            ),
            array(
                'id'         => 'guest_hosting',
                'title'      => __( 'Hosting Plans', 'zebrabyte-hosting-suite' ),
                'type'       => 'custom',
                'url'        => add_query_arg( array( 'tab' => 'zebrabyte_hs_hosting', 'new_hosting' => '1' ), $base_url ),
                'enabled'    => true,
                'visibility' => 'guest',
                'icon'       => 'dashicons-admin-home',
                'default'    => true,
            ),
            array(
                'id'         => 'guest_wp_sites',
                'title'      => __( 'Buy WordPress', 'zebrabyte-hosting-suite' ),
                'type'       => 'custom',
                'url'        => add_query_arg( array( 'tab' => 'wp_sites', 'new_wp_site' => '1' ), $base_url ),
                'enabled'    => true,
                'visibility' => 'guest',
                'icon'       => 'dashicons-wordpress',
                'default'    => true,
            ),
            array(
                'id'         => 'guest_register_domain',
                'title'      => __( 'Register Domain', 'zebrabyte-hosting-suite' ),
                'type'       => 'custom',
                'url'        => add_query_arg( array( 'tab' => 'domains', 'new_domain' => '1' ), $base_url ),
                'enabled'    => true,
                'visibility' => 'guest',
                'icon'       => 'dashicons-admin-site',
                'default'    => true,
            ),
            array(
                'id'         => 'guest_transfer_domain',
                'title'      => __( 'Transfer Domain', 'zebrabyte-hosting-suite' ),
                'type'       => 'custom',
                'url'        => add_query_arg( array( 'tab' => 'domains', 'transfer_domain' => '1' ), $base_url ),
                'enabled'    => true,
                'visibility' => 'guest',
                'icon'       => 'dashicons-migrate',
                'default'    => true,
            ),
            array(
                'id'         => 'guest_signin',
                'title'      => __( 'Sign In', 'zebrabyte-hosting-suite' ),
                'type'       => 'custom',
                'url'        => wc_get_page_permalink( 'myaccount' ),
                'enabled'    => true,
                'visibility' => 'guest',
                'icon'       => 'dashicons-lock',
                'default'    => true,
            ),
        );
    }

    public function ajax_save_menu_items() {
        check_ajax_referer( 'zebrabyte_hs_menu_builder', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'zebrabyte-hosting-suite' ) ) );
        }

        $raw = isset( $_POST['menu_items'] ) ? wp_unslash( $_POST['menu_items'] ) : array();

        $sanitized = array();
        foreach ( $raw as $item ) {
            $id = isset( $item['id'] ) ? sanitize_key( $item['id'] ) : 'item_' . uniqid();

            $entry = array(
                'id'         => $id,
                'title'      => isset( $item['title'] ) ? sanitize_text_field( $item['title'] ) : '',
                'type'       => isset( $item['type'] ) && in_array( $item['type'], array( 'builtin', 'custom' ), true ) ? $item['type'] : 'custom',
                'url'        => isset( $item['url'] ) ? esc_url_raw( $item['url'] ) : '',
                'enabled'    => ! empty( $item['enabled'] ),
                'visibility' => isset( $item['visibility'] ) && in_array( $item['visibility'], array( 'all', 'logged_in', 'guest' ), true ) ? $item['visibility'] : 'all',
                'icon'       => isset( $item['icon'] ) ? sanitize_text_field( $item['icon'] ) : '',
                'default'    => ! empty( $item['default'] ),
            );

            if ( $entry['type'] === 'builtin' && isset( $item['tab'] ) ) {
                $entry['tab'] = sanitize_key( $item['tab'] );
            }

            $sanitized[] = $entry;
        }

        update_option( self::$menu_option, $sanitized );

        wp_send_json_success( array(
            'message' => __( 'Menu saved successfully.', 'zebrabyte-hosting-suite' ),
            'items'   => $sanitized,
        ) );
    }

    public function ajax_get_default_menu() {
        check_ajax_referer( 'zebrabyte_hs_menu_builder', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'zebrabyte-hosting-suite' ) ) );
        }

        delete_option( self::$menu_option );

        $defaults = self::get_default_menu_items();

        wp_send_json_success( array(
            'message' => __( 'Menu reset to default.', 'zebrabyte-hosting-suite' ),
            'items'   => $defaults,
        ) );
    }

    public static function get_dashboard_nav_items() {
        $items = self::get_menu_items();
        $is_logged_in = is_user_logged_in();

        $filtered = array();
        foreach ( $items as $item ) {
            if ( empty( $item['enabled'] ) ) {
                continue;
            }

            $vis = isset( $item['visibility'] ) ? $item['visibility'] : 'all';
            if ( $vis === 'logged_in' && ! $is_logged_in ) {
                continue;
            }
            if ( $vis === 'guest' && $is_logged_in ) {
                continue;
            }

            $domain_disabled = ZebraByte_HS_Settings::is_domain_registration_disabled();
            if ( $domain_disabled ) {
                if ( $item['id'] === 'domains' ) {
                    continue;
                }
                if ( isset( $item['id'] ) && strpos( $item['id'], 'guest_' ) === 0 && strpos( $item['id'], 'domain' ) !== false ) {
                    continue;
                }
            }

            $filtered[] = $item;
        }

        return $filtered;
    }
}

ZebraByte_HS_Customize::instance();
