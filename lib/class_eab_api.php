<?php

class Eab_Api {

	private $_data;

	public function __construct () {
		$this->_data = Eab_Options::get_instance();
		add_filter('eab-settings-before_save', array($this, 'save_settings'));
	}

	public function initialize () {
		add_action('wp_ajax_nopriv_eab_get_form', array($this, 'handle_get_form'));
		add_action('wp_ajax_eab_get_form', array($this, 'handle_get_form'));
		add_action('admin_post_nopriv_eab_oauth_start', array($this, 'handle_oauth_start'));
		add_action('admin_post_eab_oauth_start', array($this, 'handle_oauth_start'));
		add_action('admin_post_nopriv_eab_oauth_callback', array($this, 'handle_oauth_callback'));
		add_action('admin_post_eab_oauth_callback', array($this, 'handle_oauth_callback'));
		if ( $this->_data->get_option('accept_api_logins') ) {
			add_action('wp_ajax_nopriv_eab_facebook_login', array($this, 'handle_facebook_login'));

			add_action('wp_ajax_nopriv_eab_get_twitter_auth_url', array($this, 'handle_get_twitter_auth_url'));
			add_action('wp_ajax_nopriv_eab_twitter_login', array($this, 'handle_twitter_login'));

			add_action('wp_ajax_nopriv_eab_get_google_auth_url', array($this, 'handle_get_google_auth_url'));
			add_action('wp_ajax_nopriv_eab_google_login', array($this, 'handle_google_login'));
			add_action('wp_ajax_nopriv_eab_google_plus_login', array($this, 'handle_google_plus_login'));

			add_action('wp_ajax_nopriv_eab_wordpress_login', array($this, 'handle_wordpress_login'));
			add_action('wp_ajax_nopriv_eab_wordpress_register', array($this, 'handle_wordpress_register'));

			// API avatars
			add_filter('get_avatar', array($this, 'get_social_api_avatar'), 10, 3);

			// Keep the old OpenID handler available only while its fallback is needed.
			if (!$this->_uses_server_oauth('google')) {
				if ( !class_exists( 'LightOpenID' ) ) {
					include_once EAB_PLUGIN_DIR . 'lib/lightopenid/openid.php';
				}
				$this->openid = new LightOpenID;
				$this->openid->identity = 'https://www.google.com/accounts/o8/id';
				$this->openid->required = array('namePerson/first', 'namePerson/last', 'namePerson/friendly', 'contact/email');
				if (!empty($_REQUEST['openid_ns'])) {
					$cache = $this->openid->getAttributes();
					if (isset($cache['namePerson/first']) || isset($cache['namePerson/last']) || isset($cache['contact/email'])) {
						$_SESSION['wdcp_google_user_cache'] = $cache;
					}
				}
				$this->_google_user_cache = isset($_SESSION['wdcp_google_user_cache']) ? $_SESSION['wdcp_google_user_cache'] : false;
			}

		}
	}

	private function _oauth_credentials ($provider) {
		if ('google' === $provider) {
			return array(
				'client_id' => $this->_data->get_option('google-client_id'),
				'client_secret' => $this->_data->get_option('google-client_secret'),
			);
		}
		if ('facebook' === $provider) {
			return array(
				'client_id' => $this->_data->get_option('facebook-app_id'),
				'client_secret' => $this->_data->get_option('facebook-app_secret'),
			);
		}
		return array();
	}

	private function _uses_server_oauth ($provider) {
		$credentials = $this->_oauth_credentials($provider);
		return !empty($credentials['client_id']) && !empty($credentials['client_secret']);
	}

	private function _oauth_redirect_uri ($provider) {
		return add_query_arg(
			array('action' => 'eab_oauth_callback', 'provider' => $provider),
			admin_url('admin-post.php')
		);
	}

	private function _is_valid_oauth_state ($state, $cookie_state) {
		return is_string($state) && is_string($cookie_state) &&
			(bool)preg_match('/^[a-f0-9]{64}$/', $state) &&
			hash_equals($cookie_state, $state);
	}

	public function handle_oauth_start () {
		if (!$this->_data->get_option('accept_api_logins')) {
			wp_die(esc_html__('Social-Logins sind deaktiviert.', 'eab'));
		}

		$provider_value = isset($_GET['provider']) ? wp_unslash($_GET['provider']) : '';
		$provider = is_string($provider_value) ? sanitize_key($provider_value) : '';
		if (!in_array($provider, array('google', 'facebook'), true) || !$this->_uses_server_oauth($provider)) {
			wp_die(esc_html__('Diese Social-Anmeldung ist nicht konfiguriert.', 'eab'));
		}

		$return_url = isset($_GET['return_to']) && is_string($_GET['return_to']) ? wp_unslash($_GET['return_to']) : home_url('/');
		$return_url = wp_validate_redirect($return_url, home_url('/'));
		$event_id = isset($_GET['event_id']) && is_scalar($_GET['event_id']) ? absint($_GET['event_id']) : 0;
		$rsvp_status_value = isset($_GET['rsvp_status']) ? wp_unslash($_GET['rsvp_status']) : '';
		$rsvp_status = is_string($rsvp_status_value) ? sanitize_key($rsvp_status_value) : '';
		if (!in_array($rsvp_status, array('yes', 'maybe', 'no'), true)) {
			$rsvp_status = '';
		}
		if ($event_id && Eab_EventModel::POST_TYPE !== get_post_type($event_id)) {
			$event_id = 0;
			$rsvp_status = '';
		}

		$state = bin2hex(random_bytes(32));
		$verifier = 'google' === $provider ? bin2hex(random_bytes(32)) : '';
		$stored = set_transient('eab_oauth_' . $state, array(
			'provider' => $provider,
			'return_url' => $return_url,
			'event_id' => $event_id,
			'rsvp_status' => $rsvp_status,
			'verifier' => $verifier,
		), 600);
		if (!$stored) {
			wp_die(esc_html__('Der Anmeldevorgang konnte nicht sicher vorbereitet werden. Bitte versuche es erneut.', 'eab'));
		}

		$cookie_path = defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/';
		$cookie_name = 'eab_oauth_state_' . $provider . '_' . $state;
		if (!setcookie($cookie_name, $state, array(
			'expires' => time() + 600,
			'path' => $cookie_path,
			'secure' => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		))) {
			delete_transient('eab_oauth_' . $state);
			wp_die(esc_html__('Der Anmeldevorgang konnte nicht sicher vorbereitet werden. Bitte versuche es erneut.', 'eab'));
		}

		$credentials = $this->_oauth_credentials($provider);
		$redirect_uri = $this->_oauth_redirect_uri($provider);
		if ('google' === $provider) {
			$challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
			$authorize_url = add_query_arg(array(
				'client_id' => $credentials['client_id'],
				'redirect_uri' => $redirect_uri,
				'response_type' => 'code',
				'scope' => 'openid email profile',
				'state' => $state,
				'code_challenge' => $challenge,
				'code_challenge_method' => 'S256',
			), 'https://accounts.google.com/o/oauth2/v2/auth');
		} else {
			$authorize_url = add_query_arg(array(
				'client_id' => $credentials['client_id'],
				'redirect_uri' => $redirect_uri,
				'response_type' => 'code',
				'scope' => 'email,public_profile',
				'state' => $state,
			), 'https://www.facebook.com/v27.0/dialog/oauth');
		}

		wp_redirect($authorize_url);
		exit;
	}

	public function handle_oauth_callback () {
		$provider_value = isset($_GET['provider']) ? wp_unslash($_GET['provider']) : '';
		$provider = is_string($provider_value) ? sanitize_key($provider_value) : '';
		if (!in_array($provider, array('google', 'facebook'), true)) {
			wp_die(esc_html__('Ungültiger Social-Login-Anbieter.', 'eab'));
		}

		$state_value = isset($_GET['state']) ? wp_unslash($_GET['state']) : '';
		$state = is_string($state_value) ? sanitize_text_field($state_value) : '';
		if (!preg_match('/^[a-f0-9]{64}$/', $state)) {
			wp_die(esc_html__('Die Social-Anmeldung konnte nicht verifiziert werden. Bitte versuche es erneut.', 'eab'));
		}
		$cookie_name = 'eab_oauth_state_' . $provider . '_' . $state;
		$cookie_state_value = isset($_COOKIE[$cookie_name]) ? wp_unslash($_COOKIE[$cookie_name]) : '';
		$cookie_state = is_string($cookie_state_value) ? sanitize_text_field($cookie_state_value) : '';
		$cookie_path = defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/';
		setcookie($cookie_name, '', array(
			'expires' => time() - 3600,
			'path' => $cookie_path,
			'secure' => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		));
		if (!$this->_is_valid_oauth_state($state, $cookie_state)) {
			wp_die(esc_html__('Die Social-Anmeldung konnte nicht verifiziert werden. Bitte versuche es erneut.', 'eab'));
		}

		$state_key = 'eab_oauth_' . $state;
		$state_data = get_transient($state_key);
		delete_transient($state_key);
		if (!is_array($state_data) || empty($state_data['provider']) || $state_data['provider'] !== $provider ||
			empty($state_data['return_url']) || !is_string($state_data['return_url'])) {
			wp_die(esc_html__('Die Social-Anmeldesitzung ist abgelaufen. Bitte versuche es erneut.', 'eab'));
		}

		$return_url = wp_validate_redirect($state_data['return_url'], home_url('/'));
		$code_value = isset($_GET['code']) ? wp_unslash($_GET['code']) : '';
		if (!empty($_GET['error']) || !is_string($code_value) || '' === $code_value) {
			$this->_finish_oauth_redirect($return_url, false);
		}

		$credentials = $this->_oauth_credentials($provider);
		if (empty($credentials['client_id']) || empty($credentials['client_secret'])) {
			$this->_finish_oauth_redirect($return_url, false);
		}

		$redirect_uri = $this->_oauth_redirect_uri($provider);
		$code = sanitize_text_field($code_value);
		if ('google' === $provider) {
			if (empty($state_data['verifier']) || !is_string($state_data['verifier'])) {
				$this->_finish_oauth_redirect($return_url, false);
			}
			$token_response = wp_remote_post('https://oauth2.googleapis.com/token', array(
				'timeout' => 15,
				'headers' => array('Content-Type' => 'application/x-www-form-urlencoded'),
				'body' => array(
					'client_id' => $credentials['client_id'],
					'client_secret' => $credentials['client_secret'],
					'code' => $code,
					'code_verifier' => $state_data['verifier'],
					'grant_type' => 'authorization_code',
					'redirect_uri' => $redirect_uri,
				),
			));
			if (is_wp_error($token_response) || 200 !== wp_remote_retrieve_response_code($token_response)) {
				$this->_finish_oauth_redirect($return_url, false);
			}
			$token_data = json_decode(wp_remote_retrieve_body($token_response), true);
			if (empty($token_data['access_token']) || !is_string($token_data['access_token'])) {
				$this->_finish_oauth_redirect($return_url, false);
			}
			$profile_response = wp_remote_get('https://openidconnect.googleapis.com/v1/userinfo', array(
				'timeout' => 15,
				'headers' => array('Authorization' => 'Bearer ' . $token_data['access_token']),
			));
			if (is_wp_error($profile_response) || 200 !== wp_remote_retrieve_response_code($profile_response)) {
				$this->_finish_oauth_redirect($return_url, false);
			}
			$profile = json_decode(wp_remote_retrieve_body($profile_response), true);
			if (empty($profile['email_verified'])) {
				$this->_finish_oauth_redirect($return_url, false);
			}
		} else {
			$token_url = add_query_arg(array(
				'client_id' => $credentials['client_id'],
				'client_secret' => $credentials['client_secret'],
				'code' => $code,
				'redirect_uri' => $redirect_uri,
			), 'https://graph.facebook.com/v27.0/oauth/access_token');
			$token_response = wp_remote_get($token_url, array('timeout' => 15));
			if (is_wp_error($token_response) || 200 !== wp_remote_retrieve_response_code($token_response)) {
				$this->_finish_oauth_redirect($return_url, false);
			}
			$token_data = json_decode(wp_remote_retrieve_body($token_response), true);
			if (empty($token_data['access_token']) || !is_string($token_data['access_token'])) {
				$this->_finish_oauth_redirect($return_url, false);
			}
			$profile_response = wp_remote_get('https://graph.facebook.com/v27.0/me?fields=id,email,first_name,last_name,name', array(
				'timeout' => 15,
				'headers' => array('Authorization' => 'Bearer ' . $token_data['access_token']),
			));
			if (is_wp_error($profile_response) || 200 !== wp_remote_retrieve_response_code($profile_response)) {
				$this->_finish_oauth_redirect($return_url, false);
			}
			$profile = json_decode(wp_remote_retrieve_body($profile_response), true);
		}

		if (!$this->_complete_provider_login($provider, $profile)) {
			$this->_finish_oauth_redirect($return_url, false);
		}
		$this->_finish_oauth_redirect($return_url, true, $state_data);
	}

	private function _complete_provider_login ($provider, $profile) {
		if (!is_array($profile) || empty($profile['email']) || !is_string($profile['email']) || !is_email($profile['email'])) {
			return false;
		}
		$email = sanitize_email($profile['email']);
		$user = get_user_by('email', $email);
		if (!$user) {
			$first_name = !empty($profile['given_name']) ? $profile['given_name'] : (!empty($profile['first_name']) ? $profile['first_name'] : '');
			$last_name = !empty($profile['family_name']) ? $profile['family_name'] : (!empty($profile['last_name']) ? $profile['last_name'] : '');
			$first_name = is_string($first_name) ? sanitize_text_field($first_name) : '';
			$last_name = is_string($last_name) ? sanitize_text_field($last_name) : '';
			$name = trim($first_name . ' ' . $last_name);
			if (!$name && !empty($profile['name']) && is_string($profile['name'])) {
				$name = $profile['name'];
			}
			$email_name = strstr($email, '@', true);
			$username = sanitize_user($name ? strtolower(str_replace(' ', '_', $name)) : $email_name, true);
			$base_username = $username ? substr($username, 0, 50) : 'eab_user';
			$username = $base_username;
			for ($suffix = 1; username_exists($username); $suffix++) {
				$username = substr($base_username, 0, 50 - strlen((string)$suffix)) . $suffix;
			}
			$user_id = wp_create_user($username, wp_generate_password(32, true, true), $email);
			if (is_wp_error($user_id)) {
				return false;
			}
			$user = get_userdata($user_id);
			if ($first_name) {
				update_user_meta($user_id, 'first_name', $first_name);
			}
			if ($last_name) {
				update_user_meta($user_id, 'last_name', $last_name);
			}
		}

		if (!$user || is_wp_error($user)) {
			return false;
		}
		$user_id = (int)$user->ID;
		if ('facebook' === $provider && !empty($profile['id']) && is_string($profile['id'])) {
			update_user_meta($user_id, '_eab_fb', array('id' => sanitize_text_field($profile['id'])));
		}
		if ('google' === $provider && !empty($profile['sub']) && is_string($profile['sub'])) {
			update_user_meta($user_id, '_eab_google', sanitize_text_field($profile['sub']));
		}
		wp_set_current_user($user_id, $user->user_login);
		wp_set_auth_cookie($user_id);
		do_action('wp_login', $user->user_login, $user);
		return true;
	}

	private function _finish_oauth_redirect ($return_url, $success, $state_data = array()) {
		$redirect_args = array('eab_oauth_login' => $success ? 'success' : 'error');
		if ($success && !empty($state_data['event_id']) && !empty($state_data['rsvp_status'])) {
			$redirect_args['eab_rsvp_event'] = absint($state_data['event_id']);
			$redirect_args['eab_rsvp_status'] = sanitize_key($state_data['rsvp_status']);
		}
		wp_safe_redirect(add_query_arg($redirect_args, $return_url));
		exit;
	}

	public function enqueue_api_scripts () {
		if (!$this->_data->get_option('accept_api_logins')) return false;
		$domain = get_bloginfo('name');
		$domain = $domain ? $domain : __('WordPress', 'eab');

		$show_facebook	= !$this->_data->get_option('api_login-hide-facebook');
		$show_twitter 	= !$this->_data->get_option('api_login-hide-twitter');
		$show_google 	= !$this->_data->get_option('api_login-hide-google');

		$registration_msg = '';
		$registration_services = array();
		if ($show_facebook) $registration_services[] = 'Facebook';
		if ($show_twitter) $registration_services[] = 'Twitter';
		if ($show_google) $registration_services[] = 'Google';

		// Properly enumerate supported service IDs and construct the registration supplement message.
		if (!empty($registration_services)) {
			if (count($registration_services) > 1) {
				$supported_ids = sprintf(
					_x('%s oder %s', 'Unterstützte Registrierungsdienste: Die erste Variable kann ein einzelner Dienst oder eine durch Kommas getrennte Aufzählung sein', 'eab'),
					join(', ', array_slice(
						$registration_services,
						0,
						count($registration_services)-1
					)),
					end($registration_services)
				);
			} else $supported_ids = end($registration_services);
			$registration_msg = sprintf(_x(' - oder klicke einfach auf Abbrechen, um Dich mit Deiner %s-ID zu registrieren', 'eab'), $supported_ids);
		}

		wp_enqueue_script('eab_api_js', EAB_PLUGIN_URL . 'js/eab-api.js', array('jquery'), Eab_EventsHub::CURRENT_VERSION);
		wp_localize_script('eab_api_js', 'l10nEabApi', apply_filters('eab-javascript-api_vars', array(
			'facebook' 				=> __('Mit Facebook einloggen', 'eab'),
			'twitter' 				=> __('Mit Twitter einloggen', 'eab'),
			'google' 				=> __('Mit Google einloggen', 'eab'),
			'wordpress' 			=> sprintf(__('Mit %s einloggen', 'eab'), $domain),
			'cancel' 				=> __('Abbrechen', 'eab'),
			'please_wait' 			=> __('Bitte warten...', 'eab'),

			'wp_register' 			=> __('Registrieren', 'eab'),
			'wp_registration_msg' 	=> sprintf(_x('Erstelle einen Benutzernamen, um Dich für %s zu registrieren.', 'Die Variable ist ein zusätzlicher Registrierungsteil', 'eab'), $registration_msg),
			'wp_login' 				=> __('Einloggen', 'eab'),
			'wp_login_msg' 			=> sprintf(_x('Melde Dich mit Deinen vorhandenen Benutzernamen an, um Dich für %s zu registrieren.', 'Die Variable ist ein zusätzlicher Registrierungsteil', 'eab'), $registration_msg),
			'wp_username' 			=> __('Nutzername', 'eab'),
			'wp_password' 			=> __('Passwort', 'eab'),
			'wp_email' 				=> __('Email', 'eab'),
			'wp_toggle_on' 			=> __('Schon ein Mitglied? Hier anmelden', 'eab'),
			'wp_toggle_off' 		=> __('Klicke hier, um Dich zu registrieren', 'eab'),
			'wp_lost_pw_text' 		=> __('Passwort vergessen', 'eab'),
			'wp_lost_pw_url' 		=> wp_lostpassword_url(),
			'wp_submit' 			=> __('Übermitteln', 'eab'),
			'wp_cancel' 			=> __('Abbrechen', 'eab'),
			// Vars
			'data' 					=> array(
				'show_facebook' 		=> $show_facebook,
				'show_twitter' 			=> $show_twitter,
				'show_google' 			=> $show_google,
				'show_wordpress' 		=> !$this->_data->get_option('api_login-hide-wordpress'),
				'gg_client_id' 			=> $this->_data->get_option('google-client_id'),
				'oauth_start_url'		=> admin_url('admin-post.php'),
				'oauth_modes'			=> array(
					'facebook' => $this->_uses_server_oauth('facebook') ? 'server' : 'legacy',
					'google' => $this->_uses_server_oauth('google') ? 'server' : 'legacy',
				),
			),
			'oauth_login_failed' => __('Anmeldung fehlgeschlagen. Bitte versuche es erneut oder nutze eine andere Anmeldemöglichkeit.', 'eab'),
			//validation error for worpress popup
			'wp_missing_username_password' 	=> __( 'Benutzername und Passwort sind erforderlich!', 'eab' ),
			'wp_username_pass_invalid' 		=> __( 'Ungültiger Benutzername oder Passwort!', 'eab' ),
			'wp_missing_user_email' 		=> __( 'Benutzername und E-Mail sind erforderlich!', 'eab' ),
			'wp_signup_error' 				=> __( 'Deine E-Mail/Dein Benutzername ist bereits vergeben oder Deine E-Mail ist ungültig!', 'eab' ),
		)));
		if ($show_facebook && !$this->_uses_server_oauth('facebook') && !$this->_data->get_option('facebook-no_init')) {
			if (defined('EAB_INTERNAL_FLAG__FB_INIT_ADDED')) return false;
			/*add_action('wp_footer', create_function('', "echo '" .*/
			add_action('wp_footer', function() { 'echo'  .
			sprintf(
				'<div id="fb-root"></div><script type="text/javascript">
				window.fbAsyncInit = function() {
					FB.init({
					  appId: "%s",
					  status: true,
					  cookie: true,
					  xfbml: true,
					  version    : "v2.5"
					});
				};
				// Load the FB SDK Asynchronously
				(function(d){
					var js, id = "facebook-jssdk"; if (d.getElementById(id)) {return;}
					js = d.createElement("script"); js.id = id; js.async = true;
					js.src = "//connect.facebook.net/en_US/all.js";
					d.getElementsByTagName("head")[0].appendChild(js);
				}(document));
				</script>',
				$this->_data->get_option('facebook-app_id')
			) .
			"';";});
			define('EAB_INTERNAL_FLAG__FB_INIT_ADDED', true);
		}
    }

	function get_social_api_avatar ($avatar, $id_or_email, $size = '96') {
		$wp_uid = false;
		if ( is_object( $id_or_email ) ) {
			if (isset($id_or_email->comment_author_email)) $id_or_email = $id_or_email->comment_author_email;
			else return $avatar;
		}

		if (is_numeric($id_or_email)) {
			$wp_uid = (int)$id_or_email;
		} else if (is_email($id_or_email)) {
			$user = get_user_by('email', $id_or_email);
			if ($user) $wp_uid = $user->ID;
		} else return $avatar;
		if (!$wp_uid) return $avatar;

		$fb = get_user_meta($wp_uid, '_eab_fb', true);
		if ($fb && isset($fb['id'])) {
			return "<img class='avatar avatar-{$size} photo eab-avatar eab-avatar-facebook' width='{$size}' height='{$size}' src='https://graph.facebook.com/" . $fb['id'] . "/picture' />";
		}
		$tw = get_user_meta($wp_uid, '_eab_tw', true);
		if ($tw && isset($tw['avatar'])) {
			return "<img class='avatar avatar-{$size} photo eab-avatar eab-avatar-twitter' width='{$size}' height='{$size}' src='" . $tw['avatar'] . "' />";
		}

		return $avatar;
	}

	/**
	 * Handles Facebook user login and creation
	 */
	function handle_facebook_login () {
		header("Content-type: application/json");
		$resp = array(
			"status" => 0,
		);
		if ($this->_uses_server_oauth('facebook')) die(json_encode($resp));
		$fb_uid = @$_POST['user_id'];
		$token = @$_POST['token'];
		if (!$token) die(json_encode($resp));

		$result = wp_remote_get( 'https://graph.facebook.com/me?fields=email,name,first_name,last_name&oauth_token=' . rawurlencode($token) );
		if (200 != $result['response']['code']) die(json_encode($resp)); // Couldn't fetch info

		$data = json_decode($result['body']);
		if (!$data->email) die(json_encode($resp)); // No email, can't go further

		$email = is_email($data->email);
		if (!$email) die(json_encode($resp)); // Wrong email

		$wordp_user = get_user_by('email', $email);

		if (!$wordp_user) { // Not an existing user, let's create a new one
			$password = wp_generate_password(12, false);
			$username = @$data->name
				? preg_replace('/[^_0-9a-z]/i', '_', strtolower($data->name))
				: preg_replace('/[^_0-9a-z]/i', '_', strtolower($data->first_name)) . '_' . preg_replace('/[^_0-9a-z]/i', '_', strtolower($data->last_name))
			;

			$wordp_user = wp_create_user($username, $password, $email);
			if (is_wp_error($wordp_user)) die(json_encode($resp)); // Failure creating user
			else {
				update_user_meta($wordp_user, 'first_name', @$data->first_name);
				update_user_meta($wordp_user, 'last_name', @$data->last_name);
			}
		} else {
			$wordp_user = $wordp_user->ID;
		}

		update_user_meta($wordp_user, '_eab_fb', array(
			'id' => $fb_uid,
			'token' => $token,
		));
		do_action('eab-user_logged_in-facebook', $wordp_user, $fb_uid, $token);

		$user = get_userdata($wordp_user);

		wp_set_current_user($user->ID, $user->user_login);
		wp_set_auth_cookie($user->ID); // Logged in with Facebook, yay
		do_action('wp_login', $user->user_login);

		die(json_encode(array(
			"status" => 1,
		)));
	}

	/**
	 * Spawn a TwitterOAuth object.
	 */
	private function _get_twitter_object ($token=false, $secret=false) {
		if (!class_exists('TwitterOAuth')) include_once EAB_PLUGIN_DIR . 'lib/twitteroauth/twitteroauth.php';
		$twitter = new TwitterOAuth(
			$this->_data->get_option('twitter-app_id'),
			$this->_data->get_option('twitter-app_secret'),
			$token, $secret
		);
		return $twitter;
	}

	/**
	 * Get OAuth request URL and token.
	 */
	function handle_get_twitter_auth_url () {
		header("Content-type: application/json");
		$twitter = $this->_get_twitter_object();

		/* --- Start delta time correction --- */
		if (method_exists('OAuthRequest', 'generate_raw_timestamp')) {
			$test_time = OAuthRequest::generate_raw_timestamp();
			$test_url = "https://api.twitter.com/1/help/test.json";
			$request = wp_remote_get($test_url, array('sslverify' => false));
			$headers = wp_remote_retrieve_headers($request);
			if (!empty($headers['date'])) {
				$twitter_time = strtotime($headers['date']);
				$delta = $twitter_time - $test_time;
				if (abs($delta) > EAB_OAUTH_TIMESTAMP_DELTA_THRESHOLD) {
					/*add_action('eab-oauth-twitter-generate_timestamp', create_function('$time', 'return $time + ' . $delta . ';'));*/
					add_action('eab-oauth-twitter-generate_timestamp', function($time) {return $time + ' . $delta . ';});
				}
			}
		}
		/* --- End delta time correction --- */

		$request_token = $twitter->getRequestToken(@$_POST['url']);
		echo json_encode(array(
			'url' => $twitter->getAuthorizeURL($request_token['oauth_token']),
			'secret' => $request_token['oauth_token_secret'],
		));
		die;
	}

	/**
	 * Login or create a new user using whatever data we get from Twitter.
	 */
	function handle_twitter_login () {
		header("Content-type: application/json");
		$resp = array(
			"status" => 0,
		);
		$secret = @$_POST['secret'];
		$data_str = @$_POST['data'];
		$data_str = ('?' == substr($data_str, 0, 1)) ? substr($data_str, 1) : $data_str;
		$data = array();
		parse_str($data_str, $data);
		if (!$data) die(json_encode($resp));

		$twitter = $this->_get_twitter_object($data['oauth_token'], $secret);

		/* --- Start delta time correction --- */
		if (method_exists('OAuthRequest', 'generate_raw_timestamp')) {
			$test_time = OAuthRequest::generate_raw_timestamp();
			$test_url = "https://api.twitter.com/1/help/test.json";
			$request = wp_remote_get($test_url, array('sslverify' => false));
			$headers = wp_remote_retrieve_headers($request);
			if (!empty($headers['date'])) {
				$twitter_time = strtotime($headers['date']);
				$delta = $twitter_time - $test_time;
				if (abs($delta) > EAB_OAUTH_TIMESTAMP_DELTA_THRESHOLD) {
					add_action('eab-oauth-twitter-generate_timestamp', function($time) {return $time + ' . $delta . ';});
				}
			}
		}
		/* --- End delta time correction --- */

		$access = $twitter->getAccessToken($data['oauth_verifier']);

		$twitter = $this->_get_twitter_object($access['oauth_token'], $access['oauth_token_secret']);
		$tw_user = $twitter->get('account/verify_credentials');

		// Have user, now register him/her
		$domain = preg_replace('/www\./', '', parse_url(site_url(), PHP_URL_HOST));
		$username = preg_replace('/[^_0-9a-z]/i', '_', strtolower($tw_user->name));
		$email = $username . '@twitter.' . $domain; //STUB email
		$wordp_user = get_user_by('email', $email);

		if (!$wordp_user) { // Not an existing user, let's create a new one
			$password = wp_generate_password(12, false);
			$count = 0;
			while (username_exists($username)) {
				$username .= rand(0,9);
				if (++$count > 10) break;
			}

			$wordp_user = wp_create_user($username, $password, $email);
			if (is_wp_error($wordp_user)) die(json_encode($resp)); // Failure creating user
			else {
				list($first_name, $last_name) = explode(' ', @$tw_user->name, 2);
				update_user_meta($wordp_user, 'first_name', $first_name);
				update_user_meta($wordp_user, 'last_name', $last_name);
			}
		} else {
			$wordp_user = $wordp_user->ID;
		}

		update_user_meta($wordp_user, '_eab_tw', array(
			'id' => $tw_user->id,
			'avatar' => $tw_user->profile_image_url,
			'token' => $access,
		));
		do_action('eab-user_logged_in-twitter', $wordp_user, $tw_user->id, $tw_user->profile_image_url, $access);

		$user = get_userdata($wordp_user);
		wp_set_current_user($user->ID, $user->user_login);
		wp_set_auth_cookie($user->ID); // Logged in with Twitter, yay
		do_action('wp_login', $user->user_login);

		die(json_encode(array(
			"status" => 1,
		)));
	}

	/**
	 * Get OAuth request URL and token.
	 */
	function handle_get_google_auth_url () {
		header("Content-type: application/json");
		if ($this->_uses_server_oauth('google')) {
			die(json_encode(array('status' => 0)));
		}

		$this->openid->returnUrl = $_POST['url'];

		echo json_encode(array(
			'url' => $this->openid->authUrl()
		));
		exit();
	}

	/**
	 * Login or create a new user using whatever data we get from Google.
	 */
	function handle_google_login () {
		header("Content-type: application/json");
		$resp = array(
			"status" => 0,
		);
		if ($this->_uses_server_oauth('google')) die(json_encode($resp));

		$cache = $this->openid->getAttributes();

		if (isset($cache['namePerson/first']) || isset($cache['namePerson/last']) || isset($cache['namePerson/friendly']) || isset($cache['contact/email'])) {
			$this->_google_user_cache = $cache;
		}

		// Have user, now register him/her
		if ( !$username = $this->_google_user_cache['namePerson/friendly'] )
			$username = $this->_google_user_cache['namePerson/first'];
		$email = $this->_google_user_cache['contact/email'];
		$wordp_user = get_user_by('email', $email);

		if (!$wordp_user) { // Not an existing user, let's create a new one
			$password = wp_generate_password(12, false);
			$count = 0;
			while (username_exists($username)) {
				$username .= rand(0,9);
				if (++$count > 10) break;
			}

			$wordp_user = wp_create_user($username, $password, $email);
			if (is_wp_error($wordp_user))
				die(json_encode($resp)); // Failure creating user
			else {
				update_user_meta($wordp_user, 'first_name', $this->_google_user_cache['namePerson/first']);
				update_user_meta($wordp_user, 'last_name', $this->_google_user_cache['namePerson/last']);
			}
		}
		else {
			$wordp_user = $wordp_user->ID;
		}


		$user = get_userdata($wordp_user);
		wp_set_current_user($user->ID, $user->user_login);
		wp_set_auth_cookie($user->ID); // Logged in with Google, yay
		do_action('wp_login', $user->user_login);

		die(json_encode(array(
			"status" => 1,
		)));
	}

	public function handle_google_plus_login () {
		header("Content-type: application/json");
		$resp = array(
			"status" => 0,
		);
		if ($this->_uses_server_oauth('google')) die(json_encode($resp));
		$client_id = $this->_data->get_option('google-client_id');
		if (empty($client_id)) die(json_encode($resp)); // Yeah, we're not equipped to deal with this

		$data = stripslashes_deep($_POST);
		$token = !empty($data['token']) ? $data['token'] : false;
		if (empty($token)) die(json_encode($resp));

		// Start verifying
		$page = wp_remote_get('https://www.googleapis.com/userinfo/v2/me', array(
			'timeout' => 5,
			'headers' => array(
				'Authorization' => sprintf('Bearer %s', $token),
			)
		));
		if (200 != wp_remote_retrieve_response_code($page)) die(json_encode($resp));

		$body = wp_remote_retrieve_body($page);
		$response = json_decode($body, true); // Body is JSON
		if (empty($response['id'])) die(json_encode($resp));

		$first = !empty($response['given_name']) ? $response['given_name'] : '';
		$last = !empty($response['family_name']) ? $response['family_name'] : '';
		$email = !empty($response['email']) ? $response['email'] : '';

		if (empty($email) || (empty($first) && empty($last))) die(json_encode($resp)); // In case we're missing stuff

		$username = false;
		if (!empty($last) && !empty($first)) $username = "{$first}_{$last}";
		else if (!empty($first)) $username = $first;
		else if (!empty($last)) $username = $last;

		if (empty($username)) die(json_encode($resp)); // In case we're missing stuff

		$wordp_user = get_user_by('email', $email);

		if (!$wordp_user) { // Not an existing user, let's create a new one
			$password = wp_generate_password(12, false);
			$count = 0;
			while (username_exists($username)) {
				$username .= rand(0,9);
				if (++$count > 10) break;
			}

			$wordp_user = wp_create_user($username, $password, $email);
			if (is_wp_error($wordp_user))
				die(json_encode($resp)); // Failure creating user
			else {
				update_user_meta($wordp_user, 'first_name', $first);
				update_user_meta($wordp_user, 'last_name', $last);
			}
		}
		else {
			$wordp_user = $wordp_user->ID;
		}

		$user = get_userdata($wordp_user);
		wp_set_current_user($user->ID, $user->user_login);
		wp_set_auth_cookie($user->ID); // Logged in with Google, yay
		do_action('wp_login', $user->user_login);

		die(json_encode(array(
			"status" => 1,
		)));
	}

	function handle_wordpress_login () {
		header("Content-type: application/json");
		$resp = array(
			"status" => 0,
		);
		$data = stripslashes_deep(@$_POST['data']);
		$login = @$data['username'];
		$pass = @$data['password'];
		if (!user_pass_ok($login, $pass)) die(json_encode($resp));

		$user = get_user_by('login', $login);
		if (is_wp_error($user)) die(json_encode($resp));

		wp_set_current_user($user->ID, $user->user_login);
		wp_set_auth_cookie($user->ID); // Logged in with WordPress, yay
		do_action('wp_login', $user->user_login);

		die(json_encode(array(
			"status" => 1,
		)));
	}

	function handle_wordpress_register () {
		header("Content-type: application/json");
		$resp = array(
			"status" => 0,
		);
		$data = stripslashes_deep(@$_POST['data']);
		$login = @$data['username'];
		$email = @$data['email'];

		// Check the username
		if ( empty($login) ) {
			//$errors[] = __('Please enter a username.');
			die(json_encode($resp));
		}
		if ( !validate_username( $login ) ) {
			//$errors[] = __('This username is invalid.  Please enter a valid username.');
			die(json_encode($resp));
		}
		if ( username_exists( $login ) ) {
			//$errors[] = __('This username is already registered, please choose another.');
			die(json_encode($resp));
		}

		// Check the e-mail address
		if (empty($email)) {
			//$errors[] = __('Please type your e-mail address.');
			die(json_encode($resp));
		} else if ( !is_email( $email ) ) {
			//$errors[] = __('The email address appears invalid.');
			//$email = '';
			die(json_encode($resp));
		}
		if ( email_exists( $email ) ) {
			//$errors[] = __('This email is already registered, please choose another.');
			die(json_encode($resp));
		}

		$password = wp_generate_password(12, false);

		$status = apply_filters('eab-user_registration-wordpress-field_validation', true, $data);
		if (!$status) die(json_encode($resp));

		$wordp_user = wp_create_user($login, $password, $email);
		if (is_wp_error($wordp_user)) die(json_encode($resp));

		do_action('eab-user_registered-wordpress', $wordp_user, $data);

		$user = get_userdata($wordp_user);

		//notify
		wp_new_user_notification($user->ID, '', 'all');

		wp_set_current_user($user->ID, $user->user_login);
		wp_set_auth_cookie($user->ID); // Logged in with WordPress, yay
		do_action('wp_login', $user->user_login);

		die(json_encode(array(
			"status" => 1,
		)));
	}

	/**
	 * Responds with RSVP form
	 */
	function handle_get_form () {
		$post_id = (int)@$_POST['post_id'];
		if (!$post_id) die;

		$post = get_post($post_id);
		echo Eab_Template::get_rsvp_form($post);
		die;
	}

	public function save_settings ($options) {
		$submitted = isset($_POST['event_default']) && is_array($_POST['event_default'])
			? wp_unslash($_POST['event_default'])
			: array();
		$options['facebook-app_id'] = isset($submitted['facebook-app_id']) && is_string($submitted['facebook-app_id']) ? sanitize_text_field($submitted['facebook-app_id']) : '';
		$options['facebook-no_init'] = !empty($submitted['facebook-no_init']);
		$options['twitter-app_id'] = isset($submitted['twitter-app_id']) && is_string($submitted['twitter-app_id']) ? sanitize_text_field($submitted['twitter-app_id']) : '';
		$options['google-client_id'] = isset($submitted['google-client_id']) && is_string($submitted['google-client_id']) ? sanitize_text_field($submitted['google-client_id']) : '';

		foreach (array('facebook-app_secret', 'google-client_secret', 'twitter-app_secret') as $secret_key) {
			if (isset($submitted[$secret_key]) && is_string($submitted[$secret_key]) && '' !== trim($submitted[$secret_key])) {
				$options[$secret_key] = sanitize_text_field($submitted[$secret_key]);
			}
		}

		$options['api_login-hide-facebook'] = !empty($submitted['api_login-hide-facebook']);
		$options['api_login-hide-twitter'] = !empty($submitted['api_login-hide-twitter']);
		$options['api_login-hide-google'] = !empty($submitted['api_login-hide-google']);
		$options['api_login-hide-wordpress'] = !empty($submitted['api_login-hide-wordpress']);

		return $options;
	}

	public function render_settings ($tips) {
		?>
	 	<!-- API settings -->
	    <div id="eab-settings-apis" class="eab-metabox postbox">
			<h3 class="eab-hndle"><?php _e('API Einstellungen', 'eab'); ?></h3>
			<div class="eab-inside">
				<div class="eab-settings-settings_item">
				    <label for="psource_event-facebook-app_id" id="psource_event_label-facebook-app_id"><?php _e('Facebook App ID', 'eab'); ?></label>
					<input type="text" id="psource_event-facebook-app_id" name="event_default[facebook-app_id]" value="<?php echo esc_attr($this->_data->get_option('facebook-app_id')); ?>" />
					<span><?php echo $tips->add_tip(sprintf(__('Gib hier Deine App-ID ein. Wenn Du noch keine Facebook-App hast, musst Du eine <a target="_blank" href="%s">hier</a> erstellen', 'eab'), 'https://developers.facebook.com/apps')); ?></span>
				</div>

				<div class="eab-settings-settings_item">
				    <label for="psource_event-facebook-app_secret"><?php _e('Facebook App Secret (serverseitiges OAuth)', 'eab'); ?></label>
					<input type="password" id="psource_event-facebook-app_secret" name="event_default[facebook-app_secret]" value="" autocomplete="new-password" />
					<span><?php echo $tips->add_tip(__('Wird nur serverseitig für den OAuth-Codeaustausch verwendet. Ein leeres Feld behält das gespeicherte Secret bei. Sobald ID und Secret gesetzt sind, wird kein Facebook-JavaScript-SDK für die Anmeldung geladen.', 'eab')); ?></span>
					<p><small><?php _e('Redirect-URI für die Facebook-App:', 'eab'); ?> <code><?php echo esc_html($this->_oauth_redirect_uri('facebook')); ?></code></small></p>
					<?php if ($this->_data->get_option('facebook-app_secret')) { ?><p><small><?php _e('App Secret ist gespeichert.', 'eab'); ?></small></p><?php } ?>
				</div>

				<div class="eab-settings-settings_item">
				    <label for="psource_event-facebook-no_init" id="psource_event_label-facebook-no_init"><?php _e('Meine Seiten laden bereits Skripte von Facebook', 'eab'); ?></label>
				    <input type="hidden" name="event_default[facebook-no_init]" value="" />
					<input type="checkbox" id="psource_event-facebook-no_init" name="event_default[facebook-no_init]" <?php print ($this->_data->get_option('facebook-no_init') ? "checked='checked'" : ''); ?> value="1" />
					<span><?php echo $tips->add_tip(__('Aktiviere dieses Kontrollkästchen, wenn Du bereits Facebook-Skripte auf Deiner WordPress-Site verwendest. (Wenn Du nicht sicher bist, was dies bedeutet, lasse das Kontrollkästchen deaktiviert.).', 'eab')); ?></span>
				</div>

				<div class="eab-settings-settings_item">
				    <label for="psource_event-twitter-app_id" id="psource_event_label-twitter-app_id"><?php _e('Twitter Consumer Key', 'eab'); ?></label>
					<input type="text" id="psource_event-twitter-app_id" name="event_default[twitter-app_id]" value="<?php echo esc_attr($this->_data->get_option('twitter-app_id')); ?>" />
					<span><?php echo $tips->add_tip(sprintf(__('Gib hier Deine Twitter App ID-Nummer ein. Wenn Du noch keine Twitter-App hast, musst Du eine <a target="_blank" href="%s">hier</a> erstellen.<br />Denke beim Einrichten Deiner App daran, auch die <b>Rückruf-URL</b> auf den entsprechenden Wert einzustellen (<code>%s</code>)', 'eab'), 'https://dev.twitter.com/apps/new', home_url())); ?></span>
				</div>

				<div class="eab-settings-settings_item">
				    <label for="psource_event-twitter-app_secret" id="psource_event_label-twitter-app_secret"><?php _e('Twitter Consumer Secret', 'eab'); ?></label>
					<input type="password" id="psource_event-twitter-app_secret" name="event_default[twitter-app_secret]" value="" autocomplete="new-password" />
					<span><?php echo $tips->add_tip(__('Gib hier Dein Twitter App-Geheimnis ein. Ein leeres Feld behält das gespeicherte Secret bei.', 'eab')); ?></span>
					<?php if ($this->_data->get_option('twitter-app_secret')) { ?><p><small><?php _e('Consumer Secret ist gespeichert.', 'eab'); ?></small></p><?php } ?>
				</div>
				
				<div class="eab-settings-settings_item">
				    <label for="psource_event-google-client_id" id="psource_event_label-google-client_id"><?php _e('Google Client ID', 'eab'); ?></label>
					<input type="text" id="psource_event-google-client_id" name="event_default[google-client_id]" value="<?php echo esc_attr($this->_data->get_option('google-client_id')); ?>" />
					<span><?php echo $tips->add_tip(sprintf(__('Gib hier Deine Google App Client-ID ein. Wenn Du noch keine Google App hast, musst Du eine <a target="_blank" href="%s">hier</a> erstellen', 'eab'), 'https://console.cloud.google.com/apis/credentials')); ?></span>
				</div>

				<div class="eab-settings-settings_item">
				    <label for="psource_event-google-client_secret"><?php _e('Google Client Secret (serverseitiges OAuth)', 'eab'); ?></label>
					<input type="password" id="psource_event-google-client_secret" name="event_default[google-client_secret]" value="" autocomplete="new-password" />
					<span><?php echo $tips->add_tip(__('Wird nur serverseitig für den OAuth-Codeaustausch verwendet. Ein leeres Feld behält das gespeicherte Secret bei. Sobald Client-ID und Secret gesetzt sind, wird kein Google-JavaScript-SDK für die Anmeldung geladen.', 'eab')); ?></span>
					<p><small><?php _e('Autorisierte Redirect-URI für die Google-App:', 'eab'); ?> <code><?php echo esc_html($this->_oauth_redirect_uri('google')); ?></code></small></p>
					<?php if ($this->_data->get_option('google-client_secret')) { ?><p><small><?php _e('Client Secret ist gespeichert.', 'eab'); ?></small></p><?php } ?>
				</div>

				<div class="eab-settings-settings_item">
					<label><?php _e('Anmeldeschaltflächen ausblenden', 'eab'); ?></label>
					<br />
					<input type="checkbox" name="event_default[api_login-hide-facebook]" id="eab-api_login-hide-facebook" value="1" <?php echo ($this->_data->get_option('api_login-hide-facebook') ? 'checked="checked"' : '') ?> />
					<label for="eab-api_login-hide-facebook"><?php _e('Facebook-Login-Button ausblenden', 'eab'); ?></label>
					<br />
					<input type="checkbox" name="event_default[api_login-hide-twitter]" id="eab-api_login-hide-twitter" value="1" <?php echo ($this->_data->get_option('api_login-hide-twitter') ? 'checked="checked"' : '') ?> />
					<label for="eab-api_login-hide-twitter"><?php _e('Twitter-Login-Button ausblenden', 'eab'); ?></label>
					<br />
					<input type="checkbox" name="event_default[api_login-hide-google]" id="eab-api_login-hide-google" value="1" <?php echo ($this->_data->get_option('api_login-hide-google') ? 'checked="checked"' : '') ?> />
					<label for="eab-api_login-hide-google"><?php _e('Google-Anmeldeschaltfläche ausblenden', 'eab'); ?></label>
					<br />
					<input type="checkbox" name="event_default[api_login-hide-wordpress]" id="eab-api_login-hide-wordpress" value="1" <?php echo ($this->_data->get_option('api_login-hide-wordpress') ? 'checked="checked"' : '') ?> />
					<label for="eab-api_login-hide-wordpress"><?php _e('WordPress-Anmeldeschaltfläche ausblenden', 'eab'); ?></label>

				</div>
			</div>
		<?php if (!$this->_data->get_option('accept_api_logins')) { ?>
                    <div style="padding: 0 12px;">
			<p><em><?php _e('Um API-Anmeldungen zu konfigurieren und zu akzeptieren, aktiviere das Kontrollkästchen "Facebook- und Twitter-Anmeldung zulassen?". in Plugin-Einstellungen.', 'eab'); ?></em></p>
                    </div>
		<?php } ?>
	    </div>
	    <?php
	    do_action('eab-settings-after_api_settings');
	    return false;
	}
}
