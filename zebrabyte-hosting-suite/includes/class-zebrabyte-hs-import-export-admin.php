<?php
/**
 * ZebraByte Cloud Import/Export Admin Page
 *
 * Renders admin UI for exporting and importing ZebraByte Cloud entity data.
 * Uses onboarding wizard CSS classes for consistent look.
 *
 * @package Hosting_Solution
 */

defined( 'ABSPATH' ) || exit;

class ZebraByte_HS_Import_Export_Admin {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_post_zebrabyte_hs_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_zebrabyte_hs_import', array( $this, 'handle_import' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
	}

	/**
	 * Enqueue wizard CSS for consistent styling with onboarding page.
	 *
	 * @param string $hook
	 */
	public function enqueue_styles( $hook ) {
		if ( false === strpos( $hook, 'zebrabyte-hs-import-export' )
			&& false === strpos( $hook, 'zebrabyte-hs-settings' )
			&& false === strpos( $hook, 'zebrabyte-hs-enom-settings' )
		) {
			return;
		}
		wp_enqueue_style(
			'zebrabyte-hs-wizard-css',
			ZEBRABYTE_HS_PLUGIN_URL . 'assets/css/admin-wizard.css',
			array(),
			ZEBRABYTE_HS_VERSION
		);
	}

	public function render_page() {
		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'export'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="zebrabyte-hs-wizard-wrap">
			<div class="zebrabyte-hs-wizard-header">
				<h1><?php esc_html_e( 'Import / Export', 'zebrabyte-hosting-suite' ); ?></h1>
				<p><?php esc_html_e( 'Transfer your ZebraByte Cloud data between sites using stable UUID-based JSON files.', 'zebrabyte-hosting-suite' ); ?></p>
			</div>

			<div class="zebrabyte-hs-wizard-nav">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=zebrabyte-hs-import-export&tab=export' ) ); ?>" class="zebrabyte-hs-wizard-step-link <?php echo 'export' === $current_tab ? 'active' : ''; ?>" style="text-decoration:none;"><?php esc_html_e( 'Export', 'zebrabyte-hosting-suite' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=zebrabyte-hs-import-export&tab=import' ) ); ?>" class="zebrabyte-hs-wizard-step-link <?php echo 'import' === $current_tab ? 'active' : ''; ?>" style="text-decoration:none;"><?php esc_html_e( 'Import', 'zebrabyte-hosting-suite' ); ?></a>
			</div>

			<div class="zebrabyte-hs-wizard-content">
				<?php
				if ( 'import' === $current_tab ) {
					$this->render_import_tab();
				} else {
					$this->render_export_tab();
				}
				?>
			</div>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Export Tab
	// -------------------------------------------------------------------------

	private function render_export_tab() {
		?>
		<div class="zebrabyte-hs-wizard-step active">
			<h2><?php esc_html_e( 'Export Data', 'zebrabyte-hosting-suite' ); ?></h2>
			<p><?php esc_html_e( 'Export all ZebraByte Cloud data as JSON. All internal IDs are replaced with UUIDs so the file can be imported into another site without conflicts.', 'zebrabyte-hosting-suite' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'zebrabyte_hs_export', 'zebrabyte_hs_export_nonce' ); ?>
				<input type="hidden" name="action" value="zebrabyte_hs_export">

				<div class="zebrabyte-hs-wizard-form-group">
					<label><?php esc_html_e( 'Entity Types to Export', 'zebrabyte-hosting-suite' ); ?></label>
					<label style="font-weight:400;margin:5px 0;"><input type="checkbox" name="export_types[]" value="users" checked> <?php esc_html_e( 'Users (shop customers / account holders)', 'zebrabyte-hosting-suite' ); ?></label><br>
					<label style="font-weight:400;margin:5px 0;"><input type="checkbox" name="export_types[]" value="servers" checked> <?php esc_html_e( 'Servers', 'zebrabyte-hosting-suite' ); ?></label><br>
					<label style="font-weight:400;margin:5px 0;"><input type="checkbox" name="export_types[]" value="products" checked> <?php esc_html_e( 'Products (Hosting / Domain)', 'zebrabyte-hosting-suite' ); ?></label><br>
					<label style="font-weight:400;margin:5px 0;"><input type="checkbox" name="export_types[]" value="orders" checked> <?php esc_html_e( 'Orders (subscription-related)', 'zebrabyte-hosting-suite' ); ?></label><br>
					<label style="font-weight:400;margin:5px 0;"><input type="checkbox" name="export_types[]" value="subscriptions" checked> <?php esc_html_e( 'Subscriptions', 'zebrabyte-hosting-suite' ); ?></label><br>
					<label style="font-weight:400;margin:5px 0;"><input type="checkbox" name="export_types[]" value="hosting" checked> <?php esc_html_e( 'Hosting Accounts', 'zebrabyte-hosting-suite' ); ?></label><br>
					<label style="font-weight:400;margin:5px 0;"><input type="checkbox" name="export_types[]" value="domains" checked> <?php esc_html_e( 'Domains', 'zebrabyte-hosting-suite' ); ?></label><br>
					<label style="font-weight:400;margin:5px 0;"><input type="checkbox" name="export_types[]" value="wp_sites" checked> <?php esc_html_e( 'WordPress Sites', 'zebrabyte-hosting-suite' ); ?></label><br>
					<label style="font-weight:400;margin:5px 0;"><input type="checkbox" name="export_types[]" value="settings" checked> <?php esc_html_e( 'Plugin Settings & Credentials (General, eNom, Customize)', 'zebrabyte-hosting-suite' ); ?></label>
				</div>


				<div class="zebrabyte-hs-wizard-actions">
					<div></div>
					<div>
						<button type="submit" class="zebrabyte-hs-wizard-btn zebrabyte-hs-wizard-btn-primary"><?php esc_html_e( 'Generate Export', 'zebrabyte-hosting-suite' ); ?></button>
					</div>
				</div>
			</form>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Import Tab
	// -------------------------------------------------------------------------

	private function render_import_tab() {
		$import_results = get_transient( 'zebrabyte_hs_import_results' );
		delete_transient( 'zebrabyte_hs_import_results' );
		?>
		<div class="zebrabyte-hs-wizard-step active">
			<h2><?php esc_html_e( 'Import Data', 'zebrabyte-hosting-suite' ); ?></h2>
			<p><?php esc_html_e( 'Upload a previously exported JSON file. Records matching existing UUIDs are skipped. Import order: Users → Servers → Products → Orders → Subscriptions → Hosting → Domains.', 'zebrabyte-hosting-suite' ); ?></p>

			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'zebrabyte_hs_import', 'zebrabyte_hs_import_nonce' ); ?>
				<input type="hidden" name="action" value="zebrabyte_hs_import">
				<input type="hidden" name="MAX_FILE_SIZE" value="104857600">

				<div class="zebrabyte-hs-wizard-form-group">
					<label><?php esc_html_e( 'Select JSON File', 'zebrabyte-hosting-suite' ); ?></label>
					<input type="file" name="import_file" accept=".json" required style="padding:8px 0;">
				</div>

				<div class="zebrabyte-hs-wizard-actions">
					<div></div>
					<div>
						<button type="submit" class="zebrabyte-hs-wizard-btn zebrabyte-hs-wizard-btn-primary"><?php esc_html_e( 'Upload and Import', 'zebrabyte-hosting-suite' ); ?></button>
					</div>
				</div>
			</form>

			<?php
			if ( $import_results && is_array( $import_results ) ) {
				$this->render_import_results( $import_results );
			}
			?>
		</div>
		<?php
	}

	private function render_import_results( $results ) {
		if ( isset( $results['error'] ) ) {
			echo '<div class="zebrabyte-hs-wizard-notice error" style="display:block;">' . esc_html( $results['error'] ) . '</div>';
			return;
		}

		$totals = array( 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => 0 );
		$labels = array(
			'users'         => __( 'Users', 'zebrabyte-hosting-suite' ),
			'servers'       => __( 'Servers', 'zebrabyte-hosting-suite' ),
			'products'      => __( 'Products', 'zebrabyte-hosting-suite' ),
			'orders'        => __( 'Orders', 'zebrabyte-hosting-suite' ),
			'subscriptions' => __( 'Subscriptions', 'zebrabyte-hosting-suite' ),
			'hosting'       => __( 'Hosting', 'zebrabyte-hosting-suite' ),
			'domains'       => __( 'Domains', 'zebrabyte-hosting-suite' ),
			'wp_sites'      => __( 'WordPress Sites', 'zebrabyte-hosting-suite' ),
			'settings'      => __( 'Plugin Settings', 'zebrabyte-hosting-suite' ),
		);

		$has_errors = false;
		?>
		<div style="margin-top:30px;padding-top:20px;border-top:1px solid #dcdcde;">
			<h3><?php esc_html_e( 'Import Results', 'zebrabyte-hosting-suite' ); ?></h3>
			<table class="widefat striped" style="max-width:700px;">
				<thead><tr><th><?php esc_html_e( 'Entity', 'zebrabyte-hosting-suite' ); ?></th><th><?php esc_html_e( 'Created', 'zebrabyte-hosting-suite' ); ?></th><th><?php esc_html_e( 'Updated', 'zebrabyte-hosting-suite' ); ?></th><th><?php esc_html_e( 'Skipped', 'zebrabyte-hosting-suite' ); ?></th><th><?php esc_html_e( 'Errors', 'zebrabyte-hosting-suite' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $labels as $key => $label ) : ?>
					<?php
					$r = isset( $results[ $key ] ) ? $results[ $key ] : array( 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => array() );
					$totals['created'] += $r['created'];
					$totals['updated'] += $r['updated'];
					$totals['skipped'] += $r['skipped'];
					$ec = count( $r['errors'] );
					$totals['errors'] += $ec;
					if ( $ec > 0 ) $has_errors = true;
					?>
					<tr><td><?php echo esc_html( $label ); ?></td><td><?php echo intval( $r['created'] ); ?></td><td><?php echo intval( $r['updated'] ); ?></td><td><?php echo intval( $r['skipped'] ); ?></td><td><?php echo intval( $ec ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot><tr><th><?php esc_html_e( 'Total', 'zebrabyte-hosting-suite' ); ?></th><th><?php echo intval( $totals['created'] ); ?></th><th><?php echo intval( $totals['updated'] ); ?></th><th><?php echo intval( $totals['skipped'] ); ?></th><th><?php echo intval( $totals['errors'] ); ?></th></tr></tfoot>
			</table>

			<?php if ( $has_errors ) : ?>
				<h4><?php esc_html_e( 'Error Details', 'zebrabyte-hosting-suite' ); ?></h4>
				<ul style="max-height:300px;overflow-y:auto;background:#fcf0f1;border:1px solid #d63638;border-radius:4px;padding:10px 20px;">
				<?php foreach ( $labels as $key => $label ) : ?>
					<?php foreach ( ( $results[ $key ]['errors'] ?? array() ) as $err ) : ?>
						<li style="color:#d63638;">[<?php echo esc_html( $label ); ?>] <?php echo esc_html( $err ); ?></li>
					<?php endforeach; ?>
				<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Action Handlers
	// -------------------------------------------------------------------------

	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'zebrabyte-hosting-suite' ) );
		}
		check_admin_referer( 'zebrabyte_hs_export', 'zebrabyte_hs_export_nonce' );

		try {
			// Auto-backfill any records missing UUIDs before export.
			ZebraByte_HS_UUID::backfill_batch( 500 );

			$types  = isset( $_POST['export_types'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['export_types'] ) ) : array();
			$export = ZebraByte_HS_Export::export_all( $types );


			$export = ZebraByte_HS_Export::replace_ids_with_uuids( $export );
			$json   = ZebraByte_HS_Export::generate_json( $export );
			ZebraByte_HS_Export::download_file( $json );

		} catch ( Throwable $e ) {
			set_transient( 'zebrabyte_hs_import_results', array( 'error' => 'Export failed: ' . $e->getMessage() ), 60 );
			wp_safe_redirect( admin_url( 'admin.php?page=zebrabyte-hs-import-export&tab=export' ) );
			exit;
		}
	}

	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'zebrabyte-hosting-suite' ) );
		}
		check_admin_referer( 'zebrabyte_hs_import', 'zebrabyte_hs_import_nonce' );

		if ( empty( $_FILES['import_file'] ) ) {
			set_transient( 'zebrabyte_hs_import_results', array( 'error' => 'No file uploaded.' ), 60 );
			$this->redirect_import();
		}

		$file = $_FILES['import_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( UPLOAD_ERR_OK !== $file['error'] ) {
			set_transient( 'zebrabyte_hs_import_results', array( 'error' => 'File upload error: ' . $file['error'] ), 60 );
			$this->redirect_import();
		}

		$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( 'json' !== $ext ) {
			set_transient( 'zebrabyte_hs_import_results', array( 'error' => 'Only .json files are supported.' ), 60 );
			$this->redirect_import();
		}

		try {
			$importer = new ZebraByte_HS_Import();
			$results  = $importer->import_from_file( $file['tmp_name'] );
			set_transient( 'zebrabyte_hs_import_results', $results, 120 );
		} catch ( Throwable $e ) {
			set_transient( 'zebrabyte_hs_import_results', array( 'error' => 'Import failed: ' . $e->getMessage() ), 60 );
		}

		$this->redirect_import();
	}

	private function redirect_import() {
		wp_safe_redirect( admin_url( 'admin.php?page=zebrabyte-hs-import-export&tab=import' ) );
		exit;
	}
}
