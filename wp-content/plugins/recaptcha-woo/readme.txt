=== reCAPTCHA for WooCommerce ===
Contributors: ElliotVS, RelyWP
Tags: recaptcha,woocommerce,checkout,spam,protect
Donate link: https://www.paypal.com/donate/?hosted_button_id=RX28BBH7L5XDS
Requires at least: 4.7
Tested up to: 7.1
Requires PHP: 7.0
Stable Tag: 1.5.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Add Google reCAPTCHA to your WooCommerce Checkout, Login, and Registration Forms. 100% free!

== Description ==

Easily add Google reCAPTCHA to WooCommerce checkout and forms to help prevent spam.

## Supported Forms ##

You can currently enable the reCAPTCHA on the following forms:

**WooCommerce**

* Checkout (Shortcode & Block)
* Login Form
* Registration Form
* Password Reset Form

**WordPress**

* Login Form
* Registration Form
* Password Reset Form

## Getting Started ##

Simply generate your Google reCAPTCHA v2 site "key" and "secret" and add these to the settings.

Choose which forms you want it to show on, and set the theme to either dark or light.

A new reCAPTCHA WooCommerce field will then be displayed on your checkout, and other selected forms to protect them from spam!

## Localisation ##

The language for the WooCommerce reCAPTCHA will be automatically set based on your sites default language.

## Is it free to use? ##

Yes, this plugin is completely free with no paid version.

Google reCAPTCHA is also a completely free service. You can view their privacy policy <a href="https://policies.google.com/privacy">here</a> and terms and conditions <a href="https://policies.google.com/terms">here</a>.

Please consider helping out by <a href="https://wordpress.org/support/plugin/recaptcha-woo/reviews/#new-post">leaving a review</a>, or <a href="https://www.paypal.com/donate/?hosted_button_id=RX28BBH7L5XDS">donate</a>.

## Alternative Plugin ##

Want a user-friendly, privacy-preserving reCAPTCHA alternative? Check out the <a href="https://wordpress.org/plugins/simple-cloudflare-turnstile/">Simple Cloudflare Turnstile</a> plugin instead (100% free).

== Installation ==

1. Upload 'recaptcha-woo' to the '/wp-content/plugins/' directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Customise plugin settings in WordPress admin at Settings > reCAPTCHA WooCommerce

== Frequently Asked Questions ==

= How do I get my reCAPTCHA keys? =

You can get your reCAPTCHA keys by visiting the <a href="https://www.google.com/recaptcha/admin/create">Google reCAPTCHA admin page</a>. You will need to register your site and select the reCAPTCHA v2 option. Once registered, you will be given a site key and secret key to use in the plugin settings.

= What external services does this plugin use? =

This plugin connects to the following third-party services.

**Google reCAPTCHA** (required for the plugin to work)

* The reCAPTCHA script (`https://www.google.com/recaptcha/api.js`) is loaded from Google on the WordPress login page, the WooCommerce My Account and Checkout pages, the plugin settings page, and every front-end page if "Load scripts on all pages?" is enabled (the default). Google receives the visitor's IP address, browser information and the interaction data reCAPTCHA collects to tell humans from bots.
* When a form protected by the reCAPTCHA is submitted, the site sends the reCAPTCHA response, your secret key and the visitor's IP address to `https://www.google.com/recaptcha/api/siteverify` to check the response.
* Google reCAPTCHA is provided by Google LLC: [Terms of Service](https://policies.google.com/terms), [Privacy Policy](https://policies.google.com/privacy).

**Stripe** (only with the WooCommerce Stripe Payment Gateway plugin and reCAPTCHA on the block checkout)

* When a block checkout order says that it is a Stripe express payment (Apple Pay, Google Pay, Link, Amazon Pay), the plugin asks Stripe, through the Stripe plugin's own connection, which type of payment method the order's payment method ID or confirmation token is, so that only real wallet payments skip the reCAPTCHA. Only that ID is sent.
* Stripe is provided by Stripe, Inc.: [Terms of Service](https://stripe.com/legal/ssa), [Privacy Policy](https://stripe.com/privacy).

= How can I report security bugs? =

You can report security bugs through the Patchstack Vulnerability Disclosure Program. The Patchstack team helps validate, triage and handle any security vulnerabilities. [Report a security vulnerability.]( https://patchstack.com/database/vdp/8d301427-508b-42fe-a2e4-672be03889c3 )

== Screenshots ==

1. Example reCAPTCHA on the My Account Page
2. Example reCAPTCHA on the Checkout Page

== Changelog ==

= Version 1.5.1 - 9th December 2026 =
- New: Added a "This site is behind Cloudflare" option. If your site is proxied by Cloudflare and you use the IP whitelist, enable it so the visitor IP is read from Cloudflare's header (only for requests that arrive from Cloudflare).
- Tweak: A form submitted with no reCAPTCHA response now fails straight away, without a request to Google.
- Tweak: Plugin settings are now fully sanitized.
- Tweak: The "Test Response" form on the settings page now has its own nonce check.
- Tweak: No redirect to the settings page when the plugin is activated together with other plugins.
- Dev: Added an `rcfwc_trusted_proxies` filter. If your site is behind another proxy or load balancer and you use the IP whitelist, list that proxy with the filter so the visitor IP is read from `X-Forwarded-For`.
- Dev: Added an `rcfwc_stripe_express_allowed_keys` filter for the payment data fields accepted on a Stripe express payment.
- Dev: Added an `rcfwc_skip_on_express_pay` filter. It replaces `recaptcha_skip_on_express_pay`, which still works.
- Dev: The settings page scripts are now loaded from a file instead of inline.
- Fix: A failed reCAPTCHA on the block checkout now returns a validation error (400) like WooCommerce's own checkout errors, instead of a server error (500).
- Security: On the block checkout, a request could skip the reCAPTCHA check just by being marked as an express payment (Apple Pay / Google Pay). Stripe express payments are now only skipped after Stripe confirms the payment is from a wallet.
- Security: WooPayments express payments cannot be confirmed in the same way, so skipping them is now a setting under "Payment Methods to Skip" that is off by default. It is kept enabled on existing sites that use WooPayments so express checkout keeps working, with an admin notice explaining the option.
- Security: The WordPress and WooCommerce login reCAPTCHA is now checked whatever the password result. A wrong and a correct password give the same error, and every login attempt needs its own completed reCAPTCHA.
- Security: The visitor IP used for the IP whitelist now comes from the connection itself. Headers such as `X-Forwarded-For` and `CF-Connecting-IP` are no longer trusted by default, because a visitor can set them.
- Security: The "Whitelist logged-in users" option no longer applies to the login, registration and reset password checks. Any logged-in account (such as a customer's) could otherwise try other users' passwords, create accounts or send reset emails without completing the reCAPTCHA.
- Other: Added a "What external services does this plugin use?" FAQ to the readme.

= Version 1.5.0 - 9th November 2026 =
- New: Added "WooCommerce Pay for Order Page" option to protect the Pay-for-Order page with reCAPTCHA.
- New: Added a "Before Submit Button" position option for reCAPTCHA on WooCommerce checkout page.
- New: Added "Only on wp-login.php" sub-options for the WordPress Login and Register integrations, so the reCAPTCHA only loads on the wp-login.php page.
- New: Added a "Custom Failed Verification Message" option to override the default error text shown to users.
- New: Added whitelist options to skip the reCAPTCHA check for logged-in users, specific IP addresses, and specific User-Agent substrings.
- New: Added support for defining the reCAPTCHA site and secret keys via `RECAPTCHA_WOO_SITE_KEY` and `RECAPTCHA_WOO_SECRET_KEY` constants in `wp-config.php` (overrides the saved options).
- Tweak: Replaced PHP `$_SESSION` usage on the WP login check with short-lived, token-based transients. Page-cache friendly and no longer requires PHP sessions.
- Tweak: Skip non-checkout `wc-ajax` requests (e.g. payment gateway pre-validation) so the reCAPTCHA token isn't burned before the actual checkout submission.
- Tweak: Added `remoteip` parameter when calling the Google siteverify endpoint, including support for Cloudflare and common proxy headers.
- Tweak: Automatically skip the global WP login reCAPTCHA check when a WooCommerce login form is submitted but the WooCommerce Login integration is disabled.
- Tweak: Added an admin notice on the settings page when API keys are being loaded from `wp-config.php` constants, and the key fields are locked (the secret key is no longer shown) while they are.
- Dev: WooCommerce checkout now also hooks into `woocommerce_after_checkout_validation` and prevents duplicate verification within a single request.
- Dev: Switched the Store API endpoint registration to `woocommerce_loaded` (priority 20) and added schema `context` and `sanitize_callback`.
- Dev: Added an `rcfwc_wp_login_checks` filter to skip the global WP login reCAPTCHA check.
- Dev: Added a `rcfwc_whitelisted` filter for programmatically bypassing the reCAPTCHA check.
- Dev: Added an `rcfwc_is_plugin_active()` helper that is multisite-aware.
- Dev: Declared HPOS compatibility for `cart_checkout_blocks` and `product_block_editor` features in addition to custom order tables.
- Fix: Fixed an undefined `$express_detected` variable when checking express payment methods on the block checkout.
- Fix: Hardened the response handling of the Google siteverify call against malformed responses and `WP_Error` results.
- Fix: Sanitized the reCAPTCHA token coming from the Store API extensions data on the block checkout.
- Fix: Properly clear the block-checkout verification transient after the order has been processed.
- Security Fix: The WooCommerce "Reset Password" reCAPTCHA check could be bypassed by sending the lost password nonce under the `_wpnonce` field name instead of `woocommerce-lost-password-nonce`. The check now runs for every WooCommerce lost password submission, regardless of the nonce field name. Thanks to Peter Tang (Patchstack) for reporting.
- Security Fix: Hardened the WooCommerce "Login" reCAPTCHA check in the same way, so it can no longer be skipped by sending the login nonce as `_wpnonce` instead of `woocommerce-login-nonce`.
- Security Fix: The WordPress login reCAPTCHA check is no longer skipped on wp-login.php when a WooCommerce login nonce field is added to the request.
- Security Fix: The WordPress login and lost password reCAPTCHA checks could be skipped by requesting wp-login.php through an encoded URL (e.g. `/wp-login.ph%70`). wp-login.php is now detected by it actually running, not only by the request URL.
- Security Fix: The WooCommerce "Reset Password" reCAPTCHA check could be skipped by posting the form to `admin-ajax.php` with `/wp-login.php` in the query string.
- Security Fix: The WooCommerce "Login" and "Register" reCAPTCHA checks could be skipped by posting the form to `xmlrpc.php`.

= Version 1.4.7 - 5th November 2025 =
- Fix: Fixed an issue with some express payment methods. These will now automatically skip the reCAPTCHA check preventing the error message from showing.

= Version 1.4.6 - 5th November 2025 =
- Tweak: Added skip for XMLRPC and REST API on WooCommerce login and register check.
- Fix: Fixed an issue with reCAPTCHA on block checkout.
- Fix: Fixed an issue on checkout when register an account is selected.

= Version 1.4.5 - 10th August 2025 =
- Fix: Fix "Incorrect call of JavaScript resource parameter" error.

= Version 1.4.4 - 10th August 2025 =
- Tweak: Changed some of the code on the admin settings page.

= Version 1.4.3 - 10th August 2025 =
- Tweak: Made some changes to the admin settings page design.

= Version 1.4.2 - 4th July 2025 =
- Fix: Fixed an issue with the reCAPTCHA not working on block checkout in some cases.
- Fix: Fixed an issue with the password reset form.

= Version 1.4.1 - 15th January 2025 =
- Fix: Fixed an issue with saving the "Load scripts on all pages?" option.

= Version 1.4.0 - 17th December 2024 =
- New: Added Checkout block and Store API support. (Thanks [@senadir](https://github.com/senadir))
- Fix: Fixed an issue with reCAPTCHA re-rendering when it does not need to in some cases, on WooCommerce checkout.
- Other: Tested with WooCommerce 9.4.3

= Version 1.3.6 - 29th November 2024 =
- Fix: Fixed an issue with saving the "Load scripts on all pages?" option.

= Version 1.3.5 - 22nd November 2024 =
- Tweak: Added option to decide where scripts should be loaded pages other than My Account and Checkout.

= Version 1.3.4 - 22nd November 2024 =
- Fix: Fixed the scripts being loaded on other pages when not needed.
- Other: Tested with WordPress 6.7.1
- Other: Tested with WooCommerce 9.4.2

= Version 1.3.3 - 15th February 2024 =
- Tweak: Set the loading of JS file and reCAPTCHA script to be deferred.
- Tweak: A few small changes to the admin settings page.
- Tweak: Added skip REST API for the registration form check.
- Other: Tested with WordPress 6.4.3
- Other: Tested with WooCommerce 8.5.2

= Version 1.3.2 - 26th October 2023 =
- Dev: Added function to declare comaptibility with with HPOS.
- Fix: Fixed issue with reCAPTCHA not resetting on checkout if there is an error submitting checkout.
- Fix: Fixed a "grecaptcha.reset is not a function" javascript console error that could occur on the checkout page.
- Other: Tested with WordPress 6.4.0

= Version 1.3.1 - 26th July 2023 =
- Tweak: Modified the "Payment Methods to Skip" option (for WooCommerce) information to be easier to understand, and now displayed as checkboxes instead of a multi-select field.

= Version 1.3.0 - 18th June 2023 =
- New: Added option to skip reCAPTCHA check for selected WooCommerce payment methods. Useful for Express Checkout options.
- New: Added option to select the location of the reCAPTCHA on the checkout page.
- Tweak: Update to make compatible with certain other login security plugins, or any other plugins that run the login "authenticate" multiple times.
- Tweak: Added skip for REST API and XMLRPC on WordPress login check.
- Tweak: Changing the keys will require the TEST API RESPONSE to be run again.
- Tweak: Made a few small tweaks to the admin settings page.
- Other: Tested with WordPress 6.2.2
- Other: Tested with WooCommerce 7.8.0

= Version 1.2.10 - 27th April 2023 =
- Tweak: Edit to admin settings page.
- Other: Tested with WordPress 6.2
- Other: Tested with WooCommerce 7.6.1

= Version 1.2.9 - 12th January 2023 =
- Tweak: reCAPTCHA on WordPress login will now work better with plugins that hide/change the admin login URL.
- Tweak: WordPress Login and Register will skip Turnstile check for XMLRPC requests.
- Tweak: reCAPTCHA will now re-render properly when there is an error on the checkout page.
- Dev: Edited the filter used for WordPress login authentication.
- Other: Tested with WooCommerce 7.3.0

= Version 1.2.8 - 8th December 2022 =
- Tweak: Update to the code changes made in 1.2.7.

= Version 1.2.7 - 8th December 2022 =
- Fix: Fixed issue with some websites not being able to complete the "Test API Response" step in settings.
- Other: Tested with WooCommerce 7.1.1

= Version 1.2.6 - 7th December 2022 =
- Fix: Fixed issue with reCAPTCHA still showing on checkout even if it was toggled off in settings.

= Version 1.2.5 - 23rd November 2022 =
- Tweak: A few small changes to the admin settings page.
- Fix: Fix the "WooCommerce Checkout" checkbox in settings not showing as unchecked when disabled.

= Version 1.2.4 - 16th November 2022 =
- Fix: Fixed issue with reCAPTCHA sometimes no longer showing on checkout.
- Fix: Fixed redirect to settings page on activate.
- Other: Tested with WordPress 6.1.1
- Other: Tested with WooCommerce 7.1.0

= Version 1.2.3 - 12th November 2022 =
- Fix: Added check to see if WooCommerce is activated and not display error if it is not.

= Version 1.2.2 - 6th November 2022 =
- Tweak: Upon submitting checkout form, if there is an error, it will now automatically reset the challenge.

= Version 1.2.1 - 2nd November 2022 =
- Fix: Fixed bug on admin settings page.
- Other: Tested with WordPress 6.1.0

= Version 1.2.0 - 27th October 2022 =
- New: Added options to enable reCAPTCHA on the WP Login and WP Register page (wp-login.php).
- New: Added a new "Test API Response" step to the settings page, whenever the API keys are updated to make sure it's working. reCAPTCHA will not work on your WP login form until the test is successfully complete.
- Tweak: A few small changes to the admin settings page.
- Other: Tested with WooCommerce 7.0.0

= Version 1.1.3 - 23rd October 2022 =
- Fix: Fixed issue with Turnstile verification not working correctly on checkout if "Create an account?" was selected.

= Version 1.1.2 - 11th October 2022 =
- New: Added language detection for the captcha, so it will now show in the "Site Language" instead of just English.

= Version 1.1.1 - 10th October 2022 =
- Fix: Fixed issue with reCAPTCHA not loading on checkout in some cases since last update.

= Version 1.1.0 - 10th October 2022 =
- New: Enable reCAPTCHA on WooCommerce Login, Register and Password Reset forms.
- Other: Tested with WooCommerce 6.9.4