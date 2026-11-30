<?php

class Eab_Month_Navigation_Widget extends Eab_Widget {
	public function __construct () {
		$widget_ops = array(
			'classname' => __CLASS__, 
			'description' => __( 'Zeigt ein Formular zur Navigation zu einem anderen Monatsarchiv an.', $this->translation_domain ),
		);

		parent::__construct( __CLASS__, __( 'PSE-Monatliche Navigation im Ereignisarchiv', $this->translation_domain ), $widget_ops );
	}
	
	public function form ($instance) {
		$current_year = (int) date( 'Y' );
		$instance = wp_parse_args( (array) $instance, array(
			'title' => '',
			'text' => __( 'Archiv öffnen', $this->translation_domain ),
			'year_from' => $current_year - 5,
			'year_to' => $current_year,
		) );
		$title = $instance['title'];
		$text = $instance['text'] ? $instance['text'] : __( 'Archiv öffnen', $this->translation_domain );
		$year_to = absint( $instance['year_to'] ) ? absint( $instance['year_to'] ) : $current_year;
		$year_from = absint( $instance['year_from'] ) ? absint( $instance['year_from'] ) : max( 1900, $year_to - 5 );
		?>
		<div class="eab-widget-settings">
			<fieldset>
				<legend><?php esc_html_e( 'Zeitraum', $this->translation_domain ); ?></legend>
				<p>
					<label for="<?php echo esc_attr( $this->get_field_id( 'year_from' ) ); ?>"><?php esc_html_e( 'Startjahr', $this->translation_domain ); ?></label>
					<input type="number" min="1900" max="9999" step="1" class="small-text" name="<?php echo esc_attr( $this->get_field_name( 'year_from' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'year_from' ) ); ?>" value="<?php echo esc_attr( $year_from ); ?>">
				</p>
				<p>
					<label for="<?php echo esc_attr( $this->get_field_id( 'year_to' ) ); ?>"><?php esc_html_e( 'Endjahr', $this->translation_domain ); ?></label>
					<input type="number" min="1900" max="9999" step="1" class="small-text" name="<?php echo esc_attr( $this->get_field_name( 'year_to' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'year_to' ) ); ?>" value="<?php echo esc_attr( $year_to ); ?>">
				</p>
				<p class="description"><?php esc_html_e( 'Liegt das Startjahr nach dem Endjahr, wird der Zeitraum beim Speichern sortiert.', $this->translation_domain ); ?></p>
			</fieldset>
			<fieldset>
				<legend><?php esc_html_e( 'Beschriftung', $this->translation_domain ); ?></legend>
				<p>
					<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Widgettitel', $this->translation_domain ); ?></label>
					<input type="text" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" class="widefat" value="<?php echo esc_attr( $title ); ?>">
				</p>
				<p>
					<label for="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>"><?php esc_html_e( 'Text der Schaltfläche', $this->translation_domain ); ?></label>
					<input type="text" name="<?php echo esc_attr( $this->get_field_name( 'text' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>" class="widefat" value="<?php echo esc_attr( $text ); ?>">
				</p>
			</fieldset>
		</div>
		<?php
	}
	
	public function update ( $new_instance, $old_instance ) {
		$current_year = (int) date( 'Y' );
		$instance = array();
		$instance['title'] = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		$instance['text'] = isset( $new_instance['text'] ) ? sanitize_text_field( $new_instance['text'] ) : '';
		$instance['year_from'] = isset( $new_instance['year_from'] ) && absint( $new_instance['year_from'] )
			? max( 1900, min( 9999, absint( $new_instance['year_from'] ) ) )
			: max( 1900, $current_year - 5 );
		$instance['year_to'] = isset( $new_instance['year_to'] ) && absint( $new_instance['year_to'] )
			? max( 1900, min( 9999, absint( $new_instance['year_to'] ) ) )
			: $current_year;
		if ( $instance['year_from'] > $instance['year_to'] ) {
			$year_from = $instance['year_from'];
			$instance['year_from'] = $instance['year_to'];
			$instance['year_to'] = $year_from;
		}
		
		delete_transient( $this->get_field_id( 'cache' ) );

		return $instance;
	}
	
	public function widget ( $args, $instance ) {
		$before_widget = isset( $args['before_widget'] ) ? $args['before_widget'] : '';
		$after_widget = isset( $args['after_widget'] ) ? $args['after_widget'] : '';
		$before_title = isset( $args['before_title'] ) ? $args['before_title'] : '';
		$after_title = isset( $args['after_title'] ) ? $args['after_title'] : '';
		$current_year = (int) date( 'Y' );
		$instance = wp_parse_args( (array) $instance, array(
			'title' => '',
			'text' => __( 'Archiv öffnen', $this->translation_domain ),
			'year_from' => $current_year - 5,
			'year_to' => $current_year,
		) );
		$title = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );
		$button_text = $instance['text'] ? $instance['text'] : __( 'Archiv öffnen', $this->translation_domain );
		$year_to = absint( $instance['year_to'] ) ? max( 1900, min( 9999, absint( $instance['year_to'] ) ) ) : $current_year;
		$year_from = absint( $instance['year_from'] ) ? max( 1900, min( 9999, absint( $instance['year_from'] ) ) ) : max( 1900, $year_to - 5 );
		$year_min = min( $year_from, $year_to );
		$year_max = max( $year_from, $year_to );
		$selected_year = ( $current_year >= $year_min && $current_year <= $year_max ) ? $current_year : $year_max;
		$selected_month = (int) date( 'n' );
		$months = array(
			__( 'Januar', $this->translation_domain ),
			__( 'Februar', $this->translation_domain ),
			__( 'März', $this->translation_domain ),
			__( 'April', $this->translation_domain ),
			__( 'Mai', $this->translation_domain ),
			__( 'Juni', $this->translation_domain ),
			__( 'Juli', $this->translation_domain ),
			__( 'August', $this->translation_domain ),
			__( 'September', $this->translation_domain ),
			__( 'Oktober', $this->translation_domain ),
			__( 'November', $this->translation_domain ),
			__( 'Dezember', $this->translation_domain ),
		);
		$eab = events_and_bookings();
		$archive_url = trailingslashit( home_url( $eab->_data->get_option( 'slug' ) ) );
		wp_enqueue_script(
			'eab-month-navigation-widget',
			EAB_PLUGIN_URL . 'js/month-navigation-widget.js',
			array(),
			Eab_EventsHub::CURRENT_VERSION,
			true
		);

		echo wp_kses_post( $before_widget );
		?>
		<div class="eab-widget-settings-output" data-eab-widget_id="<?php echo esc_attr( $this->number ); ?>">
			<?php if ( $title ) { echo wp_kses_post( $before_title ) . esc_html( $title ) . wp_kses_post( $after_title ); } ?>
			<form class="eab-month-navigation" action="<?php echo esc_url( $archive_url ); ?>" method="get" data-archive-url="<?php echo esc_url( $archive_url ); ?>">
				<p>
					<label for="<?php echo esc_attr( $this->get_field_id( 'archive_year' ) ); ?>"><?php esc_html_e( 'Jahr', $this->translation_domain ); ?></label>
					<select id="<?php echo esc_attr( $this->get_field_id( 'archive_year' ) ); ?>" name="year">
						<?php for ( $i = $year_max; $i >= $year_min; $i-- ) : ?>
						<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $selected_year, $i ); ?>><?php echo esc_html( $i ); ?></option>
						<?php endfor; ?>
					</select>
				</p>
				<p>
					<label for="<?php echo esc_attr( $this->get_field_id( 'archive_month' ) ); ?>"><?php esc_html_e( 'Monat', $this->translation_domain ); ?></label>
					<select id="<?php echo esc_attr( $this->get_field_id( 'archive_month' ) ); ?>" name="month">
						<?php foreach ( $months as $key => $month ) : ?>
						<option value="<?php echo esc_attr( $key + 1 ); ?>" <?php selected( $selected_month, $key + 1 ); ?>><?php echo esc_html( $month ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p><button type="submit" class="button"><?php echo esc_html( $button_text ); ?></button></p>
			</form>
		</div>
		<?php
		echo $after_widget;	
	}
}