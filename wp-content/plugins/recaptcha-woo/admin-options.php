<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// create custom plugin settings menu
add_action('admin_menu', 'rcfwc_create_menu');
function rcfwc_create_menu() {

	//create new top-level menu
	// The slug is a fixed string (the same value __FILE__ gave), so the settings page URL is unchanged.
	add_submenu_page( 'options-general.php', __( 'reCAPTCHA for WooCommerce', 'recaptcha-woo' ), __( 'reCAPTCHA WooCommerce', 'recaptcha-woo' ), 'manage_options', 'recaptcha-woo/admin-options.php', 'rcfwc_settings_page' );

	//call register settings function
	add_action( 'admin_init', 'rcfwc_register_settings' );
}

/**
 * Whether the current admin request is this plugin's settings page.
 *
 * @return bool
 */
function rcfwc_is_settings_page() {
	global $plugin_page;
	return is_admin() && isset( $plugin_page ) && 'recaptcha-woo/admin-options.php' === $plugin_page;
}

// Register Settings
function rcfwc_register_settings() {
  register_setting( 'rcfwc-settings-group', 'rcfwc_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_secret', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_theme', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_login', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_login_only', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_register', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_register_only', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_reset', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_woo_checkout', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_woo_checkout_pay', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_guest_only', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_woo_login', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_woo_register', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_woo_reset', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_selected_payment_methods', array( 'sanitize_callback' => 'rcfwc_sanitize_payment_methods' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_skip_wcpay_express', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_woo_checkout_pos', array( 'sanitize_callback' => 'sanitize_text_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_scripts_all', array( 'sanitize_callback' => 'sanitize_text_field' ) );
    register_setting( 'rcfwc-settings-group', 'rcfwc_error_message', array( 'sanitize_callback' => 'wp_kses_post' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_whitelist_users', array( 'sanitize_callback' => 'sanitize_text_field' ) );
    register_setting( 'rcfwc-settings-group', 'rcfwc_whitelist_ips', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
  register_setting( 'rcfwc-settings-group', 'rcfwc_cloudflare', array( 'sanitize_callback' => 'sanitize_text_field' ) );
    register_setting( 'rcfwc-settings-group', 'rcfwc_whitelist_agents', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
}

/**
 * Sanitize the "Payment Methods to Skip" setting: a list of payment gateway IDs.
 *
 * @param mixed $value Submitted value.
 * @return string[]
 */
function rcfwc_sanitize_payment_methods( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ), 'strlen' ) );
}

// Keys Updated
add_action('update_option_rcfwc_key', 'rcfwc_keys_updated', 10);
add_action('update_option_rcfwc_secret', 'rcfwc_keys_updated', 10);
function rcfwc_keys_updated() {
	update_option('rcfwc_tested', 'no');
}

/**
 * Enqueue admin scripts
 */
function rcfwc_admin_script_enqueue( $hook ) {
	// Only load on this plugin settings page
	if ( rcfwc_is_settings_page() ) {
		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External script, versioned by Google.
		wp_register_script( 'recaptcha', 'https://www.google.com/recaptcha/api.js?hl=' . get_locale(), array(), null, false );
		wp_enqueue_script( 'recaptcha' );
		wp_enqueue_style( 'rcfwc-admin', plugins_url( 'css/admin.css', __FILE__ ), array(), '1.4.3' );
		wp_enqueue_script( 'rcfwc-admin', plugins_url( 'js/admin.js', __FILE__ ), array(), '1.5.1', true );
	}
}
add_action( 'admin_enqueue_scripts', 'rcfwc_admin_script_enqueue' );
  
// Admin test form to check reCAPTCHA response
function rcfwc_admin_test() {
	?>
	<form action="" method="POST">
	<?php
	if(!empty(get_option('rcfwc_key')) && !empty(get_option('rcfwc_secret'))) {
		wp_nonce_field( 'rcfwc_admin_test', 'rcfwc_admin_test_nonce' );
		// Only treat the test as submitted when it comes from this form.
		$submitted = isset( $_POST['g-recaptcha-response'], $_POST['rcfwc_admin_test_nonce'] )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rcfwc_admin_test_nonce'] ) ), 'rcfwc_admin_test' );
		$check = $submitted ? rcfwc_recaptcha_check() : array();
		$success = '';
		$error = '';
		if(isset($check['success'])) $success = $check['success'];
		if(isset($check['error_code'])) $error = $check['error_code'];
		echo '<br/><div class="rcfwc-test-response-box">';
		if($success != true) {
			echo '<p style="font-weight: 600; font-size: 19px; margin-top: 0; margin-bottom: 0;">' . esc_html__( 'Almost done...', 'recaptcha-woo' ) . '</p>';
		}
		if(!$submitted) {
			echo '<p>'
			. '<span style="color: red; font-weight: bold;">' . esc_html__( 'API keys have been updated. Please test the reCAPTCHA API response below.', 'recaptcha-woo' ) . '</span>'
			. '<br/>'
			. esc_html__( 'reCAPTCHA will not be added to WP login until the test is successfully complete.', 'recaptcha-woo' )
			. '</p>';
		} else {
			if($success == true) {
            	echo '<div class="rcfwc-status-success" style="margin: 0;"><span class="dashicons dashicons-yes-alt"></span> ' . esc_html__( 'Success! reCAPTCHA seems to be working correctly with your API keys.', 'recaptcha-woo' ) . '</div>';
				update_option('rcfwc_tested', 'yes');
			} else {
				if($error == "missing-input-response") {
					echo '<p style="font-weight: bold; color: red;">' . esc_html__( 'Please verify that you are human.', 'recaptcha-woo' ) . '</p>';
				} else {
					echo '<p style="font-weight: bold; color: red;">' . esc_html__( 'Failed! There is an error with your API settings. Please check & update them.', 'recaptcha-woo' ) . '<br/>' . esc_html__( 'Error Code:', 'recaptcha-woo' ) . ' ' . esc_html( $error ) . '</p>';
				}
			}
			if($error) {
				echo '<p style="font-weight: bold;">' . esc_html__( 'Error Message:', 'recaptcha-woo' ) . " " . esc_html__( 'Please verify that you are human.', 'recaptcha-woo' ) . '</p>';
			}
		}
		if($success != true) {
			echo '<div style="margin-left: 0;">';
			rcfwc_field();
			echo '</div><div style="margin-bottom: -20px;"></div>';
			echo '<button type="submit" style="margin-top: 10px; padding: 7px 10px; background: #1c781c; color: #fff; font-size: 15px; font-weight: bold; border: 1px solid #176017; border-radius: 4px; cursor: pointer;">
			' . esc_html__( 'TEST RESPONSE', 'recaptcha-woo' ) . ' <span class="dashicons dashicons-arrow-right-alt"></span>
			</button>';
		}
		echo '</div>';
	}
	?>
	</form>
	<?php
}  

// Show Settings Page
function rcfwc_settings_page() {
?>
<div class="rcfwc-modern-wrap">
    <div class="rcfwc-container">
        <div class="rcfwc-header">
            <h1><?php echo esc_html__( 'reCAPTCHA for WooCommerce', 'recaptcha-woo' ); ?></h1>
            <p><?php echo esc_html__( 'Protect your WooCommerce forms and checkout with Google reCAPTCHA to help prevent spam and abuse.', 'recaptcha-woo' ); ?></p>
        </div>

        <div class="rcfwc-quick-links">
            <div class="links-grid">
                <a href="https://relywp.com/blog/how-to-add-google-recaptcha-to-woocommerce/?utm_source=plugin" target="_blank">
                    <?php echo esc_html__('View Setup Guide', 'recaptcha-woo'); ?>
					<span class="dashicons dashicons-external" style="margin: 2.5px 0 -2.5px 0; font-size: 14px;"></span>
                </a>
                <span style="color: #9ca3af;">•</span>
                <a href="https://wordpress.org/support/plugin/recaptcha-woo/reviews/#new-post" target="_blank">
                    <?php echo esc_html__('Like the plugin? Please leave a review', 'recaptcha-woo'); ?> ⭐️⭐️⭐️⭐️⭐️
                </a>
            </div>
        </div>

        <?php
        if(empty(get_option('rcfwc_tested')) || get_option('rcfwc_tested') != 'yes') {
            rcfwc_admin_test();
        } else {
            echo '<div class="rcfwc-status-success"><span class="dashicons dashicons-yes-alt"></span> ' . esc_html__( 'Success! reCAPTCHA seems to be working correctly with your API keys.', 'recaptcha-woo' ) . '</div>';
        } ?>

        <div class="rcfwc-settings-grid">
            <div class="rcfwc-main-settings">
                <form method="post" action="options.php">
                    <?php settings_fields( 'rcfwc-settings-group' ); ?>
                    <?php do_settings_sections( 'rcfwc-settings-group' ); ?>

                    <div class="rcfwc-card">
                        <div class="rcfwc-card-header">
                            <h2><?php echo esc_html__( 'API Key Settings', 'recaptcha-woo' ); ?></h2>
                        </div>
                        <div class="rcfwc-card-content">
                            <p class="rcfwc-help-text" style="margin-bottom: 20px;">
                                <?php echo esc_html__( 'Get your reCAPTCHA keys from:', 'recaptcha-woo' ); ?> 
                                <a href="https://www.google.com/recaptcha/admin/create" target="_blank">https://www.google.com/recaptcha/admin/create</a>
                            </p>
                            <p class="rcfwc-help-text" style="margin-bottom: 20px;">
                                <?php echo esc_html__( 'Currently reCAPTCHA v2 ("challenge") is the only version supported.', 'recaptcha-woo' ); ?>
							</p>
							<p class="rcfwc-help-text">
								<?php echo esc_html__( 'When creating your API key, enable the "Challenge v2" option.', 'recaptcha-woo' ); ?>
                            </p>

                            <?php
                            $rcfwc_const_site   = ( defined( 'RECAPTCHA_WOO_SITE_KEY' ) && RECAPTCHA_WOO_SITE_KEY );
                            $rcfwc_const_secret = ( defined( 'RECAPTCHA_WOO_SECRET_KEY' ) && RECAPTCHA_WOO_SECRET_KEY );
                            if ( $rcfwc_const_site || $rcfwc_const_secret ) { ?>
                                <p class="rcfwc-help-text" style="color:#92400e;background:#fef3c7;border:1px solid #fde68a;padding:10px;border-radius:6px;">
                                    <?php echo wp_kses_post( __( 'API keys are currently being loaded from <code>wp-config.php</code> constants (<code>RECAPTCHA_WOO_SITE_KEY</code> / <code>RECAPTCHA_WOO_SECRET_KEY</code>). Values entered below will be ignored.', 'recaptcha-woo' ) ); ?>
                                </p>
                            <?php } ?>

                            <div class="rcfwc-form-group">
                                <label class="rcfwc-form-label"><?php echo esc_html__( 'Site Key / ID', 'recaptcha-woo' ); ?></label>
                                <?php if ( $rcfwc_const_site ) { ?>
                                <input type="text" class="rcfwc-form-input" value="<?php echo esc_attr( get_option('rcfwc_key') ); ?>" disabled />
                                <?php } else { ?>
                                <input type="text" name="rcfwc_key" class="rcfwc-form-input" value="<?php echo esc_attr( get_option('rcfwc_key') ); ?>" />
                                <?php } ?>
                            </div>

                            <div class="rcfwc-form-group">
                                <label class="rcfwc-form-label"><?php echo esc_html__( 'Secret Key', 'recaptcha-woo' ); ?></label>
                                <?php if ( $rcfwc_const_secret ) { ?>
                                <input type="text" class="rcfwc-form-input" value="" placeholder="<?php esc_attr_e( 'Defined in wp-config.php', 'recaptcha-woo' ); ?>" disabled />
                                <?php } else { ?>
                                <input type="text" name="rcfwc_secret" class="rcfwc-form-input" value="<?php echo esc_attr( get_option('rcfwc_secret') ); ?>" />
                                <?php } ?>
                            </div>

                            <?php
                            if ( ! $rcfwc_const_site || ! $rcfwc_const_secret ) :
                            ?>
                            <div style="max-width: 760px; margin: 4px 0 20px 0;">
                                <a href="#" id="rcfwc-wpconfig-toggle" style="color:#2271b1; text-decoration:none; font-size:13px;">
                                    <?php echo esc_html__( 'Optional: Define keys in wp-config.php', 'recaptcha-woo' ); ?>
                                    <span class="dashicons dashicons-arrow-down-alt2" style="vertical-align: text-bottom; font-size: 12px; display: inline-block; margin-bottom: -7px; width: 15px;"></span>
                                </a>
                                <div id="rcfwc-wpconfig-details" style="display:none; margin-top:8px;">
                                    <p class="rcfwc-help-text">
                                        <?php echo esc_html__( 'You can optionally define your API keys in your wp-config.php file so the keys are not stored in the database.', 'recaptcha-woo' ); ?>
                                    </p>
                                    <p class="rcfwc-help-text">
                                        <?php echo esc_html__( 'To do this, add the following lines to your wp-config.php file before the line that says "/* That\'s all, stop editing! Happy publishing. */":', 'recaptcha-woo' ); ?>
                                    </p>
                                    <code style="background:#f9f9f9; border:1px solid #e1e1e1; padding:10px; display:inline-block; font-size:12px; line-height:1.8;">
                                        define('RECAPTCHA_WOO_SITE_KEY', 'YOUR_SITE_KEY');<br/>
                                        define('RECAPTCHA_WOO_SECRET_KEY', 'YOUR_SECRET_KEY');
                                    </code>
                                    <p class="rcfwc-help-text" style="margin-top:8px;">
                                        <?php echo esc_html__( 'Warning: This is not required. Only do this if you are comfortable editing wp-config.php. If you define the keys here, they will override the settings above.', 'recaptcha-woo' ); ?>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="rcfwc-form-group">
                                <label class="rcfwc-form-label"><?php echo esc_html__( 'reCAPTCHA Theme', 'recaptcha-woo' ); ?></label>
                                <select name="rcfwc_theme" class="rcfwc-form-select">
                                    <option value="light"<?php if(!get_option('rcfwc_theme') || get_option('rcfwc_theme') == "light") { ?>selected<?php } ?>>
                                        <?php esc_html_e( 'Light', 'recaptcha-woo' ); ?>
                                    </option>
                                    <option value="dark"<?php if(get_option('rcfwc_theme') == "dark") { ?>selected<?php } ?>>
                                        <?php esc_html_e( 'Dark', 'recaptcha-woo' ); ?>
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="rcfwc-card">
                        <div class="rcfwc-card-header">
                            <h2><?php echo esc_html__( 'WordPress Forms', 'recaptcha-woo' ); ?></h2>
                        </div>
                        <div class="rcfwc-card-content">
                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_login" class="rcfwc-checkbox" <?php if(get_option('rcfwc_login')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'WordPress Login', 'recaptcha-woo' ); ?></label>
                                </div>
                                <div class="rcfwc-checkbox-group" style="margin-left: 26px; margin-top: 8px;">
                                    <input type="checkbox" name="rcfwc_login_only" class="rcfwc-checkbox" <?php if(get_option('rcfwc_login_only')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'Only on wp-login.php', 'recaptcha-woo' ); ?></label>
                                </div>
                            </div>

                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_register" class="rcfwc-checkbox" <?php if(get_option('rcfwc_register')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'WordPress Register', 'recaptcha-woo' ); ?></label>
                                </div>
                                <div class="rcfwc-checkbox-group" style="margin-left: 26px; margin-top: 8px;">
                                    <input type="checkbox" name="rcfwc_register_only" class="rcfwc-checkbox" <?php if(get_option('rcfwc_register_only')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'Only on wp-login.php', 'recaptcha-woo' ); ?></label>
                                </div>
                            </div>

                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_woo_reset" class="rcfwc-checkbox" <?php if(get_option('rcfwc_woo_reset')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'Reset Password', 'recaptcha-woo' ); ?></label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rcfwc-card" <?php if ( !class_exists( 'WooCommerce' ) ) { ?>style="opacity: 0.5; pointer-events: none;"<?php } ?>>
                        <div class="rcfwc-card-header">
                            <h2><?php echo esc_html__( 'WooCommerce Forms', 'recaptcha-woo' ); ?></h2>
                        </div>
                        <div class="rcfwc-card-content">
                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_woo_login" class="rcfwc-checkbox" <?php if(get_option('rcfwc_woo_login')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'WooCommerce Login', 'recaptcha-woo' ); ?></label>
                                </div>
                            </div>

                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_woo_register" class="rcfwc-checkbox" <?php if(get_option('rcfwc_woo_register')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'WooCommerce Register', 'recaptcha-woo' ); ?></label>
                                </div>
                            </div>

                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_woo_checkout" class="rcfwc-checkbox" <?php if(get_option('rcfwc_woo_checkout')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'WooCommerce Checkout', 'recaptcha-woo' ); ?></label>
                                </div>
                                <div class="rcfwc-checkbox-group" style="margin-left: 26px; margin-top: 8px;">
                                    <input type="checkbox" name="rcfwc_guest_only" class="rcfwc-checkbox" <?php if(get_option('rcfwc_guest_only')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'Guest Checkout Only', 'recaptcha-woo' ); ?></label>
                                </div>
                            </div>

                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_woo_checkout_pay" class="rcfwc-checkbox" <?php if(get_option('rcfwc_woo_checkout_pay')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'WooCommerce Pay for Order Page', 'recaptcha-woo' ); ?></label>
                                </div>
                            </div>

                            <div class="rcfwc-form-group">
                                <label class="rcfwc-form-label"><?php echo esc_html__( 'Widget Location on Checkout', 'recaptcha-woo' ); ?></label>
                                <select name="rcfwc_woo_checkout_pos" class="rcfwc-form-select">
                                    <option value="beforepay" <?php if (!get_option('rcfwc_woo_checkout_pos') || get_option('rcfwc_woo_checkout_pos') == "beforepay") { ?>selected<?php } ?>>
                                        <?php esc_html_e('Before Payment', 'recaptcha-woo'); ?>
                                    </option>
                                    <option value="afterpay" <?php if (get_option('rcfwc_woo_checkout_pos') == "afterpay") { ?>selected<?php } ?>>
                                        <?php esc_html_e('After Payment', 'recaptcha-woo'); ?>
                                    </option>
                                    <option value="beforebilling" <?php if (get_option('rcfwc_woo_checkout_pos') == "beforebilling") { ?>selected<?php } ?>>
                                        <?php esc_html_e('Before Billing', 'recaptcha-woo'); ?>
                                    </option>
                                    <option value="afterbilling" <?php if (get_option('rcfwc_woo_checkout_pos') == "afterbilling") { ?>selected<?php } ?>>
                                        <?php esc_html_e('After Billing', 'recaptcha-woo'); ?>
                                    </option>
                                    <option value="beforesubmit" <?php if (get_option('rcfwc_woo_checkout_pos') == "beforesubmit") { ?>selected<?php } ?>>
                                        <?php esc_html_e('Before Submit Button', 'recaptcha-woo'); ?>
                                    </option>
                                </select>
                            </div>

							<?php $rcfwc_wcpay_field_shown = false; ?>
							<?php if ( class_exists( 'WooCommerce' ) ) { ?>
								<?php $available_gateways = WC()->payment_gateways->get_available_payment_gateways(); ?>
								<?php if(!empty($available_gateways)) { ?>
									<div class="rcfwc-toggle-section">
										<div class="rcfwc-toggle-header" id="toggleButtonSkipMethods">
											<?php echo esc_html__('Payment Methods to Skip', 'recaptcha-woo'); ?>
											<span class="dashicons dashicons-arrow-down"></span>
										</div>
										<div class="rcfwc-toggle-content" id="toggleContentSkipMethods" style="display: none;">
											<p class="rcfwc-help-text">
												<?php echo esc_html__("If selected below, reCAPTCHA check will not be run for that specific payment method.", 'recaptcha-woo'); ?>
												<br/>
												<?php echo esc_html__("Useful for 'Express Checkout' payment methods compatibility.", 'recaptcha-woo'); ?>
											</p>

											<?php
											$selected_payment_methods = get_option('rcfwc_selected_payment_methods', array());
											if(!$selected_payment_methods) $selected_payment_methods = array();
											if(!empty($available_gateways)) { ?>
												<div class="rcfwc-payment-methods">
												<?php foreach ( $available_gateways as $gateway ) : ?>
													<div class="rcfwc-payment-method">
														<input type="checkbox" name="rcfwc_selected_payment_methods[]" class="rcfwc-checkbox"
														value="<?php echo esc_attr( $gateway->id ); ?>" <?php echo in_array( $gateway->id, $selected_payment_methods, true ) ? 'checked' : ''; ?> >
														<label><?php echo esc_html__("Skip:", 'recaptcha-woo'); ?> <?php echo esc_html( $gateway->get_title() ); ?></label>
													</div>
												<?php endforeach; ?>
												</div>
											<?php } ?>

                                            <?php
                                            // Express payments (Apple Pay / Google Pay) on the block checkout.
                                            $wcpay_active   = function_exists('rcfwc_is_plugin_active') ? rcfwc_is_plugin_active('woocommerce-payments/woocommerce-payments.php') : false;
                                            $wcstripe_active = function_exists('rcfwc_is_plugin_active') ? rcfwc_is_plugin_active('woocommerce-gateway-stripe/woocommerce-gateway-stripe.php') : false;
                                            if ( $wcpay_active ) {
                                                $rcfwc_wcpay_field_shown = true;
                                                ?>
                                            <br/>
                                            <div class="rcfwc-payment-method">
                                                <input type="checkbox" name="rcfwc_skip_wcpay_express" class="rcfwc-checkbox" <?php checked( (bool) get_option( 'rcfwc_skip_wcpay_express' ) ); ?>>
                                                <label><?php echo esc_html__( 'Skip: WooPayments express payments (Apple Pay / Google Pay)', 'recaptcha-woo' ); ?></label>
                                            </div>
                                            <p class="rcfwc-help-text">
                                                <?php echo esc_html__( 'Express payments cannot complete the reCAPTCHA on the block checkout, and WooPayments cannot confirm to this plugin that a payment really is an express payment. If enabled, any block checkout request marked as a WooPayments express payment skips the reCAPTCHA check. If disabled, WooPayments express payments will show the reCAPTCHA error.', 'recaptcha-woo' ); ?>
                                            </p>
                                                <?php
                                            }
                                            if ( $wcstripe_active ) {
                                                ?>
                                            <br/>
                                            <p class="rcfwc-help-text">
                                                <?php echo esc_html__( 'Note: Stripe express payments (Apple Pay, Google Pay, Link, Amazon Pay) on the block checkout skip the reCAPTCHA check automatically, but only after Stripe confirms the payment is from a wallet.', 'recaptcha-woo' ); ?>
                                            </p>
                                            <?php } ?>

										</div>
									</div>
								<?php } ?>
							<?php } ?>
							<?php
							// Keep the WooPayments express setting when its checkbox isn't shown (WooPayments inactive, or no
							// available gateways), so saving the form doesn't turn it off.
							if ( ! $rcfwc_wcpay_field_shown && get_option( 'rcfwc_skip_wcpay_express' ) ) {
								?>
								<input type="hidden" name="rcfwc_skip_wcpay_express" value="<?php echo esc_attr( get_option( 'rcfwc_skip_wcpay_express' ) ); ?>">
								<?php
							}
							?>

                        </div>
                    </div>

                    <div class="rcfwc-card">
                        <div class="rcfwc-card-header rcfwc-card-header-toggle" id="toggleButtonOtherSettings" style="cursor: pointer; display: flex; align-items: center; justify-content: space-between;">
                            <h2 style="margin: 0;"><?php echo esc_html__( 'Advanced Settings', 'recaptcha-woo' ); ?></h2>
                            <span class="dashicons dashicons-arrow-down" id="toggleArrowOtherSettings"></span>
                        </div>
                        <div class="rcfwc-card-content" id="toggleContentOtherSettings" style="display: none;">
                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_scripts_all" class="rcfwc-checkbox" <?php if(get_option('rcfwc_scripts_all', true)) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'Load scripts on all pages?', 'recaptcha-woo' ); ?></label>
                                </div>
                          <p class="rcfwc-help-text">
                                    <?php echo esc_html__( 'If unchecked, scripts will only load on the WP Login, My Account, and Checkout pages.', 'recaptcha-woo' ); ?>
                                </p>
                            </div>

                            <div class="rcfwc-form-group">
                                <label class="rcfwc-form-label"><?php echo esc_html__( 'Custom Failed Verification Message', 'recaptcha-woo' ); ?></label>
                                <input type="text" name="rcfwc_error_message" class="rcfwc-form-input" value="<?php echo esc_attr( get_option('rcfwc_error_message') ); ?>" placeholder="<?php esc_attr_e( 'Please complete the reCAPTCHA to verify that you are not a robot.', 'recaptcha-woo' ); ?>" />
                                <p class="rcfwc-help-text"><?php echo esc_html__( 'Optional. Leave blank to use the default message.', 'recaptcha-woo' ); ?></p>
                            </div>

                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_whitelist_users" class="rcfwc-checkbox" <?php if(get_option('rcfwc_whitelist_users')) { ?>checked<?php } ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'Whitelist logged-in users', 'recaptcha-woo' ); ?></label>
                                </div>
                                <p class="rcfwc-help-text"><?php echo esc_html__( 'Skip the reCAPTCHA check for any user who is already logged in. The login, registration and reset password forms are always checked.', 'recaptcha-woo' ); ?></p>
                            </div>

                            <div class="rcfwc-form-group">
                                <label class="rcfwc-form-label"><?php echo esc_html__( 'Whitelisted IP Addresses', 'recaptcha-woo' ); ?></label>
                                <textarea name="rcfwc_whitelist_ips" class="rcfwc-form-input" rows="3" placeholder="123.45.67.89"><?php echo esc_textarea( get_option('rcfwc_whitelist_ips') ); ?></textarea>
                                <p class="rcfwc-help-text"><?php echo esc_html__( 'One IP address per line. Wildcards are not supported. Visitors from these IPs will skip the reCAPTCHA check. The visitor IP is taken from the connection itself, never from headers the visitor can set. If your site is behind a proxy or load balancer other than Cloudflare, add it with the rcfwc_trusted_proxies filter.', 'recaptcha-woo' ); ?></p>
                            </div>

                            <div class="rcfwc-form-group">
                                <div class="rcfwc-checkbox-group">
                                    <input type="checkbox" name="rcfwc_cloudflare" class="rcfwc-checkbox" <?php checked( (bool) get_option( 'rcfwc_cloudflare' ) ); ?>>
                                    <label class="rcfwc-form-label"><?php echo esc_html__( 'This site is behind Cloudflare', 'recaptcha-woo' ); ?></label>
                                </div>
                                <p class="rcfwc-help-text"><?php echo esc_html__( 'Read the visitor IP from the header Cloudflare adds, for requests that arrive from Cloudflare. Only enable this if your site is proxied by Cloudflare and the whitelisted IP addresses above are not being matched. Leave it off otherwise: on a site that is not behind Cloudflare, this header can be forged.', 'recaptcha-woo' ); ?></p>
                            </div>

                            <div class="rcfwc-form-group">
                                <label class="rcfwc-form-label"><?php echo esc_html__( 'Whitelisted User Agents', 'recaptcha-woo' ); ?></label>
                                <textarea name="rcfwc_whitelist_agents" class="rcfwc-form-input" rows="3" placeholder="GoogleBot"><?php echo esc_textarea( get_option('rcfwc_whitelist_agents') ); ?></textarea>
                                <p class="rcfwc-help-text"><?php echo esc_html__( 'One User-Agent substring per line. Matching requests will skip the reCAPTCHA check. Warning: If an attacker knows one of the whitelisted User Agents, they might be able to spoof that User Agent to bypass reCAPTCHA.', 'recaptcha-woo' ); ?></p>
                            </div>
                        </div>
                    </div>

                    <?php submit_button(__('Save Changes', 'recaptcha-woo'), 'primary rcfwc-submit-btn'); ?>
                </form>
            </div>

            <div class="rcfwc-sidebar">
                <div class="rcfwc-info-card">
                    <h3><?php echo esc_html__( 'About the Developer', 'recaptcha-woo' ); ?></h3>
                    <p style="margin: 0;"><?php echo esc_html__( '100% free plugin developed by', 'recaptcha-woo' ); ?> <a href="https://twitter.com/ElliotSowersby" target="_blank">Elliot Sowersby</a> (<a href="https://www.relywp.com/?utm_campaign=recaptcha-woo-plugin&utm_source=plugin-settings&utm_medium=promo" target="_blank">RelyWP</a>)</p>
                </div>

                <div class="rcfwc-info-card">
                    <h3><?php echo esc_html__( 'Support & Resources', 'recaptcha-woo' ); ?></h3>
                    <ul>
                        <li><a href="https://wordpress.org/support/plugin/recaptcha-woo/reviews/#new-post" target="_blank"><?php echo esc_html__( 'Leave a review', 'recaptcha-woo' ); ?> ⭐️⭐️⭐️⭐️⭐️</a></li>
                        <li><a href="https://wordpress.org/support/plugin/recaptcha-woo" target="_blank"><?php echo esc_html__( 'Get support on the community forums', 'recaptcha-woo' ); ?></a></li>
                        <li><a href="https://www.paypal.com/donate/?hosted_button_id=RX28BBH7L5XDS" target="_blank"><?php echo esc_html__( 'Donate to support future development', 'recaptcha-woo' ); ?></a></li>
                        <li><a href="https://translate.wordpress.org/projects/wp-plugins/recaptcha-woo/" target="_blank"><?php echo esc_html__( 'Translate into your language', 'recaptcha-woo' ); ?></a></li>
                        <li><a href="https://github.com/elliotsowersby/recaptcha-woo" target="_blank"><?php echo esc_html__( 'View on GitHub', 'recaptcha-woo' ); ?></a></li>
                    </ul>
                </div>

                <div class="rcfwc-info-card">
                    <h3><?php echo esc_html__( 'Other Plugins', 'recaptcha-woo' ); ?></h3>
                    <ul>
                        <li><a href="https://wordpress.org/plugins/simple-cloudflare-turnstile/" target="_blank"><?php echo esc_html__( 'Simple Cloudflare Turnstile', 'recaptcha-woo' ); ?></a></li>
                        <li><a href="https://couponaffiliates.com/?utm_campaign=recaptcha-woo-plugin&utm_source=plugin-settings&utm_medium=promo" target="_blank"><?php echo esc_html__( 'Coupon Affiliates for WooCommerce', 'recaptcha-woo' ); ?></a></li>
                        <li><a href="https://relywp.com/plugins/simple-points-rewards-woocommerce/?utm_campaign=recaptcha-woo-plugin&utm_source=plugin-settings&utm_medium=promo" target="_blank"><?php echo esc_html__( 'Simple Points & Rewards WooCommerce', 'recaptcha-woo' ); ?></a></li>
                        <li><a href="https://relywp.com/plugins/tax-exemption-woocommerce/?utm_campaign=recaptcha-woo-plugin&utm_source=plugin-settings&utm_medium=promo" target="_blank"><?php echo esc_html__( 'Tax Exemption for WooCommerce', 'recaptcha-woo' ); ?></a></li>
                        <li><a href="https://relywp.com/plugins/better-coupon-restrictions-woocommerce/?utm_campaign=recaptcha-woo-plugin&utm_source=plugin-settings&utm_medium=promo" target="_blank"><?php echo esc_html__( 'Better Coupon Restrictions', 'recaptcha-woo' ); ?></a></li>
                              <li><a href="https://relywp.com/plugins/advanced-customer-reports-woocommerce/?utm_campaign=recaptcha-woo-plugin&utm_source=plugin-settings&utm_medium=promo" target="_blank"><?php echo esc_html__( 'Advanced Customer Reports', 'recaptcha-woo' ); ?></a></li>
                        <li><a href="https://relywp.com/plugins/ai-text-to-speech/?utm_campaign=recaptcha-woo-plugin&utm_source=plugin-settings&utm_medium=promo" target="_blank"><?php echo esc_html__( 'AI Text to Speech', 'recaptcha-woo' ); ?></a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php } ?>