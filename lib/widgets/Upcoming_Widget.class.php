<?php

class Eab_Upcoming_Widget extends Eab_Widget {
	
	private $_defaults = array();
    
    function __construct () {
    	$this->_defaults = apply_filters('eab-widgets-upcoming-default_fields', array( 
			'title' 				=> __('PSE-Kommende Veranstaltungen', $this->translation_domain),
			'excerpt' 				=> false,
			'excerpt_words_limit' 	=> false,
			'thumbnail' 			=> false,
			'limit' 				=> 5,
			'dates' 				=> false,
			'category'				=> '',
			'lookahead'				=> ''
		));
		$widget_ops = array(
			'description' => __('Liste der bevorstehenden Ereignisse anzeigen', $this->translation_domain),
		);
        $control_ops = array(
        	'title' => __('Bevorstehend', $this->translation_domain),
        );
		parent::__construct('psource_event_upcoming', __('Kommende Veranstaltungen', $this->translation_domain), $widget_ops, $control_ops);
    }
    
    function widget ($args, $instance) {
		global $wpdb, $current_site, $post, $wiki_tree;
		
		extract($args);
		
		$instance = apply_filters('eab-widgets-upcoming-instance_read', $instance, $this);
		$options = wp_parse_args( (array ) $instance, $this->_defaults );
		if ( isset( $instance['title'] ) && !empty( $instance['title'] ) ) {
			$options['title'] = strip_tags( $instance['title'] );
		}
		
		$title = apply_filters('widget_title', ( empty($options['title']) ) ? __('Bevorstehend', $this->translation_domain) : $options['title'], $options, $this->id_base);
		$query_args = array(
			'posts_per_page' => $options['limit'],
			'_avoid_pgp_action'    => 1, // Avoids the later pre_get_posts action for Archive pagination
		);
		if ($options['category']) {
			$query_args['tax_query'] = array(array(
				'taxonomy' => 'eab_events_category',
				'field' => 'id',
				'terms' => (int)$options['category'],
			));
		}
		$lookahead_func = null;
		if ($options['lookahead'] && is_numeric($options['lookahead'])) {
			$lookahead = (int) $options['lookahead'];
			$lookahead_func = function() use ($lookahead) { return $lookahead; };
			add_filter('eab-collection-upcoming_weeks-week_number', $lookahead_func);
		}
		try {
			$_events = Eab_CollectionFactory::get_upcoming_weeks_events(eab_current_time(), $query_args);
		} finally {
			if ($lookahead_func) {
				remove_filter('eab-collection-upcoming_weeks-week_number', $lookahead_func);
			}
		}
	
		if (is_array($_events) && count($_events) > 0) {
			echo $before_widget;
			echo $before_title . $title . $after_title;
	        echo '<div id="event-popular"><ul>';
			foreach ($_events as $_event) {
				$thumbnail = $excerpt = false;
				if ($options['thumbnail']) {
					$raw = wp_get_attachment_image_src(get_post_thumbnail_id($_event->get_id()));
					$thumbnail = $raw ? @$raw[0] : false;
				}
				$excerpt = false;
				if (!empty($options['excerpt'])) {
					$words = (int)$options['excerpt_words_limit'] ? (int)$options['excerpt_words_limit'] : false;
					$excerpt = eab_call_template('util_words_limit', $_event->get_excerpt_or_fallback(), $words);
				}
				echo '<li>';
				echo '<a href="' . get_permalink($_event->get_id()) . '" class="' . ($post instanceof WP_Post && $_event->get_id() == $post->ID ? 'current' : 'not_current') . '" >' .
					($options['thumbnail'] && $thumbnail
						? '<img src="' . $thumbnail . '" /><br />'
						: ''
					) .
					$_event->get_title() .
				'</a>';
				if (!empty($options['dates'])) echo '<div class="psourceevents-date">' . Eab_Template::get_event_dates($_event) . '</div>';
				if (!empty($options['excerpt']) && !empty($excerpt)) echo '<p>' . $excerpt . '</p>';
				do_action('eab-widgets-upcoming-after_event', $options, $_event, $this);
				echo '</li>';
			}
			echo '</ul></div>';
	        echo $after_widget;
		} else {
			echo $before_widget .
				$before_title . $title . $after_title .
				'<p class="eab-widget-no_events">' . __('Keine bevorstehenden Veranstaltungen.', 'eab') . '</p>' .
			$after_widget;
		}
    }
    
    function update ($new_instance, $old_instance) {
		$instance 		= $old_instance;
        $new_instance 	= wp_parse_args((array)$new_instance, $this->_defaults);
        
        $instance['title'] 					= isset( $new_instance['title'] ) ? sanitize_text_field($new_instance['title']) : '';
        $instance['excerpt'] 				= !empty( $new_instance['excerpt'] ) ? 1 : 0;
        $instance['excerpt_words_limit'] 	= isset( $new_instance['excerpt_words_limit'] ) ? absint($new_instance['excerpt_words_limit']) : 0;
        $instance['thumbnail'] 				= !empty( $new_instance['thumbnail'] ) ? 1 : 0;
        $instance['limit'] 					= max( 1, min( 10, absint( $new_instance['limit'] ) ) );
        $instance['lookahead'] 				= isset( $new_instance['lookahead'] ) ? min( 52, absint($new_instance['lookahead']) ) : 0;
        $instance['dates'] 					= !empty( $new_instance['dates'] ) ? 1 : 0;
        $instance['category'] 				= isset( $new_instance['category'] ) ? absint( $new_instance['category'] ) : 0;

        $instance 		= apply_filters('eab-widgets-upcoming-instance_update', $instance, $new_instance, $this);
	
        return $instance;
    }
    
    function form ($instance) {
    	$instance = apply_filters('eab-widgets-upcoming-instance_read', $instance, $this);
		$options = wp_parse_args((array)$instance, $this->_defaults);
		$categories = get_terms('eab_events_category');
		if (is_wp_error($categories)) {
			$categories = array();
		}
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
				<input class="small-text" id="<?php echo esc_attr($this->get_field_id('limit')); ?>" name="<?php echo esc_attr($this->get_field_name('limit')); ?>" type="number" min="1" max="10" step="1" value="<?php echo esc_attr(max(1, min(10, absint($options['limit'])))); ?>" />
				<span class="description"><?php esc_html_e('Zwischen 1 und 10 Veranstaltungen.', $this->translation_domain); ?></span>
			</p>
			<p>
				<label for="<?php echo esc_attr($this->get_field_id('lookahead')); ?>"><?php esc_html_e('Zeitraum', $this->translation_domain); ?></label>
				<select id="<?php echo esc_attr($this->get_field_id('lookahead')); ?>" name="<?php echo esc_attr($this->get_field_name('lookahead')); ?>">
					<option value="0" <?php selected(absint($options['lookahead']), 0); ?>><?php esc_html_e('Plugin-Standard', $this->translation_domain); ?></option>
					<?php for ($i = 1; $i <= 52; $i++) { ?>
						<option value="<?php echo esc_attr($i); ?>" <?php selected(absint($options['lookahead']), $i); ?>><?php printf(esc_html__('%d Wochen', $this->translation_domain), $i); ?></option>
					<?php } ?>
				</select>
			</p>
			<p>
				<label for="<?php echo esc_attr($this->get_field_id('category')); ?>"><?php esc_html_e('Kategorie', $this->translation_domain); ?></label>
				<select id="<?php echo esc_attr($this->get_field_id('category')); ?>" name="<?php echo esc_attr($this->get_field_name('category')); ?>">
					<option value="0" <?php selected(absint($options['category']), 0); ?>><?php esc_html_e('Alle Kategorien', $this->translation_domain); ?></option>
					<?php foreach ($categories as $category) { ?>
						<option value="<?php echo esc_attr($category->term_id); ?>" <?php selected(absint($options['category']), absint($category->term_id)); ?>><?php echo esc_html($category->name); ?></option>
					<?php } ?>
				</select>
			</p>
		</fieldset>
		<fieldset>
			<legend><?php esc_html_e('Zusätzliche Inhalte', $this->translation_domain); ?></legend>
			<p><label for="<?php echo esc_attr($this->get_field_id('dates')); ?>"><input type="checkbox" id="<?php echo esc_attr($this->get_field_id('dates')); ?>" name="<?php echo esc_attr($this->get_field_name('dates')); ?>" value="1" <?php checked(!empty($options['dates'])); ?> /> <?php esc_html_e('Datum anzeigen', $this->translation_domain); ?></label></p>
			<p><label for="<?php echo esc_attr($this->get_field_id('thumbnail')); ?>"><input type="checkbox" id="<?php echo esc_attr($this->get_field_id('thumbnail')); ?>" name="<?php echo esc_attr($this->get_field_name('thumbnail')); ?>" value="1" <?php checked(!empty($options['thumbnail'])); ?> /> <?php esc_html_e('Beitragsbild anzeigen', $this->translation_domain); ?></label></p>
			<p><label for="<?php echo esc_attr($this->get_field_id('excerpt')); ?>"><input type="checkbox" id="<?php echo esc_attr($this->get_field_id('excerpt')); ?>" name="<?php echo esc_attr($this->get_field_name('excerpt')); ?>" value="1" <?php checked(!empty($options['excerpt'])); ?> /> <?php esc_html_e('Auszug anzeigen', $this->translation_domain); ?></label></p>
			<p data-eab-depends-on="excerpt"<?php echo empty($options['excerpt']) ? ' hidden' : ''; ?>>
				<label for="<?php echo esc_attr($this->get_field_id('excerpt_words_limit')); ?>"><?php esc_html_e('Maximale Wortzahl', $this->translation_domain); ?></label>
				<input class="small-text" type="number" min="0" step="1" id="<?php echo esc_attr($this->get_field_id('excerpt_words_limit')); ?>" name="<?php echo esc_attr($this->get_field_name('excerpt_words_limit')); ?>" value="<?php echo esc_attr(absint($options['excerpt_words_limit'])); ?>" />
				<span class="description"><?php esc_html_e('0 bedeutet: keine Begrenzung.', $this->translation_domain); ?></span>
			</p>
		</fieldset>
		<?php do_action('eab-widgets-upcoming-widget_form', $options, $this); ?>
	</div>
	<?php
    }
}
