<?php

/**
 * Manage all AJAX actions
 */
class Eab_Ajax {

	public function __construct() {
		add_action('wp_ajax_nopriv_eab_paypal_ipn', array($this, 'process_paypal_ipn'));
		add_action('wp_ajax_eab_paypal_ipn', array($this, 'process_paypal_ipn'));
		add_action('wp_ajax_nopriv_eab_list_rsvps', array($this, 'process_list_rsvps'));
		add_action('wp_ajax_eab_list_rsvps', array($this, 'process_list_rsvps'));

		// End API login & form section
		add_action('wp_ajax_eab_cancel_attendance', array($this, 'handle_attendance_cancel'));
		add_action('wp_ajax_eab_delete_attendance', array($this, 'handle_attendance_delete'));
		add_action('wp_ajax_eab_add_attendance', array($this, 'handle_attendance_add'));
	}

	function process_paypal_ipn() {
		$req = 'cmd=_notify-validate';

		$request = $_REQUEST;

		$post_values = "";
		$cart = array();
		foreach ($request as $key => $value) {
			$value = urlencode(stripslashes($value));
			$req .= "&$key=$value";
			$post_values .= " $key : $value\n";
		}
		$pay_to_email = isset($request['receiver_email']) && is_scalar($request['receiver_email']) ? $request['receiver_email'] : '';
		$pay_from_email = isset($request['payer_email']) && is_scalar($request['payer_email']) ? $request['payer_email'] : '';
		$transaction_id = isset($request['txn_id']) && is_scalar($request['txn_id']) ? sanitize_text_field($request['txn_id']) : '';

		$status = isset($request['payment_status']) && is_scalar($request['payment_status']) ? $request['payment_status'] : '';
		$amount = isset($request['mc_gross']) && is_scalar($request['mc_gross']) ? $request['mc_gross'] : '';
		$ticket_count = isset($request['quantity']) && is_scalar($request['quantity']) ? absint($request['quantity']) : 0;
		$currency = isset($request['mc_currency']) && is_scalar($request['mc_currency']) ? $request['mc_currency'] : '';
		$test_ipn = isset($request['test_ipn']) && is_scalar($request['test_ipn']) ? $request['test_ipn'] : '';
		$event_id = isset($request['item_number']) && is_scalar($request['item_number']) ? absint($request['item_number']) : 0;
		$booking_id = isset($request['booking_id']) && is_scalar($request['booking_id']) ? absint($request['booking_id']) : 0;
		$blog_id = isset($request['blog_id']) && is_scalar($request['blog_id']) ? absint($request['blog_id']) : 0;

		if (is_multisite()) switch_to_blog($blog_id);
		$eab_options = get_option('psource_event_default');

		$header = "";
		// post back to PayPal system to validate
		$header .= "POST /cgi-bin/webscr HTTP/1.1\r\n";
		// Sandbox host: http://stackoverflow.com/questions/17477815/receiving-error-invalid-host-header-from-paypal-ipn
		if ((int)@$eab_options['paypal_sandbox'] == 1) $header .= "Host: ipnpb.sandbox.paypal.com\r\n";
		else $header .= "Host: ipnpb.paypal.com\r\n";

		// End host
		$header .= "Content-Type: application/x-www-form-urlencoded\r\n";
		$header .= "Connection: Close\r\n";
		$header .= "Content-Length: " . strlen($req) . "\r\n\r\n";

		if ((int)@$eab_options['paypal_sandbox'] == 1) {
			$fp = fsockopen ('ssl://ipnpb.sandbox.paypal.com', 443, $errno, $errstr, 30);
		} else {
			$fp = fsockopen ('ssl://ipnpb.paypal.com', 443, $errno, $errstr, 30);
		}

		define( 'EAB_PROCESSING_PAYPAL_IPN', true );

		$booking_obj = Eab_EventModel::get_booking($booking_id);

		if (!$booking_obj || !$booking_obj->id) {
			header('HTTP/1.0 404 Not Found');
			header('Content-type: text/plain; charset=UTF-8');
			print 'Booking not found';
			exit(0);
		}

		if ($booking_obj->event_id != $event_id) {
			header('HTTP/1.0 404 Not Found');
			header('Content-type: text/plain; charset=UTF-8');
			print 'Fake event id. REF: PP0';
			exit(0);
		}

		if (!isset($eab_options['currency']) || $eab_options['currency'] != $currency) {
			header('HTTP/1.0 400 Bad Request');
			header('Content-type: text/plain; charset=UTF-8');
			print 'We were not expecting you. REF: PP1';
			exit(0);
		}

		if (strcasecmp($status, 'Completed') !== 0 || !$ticket_count || !is_numeric($amount)) {
			header('HTTP/1.0 400 Bad Request');
			header('Content-type: text/plain; charset=UTF-8');
			print 'We were not expecting you. REF: PP2';
			exit(0);
		}

		$event_price = apply_filters('eab-payment-event_price-for_user', get_post_meta($event_id, 'psource_event_fee', true), $event_id, $booking_obj->user_id);
		$valid_prices = is_array($event_price) ? $event_price : array($event_price);
		$valid_amount = false;
		foreach ($valid_prices as $price_tier) {
			$unit_price = is_array($price_tier) && isset($price_tier['fee']) ? $price_tier['fee'] : $price_tier;
			if (is_numeric($unit_price) && (float)$unit_price > 0 &&
				abs((float)$amount - round((float)$unit_price * $ticket_count, 3)) < 0.0005) {
				$valid_amount = true;
				break;
			}
		}
		if (!$valid_amount) {
			header('HTTP/1.0 400 Bad Request');
			header('Content-type: text/plain; charset=UTF-8');
			print 'We were not expecting you. REF: PP2';
			exit(0);
		}

		if (strtolower($pay_to_email) != strtolower(@$eab_options['paypal_email'])) {
			header('HTTP/1.0 400 Bad Request');
			header('Content-type: text/plain; charset=UTF-8');
			print 'We were not expecting you. REF: PP3';
			exit(0);
		}

		if (!$fp) {
			header('HTTP/1.0 400 Bad Request');
			header('Content-type: text/plain; charset=UTF-8');
			print 'We were not expecting you. REF: PP4';
			exit(0);
		} else {
			fputs ($fp, $header . $req);
			while (!feof($fp)) {
				$res = trim(fgets ($fp, 1024));
				if (strcmp ($res, "VERIFIED") == 0) break;
				if (strcmp ($res, "INVALID") == 0) break;
			}
			if (strcmp ($res, "VERIFIED") == 0) {
				if ($test_ipn == 1) {
					if ((int)@$eab_options['paypal_sandbox'] == 1) {
						// Sandbox, it's allowed so do stuff
						Eab_EventModel::update_booking_meta($booking_obj->id, 'booking_transaction_key', $transaction_id);
						Eab_EventModel::update_booking_meta($booking_obj->id, 'booking_ticket_count', $ticket_count);
						do_action('eab-ipn-event_paid', $event_id, $amount, $booking_obj->id);
					} else {
						// Sandbox, not allowed, bail out
						header('HTTP/1.0 400 Bad Request');
						header('Content-type: text/plain; charset=UTF-8');
						print 'We were not expecting you. REF: PP1';
						exit(0);
					}
				} else {
					// Paid
					Eab_EventModel::update_booking_meta($booking_obj->id, 'booking_transaction_key', $transaction_id);
					Eab_EventModel::update_booking_meta($booking_obj->id, 'booking_ticket_count', $ticket_count);
					do_action('eab-ipn-event_paid', $event_id, $amount, $booking_obj->id);
				}
				header('HTTP/1.0 200 OK');
				header('Content-type: text/plain; charset=UTF-8');
				print 'Success';
				exit(0);
			} else if (strcmp ($res, "INVALID") == 0) {
				$message = "Invalid PayPal IPN $transaction_id";
			}
			fclose ($fp);
		}
		if (is_multisite()) restore_current_blog();
		header('HTTP/1.0 200 OK');
		header('Content-type: text/plain; charset=UTF-8');
		print 'Thank you very much for letting us know. REF: '.$message;
		exit(0);
	}

	function process_list_rsvps() {
		// Security: Nonce verification
		check_ajax_referer('eab_list_rsvps_nonce', 'nonce');
		
		// Security: User must be logged in
		if (!is_user_logged_in()) {
			wp_send_json_error('Not authenticated');
		}
		
		global $post;

		$post_id = intval($_REQUEST['pid']);
		$post = get_post($post_id);
		
		// Security: Capability check
		if (!$post || !current_user_can('edit_post', $post_id)) {
			wp_send_json_error('Not authorized to view RSVPs for this post');
		}
		
		echo Eab_Template::get_rsvps($post);

		exit(0);
	}

	function handle_attendance_cancel () {
		// Security: Nonce verification
		check_ajax_referer('eab_attendance_nonce', 'nonce');
		
		// Security: User must be logged in
		if (!is_user_logged_in()) {
			wp_send_json_error('Not authenticated');
		}
		
		$eab = events_and_bookings();
		$user_id = (int)$_POST['user_id'];
		$post_id = (int)$_POST['post_id'];

		// Security: Capability check - user must be able to edit this post
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error('Not authorized to edit this post');
		}

		$post = get_post($post_id);
		$event = new Eab_EventModel($post);
		$event->cancel_attendance($user_id);
		echo $eab->meta_box_part_bookings($post);
		die;
	}

	function handle_attendance_delete () {
		// Security: Nonce verification
		check_ajax_referer('eab_attendance_nonce', 'nonce');
		
		// Security: User must be logged in
		if (!is_user_logged_in()) {
			wp_send_json_error('Not authenticated');
		}
		
		$eab = events_and_bookings();
		$user_id = (int)$_POST['user_id'];
		$post_id = (int)$_POST['post_id'];

		// Security: Capability check - user must be able to edit this post
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error('Not authorized to edit this post');
		}

		$post = get_post($post_id);
		$event = new Eab_EventModel($post);
		$event->delete_attendance($user_id);
		echo $eab->meta_box_part_bookings($post);
		die;
	}

	function handle_attendance_add () {
		// Security: Nonce verification
		check_ajax_referer('eab_attendance_nonce', 'nonce');
		
		// Security: User must be logged in
		if (!is_user_logged_in()) {
			wp_send_json_error('Not authenticated');
		}
		
		$eab = events_and_bookings();
		$data = stripslashes_deep($_POST);
		$email = sanitize_email($data['user']);
		$status = sanitize_text_field($data['status']);
		$post_id = intval($data['post_id']);
		$allowed = array(Eab_EventModel::BOOKING_YES, Eab_EventModel::BOOKING_NO, Eab_EventModel::BOOKING_MAYBE);

		// Security: Capability check - user must be able to edit this post
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error('Not authorized to edit this post');
		}

		$post = get_post($post_id);
		if (is_email($email) && $post_id && in_array($status, $allowed)) {
			$user = get_user_by('email', $email);
			if ($user && !empty($user->ID)) {
                                $user_id = $user->ID;
			}
                        else
                        {
                                list($username, $domain) = explode('@', $email, 2);
                                $username = sanitize_user(trim($username));
                                while (username_exists($username)) {
                                        $username .= rand(0,9);
                                }
                
                                $password = wp_generate_password(12, false);
                                $user_id = wp_create_user($username, $password, $email);
                        }
                        
                        $event = new Eab_EventModel($post);
			$event->add_attendance($user_id, $status);
		}
		echo $eab->meta_box_part_bookings($post);
		die;
	}
}

new Eab_Ajax();