<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Upfront_Plugin_Presets_Server' ) ) {
	require_once Upfront::get_root_dir() . '/library/servers/class_upfront_plugin_presets_server.php';
}

abstract class Eab_Upfront_Presets_Server extends Upfront_Plugin_Presets_Server {
	public function get_element_name() {
		return 'events_' . static::KIND;
	}

	public function get_model_type() {
		return 'Events' . ucfirst( static::KIND ) . 'Model';
	}

	protected function get_style_template_path() {
		return __DIR__ . '/preset-style.html';
	}

	public static function get_preset_defaults() {
		return array(
			'id' => 'default',
			'name' => __( 'Standard', 'eab' ),
			'events_kind' => static::KIND,
			'bgcolor' => '#ffffff',
			'color' => '#222222',
			'title_color' => '#222222',
			'date_color' => '#555555',
			'weekdays_bg' => '#333333',
			'weekdays_color' => '#dddddd',
			'today_bg' => '#dddddd',
			'event_bg' => '#75ab24',
			'event_hover_bg' => '#659b14',
			'event_color' => '#ffffff',
			'tooltip_bg' => '#464646',
			'tooltip_color' => '#ffffff',
			'fontface' => '',
			'fontstyle' => '',
			'fontstyle_weight' => '',
			'fontstyle_style' => '',
			'fontsize' => '',
			'lineheight' => '',
			'useborder' => '',
			'borderwidth' => 1,
			'bordertype' => 'solid',
			'bordercolor' => '#dce3eb',
			'useradius' => '',
			'borderradiuslock' => true,
			'radius' => 5,
			'radius_number' => 5,
			'borderradius1' => 5,
			'borderradius2' => 5,
			'borderradius3' => 5,
			'borderradius4' => 5,
			'preset_style' => '',
		);
	}

	protected function get_bundled_presets() {
		return array(
			array( 'id' => 'default', 'name' => __( 'Standard', 'eab' ) ),
			array(
				'id' => 'light', 'name' => __( 'Hell', 'eab' ),
				'bgcolor' => '#ffffff', 'color' => '#203245', 'title_color' => '#15344f', 'date_color' => '#4b6478',
				'weekdays_bg' => '#edf3f9', 'weekdays_color' => '#203245', 'today_bg' => '#e3f0ff',
				'event_bg' => '#057f99', 'event_hover_bg' => '#046a80', 'event_color' => '#ffffff', 'tooltip_bg' => '#203245', 'tooltip_color' => '#ffffff',
				'useborder' => 'yes', 'useradius' => 'yes',
			),
			array(
				'id' => 'dark', 'name' => __( 'Dunkel', 'eab' ),
				'bgcolor' => '#202a35', 'color' => '#dae5ef', 'title_color' => '#f5f8fc', 'date_color' => '#b5c8da',
				'weekdays_bg' => '#111b27', 'weekdays_color' => '#edf3f9', 'today_bg' => '#334a62',
				'event_bg' => '#66bdda', 'event_hover_bg' => '#8bcfe5', 'event_color' => '#102334', 'tooltip_bg' => '#111b27', 'tooltip_color' => '#edf3f9',
				'useborder' => 'yes', 'bordercolor' => '#40556a', 'useradius' => 'yes',
			),
		);
	}

	public function get_presets() {
		$presets = parent::get_presets();
		foreach ( $presets as &$preset ) {
			$preset['events_kind'] = static::KIND;
		}
		unset( $preset );
		return array_values( $presets );
	}

}

class Eab_Upfront_List_Presets_Server extends Eab_Upfront_Presets_Server {
	const KIND = 'list';
}

class Eab_Upfront_Calendar_Presets_Server extends Eab_Upfront_Presets_Server {
	const KIND = 'calendar';
}
