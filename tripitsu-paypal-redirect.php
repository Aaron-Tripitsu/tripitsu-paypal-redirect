<?php
/**
 * Plugin Name:       TripItSU PayPal Redirect
 * Plugin URI:        https://tripitsu.com/
 * Description:       Redirects users to a thank you page after a successful PayPal purchase.
 * Version:           1.1.0
 * Author:            TripItSU (Aaron Patty)
 * Author URI:        https://tripitsu.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tripitsu-paypal-redirect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Logs a message to be displayed in the browser console.
 * Only active when WP_DEBUG is true.
 *
 * @param mixed  $message The message or data to log.
 * @param string $type    The type of console message (log, warn, error, group, groupEnd).
 */
function tripitsu_log_to_console( $message, $type = 'log' ) {
	// Only run if WP_DEBUG is defined and true.
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
		return;
	}

	// Initialize the logs array if it doesn't exist.
	if ( ! isset( $GLOBALS['tripitsu_debug_logs'] ) ) {
		$GLOBALS['tripitsu_debug_logs'] = array();

		// Add the hook to print logs in the footer, but only once.
		add_action( 'wp_footer', 'tripitsu_print_debug_logs_to_console' );
		add_action( 'admin_footer', 'tripitsu_print_debug_logs_to_console' );
	}

	$GLOBALS['tripitsu_debug_logs'][] = array(
		'message' => $message,
		'type'    => $type,
	);
}

/**
 * Prints the collected debug messages to the browser's JavaScript console.
 * Hooked into wp_footer/admin_footer.
 */
function tripitsu_print_debug_logs_to_console() {
	if ( empty( $GLOBALS['tripitsu_debug_logs'] ) || ! is_array( $GLOBALS['tripitsu_debug_logs'] ) ) {
		return;
	}

	echo '<script type="text/javascript">';
	echo 'console.groupCollapsed("TripItSU PayPal Redirect Debug");';

	foreach ( $GLOBALS['tripitsu_debug_logs'] as $log ) {
		$js_message = wp_json_encode( $log['message'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		switch ( $log['type'] ) {
			case 'group':
				echo 'console.group(' . $js_message . ');';
				break;
			case 'groupEnd':
				echo 'console.groupEnd();';
				break;
			case 'warn':
				echo 'console.warn(' . $js_message . ');';
				break;
			case 'error':
				echo 'console.error(' . $js_message . ');';
				break;
			default:
				echo 'console.log(' . $js_message . ');';
		}
	}

	echo 'console.groupEnd();';
	echo '</script>';
}

/**
 * Checks for PayPal success parameters on the homepage and redirects.
 */
function tripitsu_paypal_redirect_after_purchase() {
	tripitsu_log_to_console( 'Plugin function fired: tripitsu_paypal_redirect_after_purchase()', 'group' );

	// Only run this logic on the site's homepage.
	if ( ! is_front_page() && ! is_home() ) {
		tripitsu_log_to_console( 'Not on homepage. Exiting.' );
		tripitsu_log_to_console( null, 'groupEnd' );
		return;
	}

	tripitsu_log_to_console( 'Currently on homepage. Continuing...' );
	tripitsu_log_to_console( array( 'Current GET params' => $_GET ) );
	tripitsu_log_to_console( array( 'Current POST params' => $_POST ) );

	// --- Capture PayPal POST data and prepare it for console logging ---
	// This happens if PayPal PDT is enabled and sends data to the return URL.
	$payload_logs = array();
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// These logs will be printed to the console only when debug mode is on.
		if ( ! empty( $_POST ) ) {
			if ( isset( $_POST['custom'] ) ) {
				$custom_value   = sanitize_text_field( wp_unslash( $_POST['custom'] ) );
				$payload_logs[] = 'console.log("PayPal Custom Value:", ' . wp_json_encode( $custom_value ) . ');';
			}
			if ( isset( $_POST['mc_gross_1'] ) ) {
				$mc_gross_value = sanitize_text_field( wp_unslash( $_POST['mc_gross_1'] ) );
				$payload_logs[] = 'console.log("PayPal mc_gross_1:", ' . wp_json_encode( $mc_gross_value ) . ');';
			}
		}
	}

	// --- PayPal success query parameters check ---
	// Based on the example URL: https://www.tripitsu.com/?payment_key=...&callback_type=success&PayerID=...

	// Check for the presence of all required parameters.
	if ( ! isset( $_GET['payment_key'], $_GET['PayerID'], $_GET['callback_type'] ) ) {
		tripitsu_log_to_console( 'Required PayPal GET params not found. Exiting.', 'warn' );
		tripitsu_log_to_console( null, 'groupEnd' );
		return;
	}

	tripitsu_log_to_console( 'Found required PayPal GET params: payment_key, PayerID, callback_type.' );

	// Specifically check that the callback type indicates success.
	if ( 'success' !== $_GET['callback_type'] ) {
		tripitsu_log_to_console( 'Callback type is not "success". Value is: ' . esc_html( $_GET['callback_type'] ) . '. Exiting.', 'warn' );
		tripitsu_log_to_console( null, 'groupEnd' );
		return;
	}

	tripitsu_log_to_console( 'Callback type is "success". Proceeding with redirect.' );

	// If all conditions are met, redirect to the thank you page,
	// preserving all original query and post parameters from PayPal.
	$thank_you_path = '/thank-you-page';
	$redirect_params = array_merge( $_POST, $_GET );
	$redirect_url    = add_query_arg( $redirect_params, home_url( $thank_you_path ) );

	tripitsu_log_to_console( 'Redirecting to: ' . $redirect_url );
	tripitsu_log_to_console( null, 'groupEnd' );

	// If we have payload logs, print them to the console right before redirecting.
	// You must have "Preserve log" enabled in your browser console to see this.
	if ( ! empty( $payload_logs ) ) {
		echo '<script type="text/javascript">';
		echo 'console.groupCollapsed("TripItSU PayPal Payload");';
		echo implode( "\n", $payload_logs );
		echo 'console.groupEnd();';
		echo '</script>';
		flush(); // Try to send the output to the browser immediately.
	}

	wp_safe_redirect( $redirect_url );
	exit;
}
add_action( 'template_redirect', 'tripitsu_paypal_redirect_after_purchase' );
