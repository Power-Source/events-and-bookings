<?php

function check_provider_condition ($condition, $message) {
	if (!$condition) {
		fwrite(STDERR, "FAIL: {$message}\n");
		exit(1);
	}
}

function add_action () {}
function add_filter () {}
function esc_url ($value) { return $value; }
function esc_html ($value) { return $value; }
function esc_html__ ($value) { return $value; }
function esc_attr ($value) { return $value; }
function wp_kses ($value) { return $value; }
function wp_nonce_field () { return '<input type="hidden" name="_wpnonce" value="test" />'; }
function wp_parse_url ($url) { return parse_url($url); }
function admin_url ($path) { return 'https://example.test/wp-admin/' . $path; }

class Eab_Options {
	public $values = array();
	private static $instance;
	public static function get_instance () {
		if (!self::$instance) {
			self::$instance = new self;
		}
		return self::$instance;
	}
	public function get_option ($name, $default = false) {
		return isset($this->values[$name]) ? $this->values[$name] : $default;
	}
}

class WP_Error {
	public function __construct ($code = '', $message = '') {}
}

class Test_PayPal_Event {
	public function get_id () { return 73; }
}

require_once dirname(__DIR__) . '/lib/class_eab_api.php';
require_once dirname(__DIR__) . '/lib/class_eab_paypal_checkout.php';

$options = Eab_Options::get_instance();
$api = new Eab_Api();
$paypal = new Eab_Paypal_Checkout();

$uses_server_oauth = new ReflectionMethod('Eab_Api', '_uses_server_oauth');
$uses_server_oauth->setAccessible(true);
$oauth_credentials = new ReflectionMethod('Eab_Api', '_is_valid_oauth_state');
$oauth_credentials->setAccessible(true);

$options->values = array(
	'google-client_id' => 'google-client',
	'google-client_secret' => 'google-secret',
	'facebook-app_id' => 'facebook-app',
	'facebook-app_secret' => '',
	'paypal_client_id' => 'paypal-client',
	'paypal_client_secret' => 'paypal-secret',
	'paypal_sandbox' => 0,
);
check_provider_condition($uses_server_oauth->invoke($api, 'google'), 'Google credentials should enable server OAuth.');
check_provider_condition(!$uses_server_oauth->invoke($api, 'facebook'), 'Facebook must remain on fallback until both credentials exist.');
check_provider_condition($oauth_credentials->invoke($api, str_repeat('a', 64), str_repeat('a', 64)), 'A matching OAuth state cookie must pass.');
check_provider_condition(!$oauth_credentials->invoke($api, str_repeat('a', 64), str_repeat('b', 64)), 'A mismatched OAuth state cookie must fail.');
check_provider_condition(!$oauth_credentials->invoke($api, 'invalid', 'invalid'), 'Malformed OAuth state must fail.');

$matches_order = new ReflectionMethod('Eab_Paypal_Checkout', '_capture_matches_order');
$matches_order->setAccessible(true);
$state = array('amount' => '12.50', 'currency' => 'EUR', 'booking_id' => 4);
$capture = array(
	'status' => 'COMPLETED',
	'purchase_units' => array(array(
		'custom_id' => '4',
		'payments' => array('captures' => array(array(
			'id' => 'CAPTURE-ID',
			'status' => 'COMPLETED',
			'amount' => array('value' => '12.50', 'currency_code' => 'EUR'),
		))),
	)),
);
check_provider_condition($matches_order->invoke($paypal, $capture, $state), 'A completed capture matching amount, currency, and booking should pass.');
$capture['purchase_units'][0]['payments']['captures'][0]['status'] = 'PENDING';
check_provider_condition(!$matches_order->invoke($paypal, $capture, $state), 'A capture that is not completed must fail verification.');
$capture['purchase_units'][0]['payments']['captures'][0]['status'] = 'COMPLETED';
$capture['purchase_units'][0]['payments']['captures'][0]['amount']['value'] = '12.49';
check_provider_condition(!$matches_order->invoke($paypal, $capture, $state), 'A capture with a different amount must fail verification.');

$approval_url = new ReflectionMethod('Eab_Paypal_Checkout', '_get_approval_url');
$approval_url->setAccessible(true);
check_provider_condition($approval_url->invoke($paypal, array('links' => array(array(
	'rel' => 'payer-action',
	'href' => 'https://www.paypal.com/checkoutnow?token=ORDER',
)))) === 'https://www.paypal.com/checkoutnow?token=ORDER', 'Production PayPal approval links should be accepted.');
check_provider_condition(!$approval_url->invoke($paypal, array('links' => array(array(
	'rel' => 'approve',
	'href' => 'https://attacker.example/checkout',
)))), 'Untrusted approval-link hosts must be rejected.');
$options->values['paypal_sandbox'] = 1;
check_provider_condition($approval_url->invoke($paypal, array('links' => array(array(
	'rel' => 'approve',
	'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER',
)))) === 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER', 'Sandbox PayPal approval links should be accepted in sandbox mode.');

$currency_decimals = new ReflectionMethod('Eab_Paypal_Checkout', '_currency_decimals');
$currency_decimals->setAccessible(true);
check_provider_condition(2 === $currency_decimals->invoke($paypal, 'EUR'), 'EUR should use two decimal places.');
check_provider_condition(0 === $currency_decimals->invoke($paypal, 'JPY'), 'JPY should use zero decimal places.');
check_provider_condition(3 === $currency_decimals->invoke($paypal, 'KWD'), 'KWD should use three decimal places.');

$form = Eab_Paypal_Checkout::render_form(new Test_PayPal_Event(), 4);
check_provider_condition(false !== strpos($form, 'eab_paypal_create_order'), 'The modern checkout form should post to the server-side order handler.');
check_provider_condition(false === strpos($form, 'paypal-secret'), 'The PayPal client secret must never appear in rendered markup.');

echo "Provider modernization: OK\n";
