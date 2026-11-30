<?php

class Eab_Attendees_Widget extends Eab_Widget {
    
    function __construct () {
		$widget_ops = array(
			'description' => __('Teilnehmer einer Veranstaltung anzeigen', $this->translation_domain),
		);
        $control_ops = array(
        	'title' => __('Teilnehmer', $this->translation_domain)
        );
        
		parent::__construct('psource_event_attendees', __('PSE-Veranstaltungsteilnehmer', $this->translation_domain), $widget_ops, $control_ops);
    }
    
    function widget ($args, $instance) {
		global $wpdb, $current_site, $post, $wiki_tree;

		$before_widget = isset( $args['before_widget'] ) ? $args['before_widget'] : '';
		$after_widget  = isset( $args['after_widget'] )  ? $args['after_widget']  : '';
		$before_title  = isset( $args['before_title'] )  ? $args['before_title']  : '';
		$after_title   = isset( $args['after_title'] )   ? $args['after_title']   : '';

		if ( !( $post instanceof WP_Post ) || $post->post_type != 'psource_event') {
		    return;
		}
	
		$options = $instance;
		$event = new Eab_EventModel($post);
		
		$title = apply_filters('widget_title', empty($instance['title']) ? __('Teilnehmer', $this->translation_domain) : $instance['title'], $instance, $this->id_base);	
?>
<?php if (is_single() && $event->has_bookings()) { ?>
	<?php echo wp_kses_post( $before_widget ); ?>
	<?php echo wp_kses_post( $before_title ) . esc_html( $title ) . wp_kses_post( $after_title ); ?>
    <div id="event-bookings">
        <div id="event-booking-yes">
            <?php echo Eab_Template::get_bookings(Eab_EventModel::BOOKING_YES, $event); ?>
        </div>
        <div class="clear"></div>
        <div id="event-booking-maybe">
            <?php echo Eab_Template::get_bookings(Eab_EventModel::BOOKING_MAYBE, $event); ?>
        </div>
    </div>
    <br />
<?php echo wp_kses_post( $after_widget ); ?>
        <?php } ?>
	<?php
    }
    
    function update ($new_instance, $old_instance) {
		$instance = $old_instance;
		$new_instance = wp_parse_args(
			(array)$new_instance,
			array(
				'title' => __('Teilnehmer', $this->translation_domain),
			)
		);
        $instance['title'] = sanitize_text_field($new_instance['title']);
	
        return $instance;
    }
    
    function form ($instance) {
		$instance = wp_parse_args( (array) $instance, array( 'title' => __('Teilnehmer', $this->translation_domain)));
        $options = array('title' => strip_tags($instance['title']));
	
	?>
<div class="eab-widget-settings">
    <p>
        <label for="<?php echo esc_attr( $this->get_field_id('title') ); ?>"><?php esc_html_e('Widgettitel', $this->translation_domain); ?></label>
        <input class="widefat" id="<?php echo esc_attr( $this->get_field_id('title') ); ?>" name="<?php echo esc_attr( $this->get_field_name('title') ); ?>" value="<?php echo esc_attr( $options['title'] ); ?>" type="text" />
    </p>
    <p class="description"><?php esc_html_e('Wird auf Veranstaltungsseiten angezeigt, wenn Teilnehmende vorhanden sind.', $this->translation_domain); ?></p>
</div>
	<?php
    }
}
