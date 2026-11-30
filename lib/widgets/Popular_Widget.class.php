<?php

class Eab_Popular_Widget extends Eab_Widget {
	
	private $_defaults;
    
    function __construct () {
    	$this->_defaults = apply_filters('eab-widgets-popular-default_fields', array( 
			'title' => __('PSE-Populäre Events', $this->translation_domain),
			'excerpt' => false,
			'excerpt_words_limit' => false,
			'thumbnail' => false,
			'limit' => 5,
		));
		$widget_ops = array(
			'description' => __('Liste beliebter Ereignisse anzeigen', $this->translation_domain)
		);
        $control_ops = array(
        	'title' => __('Populäre Events', $this->translation_domain)
        );
		parent::__construct('psource_event_popular', __('Die beliebtesten Veranstaltungen', $this->translation_domain), $widget_ops, $control_ops);
    }
    
    function widget ($args, $instance) {
		global $wpdb, $current_site, $post, $wiki_tree;

		$before_widget = isset( $args['before_widget'] ) ? $args['before_widget'] : '';
		$after_widget  = isset( $args['after_widget'] )  ? $args['after_widget']  : '';
		$before_title  = isset( $args['before_title'] )  ? $args['before_title']  : '';
		$after_title   = isset( $args['after_title'] )   ? $args['after_title']   : '';
		
		$instance = apply_filters('eab-widgets-popular-instance_read', $instance, $this);
		$options = wp_parse_args((array)$instance, $this->_defaults);

		if ( isset( $instance['title'] ) && !empty( $instance['title'] ) ) {
			$options['title'] = strip_tags( $instance['title'] );
		}
		
		$title = apply_filters('widget_title', empty( $options['title'] ) ? __('Am beliebtesten', $this->translation_domain) : $options['title'], $instance, $this->id_base);
		
		$_events = Eab_CollectionFactory::get_popular_events(array(
			'posts_per_page' => $options['limit'],
			'_avoid_pgp_action'    => 1, // Avoids the later pre_get_posts action for Archive pagination
		));
		if (is_array($_events) && count($_events) > 0) {
		?>
		<?php echo wp_kses_post( $before_widget ); ?>
		<?php echo wp_kses_post( $before_title ) . esc_html( $title ) . wp_kses_post( $after_title ); ?>
	            <div id="event-popular">
			<ul>
			    <?php
				foreach ($_events as $_event) {
					$thumbnail = $excerpt = false;
					if ($options['thumbnail']) {
						$raw = wp_get_attachment_image_src(get_post_thumbnail_id($_event->get_id()));
						$thumbnail = $raw ? @$raw[0] : false;
					}
					$excerpt = false;
					if ($options['excerpt']) {
						$words = (int)$options['excerpt_words_limit'] ? (int)$options['excerpt_words_limit'] : false;
						$excerpt = eab_call_template('util_words_limit', $_event->get_excerpt_or_fallback(), $words);
					}
			    ?>
				<li>
					<a href="<?php echo esc_url( get_permalink( $_event->get_id() ) ); ?>" class="<?php echo ( $post instanceof WP_Post && $_event->get_id() == $post->ID ) ? 'current' : 'not_current'; ?>" >
						<?php if ($options['thumbnail'] && $thumbnail) { ?>
							<img src="<?php echo esc_url( $thumbnail ); ?>" /><br />
						<?php } ?>
						<?php echo esc_html( $_event->get_title() ); ?>
					</a>
					<?php if ($options['excerpt'] && $excerpt) { ?>
						<p><?php echo wp_kses_post( $excerpt ); ?></p>
					<?php } ?>
					<?php do_action('eab-widgets-popular-after_event', $options, $_event, $this); ?>
				</li>
			    <?php
				}
			    ?>
			</ul>
	            </div>
	        <br />
	        <?php echo wp_kses_post( $after_widget ); ?>
		<?php
		} else {
			echo wp_kses_post( $before_widget ) .
				wp_kses_post( $before_title ) . esc_html( $title ) . wp_kses_post( $after_title ) .
				'<p class="eab-widget-no_events">' . esc_html__('Keine beliebten Veranstaltungen.', 'eab') . '</p>' .
			wp_kses_post( $after_widget );
		}
    }
    
    function update ($new_instance, $old_instance) {
		$instance = $old_instance;
        $new_instance = wp_parse_args((array)$new_instance, $this->_defaults);
        
		$instance['title'] 					= isset( $new_instance['title'] ) ? sanitize_text_field($new_instance['title']) : '';
        $instance['excerpt'] 				= !empty( $new_instance['excerpt'] ) ? 1 : 0;
        $instance['excerpt_words_limit'] 	= isset( $new_instance['excerpt_words_limit'] ) ? absint($new_instance['excerpt_words_limit']) : 0;
        $instance['thumbnail'] 				= !empty( $new_instance['thumbnail'] ) ? 1 : 0;
        $instance['limit'] 					= max( 1, min( 10, absint( $new_instance['limit'] ) ) );

        $instance = apply_filters('eab-widgets-popular-instance_update', $instance, $new_instance, $this);
	
        return $instance;
    }
    
    function form ($instance) {
    	$instance 			= apply_filters('eab-widgets-popular-instance_read', $instance, $this);
		$options 			= wp_parse_args((array)$instance, $this->_defaults);
	?>
	<div class="eab-widget-settings">
		<p>
			<label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php esc_html_e('Widgettitel', $this->translation_domain); ?></label>
			<input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" value="<?php echo esc_attr($options['title']); ?>" type="text" />
		</p>
		<fieldset>
			<legend><?php esc_html_e('Anzeige', $this->translation_domain); ?></legend>
			<p>
				<label for="<?php echo esc_attr($this->get_field_id('limit')); ?>"><?php esc_html_e('Anzahl Veranstaltungen', $this->translation_domain); ?></label>
				<input class="small-text" type="number" min="1" max="10" step="1" id="<?php echo esc_attr($this->get_field_id('limit')); ?>" name="<?php echo esc_attr($this->get_field_name('limit')); ?>" value="<?php echo esc_attr(max(1, min(10, absint($options['limit'])))); ?>" />
				<span class="description"><?php esc_html_e('Zwischen 1 und 10 Veranstaltungen.', $this->translation_domain); ?></span>
			</p>
		</fieldset>
		<fieldset>
			<legend><?php esc_html_e('Zusätzliche Inhalte', $this->translation_domain); ?></legend>
			<p><label for="<?php echo esc_attr($this->get_field_id('thumbnail')); ?>"><input type="checkbox" id="<?php echo esc_attr($this->get_field_id('thumbnail')); ?>" name="<?php echo esc_attr($this->get_field_name('thumbnail')); ?>" value="1" <?php checked(!empty($options['thumbnail'])); ?> /> <?php esc_html_e('Beitragsbild anzeigen', $this->translation_domain); ?></label></p>
			<p><label for="<?php echo esc_attr($this->get_field_id('excerpt')); ?>"><input type="checkbox" id="<?php echo esc_attr($this->get_field_id('excerpt')); ?>" name="<?php echo esc_attr($this->get_field_name('excerpt')); ?>" value="1" <?php checked(!empty($options['excerpt'])); ?> /> <?php esc_html_e('Auszug anzeigen', $this->translation_domain); ?></label></p>
			<p data-eab-depends-on="excerpt"<?php echo empty($options['excerpt']) ? ' hidden' : ''; ?>>
				<label for="<?php echo esc_attr($this->get_field_id('excerpt_words_limit')); ?>"><?php esc_html_e('Maximale Wortzahl', $this->translation_domain); ?></label>
				<input class="small-text" type="number" min="0" step="1" id="<?php echo esc_attr($this->get_field_id('excerpt_words_limit')); ?>" name="<?php echo esc_attr($this->get_field_name('excerpt_words_limit')); ?>" value="<?php echo esc_attr(absint($options['excerpt_words_limit'])); ?>" />
				<span class="description"><?php esc_html_e('0 bedeutet: keine Begrenzung.', $this->translation_domain); ?></span>
			</p>
		</fieldset>
		<?php do_action('eab-widgets-popular-widget_form', $options, $this); ?>
	</div>
	<?php
    }
}
