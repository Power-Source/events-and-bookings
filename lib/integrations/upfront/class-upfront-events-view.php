<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Upfront_EventsView extends Upfront_Object {
	public static function default_properties() {
		return Eab_Upfront::defaults( static::KIND );
	}

	public function get_markup() {
		$properties = array();
		foreach ( array( 'events_type', 'events_category', 'events_limit', 'events_weeks', 'events_navigation' ) as $key ) {
			$properties[ $key ] = $this->_get_property( $key );
		}
		$preview = ! empty( $_GET['editmode'] ) && Upfront_Permissions::current( Upfront_Permissions::BOOT );
		$html = Eab_Upfront::render( $properties, $preview );
		if ( is_wp_error( $html ) ) {
			$html = '<p role="alert">' . esc_html( $html->get_error_message() ) . '</p>';
			return '<div class="upfront-events-content">' . $html . '</div>';
		}
		return '<div class="upfront-events-content upfront-events-' . esc_attr( $properties['events_type'] ) . '-content">' . $html . '</div>';
	}
}

class Upfront_EventsListView extends Upfront_EventsView { const KIND = 'list'; }
class Upfront_EventsCalendarView extends Upfront_EventsView { const KIND = 'calendar'; }
