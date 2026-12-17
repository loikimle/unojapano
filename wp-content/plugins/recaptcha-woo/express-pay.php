<?php
/**
 * Express payments (Apple Pay / Google Pay / Link) on the block checkout.
 *
 * These cannot carry a reCAPTCHA token, so the check is skipped for them, but only
 * when the skip does not rest on what the request says about itself:
 * - Stripe: skipped after Stripe confirms the payment is from a wallet.
 * - WooPayments: cannot be confirmed, so skipping is an opt-in setting.
 *
 * @package recaptcha-woo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flatten Store API payment_data into key => value, the same way WooCommerce
 * does before handing it to the gateway (sanitize_key, last one wins).
 *
 * @param mixed $payment_data The payment_data parameter of the checkout request.
 * @return array
 */
function rcfwc_flatten_payment_data( $payment_data ) {
	$data = array();
	if ( is_array( $payment_data ) ) {
		foreach ( $payment_data as $item ) {
			if ( is_array( $item ) && isset( $item['key'] ) && is_scalar( $item['key'] ) ) {
				$data[ sanitize_key( $item['key'] ) ] = isset( $item['value'] ) ? $item['value'] : '';
			}
		}
	}
	return $data;
}

/**
 * Whether Stripe itself confirms that a block checkout request pays with a
 * wallet (Apple Pay / Google Pay / Link / Amazon Pay) rather than a plain card.
 *
 * @param array $data Flattened payment_data.
 * @return bool
 */
function rcfwc_stripe_wallet_confirmed( $data ) {
	if ( ! is_callable( array( 'WC_Stripe_API', 'retrieve' ) ) ) {
		return false;
	}
	// Only the fields Stripe's express buttons send. Anything else (a saved card, a checkout session,
	// an existing payment intent...) could be charged instead of the credential checked below.
	$allowed = array( 'payment_method', 'wc-stripe-payment-method', 'wc-stripe-confirmation-token', 'wc-stripe-is-deferred-intent', 'express_payment_type', 'stripe_source', 'payment_request_type' );
	/**
	 * Filters the payment_data keys a Stripe express payment is allowed to contain.
	 *
	 * @since 1.5.1
	 *
	 * @param string[] $allowed Allowed payment_data keys.
	 */
	$allowed = apply_filters( 'rcfwc_stripe_express_allowed_keys', $allowed );
	if ( array_diff( array_keys( $data ), (array) $allowed ) ) {
		return false;
	}
	// Exactly one credential, so the one checked is the one charged.
	$credentials = array_filter( array_intersect_key( $data, array_flip( array( 'wc-stripe-payment-method', 'wc-stripe-confirmation-token', 'stripe_source' ) ) ) );
	$id          = reset( $credentials );
	if ( 1 !== count( $credentials ) || ! is_string( $id ) || ! preg_match( '/^(pm|src|ctoken)_[A-Za-z0-9_]+$/', $id ) ) {
		return false;
	}
	// A confirmation token and a payment method are looked up differently, so the ID has to match its field.
	$is_ctoken = 0 === strpos( $id, 'ctoken_' );
	if ( ( 'wc-stripe-confirmation-token' === key( $credentials ) ) !== $is_ctoken ) {
		return false;
	}
	try {
		if ( $is_ctoken ) {
			$object = WC_Stripe_API::retrieve( 'confirmation_tokens/' . $id );
			$method = ( is_object( $object ) && isset( $object->payment_method_preview ) ) ? $object->payment_method_preview : null;
		} else {
			$method = WC_Stripe_API::retrieve( ( 0 === strpos( $id, 'src_' ) ? 'sources/' : 'payment_methods/' ) . $id );
		}
	} catch ( \Exception $e ) {
		return false;
	}
	if ( ! is_object( $method ) || is_wp_error( $method ) || empty( $method->type ) ) {
		return false;
	}
	if ( 'card' === $method->type ) {
		return ! empty( $method->card->wallet->type ) || ! empty( $method->card->tokenization_method );
	}
	return in_array( $method->type, array( 'link', 'amazon_pay' ), true );
}

add_action( 'init', 'rcfwc_maybe_upgrade' );
/**
 * 1.5.1: express payments through WooPayments no longer skip the reCAPTCHA check by default.
 * Keep the skip on for sites that were already relying on it, so their express checkout keeps working.
 */
function rcfwc_maybe_upgrade() {
	if ( version_compare( (string) get_option( 'rcfwc_version', '0' ), '1.5.1', '>=' ) ) {
		return;
	}
	if ( get_option( 'rcfwc_woo_checkout' ) && false === get_option( 'rcfwc_skip_wcpay_express' ) && rcfwc_is_plugin_active( 'woocommerce-payments/woocommerce-payments.php' ) ) {
		update_option( 'rcfwc_skip_wcpay_express', 1 );
		update_option( 'rcfwc_wcpay_express_notice', 1 );
	}
	update_option( 'rcfwc_version', '1.5.1' );
}

add_action( 'admin_notices', 'rcfwc_wcpay_express_notice' );
/**
 * Notice shown after updating to 1.5.1 on sites where the WooPayments express skip was kept enabled,
 * until it is dismissed or the skip is turned off.
 */
function rcfwc_wcpay_express_notice() {
	if ( ! get_option( 'rcfwc_wcpay_express_notice' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// Nothing left to warn about once the skip has been turned off.
	if ( ! get_option( 'rcfwc_skip_wcpay_express' ) ) {
		delete_option( 'rcfwc_wcpay_express_notice' );
		return;
	}
	if ( isset( $_GET['rcfwc_dismiss_wcpay_notice'], $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'rcfwc_dismiss_wcpay_notice' ) ) {
		delete_option( 'rcfwc_wcpay_express_notice' );
		return;
	}
	$settings_url = admin_url( 'options-general.php?page=recaptcha-woo%2Fadmin-options.php' );
	$dismiss_url  = wp_nonce_url( add_query_arg( 'rcfwc_dismiss_wcpay_notice', '1' ), 'rcfwc_dismiss_wcpay_notice' );
	echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'reCAPTCHA for WooCommerce', 'recaptcha-woo' ) . ':</strong> '
		. esc_html__( 'WooPayments express payments (Apple Pay / Google Pay) on the block checkout skip the reCAPTCHA check, and this cannot be verified, so a bot could use it to avoid the check. It has been left enabled so your express checkout keeps working. You can turn it off under "Payment Methods to Skip".', 'recaptcha-woo' )
		. ' <a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Review setting', 'recaptcha-woo' ) . '</a> | <a href="' . esc_url( $dismiss_url ) . '">' . esc_html__( 'Dismiss', 'recaptcha-woo' ) . '</a></p></div>';
}
