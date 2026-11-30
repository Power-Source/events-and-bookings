<?php

class Eab_Paypal_Checkout {

	private $options;

	public function __construct () {
		$this->options = Eab_Options::get_instance();
		add_action('admin_post_nopriv_eab_paypal_create_order', array($this, 'handle_create_order'));
		add_action('admin_post_eab_paypal_create_order', array($this, 'handle_create_order'));
		add_action('admin_post_nopriv_eab_paypal_return', array($this, 'handle_return'));
		add_action('admin_post_eab_paypal_return', array($this, 'handle_return'));
		add_filter('eab-settings-before_save', array($this, 'save_settings'));
	}

	public static function is_configured () {
		$options = Eab_Options::get_instance();
		return (bool)($options->get_option('paypal_client_id') && $options->get_option('paypal_client_secret'));
	}

	public static function render_form ($event, $booking_id, $tiers = false, $extra_attributes = '') {
		if (!self::is_configured()) {
			return '';
		}

		$event_id = $event->get_id();
		$content = '<form class="eab-paypal-checkout" action="' . esc_url(admin_url('admin-post.php')) . '" method="post">';
		$content .= '<input type="hidden" name="action" value="eab_paypal_create_order" />';
		$content .= '<input type="hidden" name="event_id" value="' . (int)$event_id . '" />';
		$content .= '<input type="hidden" name="booking_id" value="' . (int)$booking_id . '" />';
		$content .= wp_nonce_field('eab_paypal_create_order', '_wpnonce', true, false);

		if (is_array($tiers)) {
			$currency = Eab_Options::get_instance()->get_option('currency', 'EUR');
			$content .= '<label>' . esc_html__('Preisstufe', 'eab') . ' <select name="price_tier">';
			foreach ($tiers as $index => $tier) {
				if (!isset($tier['fee'])) {
					continue;
				}
				$label = isset($tier['label']) ? $tier['label'] : '';
				$option_label = trim($label . ' ' . $currency . ' ' . $tier['fee']);
				$content .= '<option value="' . (int)$index . '">' . esc_html($option_label) . '</option>';
			}
			$content .= '</select></label>';
		}

		$quantity_input = wp_kses(
			'<input type="number" name="quantity" value="1" min="1" ' . $extra_attributes . ' />',
			array('input' => array(
				'type' => true,
				'name' => true,
				'value' => true,
				'min' => true,
				'max' => true,
				'step' => true,
				'required' => true,
			))
		);
		$content .= '<p>' . sprintf(esc_html__('Ich möchte %s Tickets kaufen.', 'eab'), $quantity_input) . '</p>';
		$content .= '<button type="submit">' . esc_html__('Mit PayPal bezahlen', 'eab') . '</button>';
		$content .= '</form>';
		return $content;
	}

	public function save_settings ($options) {
		$submitted = isset($_POST['event_default']) && is_array($_POST['event_default'])
			? wp_unslash($_POST['event_default'])
			: array();
		if (isset($submitted['paypal_client_id']) && is_string($submitted['paypal_client_id'])) {
			$options['paypal_client_id'] = sanitize_text_field($submitted['paypal_client_id']);
		}
		if (isset($submitted['paypal_client_secret']) && is_string($submitted['paypal_client_secret']) && '' !== trim($submitted['paypal_client_secret'])) {
			$options['paypal_client_secret'] = sanitize_text_field($submitted['paypal_client_secret']);
		}
		return $options;
	}

	public function handle_create_order () {
		if (!is_user_logged_in()) {
			wp_die(esc_html__('Bitte melde Dich an, bevor Du eine Veranstaltung bezahlst.', 'eab'));
		}
		check_admin_referer('eab_paypal_create_order');

		$event_id = isset($_POST['event_id']) && is_scalar($_POST['event_id']) ? absint($_POST['event_id']) : 0;
		$booking_id = isset($_POST['booking_id']) && is_scalar($_POST['booking_id']) ? absint($_POST['booking_id']) : 0;
		$event_post = get_post($event_id);
		$booking = Eab_EventModel::get_booking($booking_id);
		if (!$event_post || Eab_EventModel::POST_TYPE !== $event_post->post_type || !$booking ||
			(int)$booking->event_id !== $event_id || (int)$booking->user_id !== get_current_user_id()) {
			wp_die(esc_html__('Die Veranstaltungsbuchung konnte nicht bestätigt werden.', 'eab'));
		}

		$event = new Eab_EventModel($event_post);
		if (!$event->is_premium() || !$event->user_is_coming(false, get_current_user_id()) || $event->user_paid(get_current_user_id())) {
			wp_die(esc_html__('Für diese Buchung ist keine Zahlung erforderlich.', 'eab'));
		}

		$price = $event->get_price();
		if (is_array($price)) {
			$tier_index = isset($_POST['price_tier']) && is_scalar($_POST['price_tier']) ? absint($_POST['price_tier']) : -1;
			if (!isset($price[$tier_index]['fee'])) {
				wp_die(esc_html__('Bitte wähle eine gültige Preisstufe aus.', 'eab'));
			}
			$unit_price = $price[$tier_index]['fee'];
		} else {
			$unit_price = $price;
		}
		$quantity = isset($_POST['quantity']) && is_scalar($_POST['quantity']) ? absint($_POST['quantity']) : 0;
		if (!is_numeric($unit_price) || (float)$unit_price <= 0 || !$quantity) {
			wp_die(esc_html__('Preis oder Ticketanzahl ist ungültig.', 'eab'));
		}

		$currency = strtoupper(sanitize_text_field($this->options->get_option('currency', 'EUR')));
		if (!preg_match('/^[A-Z]{3}$/', $currency)) {
			wp_die(esc_html__('Die eingestellte Währung ist ungültig.', 'eab'));
		}
		$decimals = $this->_currency_decimals($currency);
		$scale = (int)pow(10, $decimals);
		$unit_minor = (int)round((float)$unit_price * $scale);
		if ($unit_minor < 1 || $unit_minor > intdiv(99999999999, $quantity)) {
			wp_die(esc_html__('Der Gesamtbetrag liegt außerhalb des zulässigen Bereichs.', 'eab'));
		}
		$total_minor = $unit_minor * $quantity;
		$amount = number_format($total_minor / $scale, $decimals, '.', '');

		$state = bin2hex(random_bytes(32));
		$return_url = add_query_arg(
			array('action' => 'eab_paypal_return', 'state' => $state),
			admin_url('admin-post.php')
		);
		$request_id = substr(hash_hmac(
			'sha256',
			implode('|', array(get_current_blog_id(), $event_id, $booking_id, $amount, $currency, $quantity)),
			wp_salt('auth')
		), 0, 32);
		$body = array(
			'intent' => 'CAPTURE',
			'purchase_units' => array(array(
				'custom_id' => (string)$booking_id,
				'reference_id' => (string)$booking_id,
				'description' => substr(sanitize_text_field($event->get_title()), 0, 127),
				'amount' => array(
					'currency_code' => $currency,
					'value' => $amount,
				),
			)),
			'payment_source' => array(
				'paypal' => array(
					'experience_context' => array(
						'brand_name' => substr(wp_strip_all_tags(get_bloginfo('name')), 0, 127),
						'landing_page' => 'LOGIN',
						'payment_method_preference' => 'IMMEDIATE_PAYMENT_REQUIRED',
						'shipping_preference' => 'NO_SHIPPING',
						'user_action' => 'PAY_NOW',
						'return_url' => $return_url,
						'cancel_url' => add_query_arg('cancel', '1', $return_url),
					),
				),
			),
		);

		$order = $this->_api_request('POST', '/v2/checkout/orders', $body, $request_id);
		if (is_wp_error($order)) {
			wp_die(esc_html($order->get_error_message()));
		}
		$approval_url = $this->_get_approval_url($order);
		if (empty($order['id']) || !$approval_url) {
			wp_die(esc_html__('PayPal hat keine gültige Zahlungsfreigabe zurückgegeben.', 'eab'));
		}

		$stored = set_transient('eab_paypal_return_' . $state, array(
			'event_id' => $event_id,
			'booking_id' => $booking_id,
			'order_id' => sanitize_text_field($order['id']),
			'amount' => $amount,
			'currency' => $currency,
			'quantity' => $quantity,
			'capture_request_id' => bin2hex(random_bytes(16)),
		), 2 * HOUR_IN_SECONDS);
		if (!$stored) {
			wp_die(esc_html__('Der PayPal-Checkout konnte nicht sicher vorbereitet werden. Bitte versuche es erneut.', 'eab'));
		}
		wp_redirect($approval_url);
		exit;
	}

	public function handle_return () {
		$state_value = isset($_GET['state']) ? wp_unslash($_GET['state']) : '';
		$state = is_string($state_value) ? sanitize_text_field($state_value) : '';
		if (!preg_match('/^[a-f0-9]{64}$/', $state)) {
			wp_die(esc_html__('Die PayPal-Sitzung ist abgelaufen oder ungültig.', 'eab'));
		}
		$state_data = $state ? get_transient('eab_paypal_return_' . $state) : false;
		if (!is_array($state_data) || empty($state_data['event_id']) || empty($state_data['booking_id']) ||
			empty($state_data['order_id']) || empty($state_data['amount']) || empty($state_data['currency']) ||
			empty($state_data['quantity']) || empty($state_data['capture_request_id']) ||
			!is_string($state_data['order_id']) || !preg_match('/^[A-Z0-9-]+$/', $state_data['order_id']) ||
			!is_string($state_data['capture_request_id']) || !preg_match('/^[a-f0-9]{32}$/', $state_data['capture_request_id'])) {
			wp_die(esc_html__('Die PayPal-Sitzung ist abgelaufen oder ungültig.', 'eab'));
		}

		$event_id = absint($state_data['event_id']);
		if (!empty($_GET['cancel'])) {
			delete_transient('eab_paypal_return_' . $state);
			$this->_redirect_to_event($event_id, 'cancelled');
		}
		$token_value = isset($_GET['token']) ? wp_unslash($_GET['token']) : '';
		$order_id = is_string($token_value) ? sanitize_text_field($token_value) : '';
		if (!$order_id) {
			$this->_redirect_to_event($event_id, 'error');
		}
		if (!hash_equals($state_data['order_id'], $order_id)) {
			wp_die(esc_html__('Die PayPal-Bestellnummer stimmt nicht mit der Sitzung überein.', 'eab'));
		}

		$booking = Eab_EventModel::get_booking($state_data['booking_id']);
		if (!$booking || (int)$booking->event_id !== $event_id) {
			wp_die(esc_html__('Die bezahlte Buchung wurde nicht gefunden.', 'eab'));
		}
		if (Eab_EventModel::get_booking_meta($booking->id, 'booking_transaction_key')) {
			delete_transient('eab_paypal_return_' . $state);
			$this->_redirect_to_event($event_id, 'success');
		}

		$capture = $this->_api_request(
			'POST',
			'/v2/checkout/orders/' . rawurlencode($order_id) . '/capture',
			array(),
			$state_data['capture_request_id']
		);
		if (is_wp_error($capture) || !$this->_capture_matches_order($capture, $state_data)) {
			$this->_redirect_to_event($event_id, 'error');
		}

		$payment = $capture['purchase_units'][0]['payments']['captures'][0];
		if (false === Eab_EventModel::update_booking_meta($booking->id, 'eab_paypal_order_id', sanitize_text_field($order_id)) ||
			false === Eab_EventModel::update_booking_meta($booking->id, 'booking_ticket_count', (int)$state_data['quantity']) ||
			false === Eab_EventModel::update_booking_meta($booking->id, 'booking_transaction_key', sanitize_text_field($payment['id']))) {
			$this->_redirect_to_event($event_id, 'error');
		}
		do_action('eab-ipn-event_paid', $event_id, $state_data['amount'] * $state_data['quantity'], $booking->id);
		delete_transient('eab_paypal_return_' . $state);
		$this->_redirect_to_event($event_id, 'success');
	}

	private function _capture_matches_order ($capture, $state_data) {
		if (empty($capture['status']) || 'COMPLETED' !== $capture['status'] ||
			empty($capture['purchase_units'][0]['payments']['captures'][0])) {
			return false;
		}
		$payment = $capture['purchase_units'][0]['payments']['captures'][0];
		$amount = isset($payment['amount']['value']) ? (string)$payment['amount']['value'] : '';
		$currency = isset($payment['amount']['currency_code']) ? $payment['amount']['currency_code'] : '';
		$booking_id = isset($capture['purchase_units'][0]['custom_id']) ? $capture['purchase_units'][0]['custom_id'] : '';
		return !empty($payment['id']) && !empty($payment['status']) && 'COMPLETED' === $payment['status'] &&
			hash_equals((string)$state_data['amount'], $amount) &&
			hash_equals((string)$state_data['currency'], (string)$currency) &&
			hash_equals((string)$state_data['booking_id'], (string)$booking_id);
	}

	private function _get_approval_url ($order) {
		if (empty($order['links']) || !is_array($order['links'])) {
			return false;
		}
		foreach ($order['links'] as $link) {
			if (empty($link['href']) || empty($link['rel']) || !in_array($link['rel'], array('approve', 'payer-action'), true)) {
				continue;
			}
			$parts = wp_parse_url($link['href']);
			$expected_hosts = $this->options->get_option('paypal_sandbox')
				? array('www.sandbox.paypal.com', 'sandbox.paypal.com')
				: array('www.paypal.com', 'paypal.com');
			if (!empty($parts['scheme']) && 'https' === strtolower($parts['scheme']) &&
				!empty($parts['host']) && in_array(strtolower($parts['host']), $expected_hosts, true)) {
				return $link['href'];
			}
		}
		return false;
	}

	private function _api_request ($method, $path, $body = array(), $request_id = '') {
		$token = $this->_get_access_token();
		if (is_wp_error($token)) {
			return $token;
		}
		$args = array(
			'method' => $method,
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type' => 'application/json',
				'Prefer' => 'return=representation',
			),
		);
		if ($request_id) {
			$args['headers']['PayPal-Request-Id'] = $request_id;
		}
		if ('GET' !== $method) {
			$args['body'] = wp_json_encode($body);
		}
		$response = wp_remote_request($this->_api_base() . $path, $args);
		if (is_wp_error($response)) {
			return new WP_Error('eab_paypal_request_failed', __('Die Verbindung zu PayPal ist fehlgeschlagen.', 'eab'));
		}
		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (wp_remote_retrieve_response_code($response) < 200 || wp_remote_retrieve_response_code($response) >= 300 || !is_array($data)) {
			return new WP_Error('eab_paypal_api_error', __('PayPal konnte die Zahlung nicht verarbeiten. Bitte prüfe die PayPal-Einstellungen und versuche es erneut.', 'eab'));
		}
		return $data;
	}

	private function _get_access_token () {
		$client_id = $this->options->get_option('paypal_client_id');
		$client_secret = $this->options->get_option('paypal_client_secret');
		if (!$client_id || !$client_secret) {
			return new WP_Error('eab_paypal_not_configured', __('PayPal REST Client-ID und Secret sind nicht vollständig eingerichtet.', 'eab'));
		}
		$cache_key = 'eab_paypal_token_' . substr(hash('sha256', $client_id . ':' . $client_secret . ':' . $this->_api_base()), 0, 20);
		$cached_token = get_transient($cache_key);
		if ($cached_token) {
			return $cached_token;
		}

		$response = wp_remote_post($this->_api_base() . '/v1/oauth2/token', array(
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode($client_id . ':' . $client_secret),
				'Accept' => 'application/json',
				'Accept-Language' => 'en_US',
			),
			'body' => array('grant_type' => 'client_credentials'),
		));
		if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
			return new WP_Error('eab_paypal_auth_failed', __('PayPal konnte die REST-Anmeldedaten nicht bestätigen.', 'eab'));
		}
		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (empty($data['access_token'])) {
			return new WP_Error('eab_paypal_auth_failed', __('PayPal hat kein REST-Zugriffstoken zurückgegeben.', 'eab'));
		}
		$expires = !empty($data['expires_in']) ? max(60, (int)$data['expires_in'] - 60) : 300;
		set_transient($cache_key, $data['access_token'], $expires);
		return $data['access_token'];
	}

	private function _api_base () {
		return $this->options->get_option('paypal_sandbox')
			? 'https://api-m.sandbox.paypal.com'
			: 'https://api-m.paypal.com';
	}

	private function _currency_decimals ($currency) {
		$zero_decimals = array('BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF');
		$three_decimals = array('BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND');
		if (in_array($currency, $zero_decimals, true)) {
			return 0;
		}
		return in_array($currency, $three_decimals, true) ? 3 : 2;
	}

	private function _redirect_to_event ($event_id, $status) {
		$url = get_permalink($event_id);
		if (!$url) {
			$url = home_url('/');
		}
		wp_safe_redirect(add_query_arg('eab_payment_status', $status, $url));
		exit;
	}
}

new Eab_Paypal_Checkout();
