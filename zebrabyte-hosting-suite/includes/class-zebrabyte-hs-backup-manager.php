<?php
/**
 * Backup Manager for ZebraByte Cloud Hosting Solution
 *
 * Handles automatic scheduled backups, manual backups, secure backup storage,
 * and one-click restores.
 *
 * @package Hosting_Solution
 */

defined( 'ABSPATH' ) || exit;

class ZebraByte_HS_Backup_Manager {

	/**
	 * Initialize the backup manager hooks.
	 */
	public static function init() {
		// Hook WP-Cron auto backup event
		add_action( 'zebrabyte_hs_run_auto_backup', array( __CLASS__, 'run_auto_backup' ) );

		// Register custom cron schedules
		add_filter( 'cron_schedules', array( __CLASS__, 'register_cron_schedules' ) );

		// Hook admin POST action handlers
		add_action( 'admin_post_zebrabyte_hs_save_backup_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_zebrabyte_hs_create_backup', array( __CLASS__, 'handle_create_backup' ) );
		add_action( 'admin_post_zebrabyte_hs_delete_backup', array( __CLASS__, 'handle_delete_backup' ) );
		add_action( 'admin_post_zebrabyte_hs_download_backup', array( __CLASS__, 'handle_download_backup' ) );
		add_action( 'admin_post_zebrabyte_hs_import_backup', array( __CLASS__, 'handle_import_backup' ) );

		// Register settings
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );

		// Enqueue scripts/styles
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	/**
	 * Register custom schedules for weekly and monthly crons.
	 *
	 * @param array $schedules Existing schedules.
	 * @return array
	 */
	public static function register_cron_schedules( $schedules ) {
		if ( ! isset( $schedules['zebrabyte_hs_weekly'] ) ) {
			$schedules['zebrabyte_hs_weekly'] = array(
				'interval' => WEEK_IN_SECONDS,
				'display'  => __( 'Once Weekly', 'zebrabyte-hosting-suite' ),
			);
		}
		if ( ! isset( $schedules['zebrabyte_hs_monthly'] ) ) {
			$schedules['zebrabyte_hs_monthly'] = array(
				'interval' => 30 * DAY_IN_SECONDS,
				'display'  => __( 'Once Monthly', 'zebrabyte-hosting-suite' ),
			);
		}
		return $schedules;
	}

	/**
	 * Register backup manager settings.
	 */
	public static function register_settings() {
		register_setting( 'zebrabyte_hs_backup_settings', 'zebrabyte_hs_backup_enabled' );
		register_setting( 'zebrabyte_hs_backup_settings', 'zebrabyte_hs_backup_frequency' );
		register_setting( 'zebrabyte_hs_backup_settings', 'zebrabyte_hs_backup_email_enabled' );
		register_setting( 'zebrabyte_hs_backup_settings', 'zebrabyte_hs_backup_email_address' );
	}

	/**
	 * Enqueue administration page styles and scripts.
	 *
	 * @param string $hook The current admin page hook.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( false === strpos( $hook, 'zebrabyte-hs-backups' ) ) {
			return;
		}

		wp_enqueue_style(
			'zebrabyte-hs-wizard-css',
			ZEBRABYTE_HS_PLUGIN_URL . 'assets/css/admin-wizard.css',
			array(),
			ZEBRABYTE_HS_VERSION
		);

		wp_add_inline_script(
			'jquery',
			'jQuery(document).ready(function($) {
				function toggleEmailField() {
					if ($("#zebrabyte_hs_backup_email_enabled").is(":checked")) {
						$("#zebrabyte_hs_email_field_group").slideDown();
					} else {
						$("#zebrabyte_hs_email_field_group").slideUp();
					}
				}
				$("#zebrabyte_hs_backup_email_enabled").on("change", toggleEmailField);
				toggleEmailField();

				$(".zebrabyte-hs-confirm-delete").on("click", function(e) {
					if (!confirm("' . esc_js( __( 'Are you sure you want to permanently delete this backup file?', 'zebrabyte-hosting-suite' ) ) . '")) {
						e.preventDefault();
					}
				});

				$(".zebrabyte-hs-confirm-restore").on("click", function(e) {
					if (!confirm("' . esc_js( __( 'WARNING: Restoring this backup will overwrite existing plugin data. Are you sure you want to proceed?', 'zebrabyte-hosting-suite' ) ) . '")) {
						e.preventDefault();
					}
				});
			});'
		);
	}

	/**
	 * Callback triggered by WP-Cron to run the scheduled auto-backup.
	 */
	public static function run_auto_backup() {
		if ( 'yes' !== get_option( 'zebrabyte_hs_backup_enabled', 'no' ) ) {
			return;
		}
		self::create_local_backup( false );
	}

	/**
	 * Create and write a backup JSON file to the secure local uploads directory.
	 *
	 * @param bool $is_manual Whether the backup was triggered manually by an admin.
	 * @return string|WP_Error The created filename on success, or WP_Error on failure.
	 */
	public static function create_local_backup( $is_manual = false ) {
		try {
			// Backfill any records that might be missing UUIDs.
			if ( class_exists( 'ZebraByte_HS_UUID' ) ) {
				ZebraByte_HS_UUID::backfill_batch( 500 );
			}

			// Generate the complete raw export data.
			$types = array( 'users', 'servers', 'products', 'orders', 'subscriptions', 'hosting', 'domains', 'wp_sites', 'settings' );
			$export = ZebraByte_HS_Export::export_all( $types );


			// Prepare file representation.
			$export = ZebraByte_HS_Export::replace_ids_with_uuids( $export );
			$json = ZebraByte_HS_Export::generate_json( $export );

			// Determine secure directory paths.
			$upload_dir = wp_upload_dir();
			if ( ! empty( $upload_dir['error'] ) ) {
				return new WP_Error( 'upload_dir_error', $upload_dir['error'] );
			}

			$backup_dir = $upload_dir['basedir'] . '/zebrabyte-hs-backups';

			// Ensure folder is created.
			if ( ! file_exists( $backup_dir ) ) {
				wp_mkdir_p( $backup_dir );
			}

			// Secure folder with .htaccess and empty index.html.
			if ( ! file_exists( $backup_dir . '/.htaccess' ) ) {
				file_put_contents( $backup_dir . '/.htaccess', "Deny from all" );
			}
			if ( ! file_exists( $backup_dir . '/index.html' ) ) {
				file_put_contents( $backup_dir . '/index.html', "" );
			}

			// Generate unique name using 16-character random hex string.
			$random_suffix = bin2hex( random_bytes( 8 ) );
			$filename = sprintf( 'zebrabyte-hs-backup-%s-%s.json', gmdate( 'Y-m-d-His' ), $random_suffix );
			$filepath = $backup_dir . '/' . $filename;

			// Write to file.
			$result = file_put_contents( $filepath, $json );
			if ( false === $result ) {
				throw new Exception( __( 'Failed to write backup file contents.', 'zebrabyte-hosting-suite' ) );
			}

			$log_message = sprintf(
				$is_manual ? __( 'Manual backup created: %s', 'zebrabyte-hosting-suite' ) : __( 'Automatic backup created: %s', 'zebrabyte-hosting-suite' ),
				$filename
			);
			ZebraByte_HS_Activity_Log::log( 'backup', $log_message, 'success' );

			// Process optional email attachments.
			$email_enabled = get_option( 'zebrabyte_hs_backup_email_enabled', 'no' );
			$email_address = get_option( 'zebrabyte_hs_backup_email_address', '' );
			if ( 'yes' === $email_enabled && is_email( $email_address ) ) {
				$subject = sprintf( __( '[ZebraByte Cloud] Backup Generated - %s', 'zebrabyte-hosting-suite' ), gmdate( 'Y-m-d' ) );
				$body = sprintf(
					__( "Hello,\n\nAn automated backup of your ZebraByte Cloud data has been successfully generated.\n\nFile Name: %s\nFile Size: %s\nGenerated At: %s UTC\n\nPlease find the JSON backup attached to this email.\n\nBest Regards,\nZebraByte Cloud", 'zebrabyte-hosting-suite' ),
					$filename,
					size_format( strlen( $json ) ),
					gmdate( 'Y-m-d H:i:s' )
				);
				$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
				$attachments = array( $filepath );
				
				$mail_sent = wp_mail( $email_address, $subject, $body, $headers, $attachments );
				if ( ! $mail_sent ) {
					ZebraByte_HS_Activity_Log::log( 'backup', sprintf( __( 'Failed sending backup email to %s.', 'zebrabyte-hosting-suite' ), $email_address ), 'warning' );
				}
			}

			return $filename;

		} catch ( Exception $e ) {
			$err_msg = __( 'Backup execution error: ', 'zebrabyte-hosting-suite' ) . $e->getMessage();
			ZebraByte_HS_Activity_Log::log( 'backup', $err_msg, 'error' );
			return new WP_Error( 'backup_failed', $err_msg );
		}
	}

	/**
	 * Fetch lists of existing backup files sorted by creation date.
	 *
	 * @return array Existing backups detail array.
	 */
	public static function get_backup_files() {
		$upload_dir = wp_upload_dir();
		$backup_dir = $upload_dir['basedir'] . '/zebrabyte-hs-backups';

		if ( ! file_exists( $backup_dir ) ) {
			return array();
		}

		$files = glob( $backup_dir . '/zebrabyte-hs-backup-*.json' );
		if ( ! $files ) {
			return array();
		}

		$backups = array();
		foreach ( $files as $file ) {
			$filename = basename( $file );
			$date_str = '';
			
			// Extract date from filename format: zebrabyte-hs-backup-YYYY-MM-DD-HHMMSS-[hex].json
			if ( preg_match( '/zebrabyte-hs-backup-(\d{4}-\d{2}-\d{2}-\d{6})/', $filename, $matches ) ) {
				$parsed_time = DateTime::createFromFormat( 'Y-m-d-His', $matches[1], new DateTimeZone( 'UTC' ) );
				if ( $parsed_time ) {
					$parsed_time->setTimezone( wp_timezone() );
					$date_str = $parsed_time->format( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
				}
			}

			if ( ! $date_str ) {
				$date_str = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), filemtime( $file ) );
			}

			$backups[] = array(
				'filename'     => $filename,
				'size'         => size_format( filesize( $file ) ),
				'date_created' => $date_str,
				'timestamp'    => filemtime( $file ),
			);
		}

		// Sort: Newest backups first
		usort( $backups, function( $a, $b ) {
			return $b['timestamp'] - $a['timestamp'];
		} );

		return $backups;
	}

	/**
	 * Handle settings saving from post form.
	 */
	public static function handle_save_settings() {
		if ( ! current_user_can( 'zebrabyte_hs_manage_backups' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage backups.', 'zebrabyte-hosting-suite' ) );
		}
		check_admin_referer( 'zebrabyte_hs_save_backup_settings', 'zebrabyte_hs_backup_nonce' );

		$enabled       = isset( $_POST['zebrabyte_hs_backup_enabled'] ) ? 'yes' : 'no';
		$frequency     = isset( $_POST['zebrabyte_hs_backup_frequency'] ) ? sanitize_text_field( wp_unslash( $_POST['zebrabyte_hs_backup_frequency'] ) ) : 'daily';
		$email_enabled = isset( $_POST['zebrabyte_hs_backup_email_enabled'] ) ? 'yes' : 'no';
		$email_address = isset( $_POST['zebrabyte_hs_backup_email_address'] ) ? sanitize_email( wp_unslash( $_POST['zebrabyte_hs_backup_email_address'] ) ) : '';

		update_option( 'zebrabyte_hs_backup_enabled', $enabled );
		update_option( 'zebrabyte_hs_backup_frequency', $frequency );
		update_option( 'zebrabyte_hs_backup_email_enabled', $email_enabled );
		update_option( 'zebrabyte_hs_backup_email_address', $email_address );

		self::reschedule_backup_cron();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'           => 'zebrabyte-hs-backups',
					'settings-saved' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Trigger manual backup creation.
	 */
	public static function handle_create_backup() {
		if ( ! current_user_can( 'zebrabyte_hs_manage_backups' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage backups.', 'zebrabyte-hosting-suite' ) );
		}
		check_admin_referer( 'zebrabyte_hs_create_backup', 'zebrabyte_hs_backup_nonce' );

		$result = self::create_local_backup( true );

		$args = array( 'page' => 'zebrabyte-hs-backups' );
		if ( is_wp_error( $result ) ) {
			$args['backup-created'] = '0';
			set_transient( 'zebrabyte_hs_backup_error', $result->get_error_message(), 60 );
		} else {
			$args['backup-created'] = '1';
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Safely delete a backup file.
	 */
	public static function handle_delete_backup() {
		if ( ! current_user_can( 'zebrabyte_hs_manage_backups' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage backups.', 'zebrabyte-hosting-suite' ) );
		}
		check_admin_referer( 'zebrabyte_hs_delete_backup', 'zebrabyte_hs_backup_nonce' );

		$filename = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
		if ( ! preg_match( '/^zebrabyte-hs-backup-\d{4}-\d{2}-\d{2}-\d{6}-[a-f0-9]+\.json$/i', $filename ) ) {
			wp_die( esc_html__( 'Invalid backup filename format.', 'zebrabyte-hosting-suite' ) );
		}

		$upload_dir = wp_upload_dir();
		$backup_dir = $upload_dir['basedir'] . '/zebrabyte-hs-backups';
		$filepath = $backup_dir . '/' . $filename;

		if ( file_exists( $filepath ) ) {
			unlink( $filepath );
			ZebraByte_HS_Activity_Log::log( 'backup', sprintf( __( 'Backup file %s deleted.', 'zebrabyte-hosting-suite' ), $filename ), 'info' );
			wp_safe_redirect( add_query_arg( array( 'page' => 'zebrabyte-hs-backups', 'backup-deleted' => '1' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'zebrabyte-hs-backups', 'backup-deleted' => '0' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Stream backup file download to admin browser.
	 */
	public static function handle_download_backup() {
		if ( ! current_user_can( 'zebrabyte_hs_manage_backups' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage backups.', 'zebrabyte-hosting-suite' ) );
		}
		check_admin_referer( 'zebrabyte_hs_download_backup', 'zebrabyte_hs_backup_nonce' );

		$filename = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
		if ( ! preg_match( '/^zebrabyte-hs-backup-\d{4}-\d{2}-\d{2}-\d{6}-[a-f0-9]+\.json$/i', $filename ) ) {
			wp_die( esc_html__( 'Invalid backup filename format.', 'zebrabyte-hosting-suite' ) );
		}

		$upload_dir = wp_upload_dir();
		$backup_dir = $upload_dir['basedir'] . '/zebrabyte-hs-backups';
		$filepath = $backup_dir . '/' . $filename;

		if ( ! file_exists( $filepath ) ) {
			wp_die( esc_html__( 'Backup file not found.', 'zebrabyte-hosting-suite' ) );
		}

		// Stream download
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		header( 'Content-Type: application/json' );
		header( 'Content-Disposition: attachment; filename="' . esc_attr( $filename ) . '"' );
		header( 'Content-Length: ' . filesize( $filepath ) );
		readfile( $filepath );
		exit;
	}

	/**
	 * Perform one-click import/restore from a local backup file.
	 */
	public static function handle_import_backup() {
		if ( ! current_user_can( 'zebrabyte_hs_manage_backups' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage backups.', 'zebrabyte-hosting-suite' ) );
		}
		check_admin_referer( 'zebrabyte_hs_import_backup', 'zebrabyte_hs_backup_nonce' );

		$filename = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
		if ( ! preg_match( '/^zebrabyte-hs-backup-\d{4}-\d{2}-\d{2}-\d{6}-[a-f0-9]+\.json$/i', $filename ) ) {
			wp_die( esc_html__( 'Invalid backup filename format.', 'zebrabyte-hosting-suite' ) );
		}

		$upload_dir = wp_upload_dir();
		$backup_dir = $upload_dir['basedir'] . '/zebrabyte-hs-backups';
		$filepath = $backup_dir . '/' . $filename;

		if ( ! file_exists( $filepath ) ) {
			wp_die( esc_html__( 'Backup file not found.', 'zebrabyte-hosting-suite' ) );
		}

		try {
			$importer = new ZebraByte_HS_Import();
			$results = $importer->import_from_file( $filepath );
			set_transient( 'zebrabyte_hs_backup_restore_results', $results, 120 );
			
			ZebraByte_HS_Activity_Log::log( 'backup', sprintf( __( 'One-click restore executed from %s.', 'zebrabyte-hosting-suite' ), $filename ), 'success' );
		} catch ( Throwable $e ) {
			set_transient( 'zebrabyte_hs_backup_restore_results', array( 'error' => __( 'Restore failed: ', 'zebrabyte-hosting-suite' ) . $e->getMessage() ), 120 );
			ZebraByte_HS_Activity_Log::log( 'backup', sprintf( __( 'Restore failed from %s. Error: %s', 'zebrabyte-hosting-suite' ), $filename, $e->getMessage() ), 'error' );
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'zebrabyte-hs-backups', 'backup-imported' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Reschedule the auto backup cron job based on frequency settings.
	 */
	public static function reschedule_backup_cron() {
		self::unschedule_backup_cron();

		$enabled = get_option( 'zebrabyte_hs_backup_enabled', 'no' );
		if ( 'yes' !== $enabled ) {
			return;
		}

		$frequency = get_option( 'zebrabyte_hs_backup_frequency', 'daily' );
		$recurrence = 'daily';
		if ( 'weekly' === $frequency ) {
			$recurrence = 'zebrabyte_hs_weekly';
		} elseif ( 'monthly' === $frequency ) {
			$recurrence = 'zebrabyte_hs_monthly';
		}

		// Schedule first run 1 minute in the future
		wp_schedule_event( time() + 60, $recurrence, 'zebrabyte_hs_run_auto_backup' );
	}

	/**
	 * Unschedule the auto backup cron job.
	 */
	public static function unschedule_backup_cron() {
		wp_clear_scheduled_hook( 'zebrabyte_hs_run_auto_backup' );
	}

	/**
	 * Render the premium administration page view.
	 */
	public static function render_page() {
		$enabled       = get_option( 'zebrabyte_hs_backup_enabled', 'no' );
		$frequency     = get_option( 'zebrabyte_hs_backup_frequency', 'daily' );
		$email_enabled = get_option( 'zebrabyte_hs_backup_email_enabled', 'no' );
		$email_address = get_option( 'zebrabyte_hs_backup_email_address', '' );

		$backups = self::get_backup_files();
		$restore_results = get_transient( 'zebrabyte_hs_backup_restore_results' );
		delete_transient( 'zebrabyte_hs_backup_restore_results' );
		
		$backup_error = get_transient( 'zebrabyte_hs_backup_error' );
		delete_transient( 'zebrabyte_hs_backup_error' );
		?>
		<style>
			.zebrabyte-hs-backup-header {
				background: linear-gradient(135deg, #2271b1 0%, #135e96 100%);
				color: #ffffff;
				border-radius: 12px;
				padding: 30px 40px;
				margin-bottom: 30px;
				box-shadow: 0 4px 20px rgba(34, 113, 177, 0.15);
				position: relative;
				overflow: hidden;
			}
			.zebrabyte-hs-backup-header-title {
				color: #ffffff !important;
				font-size: 28px !important;
				font-weight: 700 !important;
				margin: 0 0 10px 0 !important;
				line-height: 1.2 !important;
			}
			.zebrabyte-hs-backup-header p {
				color: #e0e7ff;
				font-size: 15px;
				margin: 0;
				max-width: 600px;
				line-height: 1.5;
			}
			.zebrabyte-hs-backup-grid {
				display: grid;
				grid-template-columns: 1.5fr 1fr;
				gap: 24px;
				margin-bottom: 30px;
			}
			@media (max-width: 1024px) {
				.zebrabyte-hs-backup-grid {
					grid-template-columns: 1fr;
				}
			}
			.zebrabyte-hs-backup-card {
				background: #ffffff;
				border-radius: 12px;
				box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
				border: 1px solid #e2e8f0;
				padding: 24px;
				box-sizing: border-box;
			}
			.zebrabyte-hs-backup-card h2 {
				font-size: 18px !important;
				font-weight: 600 !important;
				margin: 0 0 20px 0 !important;
				color: #1e293b !important;
				border-bottom: 1px solid #f1f5f9;
				padding-bottom: 12px;
			}
			.zebrabyte-hs-form-group {
				margin-bottom: 20px;
			}
			.zebrabyte-hs-form-group label.zebrabyte-hs-field-label {
				display: block;
				font-weight: 600;
				margin-bottom: 8px;
				color: #334155;
			}
			.zebrabyte-hs-form-group p.description {
				font-size: 12px;
				color: #64748b;
				margin: 6px 0 0 0;
			}
			.zebrabyte-hs-switch-container {
				display: flex;
				align-items: center;
				justify-content: space-between;
				background: #f8fafc;
				padding: 12px 16px;
				border-radius: 8px;
				border: 1px solid #f1f5f9;
				margin-bottom: 16px;
			}
			.zebrabyte-hs-switch-label {
				font-weight: 500;
				color: #334155;
			}
			/* Switch styling */
			.zebrabyte-hs-switch {
				position: relative;
				display: inline-block;
				width: 48px;
				height: 24px;
			}
			.zebrabyte-hs-switch input {
				position: absolute;
				opacity: 0;
				width: 100%;
				height: 100%;
				top: 0;
				left: 0;
				margin: 0;
				cursor: pointer;
				z-index: 2;
			}
			.zebrabyte-hs-slider {
				position: absolute;
				cursor: pointer;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				background-color: #cbd5e1;
				transition: .3s;
				border-radius: 24px;
				z-index: 1;
			}
			.zebrabyte-hs-slider:before {
				position: absolute;
				content: "";
				height: 18px;
				width: 18px;
				left: 3px;
				bottom: 3px;
				background-color: white;
				transition: .3s;
				border-radius: 50%;
				z-index: 2;
			}
			input:checked + .zebrabyte-hs-slider {
				background-color: #2271b1;
			}
			input:checked + .zebrabyte-hs-slider:before {
				transform: translateX(24px);
			}
			
			.zebrabyte-hs-select, .zebrabyte-hs-input-text {
				width: 100%;
				height: 40px;
				padding: 8px 12px;
				border-radius: 8px;
				border: 1px solid #cbd5e1;
				background-color: #ffffff;
				color: #334155;
				font-size: 14px;
				box-shadow: inset 0 1px 2px rgba(0,0,0,0.05);
			}
			.zebrabyte-hs-select:focus, .zebrabyte-hs-input-text:focus {
				border-color: #2271b1;
				outline: none;
				box-shadow: 0 0 0 3px rgba(34, 113, 177, 0.15);
			}
			.zebrabyte-hs-btn {
				display: inline-flex;
				align-items: center;
				justify-content: center;
				padding: 10px 20px;
				border-radius: 8px;
				font-weight: 600;
				font-size: 14px;
				cursor: pointer;
				transition: all 0.2s ease;
				border: 1px solid transparent;
				text-decoration: none;
			}
			.zebrabyte-hs-btn-primary {
				background: #2271b1;
				color: #ffffff !important;
			}
			.zebrabyte-hs-btn-primary:hover {
				background: #135e96;
			}
			.zebrabyte-hs-btn-secondary {
				background: #f8fafc;
				color: #475569 !important;
				border-color: #cbd5e1;
			}
			.zebrabyte-hs-btn-secondary:hover {
				background: #f1f5f9;
				border-color: #94a3b8;
			}
			.zebrabyte-hs-btn-danger {
				background: #ef4444;
				color: #ffffff !important;
			}
			.zebrabyte-hs-btn-danger:hover {
				background: #dc2626;
			}
			.zebrabyte-hs-btn-sm {
				padding: 6px 12px;
				font-size: 12px;
				border-radius: 6px;
			}
			.zebrabyte-hs-btn-group {
				display: flex;
				gap: 8px;
			}
			.zebrabyte-hs-badge {
				display: inline-flex;
				align-items: center;
				padding: 4px 8px;
				border-radius: 9999px;
				font-size: 11px;
				font-weight: 600;
			}
			.zebrabyte-hs-badge-success {
				background-color: #dcfce7;
				color: #166534;
			}
			.zebrabyte-hs-badge-danger {
				background-color: #fee2e2;
				color: #991b1b;
			}
			.zebrabyte-hs-badge-info {
				background-color: #dbeafe;
				color: #1e40af;
			}
			.zebrabyte-hs-table-container {
				background: #ffffff;
				border-radius: 12px;
				border: 1px solid #e2e8f0;
				box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
				overflow: hidden;
			}
			.zebrabyte-hs-table {
				width: 100%;
				border-collapse: collapse;
				margin: 0;
			}
			.zebrabyte-hs-table th {
				background: #f8fafc;
				color: #475569;
				font-weight: 600;
				font-size: 13px;
				padding: 14px 20px;
				text-align: left;
				border-bottom: 2px solid #e2e8f0;
			}
			.zebrabyte-hs-table td {
				padding: 16px 20px;
				border-bottom: 1px solid #f1f5f9;
				color: #334155;
				font-size: 14px;
				vertical-align: middle;
			}
			.zebrabyte-hs-table tr:last-child td {
				border-bottom: none;
			}
			.zebrabyte-hs-table tr:hover td {
				background-color: #f8fafc;
			}
			.zebrabyte-hs-notice-custom {
				padding: 16px 20px;
				border-radius: 8px;
				margin-bottom: 24px;
				font-size: 14px;
				font-weight: 500;
				display: flex;
				align-items: center;
				justify-content: space-between;
			}
			.zebrabyte-hs-notice-success {
				background-color: #f0fdf4;
				border: 1px solid #bbf7d0;
				color: #166534;
			}
			.zebrabyte-hs-notice-error {
				background-color: #fef2f2;
				border: 1px solid #fecaca;
				color: #991b1b;
			}
		</style>

		<div class="wrap zebrabyte-hs-backup-wrapper" style="max-width: 1200px; margin: 20px auto;">
			<h1 class="zebrabyte-hs-admin-header-hidden" style="display: none;"><?php esc_html_e( 'Backup & One-Click Restore', 'zebrabyte-hosting-suite' ); ?></h1>
			<hr class="wp-header-end">
			
			<div class="zebrabyte-hs-backup-header">
				<div class="zebrabyte-hs-backup-header-title"><?php esc_html_e( 'Backup & One-Click Restore', 'zebrabyte-hosting-suite' ); ?></div>
				<p><?php esc_html_e( 'Securely manage database backups, schedule automated snapshots, and restore site configurations in a single click.', 'zebrabyte-hosting-suite' ); ?></p>
			</div>

			<?php
			// Process notice parameters.
			if ( isset( $_GET['settings-saved'] ) ) {
				echo '<div class="zebrabyte-hs-notice-custom zebrabyte-hs-notice-success"><div><span class="dashicons dashicons-yes" style="vertical-align: middle; margin-right: 8px;"></span>' . esc_html__( 'Backup settings saved and updated successfully.', 'zebrabyte-hosting-suite' ) . '</div></div>';
			}
			if ( isset( $_GET['backup-created'] ) ) {
				if ( '1' === $_GET['backup-created'] ) {
					echo '<div class="zebrabyte-hs-notice-custom zebrabyte-hs-notice-success"><div><span class="dashicons dashicons-yes" style="vertical-align: middle; margin-right: 8px;"></span>' . esc_html__( 'New backup file successfully generated and saved to secure storage.', 'zebrabyte-hosting-suite' ) . '</div></div>';
				} else {
					$msg = $backup_error ? $backup_error : esc_html__( 'Failed to generate backup.', 'zebrabyte-hosting-suite' );
					echo '<div class="zebrabyte-hs-notice-custom zebrabyte-hs-notice-error"><div><span class="dashicons dashicons-dismiss" style="vertical-align: middle; margin-right: 8px;"></span>' . esc_html( $msg ) . '</div></div>';
				}
			}
			if ( isset( $_GET['backup-deleted'] ) ) {
				if ( '1' === $_GET['backup-deleted'] ) {
					echo '<div class="zebrabyte-hs-notice-custom zebrabyte-hs-notice-success"><div><span class="dashicons dashicons-yes" style="vertical-align: middle; margin-right: 8px;"></span>' . esc_html__( 'Backup file deleted successfully.', 'zebrabyte-hosting-suite' ) . '</div></div>';
				} else {
					echo '<div class="zebrabyte-hs-notice-custom zebrabyte-hs-notice-error"><div><span class="dashicons dashicons-dismiss" style="vertical-align: middle; margin-right: 8px;"></span>' . esc_html__( 'Failed to delete backup file. File might not exist.', 'zebrabyte-hosting-suite' ) . '</div></div>';
				}
			}
			if ( isset( $_GET['backup-imported'] ) ) {
				echo '<div class="zebrabyte-hs-notice-custom zebrabyte-hs-notice-success"><div><span class="dashicons dashicons-yes" style="vertical-align: middle; margin-right: 8px;"></span>' . esc_html__( 'Backup restore operation executed.', 'zebrabyte-hosting-suite' ) . '</div></div>';
			}

			// Render import results if present
			if ( $restore_results && is_array( $restore_results ) ) {
				self::render_restore_results( $restore_results );
			}
			?>

			<div class="zebrabyte-hs-backup-grid">
				
				<!-- Left Card: Settings Form -->
				<div class="zebrabyte-hs-backup-card">
					<h2><?php esc_html_e( 'Auto-Backup Settings', 'zebrabyte-hosting-suite' ); ?></h2>
					
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'zebrabyte_hs_save_backup_settings', 'zebrabyte_hs_backup_nonce' ); ?>
						<input type="hidden" name="action" value="zebrabyte_hs_save_backup_settings">

						<!-- Auto Backup Enable Toggle -->
						<div class="zebrabyte-hs-switch-container">
							<span class="zebrabyte-hs-switch-label"><?php esc_html_e( 'Enable Automated Backups', 'zebrabyte-hosting-suite' ); ?></span>
							<label class="zebrabyte-hs-switch">
								<input type="checkbox" id="zebrabyte_hs_backup_enabled" name="zebrabyte_hs_backup_enabled" value="yes" <?php checked( $enabled, 'yes' ); ?>>
								<span class="zebrabyte-hs-slider"></span>
							</label>
						</div>

						<!-- Frequency selection -->
						<div class="zebrabyte-hs-form-group">
							<label class="zebrabyte-hs-field-label" for="zebrabyte_hs_backup_frequency"><?php esc_html_e( 'Backup Frequency', 'zebrabyte-hosting-suite' ); ?></label>
							<select class="zebrabyte-hs-select" id="zebrabyte_hs_backup_frequency" name="zebrabyte_hs_backup_frequency">
								<option value="daily" <?php selected( $frequency, 'daily' ); ?>><?php esc_html_e( 'Daily', 'zebrabyte-hosting-suite' ); ?></option>
								<option value="weekly" <?php selected( $frequency, 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'zebrabyte-hosting-suite' ); ?></option>
								<option value="monthly" <?php selected( $frequency, 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'zebrabyte-hosting-suite' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Select how often WordPress will run the background task to snapshot plugin configuration and records.', 'zebrabyte-hosting-suite' ); ?></p>
						</div>

						<!-- Email notifications toggle -->
						<div class="zebrabyte-hs-switch-container">
							<span class="zebrabyte-hs-switch-label"><?php esc_html_e( 'Send Backup to Email', 'zebrabyte-hosting-suite' ); ?></span>
							<label class="zebrabyte-hs-switch">
								<input type="checkbox" id="zebrabyte_hs_backup_email_enabled" name="zebrabyte_hs_backup_email_enabled" value="yes" <?php checked( $email_enabled, 'yes' ); ?>>
								<span class="zebrabyte-hs-slider"></span>
							</label>
						</div>

						<!-- Email Address Input -->
						<div class="zebrabyte-hs-form-group" id="zebrabyte_hs_email_field_group" style="<?php echo 'yes' === $email_enabled ? '' : 'display:none;'; ?>">
							<label class="zebrabyte-hs-field-label" for="zebrabyte_hs_backup_email_address"><?php esc_html_e( 'Recipient Email Address', 'zebrabyte-hosting-suite' ); ?></label>
							<input type="email" class="zebrabyte-hs-input-text" id="zebrabyte_hs_backup_email_address" name="zebrabyte_hs_backup_email_address" value="<?php echo esc_attr( $email_address ); ?>" placeholder="admin@example.com">
							<p class="description"><?php esc_html_e( 'Backup files will be sent as email attachments to this address whenever a scheduled backup runs.', 'zebrabyte-hosting-suite' ); ?></p>
						</div>

						<button type="submit" class="zebrabyte-hs-btn zebrabyte-hs-btn-primary">
							<?php esc_html_e( 'Save Settings', 'zebrabyte-hosting-suite' ); ?>
						</button>
					</form>
				</div>

				<!-- Right Card: Manual Actions & Disk Info -->
				<div class="zebrabyte-hs-backup-card" style="display:flex; flex-direction:column; justify-content:space-between;">
					<div>
						<h2><?php esc_html_e( 'Quick Tasks', 'zebrabyte-hosting-suite' ); ?></h2>
						
						<div style="background:#f8fafc; border-radius:8px; padding:16px; border:1px solid #f1f5f9; margin-bottom:20px;">
							<div style="font-size:13px; color:#64748b; font-weight:600; text-transform:uppercase; margin-bottom:4px;"><?php esc_html_e( 'Secure Folder', 'zebrabyte-hosting-suite' ); ?></div>
							<div style="font-family:monospace; font-size:11px; word-break:break-all; color:#334155; margin-bottom:12px;">wp-content/uploads/zebrabyte-hs-backups/</div>
							
							<div style="font-size:13px; color:#64748b; font-weight:600; text-transform:uppercase; margin-bottom:4px;"><?php esc_html_e( 'Next Scheduled Backup', 'zebrabyte-hosting-suite' ); ?></div>
							<div style="font-size:14px; font-weight:600; color:#1e293b;">
								<?php
								$next_run = wp_next_scheduled( 'zebrabyte_hs_run_auto_backup' );
								if ( $next_run ) {
									$date = new DateTime( '@' . $next_run );
									$date->setTimezone( wp_timezone() );
									echo esc_html( $date->format( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) );
								} else {
									echo '<span class="zebrabyte-hs-badge">' . esc_html__( 'Not Scheduled', 'zebrabyte-hosting-suite' ) . '</span>';
								}
								?>
							</div>
						</div>
					</div>

					<div>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'zebrabyte_hs_create_backup', 'zebrabyte_hs_backup_nonce' ); ?>
							<input type="hidden" name="action" value="zebrabyte_hs_create_backup">
							<p style="font-size:13px; color:#64748b; margin-bottom:16px;">
								<?php esc_html_e( 'Need to make immediate configuration changes? Create a manual backup point first to keep your data safe.', 'zebrabyte-hosting-suite' ); ?>
							</p>
							<button type="submit" class="zebrabyte-hs-btn zebrabyte-hs-btn-primary" style="width:100%;">
								<span class="dashicons dashicons-backup" style="margin-right: 6px;"></span><?php esc_html_e( 'Create Backup Now', 'zebrabyte-hosting-suite' ); ?>
							</button>
						</form>
					</div>
				</div>

			</div>

			<!-- Bottom Section: Backups Table -->
			<div class="zebrabyte-hs-backup-card">
				<h2><?php esc_html_e( 'Available Backup Snapshots', 'zebrabyte-hosting-suite' ); ?></h2>
				
				<?php if ( empty( $backups ) ) : ?>
					<div style="text-align:center; padding:40px 20px; color:#64748b;">
						<div style="margin-bottom:15px;"><span class="dashicons dashicons-database" style="font-size:48px; width:48px; height:48px; color:#cbd5e1;"></span></div>
						<h3><?php esc_html_e( 'No backup files found', 'zebrabyte-hosting-suite' ); ?></h3>
						<p><?php esc_html_e( 'You haven\'t created any backup snapshots yet. Adjust settings or run a manual backup to get started.', 'zebrabyte-hosting-suite' ); ?></p>
					</div>
				<?php else : ?>
					<div class="zebrabyte-hs-table-container">
						<table class="zebrabyte-hs-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Backup Point (Local Time)', 'zebrabyte-hosting-suite' ); ?></th>
									<th><?php esc_html_e( 'Filename', 'zebrabyte-hosting-suite' ); ?></th>
									<th><?php esc_html_e( 'File Size', 'zebrabyte-hosting-suite' ); ?></th>
									<th style="text-align:right;"><?php esc_html_e( 'Actions', 'zebrabyte-hosting-suite' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $backups as $backup ) : ?>
									<tr>
										<td style="font-weight:600; color:#1e293b;">
											<span class="dashicons dashicons-calendar-alt" style="vertical-align: middle; margin-right: 5px;"></span><?php echo esc_html( $backup['date_created'] ); ?>
										</td>
										<td style="font-family:monospace; font-size:12px; color:#64748b;">
											<?php echo esc_html( $backup['filename'] ); ?>
										</td>
										<td>
											<span class="zebrabyte-hs-badge zebrabyte-hs-badge-info"><?php echo esc_html( $backup['size'] ); ?></span>
										</td>
										<td style="text-align:right;">
											<div class="zebrabyte-hs-btn-group" style="justify-content:flex-end;">
												<!-- Download -->
												<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=zebrabyte_hs_download_backup&file=' . $backup['filename'] ), 'zebrabyte_hs_download_backup', 'zebrabyte_hs_backup_nonce' ) ); ?>" 
												   class="zebrabyte-hs-btn zebrabyte-hs-btn-secondary zebrabyte-hs-btn-sm" 
												   title="<?php esc_attr_e( 'Download Backup JSON File', 'zebrabyte-hosting-suite' ); ?>">
													<span class="dashicons dashicons-download" style="vertical-align: middle; margin-right: 4px;"></span><?php esc_html_e( 'Download', 'zebrabyte-hosting-suite' ); ?>
												</a>
												
												<!-- Restore -->
												<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=zebrabyte_hs_import_backup&file=' . $backup['filename'] ), 'zebrabyte_hs_import_backup', 'zebrabyte_hs_backup_nonce' ) ); ?>" 
												   class="zebrabyte-hs-btn zebrabyte-hs-btn-primary zebrabyte-hs-btn-sm zebrabyte-hs-confirm-restore" 
												   title="<?php esc_attr_e( 'Restore ZebraByte Cloud settings and items from this backup', 'zebrabyte-hosting-suite' ); ?>">
													<span class="dashicons dashicons-update" style="vertical-align: middle; margin-right: 4px;"></span><?php esc_html_e( 'Restore', 'zebrabyte-hosting-suite' ); ?>
												</a>
												
												<!-- Delete -->
												<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=zebrabyte_hs_delete_backup&file=' . $backup['filename'] ), 'zebrabyte_hs_delete_backup', 'zebrabyte_hs_backup_nonce' ) ); ?>" 
												   class="zebrabyte-hs-btn zebrabyte-hs-btn-danger zebrabyte-hs-btn-sm zebrabyte-hs-confirm-delete" 
												   title="<?php esc_attr_e( 'Permanently delete backup file from disk', 'zebrabyte-hosting-suite' ); ?>">
													<span class="dashicons dashicons-trash" style="vertical-align: middle; margin-right: 4px;"></span><?php esc_html_e( 'Delete', 'zebrabyte-hosting-suite' ); ?>
												</a>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>

		</div>
		<?php
	}

	/**
	 * Render one-click restore operation results log to user.
	 *
	 * @param array $results Import result report array.
	 */
	private static function render_restore_results( $results ) {
		if ( isset( $results['error'] ) ) {
			echo '<div class="zebrabyte-hs-notice-custom zebrabyte-hs-notice-error" style="display:block;">';
			echo esc_html( $results['error'] );
			echo '</div>';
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
		<div class="zebrabyte-hs-backup-card" style="margin-bottom:24px; border-left: 4px solid #10b981;">
			<h3 style="margin-top:0; color:#1e293b; font-size:16px;"><span class="dashicons dashicons-update" style="vertical-align: middle; margin-right: 6px;"></span><?php esc_html_e( 'One-Click Restore Results Summary', 'zebrabyte-hosting-suite' ); ?></h3>
			
			<div style="overflow-x:auto;">
				<table class="zebrabyte-hs-table" style="max-width:100%; font-size:13px; margin: 15px 0;">
					<thead>
						<tr>
							<th style="padding:10px;"><?php esc_html_e( 'Entity Type', 'zebrabyte-hosting-suite' ); ?></th>
							<th style="padding:10px;"><?php esc_html_e( 'Imported / Created', 'zebrabyte-hosting-suite' ); ?></th>
							<th style="padding:10px;"><?php esc_html_e( 'Updated', 'zebrabyte-hosting-suite' ); ?></th>
							<th style="padding:10px;"><?php esc_html_e( 'Skipped', 'zebrabyte-hosting-suite' ); ?></th>
							<th style="padding:10px;"><?php esc_html_e( 'Errors', 'zebrabyte-hosting-suite' ); ?></th>
						</tr>
					</thead>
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
						<tr>
							<td style="padding:10px; font-weight:600;"><?php echo esc_html( $label ); ?></td>
							<td style="padding:10px;"><?php echo intval( $r['created'] ); ?></td>
							<td style="padding:10px;"><?php echo intval( $r['updated'] ); ?></td>
							<td style="padding:10px;"><?php echo intval( $r['skipped'] ); ?></td>
							<td style="padding:10px;"><?php echo $ec > 0 ? '<span class="zebrabyte-hs-badge zebrabyte-hs-badge-danger">' . intval( $ec ) . '</span>' : '0'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr style="background:#f8fafc; font-weight:bold;">
							<td style="padding:10px;"><?php esc_html_e( 'Total Summary', 'zebrabyte-hosting-suite' ); ?></td>
							<td style="padding:10px;"><?php echo intval( $totals['created'] ); ?></td>
							<td style="padding:10px;"><?php echo intval( $totals['updated'] ); ?></td>
							<td style="padding:10px;"><?php echo intval( $totals['skipped'] ); ?></td>
							<td style="padding:10px;"><?php echo intval( $totals['errors'] ); ?></td>
						</tr>
					</tfoot>
				</table>
			</div>

			<?php if ( $has_errors ) : ?>
				<h4 style="color:#ef4444; margin: 15px 0 8px 0; font-size:14px;"><?php esc_html_e( 'Error Log Details', 'zebrabyte-hosting-suite' ); ?></h4>
				<ul style="max-height:200px; overflow-y:auto; background:#fef2f2; border:1px solid #fee2e2; border-radius:8px; padding:12px 20px; margin:0; list-style-type:disc;">
				<?php foreach ( $labels as $key => $label ) : ?>
					<?php foreach ( ( $results[ $key ]['errors'] ?? array() ) as $err ) : ?>
						<li style="color:#b91c1c; font-size:12px; margin-bottom:4px;">
							<strong>[<?php echo esc_html( $label ); ?>]</strong> <?php echo esc_html( $err ); ?>
						</li>
					<?php endforeach; ?>
				<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}
}
