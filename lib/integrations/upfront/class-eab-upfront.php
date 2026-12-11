<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eab_Upfront {
	public static function register() {
		require_once __DIR__ . '/class-upfront-events-view.php';
		require_once __DIR__ . '/class-eab-upfront-presets-server.php';
		Eab_Upfront_List_Presets_Server::serve();
		Eab_Upfront_Calendar_Presets_Server::serve();
		upfront_add_layout_editor_entity( 'eab-upfront', plugins_url( 'element.js', __FILE__ ) . '?ver=' . filemtime( __DIR__ . '/element.js' ) );
		add_filter( 'upfront_data', array( __CLASS__, 'add_data' ) );
		add_filter( 'upfront_l10n', array( __CLASS__, 'add_l10n' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ), 20 );
		add_action( 'wp_ajax_eab_upfront_preview', array( __CLASS__, 'ajax_preview' ) );
	}

	public static function types() {
		return array(
			'list' => array( 'label' => __( 'Veranstaltungsliste', 'eab' ), 'model' => 'EventsListModel', 'view' => 'EventsListView' ),
			'calendar' => array( 'label' => __( 'Veranstaltungskalender', 'eab' ), 'model' => 'EventsCalendarModel', 'view' => 'EventsCalendarView' ),
		);
	}

	public static function defaults( $kind ) {
		$type = self::types()[ $kind ];
		return array(
			'id_slug'           => 'events-' . $kind,
			'type'              => $type['model'],
			'view_class'        => $type['view'],
			'class'             => 'c24 upfront-events-object',
			'has_settings'      => 1,
			'plugin_element'    => 'PS Events',
			'element_label'     => $type['label'],
			'preset'            => 'default',
			'usingNewAppearance' => true,
			'events_type'       => $kind,
			'events_category'   => '0',
			'events_limit'      => '5',
			'events_weeks'      => '12',
			'events_navigation' => array( '1' ),
		);
	}

	public static function add_data( $data ) {
		$types = array();
		foreach ( self::types() as $kind => $type ) {
			$types[ $kind ] = array( 'label' => $type['label'], 'defaults' => self::defaults( $kind ) );
		}
		$terms = get_terms( array( 'taxonomy' => 'eab_events_category', 'hide_empty' => false ) );
		$categories = array();
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$categories[] = array( 'id' => (string) $term->term_id, 'name' => $term->name );
			}
		}
		$data['events_upfront'] = array(
			'types' => $types,
			'style_template' => plugins_url( 'preset-style.html', __FILE__ ) . '?ver=' . filemtime( __DIR__ . '/preset-style.html' ),
			'categories' => $categories,
			'nonce' => wp_create_nonce( 'eab_upfront_preview' ),
			'error' => is_wp_error( $terms ) ? $terms->get_error_message() : '',
		);
		return $data;
	}

	public static function add_l10n( $strings ) {
		$strings['events_upfront'] = array(
			'category' => __( 'Veranstaltungskategorie', 'eab' ),
			'all' => __( 'Alle Kategorien', 'eab' ),
			'unavailable' => __( 'Die gewählte Kategorie ist nicht mehr verfügbar. Bitte wähle sie erneut aus.', 'eab' ),
			'limit' => __( 'Anzahl der Veranstaltungen', 'eab' ),
			'weeks' => __( 'Zeitraum', 'eab' ),
			'week_label' => __( 'Wochen', 'eab' ),
			'navigation' => __( 'Monatsnavigation anzeigen', 'eab' ),
			'empty' => __( 'Keine Veranstaltungen in diesem Zeitraum und dieser Kategorie.', 'eab' ),
			'loading' => __( 'Veranstaltungen werden geladen …', 'eab' ),
			'error' => __( 'Die Vorschau konnte nicht geladen werden. Bitte versuche es erneut.', 'eab' ),
			'invalid' => __( 'Die Veranstaltungseinstellungen sind ungültig. Bitte wähle sie erneut aus.', 'eab' ),
			'forbidden' => __( 'Die Vorschau ist nicht mehr freigegeben. Bitte öffne den Editor erneut.', 'eab' ),
			'container' => __( 'Veranstaltungs-Container', 'eab' ),
			'appearance' => __( 'Darstellung', 'eab' ),
			'colors' => __( 'Farben', 'eab' ),
			'background' => __( 'Hintergrund', 'eab' ),
			'text_color' => __( 'Textfarbe', 'eab' ),
			'typography' => __( 'Schrift', 'eab' ),
			'list' => __( 'Veranstaltungsliste', 'eab' ),
			'card' => __( 'Veranstaltungskarte', 'eab' ),
			'card_hover' => __( 'Veranstaltungskarte bei Mausberührung', 'eab' ),
			'title' => __( 'Veranstaltungstitel', 'eab' ),
			'body' => __( 'Veranstaltungsdetails', 'eab' ),
			'dates' => __( 'Datumsangaben', 'eab' ),
			'start' => __( 'Beginn', 'eab' ),
			'end' => __( 'Ende', 'eab' ),
			'date' => __( 'Datum', 'eab' ),
			'time' => __( 'Uhrzeit', 'eab' ),
			'venue' => __( 'Veranstaltungsort (Website)', 'eab' ),
			'price' => __( 'Preis (Website)', 'eab' ),
			'event_link' => __( 'Veranstaltungslink (Website)', 'eab' ),
			'booking_buttons' => __( 'Anmelde-Buttons (Website)', 'eab' ),
			'booking_hover' => __( 'Anmelde-Buttons bei Mausberührung (Website)', 'eab' ),
			'table' => __( 'Kalendertabelle', 'eab' ),
			'month_header' => __( 'Monatskopf', 'eab' ),
			'month_title' => __( 'Monatstitel', 'eab' ),
			'weekdays' => __( 'Wochentage', 'eab' ),
			'day_cells' => __( 'Tageszellen', 'eab' ),
			'today' => __( 'Heutiger Tag', 'eab' ),
			'event_days' => __( 'Tage mit Veranstaltungen', 'eab' ),
			'day_number' => __( 'Tageszahl', 'eab' ),
			'full_date' => __( 'Datum in der Mobilansicht', 'eab' ),
			'calendar_event' => __( 'Kalendereintrag', 'eab' ),
			'calendar_hover' => __( 'Kalendereintrag bei Mausberührung', 'eab' ),
			'tooltip' => __( 'Hover-Infobox', 'eab' ),
			'tooltip_time' => __( 'Uhrzeit in der Infobox', 'eab' ),
			'previous' => __( 'Navigation zurück', 'eab' ),
			'next' => __( 'Navigation vorwärts', 'eab' ),
		);
		return $strings;
	}

	public static function message( $key ) {
		return self::add_l10n( array() )['events_upfront'][ $key ];
	}

	public static function parse_options( array $raw ) {
		$kind = $raw['events_type'] ?? null;
		if ( ! is_string( $kind ) || ! isset( self::types()[ $kind ] ) ) {
			return new WP_Error( 'invalid_events', self::message( 'invalid' ) );
		}
		$category = $raw['events_category'] ?? null;
		if ( ( ! is_string( $category ) && ! is_int( $category ) ) || ! preg_match( '/^(0|[1-9][0-9]*)$/D', (string) $category ) ) {
			return new WP_Error( 'invalid_events', self::message( 'invalid' ) );
		}
		if ( '0' !== (string) $category ) {
			$term = get_term( (int) $category, 'eab_events_category' );
			if ( ! $term || is_wp_error( $term ) ) {
				return new WP_Error( 'missing_category', self::message( 'unavailable' ) );
			}
		}
		$options = array( 'kind' => $kind, 'category' => (int) $category );
		if ( 'list' === $kind ) {
			foreach ( array( 'limit' => array( '3', '5', '10', '20' ), 'weeks' => array( '4', '12', '26', '52' ) ) as $key => $allowed ) {
				$value = $raw[ 'events_' . $key ] ?? null;
				if ( ( ! is_string( $value ) && ! is_int( $value ) ) || ! in_array( (string) $value, $allowed, true ) ) {
					return new WP_Error( 'invalid_events', self::message( 'invalid' ) );
				}
				$options[ $key ] = (int) $value;
			}
		} else {
			$navigation = $raw['events_navigation'] ?? null;
			if ( ! is_array( $navigation ) || ( array() !== $navigation && array( '1' ) !== array_values( $navigation ) ) ) {
				return new WP_Error( 'invalid_events', self::message( 'invalid' ) );
			}
			$options['navigation'] = in_array( '1', $navigation, true );
		}
		return $options;
	}

	public static function get_events( array $options, $start, $end ) {
		$query = array(
			'posts_per_page' => 'list' === $options['kind'] ? $options['limit'] : -1,
			'has_password' => false,
			'no_found_rows' => true,
		);
		if ( $options['category'] ) {
			$query['tax_query'] = array( array( 'taxonomy' => 'eab_events_category', 'field' => 'term_id', 'terms' => $options['category'] ) );
		}
		$from = function() use ( $start ) { return date( 'Y-m-d H:i:s', $start ); };
		$until = function() use ( $end ) { return date( 'Y-m-d H:i:s', $end ); };
		add_filter( 'eab-collection-date_range_start', $from );
		add_filter( 'eab-collection-date_range_end', $until );
		try {
			$events = Eab_CollectionFactory::get_date_range_events( $start, $query );
		} finally {
			remove_filter( 'eab-collection-date_range_start', $from );
			remove_filter( 'eab-collection-date_range_end', $until );
		}
		return array_values( array_filter( $events, function( $event ) {
			$post = get_post( $event->get_id() );
			return $post && 'psource_event' === $post->post_type && empty( $post->post_password ) &&
				in_array( $post->post_status, array( 'publish', Eab_EventModel::RECURRENCE_STATUS ), true );
		} ) );
	}

	public static function render( array $raw, $preview ) {
		$options = self::parse_options( $raw );
		if ( is_wp_error( $options ) ) {
			return $options;
		}
		$start = eab_current_time();
		if ( 'calendar' === $options['kind'] ) {
			$month = date( 'Y-m', $start );
			if ( ! $preview && $options['navigation'] && isset( $_GET['date'] ) && '' !== $_GET['date'] ) {
				if ( ! is_string( $_GET['date'] ) || ! preg_match( '/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $_GET['date'] ) ) {
					return new WP_Error( 'invalid_month', self::message( 'invalid' ) );
				}
				$month = $_GET['date'];
			}
			$start = strtotime( $month . '-01 00:00:00' );
			$end = strtotime( '+1 month', $start );
		} else {
			$end = strtotime( '+' . $options['weeks'] . ' weeks', $start );
		}
		$events = self::get_events( $options, $start, $end );
		if ( 'list' === $options['kind'] && ! $events ) {
			return '<p role="status">' . esc_html( self::message( 'empty' ) ) . '</p>';
		}
		if ( $preview && 'list' === $options['kind'] ) {
			$html = '<section class="eab-events-archive eab-shortcode_list upfront-events-preview-list">';
			foreach ( $events as $event ) {
				$html .= '<article class="eab-event"><h4>' . esc_html( $event->get_title() ) . '</h4>' .
					'<div class="eab-event-body"><div class="psourceevents-date">' .
					self::preview_html( Eab_Template::get_event_dates( $event ) ) . '</div></div></article>';
			}
			return $html . '</section>';
		}
		$args = array(
			'class' => 'eab-shortcode_' . $options['kind'],
			'template' => 'list' === $options['kind'] ? 'get_shortcode_archive_output' : 'get_shortcode_calendar_output',
			'date' => $start,
			'footer' => false,
			'navigation' => 'calendar' === $options['kind'] && $options['navigation'],
			'track' => false,
			'title_format' => 'F Y',
			'short_title_format' => 'm-Y',
			'long_date_format' => false,
			'override_scripts' => $preview,
			'with_thumbnail' => false,
			'show_excerpt' => false,
		);
		if ( $preview ) {
			// Do not execute theme overrides or interactive templates inside the editor.
			return self::preview_html( Eab_Template::get_shortcode_calendar_output( $events, $args ), true );
		}
		self::enqueue_native_assets( $options['kind'] );
		return Eab_Template::util_apply_shortcode_template( $events, $args );
	}

	private static function preview_html( $html, $calendar = false ) {
		$tags = array();
		foreach ( array( 'section', 'div', 'article', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'p', 'span', 'var', 'time', 'h4', 'b', 'strong', 'br' ) as $tag ) {
			$tags[ $tag ] = array( 'class' => true, 'colspan' => true, 'scope' => true, 'datetime' => true, 'aria-label' => true, 'data-date' => true );
		}
		if ( $calendar ) {
			$tags['a'] = array( 'class' => true, 'title' => true, 'aria-label' => true );
		}
		return wp_kses( $html, $tags );
	}

	public static function ajax_preview() {
		if ( ! Upfront_Permissions::current( Upfront_Permissions::BOOT ) || ! check_ajax_referer( 'eab_upfront_preview', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => self::message( 'forbidden' ) ), 403 );
		}
		$json = isset( $_POST['options'] ) && is_string( $_POST['options'] ) ? wp_unslash( $_POST['options'] ) : '';
		$options = json_decode( $json, true );
		if ( ! is_array( $options ) || JSON_ERROR_NONE !== json_last_error() ) {
			wp_send_json_error( array( 'message' => self::message( 'invalid' ) ), 400 );
		}
		$html = self::render( $options, true );
		if ( is_wp_error( $html ) ) {
			wp_send_json_error( array( 'message' => $html->get_error_message() ), 400 );
		}
		wp_send_json_success( array( 'html' => $html ) );
	}

	private static function enqueue_native_assets( $kind ) {
		if ( 'calendar' === $kind ) {
			wp_enqueue_style( 'eab_calendar_shortcode', eab_call_template( 'util_get_default_template_style', 'calendar' ) );
		} else {
			wp_enqueue_style( 'eab_front' );
			wp_enqueue_script( 'eab_event_js' );
			do_action( 'eab-javascript-do_enqueue_api_scripts' );
		}
	}

	public static function enqueue_assets() {
		wp_enqueue_style( 'eab-upfront', plugins_url( 'element.css', __FILE__ ), array(), filemtime( __DIR__ . '/element.css' ) );
		if ( ! empty( $_GET['editmode'] ) && Upfront_Permissions::current( Upfront_Permissions::BOOT ) ) {
			self::enqueue_native_assets( 'calendar' );
			return;
		}
		$layout = Upfront_Output::get_layout_data();
		if ( is_array( $layout ) ) {
			self::enqueue_layout_assets( $layout );
		}
	}

	private static function enqueue_layout_assets( array $node ) {
		foreach ( self::types() as $kind => $type ) {
			if ( isset( $node['properties'] ) && $type['model'] === upfront_get_property_value( 'type', $node ) ) {
				self::enqueue_native_assets( $kind );
				return;
			}
		}
		foreach ( array( 'regions', 'modules', 'objects' ) as $key ) {
			if ( ! empty( $node[ $key ] ) ) {
				foreach ( $node[ $key ] as $child ) {
					self::enqueue_layout_assets( $child );
				}
			}
		}
	}
}
