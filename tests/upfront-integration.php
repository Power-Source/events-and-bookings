<?php
/**
 * Run with WP-CLI --skip-plugins --skip-themes on a development site.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit( "Run this test with WP-CLI.\n" ); }
add_filter( 'pre_schedule_event', '__return_false' );
require_once dirname( __DIR__ ) . '/events-and-bookings.php';
remove_filter( 'pre_schedule_event', '__return_false' );
( new Eab_Taxonomies() )->register();
require_once dirname( __DIR__ ) . '/lib/integrations/upfront/class-eab-upfront.php';
class Upfront_Permissions {
	const BOOT = 'boot';
	public static function current( $permission ) { return true; }
}
class Upfront_Output {
	public static $layout;
	public static function get_layout_data() { return self::$layout; }
}
function upfront_get_property_value( $name, $node ) {
	foreach ( $node['properties'] as $property ) {
		if ( $property['name'] === $name ) { return $property['value']; }
	}
	return false;
}
$check = static function( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
};
$ids = array();
$term_id = 0;
$mails = 0;
$stop_mail = static function() use ( &$mails ) { $mails++; return true; };
add_filter( 'pre_wp_mail', $stop_mail );
try {
	$term = wp_insert_term( 'Upfront ' . wp_generate_uuid4(), 'eab_events_category' );
	$check( ! is_wp_error( $term ), 'Could not create the isolated category.' );
	$term_id = (int) $term['term_id'];
	$start = eab_current_time();
	foreach ( array( 'publish', 'publish', 'publish', 'publish', 'draft', 'private', 'password', 'closed', 'past', 'outside' ) as $index => $state ) {
		$date = 'past' === $state ? strtotime( '-1 week', $start ) : ( 'outside' === $state ? strtotime( '+30 weeks', $start ) : $start + $index * 3600 );
		$id = wp_insert_post( array(
			'post_type' => 'psource_event',
			'post_status' => in_array( $state, array( 'draft', 'private' ), true ) ? $state : 'publish',
			'post_password' => 'password' === $state ? 'test' : '',
			'post_title' => 'Upfront & <b>Event</b> ' . $index,
			'meta_input' => array(
				'psource_event_start' => date( 'Y-m-d H:i:s', $date ),
				'psource_event_end' => date( 'Y-m-d H:i:s', $date + 1800 ),
				'psource_event_status' => 'closed' === $state ? 'closed' : 'open',
			),
		), true );
		$check( ! is_wp_error( $id ) && $id, 'Could not create an isolated event.' );
		$ids[] = $id;
		wp_set_object_terms( $id, $term_id, 'eab_events_category' );
	}
	$raw = Eab_Upfront::defaults( 'list' );
	$raw['events_category'] = (string) $term_id;
	$raw['events_limit'] = '3';
	$options = Eab_Upfront::parse_options( $raw );
	$events = Eab_Upfront::get_events( $options, eab_current_time(), strtotime( '+12 weeks', eab_current_time() ) );
	$check( array_slice( $ids, 0, 3 ) === array_map( static function( $event ) { return $event->get_id(); }, $events ),
		'The list must return exactly the requested count in date order, excluding private, draft, protected, closed, past and out-of-range events.' );
	$raw['events_limit'] = '20';
	$events = Eab_Upfront::get_events( Eab_Upfront::parse_options( $raw ), eab_current_time(), strtotime( '+12 weeks', eab_current_time() ) );
	$check( count( $events ) === 4, 'Public filtering must happen before the result limit.' );
	$raw['events_weeks'] = '52';
	$events = Eab_Upfront::get_events( Eab_Upfront::parse_options( $raw ), eab_current_time(), strtotime( '+52 weeks', eab_current_time() ) );
	$check( count( $events ) === 5, 'The requested lookahead period must include later events.' );
	$before = serialize( get_post_meta( $ids[0] ) );
	$fail_live_preview = static function() { throw new RuntimeException( 'The editor invoked an interactive archive template.' ); };
	add_filter( 'eab-template-archive_after_view_link', $fail_live_preview );
	$html = Eab_Upfront::render( $raw, true );
	$check( ! is_wp_error( $html ) && strpos( $html, '&lt;b&gt;Event&lt;/b&gt;' ) !== false && ! preg_match( '/<(?:a|form|input|button|script)\b/i', $html ),
		'List previews must escape titles and never render links, scripts or booking controls.' );
	$list_preview = $html;
	$calendar = Eab_Upfront::defaults( 'calendar' );
	$calendar['events_category'] = (string) $term_id;
	$html = Eab_Upfront::render( $calendar, true );
	$check( ! is_wp_error( $html ) && strpos( $html, '<table' ) !== false && ! preg_match( '/<(?:form|input|button|script)\b/i', $html ),
		'Calendar previews must preserve the month grid without booking controls or scripts.' );
	$check( strpos( $html, '<a class="psourceevents-calendar-event ' ) !== false && ! preg_match( '/\bhref\s*=/i', $html ),
		'Calendar previews must retain native event styling and hover structure without navigation targets.' );
	remove_filter( 'eab-template-archive_after_view_link', $fail_live_preview );
	$html = Eab_Upfront::render( $raw, false );
	$check( ! is_wp_error( $html ) && strpos( $html, 'eab-events-archive' ) !== false && strpos( $html, 'psourceevents-viewevent' ) !== false,
		'The frontend list must reuse the native archive and event links.' );
	foreach ( array( 'eab-events-archive', 'eab-event', 'eab-event-body', 'psourceevents-date', 'psourceevents-date_format-start', 'psourceevents-date_format-end' ) as $class ) {
		$pattern = '/class=["\'][^"\']*\b' . preg_quote( $class, '/' ) . '\b[^"\']*["\']/';
		$check( preg_match( $pattern, $list_preview ) && preg_match( $pattern, $html ),
			'Preview and frontend must share the CSS styling target: ' . $class );
	}
	$_GET['date'] = date( 'Y-m', strtotime( '+30 weeks', $start ) );
	$html = Eab_Upfront::render( $calendar, false );
	$check( strpos( wp_strip_all_tags( $html ), 'Event 9' ) !== false, 'Month navigation must query events in future months across year boundaries.' );
	$_GET['date'] = date( 'Y-m', strtotime( '+1 year', $start ) );
	$html = Eab_Upfront::render( $calendar, false );
	$check( strpos( $html, 'data-date="' . $_GET['date'] . '-01"' ) !== false, 'Calendar navigation must preserve the requested month and year.' );
	$_GET['date'] = 'not-a-month';
	$check( is_wp_error( Eab_Upfront::render( $calendar, false ) ), 'Invalid navigation input must be reported.' );
	unset( $_GET['date'] );
	$invalid = $raw;
	$invalid['events_limit'] = '-1';
	$check( is_wp_error( Eab_Upfront::render( $invalid, true ) ), 'Unsupported counts must not silently become unbounded queries.' );
	$invalid = $calendar;
	$invalid['events_navigation'] = array( array( '1' ) );
	$check( is_wp_error( Eab_Upfront::render( $invalid, true ) ), 'Malformed navigation values must be rejected without PHP warnings.' );
	$throw_query = static function() { throw new RuntimeException( 'Expected query failure' ); };
	add_filter( 'eab-collection', $throw_query );
	try {
		Eab_Upfront::render( $raw, true );
		throw new LogicException( 'The simulated query failure did not propagate.' );
	} catch ( RuntimeException $error ) {
		$check( 'Expected query failure' === $error->getMessage(), $error->getMessage() );
	} finally {
		remove_filter( 'eab-collection', $throw_query );
	}
	$check( ! has_filter( 'eab-collection-date_range_start' ) && ! has_filter( 'eab-collection-date_range_end' ), 'Date filters must be removed after successful and failed queries.' );
	wp_register_style( 'eab_front', EAB_PLUGIN_URL . 'css/front.css' );
	wp_register_script( 'eab_event_js', EAB_PLUGIN_URL . 'js/eab-event.js', array( 'jquery' ) );
	wp_dequeue_style( 'eab_front' );
	wp_dequeue_style( 'eab_calendar_shortcode' );
	wp_dequeue_script( 'eab_event_js' );
	Upfront_Output::$layout = array( 'regions' => array( array( 'modules' => array( array( 'objects' => array(
		array( 'objects' => array(
			array( 'properties' => array( array( 'name' => 'type', 'value' => 'EventsListModel' ) ) ),
			array( 'properties' => array( array( 'name' => 'type', 'value' => 'EventsCalendarModel' ) ) ),
		) ),
	) ) ) ) ) );
	Eab_Upfront::enqueue_assets();
	$check( wp_style_is( 'eab_front', 'enqueued' ) && wp_style_is( 'eab_calendar_shortcode', 'enqueued' ) && wp_script_is( 'eab_event_js', 'enqueued' ),
		'Nested objects must enqueue native resources before wp_head.' );
	wp_dequeue_style( 'eab_front' );
	wp_dequeue_script( 'eab_event_js' );
	$_GET['editmode'] = 'true';
	Eab_Upfront::enqueue_assets();
	unset( $_GET['editmode'] );
	$check( ! wp_script_is( 'eab_event_js', 'enqueued' ) && ! wp_style_is( 'eab_front', 'enqueued' ), 'The editor must not enqueue interactive list resources.' );
	$check( serialize( get_post_meta( $ids[0] ) ) === $before && 0 === $mails, 'Rendering must not modify event data or send mail.' );
	wp_delete_term( $term_id, 'eab_events_category' );
	$term_id = 0;
	$check( is_wp_error( Eab_Upfront::render( $raw, true ) ), 'Deleted category selections must not fall back to all events.' );
} finally {
	unset( $_GET['date'], $_GET['editmode'] );
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
	if ( $term_id ) { wp_delete_term( $term_id, 'eab_events_category' ); }
	remove_filter( 'pre_wp_mail', $stop_mail );
}
WP_CLI::success( 'Upfront Events: exact public queries, safe previews, native frontend, navigation, errors and early assets passed.' );
