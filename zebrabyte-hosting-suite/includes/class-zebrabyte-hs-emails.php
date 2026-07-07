<?php
/**
 * ZebraByte Cloud Email Notifications
 *
 * Sends transactional emails for hosting lifecycle events:
 * provisioning, suspension, termination notice, and termination.
 *
 * @package Hosting_Solution
 */

defined( 'ABSPATH' ) || exit;

class ZebraByte_HS_Emails {

	/**
	 * Send provisioning email after Cloud Panel account created.
	 *
	 * @param int    $hosting_id  Hosting post ID.
	 * @param string $whm_username Cloud Panel username.
	 * @return bool
	 */
	public static function send_provisioning( $hosting_id, $whm_username ) {
		if ( ! self::email_type_enabled( 'provisioning' ) ) {
			return true;
		}

		$post = get_post( $hosting_id );
		if ( ! $post ) {
			return false;
		}

		// Prevent duplicate sends.
		if ( get_post_meta( $hosting_id, '_zebrabyte_hs_provisioning_email_sent', true ) ) {
			return true;
		}

		$user = get_user_by( 'id', $post->post_author );
		if ( ! $user || empty( $user->user_email ) ) {
			return false;
		}

		$password   = get_post_meta( $hosting_id, '_zebrabyte_hs_hosting_temp_password', true );
		$server_id  = get_post_meta( $hosting_id, 'zebrabyte_hs_server_id', true );
		$server_name = $server_id ? get_the_title( $server_id ) : '';
		$server_ip  = $server_id ? get_post_meta( $server_id, '_zebrabyte_hs_server_ip', true ) : '';
		$whm_host   = $server_id ? get_post_meta( $server_id, '_zebrabyte_hs_whm_host', true ) : '';
		$domain     = get_post_meta( $hosting_id, 'zebrabyte_hs_hosting_domain', true );
		$plan       = get_post_meta( $hosting_id, 'zebrabyte_hs_hosting_plan', true );
		$server_ns = $server_id ? get_post_meta( $server_id, '_zebrabyte_hs_server_nameservers', true ) : array();
		$nameservers = is_array( $server_ns ) && ! empty( array_filter( $server_ns ) ) ? $server_ns : get_option( 'zebrabyte_hs_enom_default_nameservers', array() );

		// Generate Cloud Panel URL.
		$cpanel_url = self::generate_cpanel_url( $server_id, $whm_username );

		$site_name  = get_bloginfo( 'name' );
		$subject    = sprintf( __( '[%s] Hosting account setup details', 'zebrabyte-hosting-suite' ), $site_name );

		$ns_list = '';
		if ( ! empty( $nameservers ) ) {
			$filtered = array_filter( $nameservers );
			if ( ! empty( $filtered ) ) {
				$ns_list = '<p><strong>' . esc_html__( 'Nameservers:', 'zebrabyte-hosting-suite' ) . '</strong></p><ul>';
				foreach ( $filtered as $ns ) {
					$ns_list .= '<li>' . esc_html( $ns ) . '</li>';
				}
				$ns_list .= '</ul>';
			}
		}

		$message = '
		<html>
		<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
			<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
				<div style="background:#2271b1;color:#fff;padding:30px;text-align:center;">
					<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Hosting Account Details', 'zebrabyte-hosting-suite' ) . '</h1>
				</div>
				<div style="padding:30px;">
					<p>' . sprintf( esc_html__( 'Your hosting account setup on %s is complete. Below are the details for your new service:', 'zebrabyte-hosting-suite' ), esc_html( $site_name ) ) . '</p>
					<table style="width:100%;border-collapse:collapse;margin:20px 0;">
						<tr><td style="padding:8px 0;font-weight:600;width:140px;">' . esc_html__( 'Domain:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">' . esc_html( $domain ?: '—' ) . '</td></tr>
						<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Plan:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">' . esc_html( $plan ?: '—' ) . '</td></tr>
						<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Server:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">' . esc_html( $server_name ?: '—' ) . '</td></tr>
						<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Server IP:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;"><code>' . esc_html( $server_ip ?: '—' ) . '</code></td></tr>
						<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Cloud Panel URL:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;"><a href="' . esc_url( $cpanel_url ) . '">' . esc_url( $cpanel_url ) . '</a></td></tr>
						<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Username:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">' . esc_html( $whm_username ) . '</td></tr>';

		if ( $password ) {
			$message .= '<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Password:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;"><code>' . esc_html( $password ) . '</code></td></tr>';
		}

		$ip_block = '';
		if ( ! empty( $server_ip ) ) {
			$ip_block = '<p style="font-size:13px;color:#646970;">' . esc_html__( 'Point your domain\'s A record to', 'zebrabyte-hosting-suite' ) . ' <code>' . esc_html( $server_ip ) . '</code> ' . esc_html__( 'if you prefer not to use nameservers.', 'zebrabyte-hosting-suite' ) . '</p>';
		}

		$message .= '	</table>
					<p style="font-size:13px;color:#646970;">' . esc_html__( 'Please save your login details and change your password after first login.', 'zebrabyte-hosting-suite' ) . '</p>' .
					$ns_list .
					$ip_block . '
				</div>
			</div>
		</body>
		</html>';

		$sent = self::send( $user->user_email, $subject, $message );

		if ( class_exists( 'ZebraByte_HS_Activity_Log' ) ) {
			ZebraByte_HS_Activity_Log::log( 'email', sprintf( 'Provisioning email %s to %s for hosting #%d.', $sent ? 'sent' : 'FAILED', $user->user_email, $hosting_id ), $sent ? 'success' : 'error', 0, 0, $user->ID );
		}

		if ( $sent ) {
			update_post_meta( $hosting_id, '_zebrabyte_hs_provisioning_email_sent', true );
			delete_post_meta( $hosting_id, '_zebrabyte_hs_hosting_temp_password' );
		}

		return $sent;
	}

	/**
	 * Send WordPress site provisioning email.
	 *
	 * @param int    $wp_site_id WP Site post ID.
	 * @param string $admin_url  WordPress admin URL.
	 * @param string $admin_user WP admin username.
	 * @param string $admin_pass WP admin password.
	 * @return bool
	 */
	public static function send_wp_provisioning( $wp_site_id, $admin_url, $admin_user, $admin_pass ) {
		if ( ! self::email_type_enabled( 'provisioning' ) ) {
			return true;
		}

		$post = get_post( $wp_site_id );
		if ( ! $post ) {
			return false;
		}

		if ( get_post_meta( $wp_site_id, '_zebrabyte_hs_wp_provisioning_email_sent', true ) ) {
			return true;
		}

		$user = get_user_by( 'id', $post->post_author );
		if ( ! $user || empty( $user->user_email ) ) {
			return false;
		}

		$site_name  = get_bloginfo( 'name' );
		$subject    = sprintf( __( '[%s] WordPress site setup details', 'zebrabyte-hosting-suite' ), $site_name );
		$site_url   = get_post_meta( $wp_site_id, '_zebrabyte_hs_wp_site_url', true );
		$domain     = get_post_meta( $wp_site_id, 'zebrabyte_hs_wp_domain', true );
		$hosting_id = get_post_meta( $wp_site_id, '_zebrabyte_hs_hosting_product_id', true );
		$plan_name  = $hosting_id ? get_the_title( $hosting_id ) : get_the_title( $wp_site_id );

		$server_id   = get_post_meta( $wp_site_id, 'zebrabyte_hs_server_id', true );
		$server_ip   = $server_id ? get_post_meta( $server_id, '_zebrabyte_hs_server_ip', true ) : '';
		$server_ns   = $server_id ? get_post_meta( $server_id, '_zebrabyte_hs_server_nameservers', true ) : array();
		$nameservers = is_array( $server_ns ) && ! empty( array_filter( $server_ns ) ) ? $server_ns : get_option( 'zebrabyte_hs_enom_default_nameservers', array() );

		$ns_list = '';
		if ( ! empty( $nameservers ) ) {
			$filtered = array_filter( $nameservers );
			if ( ! empty( $filtered ) ) {
				$ns_list = '<p><strong>' . esc_html__( 'Nameservers:', 'zebrabyte-hosting-suite' ) . '</strong></p><ul>';
				foreach ( $filtered as $ns ) {
					$ns_list .= '<li>' . esc_html( $ns ) . '</li>';
				}
				$ns_list .= '</ul>';
			}
		}

		$ip_block = '';
		if ( ! empty( $server_ip ) ) {
			$ip_block = '<p style="font-size:13px;color:#646970;">' . esc_html__( 'Point your domain\'s A record to', 'zebrabyte-hosting-suite' ) . ' <code>' . esc_html( $server_ip ) . '</code> ' . esc_html__( 'if you prefer not to use nameservers.', 'zebrabyte-hosting-suite' ) . '</p>';
		}

		$message = '
		<html>
		<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
			<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
				<div style="background:#2271b1;color:#fff;padding:30px;text-align:center;">
					<h1 style="margin:0;font-size:22px;">' . esc_html__( 'WordPress Site Details', 'zebrabyte-hosting-suite' ) . '</h1>
				</div>
				<div style="padding:30px;">
					<p>' . sprintf( esc_html__( 'Your WordPress site setup on %s is complete. Below are your configuration details:', 'zebrabyte-hosting-suite' ), esc_html( $site_name ) ) . '</p>
					<table style="width:100%;border-collapse:collapse;margin:20px 0;">
						<tr><td style="padding:8px 0;font-weight:600;width:140px;">' . esc_html__( 'Plan:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">' . esc_html( $plan_name ) . '</td></tr>
						<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Domain:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;"><a href="' . esc_url( $site_url ) . '">' . esc_html( $domain ) . '</a></td></tr>';

		if ( $server_ip ) {
			$message .= '<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Server IP:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;"><code>' . esc_html( $server_ip ) . '</code></td></tr>';
		}

		$message .= '
						<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Admin URL:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;"><a href="' . esc_url( $admin_url ) . '">' . esc_url( $admin_url ) . '</a></td></tr>
						<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Username:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">' . esc_html( $admin_user ) . '</td></tr>
						<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Password:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;"><code>' . esc_html( $admin_pass ) . '</code></td></tr>
					</table>
					<p style="font-size:13px;color:#646970;">' . esc_html__( 'Please save your login details and change your password after first login.', 'zebrabyte-hosting-suite' ) . '</p>' .
					$ns_list .
					$ip_block . '
				</div>
			</div>
		</body>
		</html>';

		$sent = self::send( $user->user_email, $subject, $message );

		if ( class_exists( 'ZebraByte_HS_Activity_Log' ) ) {
			ZebraByte_HS_Activity_Log::log( 'email', sprintf( 'WP provisioning email %s to %s for WP site #%d.', $sent ? 'sent' : 'FAILED', $user->user_email, $wp_site_id ), $sent ? 'success' : 'error', 0, 0, $user->ID );
		}

		if ( $sent ) {
			update_post_meta( $wp_site_id, '_zebrabyte_hs_wp_provisioning_email_sent', true );
		}

		return $sent;
	}

	/**
	 * Send suspension notice when subscription goes on-hold.
	 *
	 * @param ZebraByte_HS_Subscription $subscription
	 * @return bool
	 */
	public static function send_suspension( $subscription ) {
		$user = get_user_by( 'id', $subscription->get_customer_id() );
		if ( ! $user || empty( $user->user_email ) ) {
			return false;
		}

		$sub_id  = $subscription->get_id();
		if ( get_post_meta( $sub_id, '_zebrabyte_hs_suspension_email_sent', true ) ) {
			return true;
		}

		$site_name = get_bloginfo( 'name' );
		$subject   = sprintf( __( '[%s] Update required: Hosting service status', 'zebrabyte-hosting-suite' ), $site_name );

		$message = '
		<html>
		<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
			<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
				<div style="background:#646970;color:#fff;padding:30px;text-align:center;">
					<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Billing Update Notice', 'zebrabyte-hosting-suite' ) . '</h1>
				</div>
				<div style="padding:30px;">
					<p>' . esc_html__( 'Your hosting subscription is currently inactive due to a renewal billing issue.', 'zebrabyte-hosting-suite' ) . '</p>
					<p>' . esc_html__( 'To resume your hosting service, please update your billing details and process the renewal.', 'zebrabyte-hosting-suite' ) . '</p>
					<p style="font-size:13px;color:#646970;">' . esc_html__( 'Inactive accounts are scheduled for automatic retirement after a grace period of 30 days.', 'zebrabyte-hosting-suite' ) . '</p>
				</div>
			</div>
		</body>
		</html>';

		$sent = self::send( $user->user_email, $subject, $message );

		if ( class_exists( 'ZebraByte_HS_Activity_Log' ) ) {
			ZebraByte_HS_Activity_Log::log( 'email', sprintf( 'Suspension email %s to %s for subscription #%d.', $sent ? 'sent' : 'FAILED', $user->user_email, $sub_id ), $sent ? 'success' : 'error', $sub_id, 0, $user->ID );
		}

		if ( $sent ) {
			update_post_meta( $sub_id, '_zebrabyte_hs_suspension_email_sent', true );
		}

		return $sent;
	}

	/**
	 * Send termination notice — 30-day warning when subscription cancelled.
	 *
	 * @param ZebraByte_HS_Subscription $subscription
	 * @return bool
	 */
	public static function send_termination_notice( $subscription ) {
		$user = get_user_by( 'id', $subscription->get_customer_id() );
		if ( ! $user || empty( $user->user_email ) ) {
			return false;
		}

		$sub_id = $subscription->get_id();
		if ( get_post_meta( $sub_id, '_zebrabyte_hs_termination_notice_sent', true ) ) {
			return true;
		}

		$end_date   = $subscription->get_date( 'end' ) ?: __( 'soon', 'zebrabyte-hosting-suite' );
		$site_name  = get_bloginfo( 'name' );
		$subject    = sprintf( __( '[%s] Action required: Hosting subscription status', 'zebrabyte-hosting-suite' ), $site_name );

		$message = '
		<html>
		<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
			<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
				<div style="background:#646970;color:#fff;padding:30px;text-align:center;">
					<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Subscription Expiry Advisory', 'zebrabyte-hosting-suite' ) . '</h1>
				</div>
				<div style="padding:30px;">
					<p>' . esc_html__( 'Your hosting subscription has been marked for cancellation.', 'zebrabyte-hosting-suite' ) . '</p>
					<p>' . sprintf( esc_html__( 'Your hosting service and associated data are scheduled to be retired on or after %s.', 'zebrabyte-hosting-suite' ), esc_html( $end_date ) ) . '</p>
					<p>' . esc_html__( 'Please retrieve any needed backup data from your panel before this date.', 'zebrabyte-hosting-suite' ) . '</p>
					<p style="font-size:13px;color:#646970;">' . esc_html__( 'If you wish to renew or reactivate your subscription, please reach out to our team.', 'zebrabyte-hosting-suite' ) . '</p>
				</div>
			</div>
		</body>
		</html>';

		$sent = self::send( $user->user_email, $subject, $message );

		if ( class_exists( 'ZebraByte_HS_Activity_Log' ) ) {
			ZebraByte_HS_Activity_Log::log( 'email', sprintf( 'Termination notice email %s to %s for subscription #%d.', $sent ? 'sent' : 'FAILED', $user->user_email, $sub_id ), $sent ? 'success' : 'error', $sub_id, 0, $user->ID );
		}

		if ( $sent ) {
			update_post_meta( $sub_id, '_zebrabyte_hs_termination_notice_sent', true );
		}

		return $sent;
	}

	/**
	 * Send termination email when WHM account removed.
	 *
	 * @param ZebraByte_HS_Subscription $subscription
	 * @return bool
	 */
	public static function send_terminated( $subscription ) {
		$user = get_user_by( 'id', $subscription->get_customer_id() );
		if ( ! $user || empty( $user->user_email ) ) {
			return false;
		}

		$sub_id = $subscription->get_id();
		if ( get_post_meta( $sub_id, '_zebrabyte_hs_terminated_email_sent', true ) ) {
			return true;
		}

		$site_name = get_bloginfo( 'name' );
		$subject   = sprintf( __( '[%s] Hosting account retired', 'zebrabyte-hosting-suite' ), $site_name );

		$message = '
		<html>
		<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
			<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
				<div style="background:#646970;color:#fff;padding:30px;text-align:center;">
					<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Hosting Service Retired', 'zebrabyte-hosting-suite' ) . '</h1>
				</div>
				<div style="padding:30px;">
					<p>' . esc_html__( 'Your hosting service has been retired.', 'zebrabyte-hosting-suite' ) . '</p>
					<p>' . esc_html__( 'All files and databases associated with this hosting account have been removed from the server.', 'zebrabyte-hosting-suite' ) . '</p>
					<p style="font-size:13px;color:#646970;">' . esc_html__( 'If you have any questions or require assistance, please contact support.', 'zebrabyte-hosting-suite' ) . '</p>
				</div>
			</div>
		</body>
		</html>';

		$sent = self::send( $user->user_email, $subject, $message );

		if ( class_exists( 'ZebraByte_HS_Activity_Log' ) ) {
			ZebraByte_HS_Activity_Log::log( 'email', sprintf( 'Terminated email %s to %s for subscription #%d.', $sent ? 'sent' : 'FAILED', $user->user_email, $sub_id ), $sent ? 'success' : 'error', $sub_id, 0, $user->ID );
		}

		if ( $sent ) {
			update_post_meta( $sub_id, '_zebrabyte_hs_terminated_email_sent', true );
		}
		return $sent;
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------


	/**
	 * Render an email template with variable substitution.
	 *
	 * Checks for a custom template in settings. Falls back to empty string
	 * (caller uses hardcoded default).
	 *
	 * @param string $type  provisioning|suspension|termination_notice|terminated|reminder|deletion_warning
	 * @param string $part  subject|body
	 * @param array  $data  Associative array of {{var}} => value.
	 * @return string  Rendered template or empty string if no custom template.
	 */
	public static function render_template( $type, $part, array $data = array() ) {
		if ( ! class_exists( 'ZebraByte_HS_Settings' ) ) {
			return '';
		}

		$options = get_option( 'zebrabyte_hs_settings_group', array() );
		$key     = "email_{$part}_{$type}";
		$template = isset( $options[ $key ] ) ? trim( $options[ $key ] ) : '';

		if ( empty( $template ) ) {
			return '';
		}

		// Replace {{var}} placeholders with data values.
		$search = array();
		$replace = array();
		foreach ( $data as $var => $value ) {
			$search[]  = '{{' . $var . '}}';
			$replace[] = $value;
		}

		return str_replace( $search, $replace, $template );
	}

	/**
	 * Send renewal reminder email.
	 *
	 * @param array $data  Template data with display_name, renewal_date, amount.
	 * @return bool
	 */
	public static function send_reminder( $data ) {
		if ( ! self::email_type_enabled( 'reminder' ) ) {
			return true;
		}

		$user = get_user_by( 'id', isset( $data['user_id'] ) ? (int) $data['user_id'] : 0 );
		if ( ! $user || empty( $user->user_email ) ) {
			return false;
		}

		$site_name  = get_bloginfo( 'name' );
		$default_subject = sprintf(
			/* translators: %s: site name */
			__( 'Upcoming renewal notice — %s', 'zebrabyte-hosting-suite' ),
			$site_name
		);

		$default_message = sprintf(
			/* translators: 1: display name 2: renewal date 3: amount */
			__( "Hi %1\$s,\n\nThis is a friendly reminder that your subscription renews on %2\$s for %3\$s.\n\nIf you have any questions, please contact us.\n\nThank you!", 'zebrabyte-hosting-suite' ),
			$data['display_name'] ?? $user->display_name,
			$data['renewal_date'] ?? '',
			wp_strip_all_tags( $data['amount'] ?? '' )
		);

		// Try custom template.
		$subject = self::render_template( 'reminder', 'subject', $data );
		$body    = self::render_template( 'reminder', 'body', $data );

		if ( empty( $subject ) ) {
			$subject = $default_subject;
		}
		if ( empty( $body ) ) {
			// Convert plain-text default to professional HTML.
			$body = '<html>
			<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
				<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
					<div style="background:#2271b1;color:#fff;padding:30px;text-align:center;">
						<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Subscription Renewal Reminder', 'zebrabyte-hosting-suite' ) . '</h1>
					</div>
					<div style="padding:30px;">
						<p>' . sprintf( esc_html__( 'Hi %s,', 'zebrabyte-hosting-suite' ), esc_html( $data['display_name'] ?? $user->display_name ) ) . '</p>
						<p>' . sprintf( esc_html__( 'This is a friendly reminder that your subscription renews on %1$s for %2$s.', 'zebrabyte-hosting-suite' ), esc_html( $data['renewal_date'] ?? '' ), esc_html( wp_strip_all_tags( $data['amount'] ?? '' ) ) ) . '</p>
						<p style="font-size:13px;color:#646970;">' . esc_html__( 'If you have any questions or require assistance, please contact us.', 'zebrabyte-hosting-suite' ) . '</p>
					</div>
				</div>
			</body>
			</html>';
		}

		$sent = self::send( $user->user_email, $subject, $body );

		if ( class_exists( 'ZebraByte_HS_Activity_Log' ) ) {
			ZebraByte_HS_Activity_Log::log( 'email', sprintf( 'Reminder email %s to %s (renewal: %s).', $sent ? 'sent' : 'FAILED', $user->user_email, $data['renewal_date'] ?? '' ), $sent ? 'success' : 'error', $data['subscription_id'] ?? 0, 0, $user->ID );
		}

		return $sent;
	}

	/**
	 * Send final deletion warning email before hosting is terminated.
	 *
	 * @param ZebraByte_HS_Subscription $subscription
	 * @param int                    $days_left
	 * @return bool
	 */
	public static function send_deletion_warning( $subscription, $days_left ) {
		if ( ! self::email_type_enabled( 'deletion_warning' ) ) {
			return true;
		}

		$user = get_user_by( 'id', $subscription->get_customer_id() );
		if ( ! $user || empty( $user->user_email ) ) {
			return false;
		}

		$sub_id = $subscription->get_id();
		if ( ZebraByte_HS_Subscription_DB::get_meta( $sub_id, '_zebrabyte_hs_deletion_warning_sent', true ) ) {
			return true;
		}

		$terminate_after = ZebraByte_HS_Subscription_DB::get_meta( $sub_id, '_zebrabyte_hs_terminate_after', true );
		$termination_date = $terminate_after ? date_i18n( get_option( 'date_format' ), strtotime( $terminate_after ) ) : __( 'soon', 'zebrabyte-hosting-suite' );

		$site_name = get_bloginfo( 'name' );
		$default_subject = sprintf(
			/* translators: %s: site name */
			__( 'Important advisory: Hosting data retention status — %s', 'zebrabyte-hosting-suite' ),
			$site_name
		);

		$default_message = sprintf(
			/* translators: 1: display name 2: days left 3: termination date */
			__( "Hi %1\$s,\n\nThis is a notice regarding your inactive hosting service. The data retention period is ending. To retain your service and data, please review your subscription status.\n\nFiles and database backups are scheduled to be removed in %2\$d days on %3\$s.\n\nIf you have any questions, please contact support.\n\nThank you!", 'zebrabyte-hosting-suite' ),
			$user->display_name,
			$days_left,
			$termination_date
		);

		$data = array(
			'site_name'        => $site_name,
			'display_name'     => $user->display_name,
			'termination_date' => $termination_date,
			'days_left'        => $days_left,
		);

		// Try custom template.
		$subject = self::render_template( 'deletion_warning', 'subject', $data );
		$body    = self::render_template( 'deletion_warning', 'body', $data );

		if ( empty( $subject ) ) {
			$subject = $default_subject;
		}
		if ( empty( $body ) ) {
			// Convert plain-text default to HTML.
			$body = '<html>
			<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
				<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
					<div style="background:#646970;color:#fff;padding:30px;text-align:center;">
						<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Data Retention Advisory', 'zebrabyte-hosting-suite' ) . '</h1>
					</div>
					<div style="padding:30px;">
						<p>' . sprintf( esc_html__( 'Hi %s,', 'zebrabyte-hosting-suite' ), esc_html( $user->display_name ) ) . '</p>
						<p>' . sprintf( esc_html__( 'This is a notice regarding your inactive hosting service. The data retention period is ending. Files and database backups are scheduled to be removed in %1$s days on %2$s.', 'zebrabyte-hosting-suite' ), esc_html( $days_left ), esc_html( $termination_date ) ) . '</p>
						<p><strong>' . esc_html__( 'To retain your service and data, please review and renew your subscription.', 'zebrabyte-hosting-suite' ) . '</strong></p>
						<p style="font-size:13px;color:#646970;">' . esc_html__( 'If you have any questions, please contact support.', 'zebrabyte-hosting-suite' ) . '</p>
					</div>
				</div>
			</body>
			</html>';
		}

		$sent = self::send( $user->user_email, $subject, $body );

		if ( class_exists( 'ZebraByte_HS_Activity_Log' ) ) {
			ZebraByte_HS_Activity_Log::log( 'email', sprintf( 'Deletion warning email %s to %s for subscription #%d.', $sent ? 'sent' : 'FAILED', $user->user_email, $sub_id ), $sent ? 'success' : 'error', $sub_id, 0, $user->ID );
		}

		if ( $sent ) {
			ZebraByte_HS_Subscription_DB::update_meta( $sub_id, '_zebrabyte_hs_deletion_warning_sent', gmdate( 'Y-m-d H:i:s' ) );
		}

		return $sent;
	}

	// -------------------------------------------------------------------------
	// Default template getters
	// -------------------------------------------------------------------------

	/**
	 * Get default subject for an email type.
	 *
	 * @param string $type  provisioning|suspension|termination_notice|terminated|reminder|deletion_warning
	 * @return string
	 */
	public static function get_default_subject( $type ) {
		$site_name = '{{site_name}}';
		switch ( $type ) {
			case 'provisioning':
				return sprintf( __( '[%s] Hosting account setup details', 'zebrabyte-hosting-suite' ), $site_name );
			case 'suspension':
				return sprintf( __( '[%s] Update required: Hosting service status', 'zebrabyte-hosting-suite' ), $site_name );
			case 'termination_notice':
				return sprintf( __( '[%s] Action required: Hosting subscription status', 'zebrabyte-hosting-suite' ), $site_name );
			case 'terminated':
				return sprintf( __( '[%s] Hosting account retired', 'zebrabyte-hosting-suite' ), $site_name );
			case 'reminder':
				return sprintf( __( 'Upcoming renewal notice — %s', 'zebrabyte-hosting-suite' ), $site_name );
			case 'deletion_warning':
				return sprintf( __( 'Important advisory: Hosting data retention status — %s', 'zebrabyte-hosting-suite' ), $site_name );
		}
		return '';
	}

	/**
	 * Get default HTML body for an email type.
	 *
	 * Returns the full HTML template with {{var}} placeholders.
	 *
	 * @param string $type  provisioning|suspension|termination_notice|terminated|reminder|deletion_warning
	 * @return string
	 */
	public static function get_default_body( $type ) {
		switch ( $type ) {
			case 'provisioning':
				return '<html>
			<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
				<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
					<div style="background:#2271b1;color:#fff;padding:30px;text-align:center;">
						<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Hosting Account Details', 'zebrabyte-hosting-suite' ) . '</h1>
					</div>
					<div style="padding:30px;">
						<p>' . sprintf( esc_html__( 'Your hosting account setup on %s is complete. Below are the details for your new service:', 'zebrabyte-hosting-suite' ), '{{site_name}}' ) . '</p>
						<table style="width:100%;border-collapse:collapse;margin:20px 0;">
							<tr><td style="padding:8px 0;font-weight:600;width:140px;">' . esc_html__( 'Domain:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">{{domain}}</td></tr>
							<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Plan:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">{{plan}}</td></tr>
							<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Server:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">{{server_name}}</td></tr>
							<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Server IP:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;"><code>{{server_ip}}</code></td></tr>
							<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Cloud Panel URL:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">{{cpanel_url}}</td></tr>
							<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Username:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;">{{username}}</td></tr>
							<tr><td style="padding:8px 0;font-weight:600;">' . esc_html__( 'Password:', 'zebrabyte-hosting-suite' ) . '</td><td style="padding:8px 0;"><code>{{password}}</code></td></tr>
						</table>
						<p style="font-size:13px;color:#646970;">' . esc_html__( 'Please save your login details and change your password after first login.', 'zebrabyte-hosting-suite' ) . '</p>
						<p><strong>' . esc_html__( 'Nameservers:', 'zebrabyte-hosting-suite' ) . '</strong></p>
						<p>{{nameservers}}</p>
					</div>
				</div>
			</body>
			</html>';

			case 'suspension':
				return '<html>
			<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
				<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
					<div style="background:#646970;color:#fff;padding:30px;text-align:center;">
						<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Billing Update Notice', 'zebrabyte-hosting-suite' ) . '</h1>
					</div>
					<div style="padding:30px;">
						<p>' . esc_html__( 'Your hosting subscription is currently inactive due to a renewal billing issue.', 'zebrabyte-hosting-suite' ) . '</p>
						<p>' . esc_html__( 'To resume your hosting service, please update your billing details and process the renewal.', 'zebrabyte-hosting-suite' ) . '</p>
						<p style="font-size:13px;color:#646970;">' . esc_html__( 'Inactive accounts are scheduled for automatic retirement after a grace period of', 'zebrabyte-hosting-suite' ) . ' {{grace_period}} ' . esc_html__( 'days.', 'zebrabyte-hosting-suite' ) . '</p>
					</div>
				</div>
			</body>
			</html>';

			case 'termination_notice':
				return '<html>
			<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
				<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
					<div style="background:#646970;color:#fff;padding:30px;text-align:center;">
						<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Subscription Expiry Advisory', 'zebrabyte-hosting-suite' ) . '</h1>
					</div>
					<div style="padding:30px;">
						<p>' . esc_html__( 'Your hosting subscription has been marked for cancellation.', 'zebrabyte-hosting-suite' ) . '</p>
						<p>' . esc_html__( 'Your hosting service and associated data are scheduled to be retired on or after', 'zebrabyte-hosting-suite' ) . ' {{end_date}}.</p>
						<p>' . esc_html__( 'Please retrieve any needed backup data from your panel before this date.', 'zebrabyte-hosting-suite' ) . '</p>
						<p style="font-size:13px;color:#646970;">' . esc_html__( 'If you wish to renew or reactivate your subscription, please reach out to our team.', 'zebrabyte-hosting-suite' ) . '</p>
					</div>
				</div>
			</body>
			</html>';

			case 'terminated':
				return '<html>
			<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
				<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
					<div style="background:#646970;color:#fff;padding:30px;text-align:center;">
						<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Hosting Service Retired', 'zebrabyte-hosting-suite' ) . '</h1>
					</div>
					<div style="padding:30px;">
						<p>' . esc_html__( 'Your hosting service has been retired.', 'zebrabyte-hosting-suite' ) . '</p>
						<p>' . esc_html__( 'All files and databases associated with this hosting account have been removed from the server.', 'zebrabyte-hosting-suite' ) . '</p>
						<p style="font-size:13px;color:#646970;">' . esc_html__( 'If you have any questions or require assistance, please contact support.', 'zebrabyte-hosting-suite' ) . '</p>
					</div>
				</div>
			</body>
			</html>';

			case 'reminder':
				return '<html>
			<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
				<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
					<div style="background:#2271b1;color:#fff;padding:30px;text-align:center;">
						<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Subscription Renewal Reminder', 'zebrabyte-hosting-suite' ) . '</h1>
					</div>
					<div style="padding:30px;">
						<p>' . esc_html__( 'Hi {{display_name}},', 'zebrabyte-hosting-suite' ) . '</p>
						<p>' . sprintf( esc_html__( 'This is a friendly reminder that your subscription renews on %1$s for %2$s.', 'zebrabyte-hosting-suite' ), '{{renewal_date}}', '{{amount}}' ) . '</p>
						<p style="font-size:13px;color:#646970;">' . esc_html__( 'If you have any questions or require assistance, please contact us.', 'zebrabyte-hosting-suite' ) . '</p>
					</div>
				</div>
			</body>
			</html>';

			case 'deletion_warning':
				return '<html>
			<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;padding:20px;color:#1d2327;">
				<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
					<div style="background:#646970;color:#fff;padding:30px;text-align:center;">
						<h1 style="margin:0;font-size:22px;">' . esc_html__( 'Data Retention Advisory', 'zebrabyte-hosting-suite' ) . '</h1>
					</div>
					<div style="padding:30px;">
						<p>' . esc_html__( 'Hi {{display_name}},', 'zebrabyte-hosting-suite' ) . '</p>
						<p>' . sprintf( esc_html__( 'This is a notice regarding your inactive hosting service. The data retention period is ending. Files and database backups are scheduled to be removed in %s days on %s.', 'zebrabyte-hosting-suite' ), '{{days_left}}', '{{termination_date}}' ) . '</p>
						<p><strong>' . esc_html__( 'To retain your service and data, please review and renew your subscription.', 'zebrabyte-hosting-suite' ) . '</strong></p>
						<p style="font-size:13px;color:#646970;">' . esc_html__( 'If you have any questions, please contact support.', 'zebrabyte-hosting-suite' ) . '</p>
					</div>
				</div>
			</body>
			</html>';

		}
		return '';
	}

	/**
	 * Check if a specific email type is enabled.
	 *
	 * @param string $type  provisioning|suspension|termination_notice|terminated|reminder|deletion_warning
	 * @return bool
	 */
	private static function email_type_enabled( $type ) {
		return class_exists( 'ZebraByte_HS_Settings' ) && ZebraByte_HS_Settings::is_email_enabled( $type );
	}

	/**
	 * Send an HTML email.
	 *
	 * @param string $to      Recipient email.
	 * @param string $subject Subject line.
	 * @param string $message HTML body.
	 * @return bool
	 */
	private static function send( $to, $subject, $message ) {
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
		);
		return wp_mail( $to, $subject, $message, $headers );
	}

	/**
	 * Generate a one-time Cloud Panel login URL.
	 *
	 * @param int    $server_id    Server post ID.
	 * @param string $whm_username Cloud Panel username.
	 * @return string
	 */
	private static function generate_cpanel_url( $server_id, $whm_username ) {
		if ( ! $server_id || ! $whm_username ) {
			return '';
		}

		$api_user = get_post_meta( $server_id, '_zebrabyte_hs_whm_user_id', true );
		$api_token = get_post_meta( $server_id, '_zebrabyte_hs_whm_token', true );
		$whm_host  = get_post_meta( $server_id, '_zebrabyte_hs_whm_host', true );

		if ( empty( $api_user ) || empty( $api_token ) || empty( $whm_host ) ) {
			return '';
		}

		$query = http_build_query( array(
			'api.version' => 1,
			'user'        => $whm_username,
			'service'     => 'cpaneld',
		) );

		$clean_host = preg_replace( '#^https?://#i', '', trim( $whm_host ) );
		$clean_host = rtrim( $clean_host, '/' );
		$url        = "https://{$clean_host}:2087/json-api/create_user_session?{$query}";

		$response = wp_remote_get( $url, array(
			'headers'  => array( 'Authorization' => "WHM {$api_user}:{$api_token}" ),
			'sslverify' => true,
			'timeout'   => 15,
		) );

		if ( is_wp_error( $response ) ) {
			return '';
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		return isset( $body['data']['url'] ) ? $body['data']['url'] : '';
	}
}
