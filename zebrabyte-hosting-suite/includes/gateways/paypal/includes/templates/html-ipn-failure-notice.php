<?php
/**
 * Template for admin notice reporting fatal errors during PayPal IPN processing.
 *
 * @package    ZebraByte Cloud Hosting Solution
 * @subpackage Gateways/PayPal
 * @var string $last_ipn_error
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p>
	<?php printf(
		esc_html__( 'A fatal error has occurred while processing a recent subscription payment with PayPal. Please %1$sopen a new ticket at WooCommerce Support%3$s immediately to get this resolved. %2$sLearn more &raquo;%3$s', 'zebrabyte-hosting-suite' ),
		'<a href="https://woocommerce.com/my-account/marketplace-ticket-form/" target="_blank">',
		'<a href="https://docs.woocommerce.com/document/debug-subscriptions-paypal-ipn-issues/#section-1">',
		'</a>'
	); ?>
</p>
<p>
	<?php printf(
		esc_html__( 'To resolve this as quickly as possible, please create a %1$stemporary administrator account%3$s with the user email woologin@woocommerce.com and share the credentials with us via %2$sQuickForget.com%3$s.', 'zebrabyte-hosting-suite' ),
		'<a href="https://docs.woocommerce.com/document/create-new-admin-account-wordpress/" target="_blank">',
		'<a href="https://quickforget.com/" target="_blank">',
		'</a>'
	); ?>
</p>
<?php esc_html_e( 'Last recorded error:', 'zebrabyte-hosting-suite' ); ?>
<code><?php echo esc_html( $last_ipn_error ); ?></code>
<p>
	<?php printf(
		esc_html__( 'To see the full error, view the %1$s log file from the %2$sWooCommerce logs screen.%3$s.', 'zebrabyte-hosting-suite' ),
		'<code>' . esc_html( $failed_ipn_log_handle ) . '</code>',
		'<a href="' . esc_url( $log_file_url ) . '">',
		'</a>'
	); ?>
</p>
