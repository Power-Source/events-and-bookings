<?php

class Eab_NetworkUpcoming_Widget extends Eab_Widget {
	
	function __construct () {
		$widget_ops = array(
			'classname' => __CLASS__, 
			'description' => __('Zeigt eine Liste der bevorstehenden Ereignisse aus Deinem gesamten Netzwerk an', $this->translation_domain),
		);
		parent::__construct(__CLASS__, __('PSE-Netzwerk bevorstehend', $this->translation_domain), $widget_ops);
	}
	
	function form ($instance) {
		$html = '';
		$instance = wp_parse_args((array)$instance, array(
			'title' => '',
			'limit' => 5,
			'thumbnail' => 0,
			'excerpt' => 0,
			'excerpt_words_limit' => 0,
			'dates' => 0,
			'site_name' => 0,
		));
		$title = esc_attr($instance['title']);
		$limit = absint($instance['limit']);
		$limit = $limit ? min(10, $limit) : 5;
		
		$html .= '<div class="eab-widget-settings">';
		$html .= '<p><label for="' . esc_attr($this->get_field_id('title')) . '">' . esc_html__('Widgettitel', 'eab') . '</label>';
		$html .= '<input type="text" name="' . esc_attr($this->get_field_name('title')) . '" id="' . esc_attr($this->get_field_id('title')) . '" class="widefat" value="' . $title . '" /></p>';

		$html .= '<fieldset><legend>' . esc_html__('Anzeige', 'eab') . '</legend>';
		$html .= '<p><label for="' . esc_attr($this->get_field_id('limit')) . '">' . esc_html__('Anzahl Veranstaltungen', 'eab') . '</label>';
		$html .= '<input type="number" min="1" max="10" step="1" class="small-text" name="' . esc_attr($this->get_field_name('limit')) . '" id="' . esc_attr($this->get_field_id('limit')) . '" value="' . esc_attr($limit) . '" />';
		$html .= '<span class="description">' . esc_html__('Zwischen 1 und 10 Veranstaltungen.', 'eab') . '</span></p>';

		$checkboxes = array(
			'dates' => __('Datum anzeigen', 'eab'),
			'thumbnail' => __('Beitragsbild anzeigen', 'eab'),
			'excerpt' => __('Auszug anzeigen', 'eab'),
			'site_name' => __('Name der Ursprungswebsite anzeigen', 'eab'),
		);
		foreach ($checkboxes as $field => $label) {
			$html .= '<p><label for="' . esc_attr($this->get_field_id($field)) . '">';
			$html .= '<input type="checkbox" name="' . esc_attr($this->get_field_name($field)) . '" id="' . esc_attr($this->get_field_id($field)) . '" value="1" ' . checked(!empty($instance[$field]), true, false) . ' />';
			$html .= esc_html($label) . '</label></p>';
		}
		$html .= '<p data-eab-depends-on="excerpt"' . (empty($instance['excerpt']) ? ' hidden' : '') . '>';
		$html .= '<label for="' . esc_attr($this->get_field_id('excerpt_words_limit')) . '">' . esc_html__('Maximale Wortzahl des Auszugs', 'eab') . '</label>';
		$html .= '<input type="number" min="0" step="1" class="small-text" name="' . esc_attr($this->get_field_name('excerpt_words_limit')) . '" id="' . esc_attr($this->get_field_id('excerpt_words_limit')) . '" value="' . absint($instance['excerpt_words_limit']) . '" />';
		$html .= '<span class="description">' . esc_html__('0 bedeutet: keine Begrenzung.', 'eab') . '</span></p>';
		$html .= '</fieldset>';
		$html .= '</div>';
		
		echo $html;
	}
	
	function update ($new_instance, $old_instance) {
		$instance = $old_instance;

		$instance['title'] = isset($new_instance['title']) ? sanitize_text_field($new_instance['title']) : '';
		$instance['limit'] = isset($new_instance['limit']) ? max(1, min(10, absint($new_instance['limit']))) : 5;
		$instance['thumbnail'] = !empty($new_instance['thumbnail']) ? 1 : 0;
		$instance['excerpt'] = !empty($new_instance['excerpt']) ? 1 : 0;
		$instance['excerpt_words_limit'] = isset($new_instance['excerpt_words_limit']) ? absint($new_instance['excerpt_words_limit']) : 0;
		$instance['dates'] = !empty($new_instance['dates']) ? 1 : 0;
		$instance['site_name'] = !empty($new_instance['site_name']) ? 1 : 0;

		return $instance;
	}
	
	function widget ($args, $instance) {
		$before_widget = isset($args['before_widget']) ? $args['before_widget'] : '';
		$after_widget = isset($args['after_widget']) ? $args['after_widget'] : '';
		$before_title = isset($args['before_title']) ? $args['before_title'] : '';
		$after_title = isset($args['after_title']) ? $args['after_title'] : '';
		$options = wp_parse_args((array)$instance, array(
			'title' => '',
			'limit' => 5,
			'thumbnail' => 0,
			'excerpt' => 0,
			'excerpt_words_limit' => 0,
			'dates' => 0,
			'site_name' => 0,
		));
		$title = apply_filters('widget_title', $options['title'] ? $options['title'] : __('Bevorstehend', $this->translation_domain), $options, $this->id_base);
		$limit = max(1, absint($options['limit']));
		
		$events = Eab_Network::get_upcoming_events($limit);
	
		echo wp_kses_post($before_widget);
		if ($title) echo wp_kses_post($before_title) . esc_html($title) . wp_kses_post($after_title);
		if ($events) {
			echo '<ul class="eab-network-upcoming-events">';
			foreach ($events as $event) {
				$blog_id = isset($event->blog_id) ? absint($event->blog_id) : 0;
				$switched = is_multisite() && $blog_id;
				if ($switched) switch_to_blog($blog_id);
				try {
					$event_model = new Eab_EventModel($event);
					$event_title = $event_model->get_title();
					$permalink = get_permalink($event_model->get_id());
					$thumbnail = !empty($options['thumbnail'])
						? get_the_post_thumbnail($event_model->get_id(), 'thumbnail', array('alt' => $event_title))
						: '';
					$excerpt = '';
					if (!empty($options['excerpt'])) {
						$words = absint($options['excerpt_words_limit']);
						$excerpt = eab_call_template('util_words_limit', $event_model->get_excerpt_or_fallback(), $words ? $words : false);
					}
					$dates = !empty($options['dates']) ? Eab_Template::get_event_dates($event_model) : '';
					$site_name = !empty($options['site_name']) ? get_bloginfo('name') : '';
				} finally {
					if ($switched) restore_current_blog();
				}

				echo '<li class="eab-network-upcoming-events__item">';
				echo '<a href="' . esc_url($permalink) . '">';
				if ($thumbnail) echo wp_kses_post($thumbnail);
				echo esc_html($event_title) . '</a>';
				if ($site_name) echo '<span class="eab-network-upcoming-events__site">' . esc_html($site_name) . '</span>';
				if ($dates) echo '<div class="psourceevents-date">' . wp_kses_post($dates) . '</div>';
				if ($excerpt) echo '<p>' . wp_kses_post($excerpt) . '</p>';
				echo '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p class="eab-widget-no_events">' . __('Keine bevorstehenden Ereignisse im Netzwerk', $this->translation_domain) . '</p>';
		}
		echo wp_kses_post($after_widget);
	}
}
