<?php

class Eab_Daily_Widget extends Eab_Widget {

    private $_defaults = array();

    function __construct() {
	$this->_defaults = apply_filters( 'eab-widgets-daily-default_fields', array(
	    'title' => __( 'PSE-Tägliche Veranstaltungen', $this->translation_domain ),
	    'excerpt' => false,
	    'excerpt_words_limit' => false,
	    'thumbnail' => false,
	    'limit' => 5,
	    'dates' => false,
	    'category' => '',
	    'date' => '',
	    'relative' => false,
	) );
	$widget_ops = array(
	    'description' => __( 'Liste der täglichen Ereignisse anzeigen', $this->translation_domain ),
	);
	$control_ops = array(
	    'title' => __( 'Täglich', $this->translation_domain ),
	);
	parent::__construct( 'psource_event_daily', __( 'PSE-Tägliche Veranstaltungen', $this->translation_domain ), $widget_ops, $control_ops );
    }

    function widget( $args, $instance ) {
	global $wpdb, $current_site, $post, $wiki_tree;

	$before_widget = isset( $args['before_widget'] ) ? $args['before_widget'] : '';
	$after_widget  = isset( $args['after_widget'] )  ? $args['after_widget']  : '';
	$before_title  = isset( $args['before_title'] )  ? $args['before_title']  : '';
	$after_title   = isset( $args['after_title'] )   ? $args['after_title']   : '';

	$instance = apply_filters( 'eab-widgets-daily-instance_read', $instance, $this );
	$options = wp_parse_args( ( array ) $instance, $this->_defaults );
	if ( isset( $instance[ 'title' ] ) && !empty( $instance[ 'title' ] ) ) {
	    $options[ 'title' ] = strip_tags( $instance[ 'title' ] );
	}

	$title = apply_filters( 'widget_title', ( empty( $options[ 'title' ] ) ) ? __( 'Tägliche Veranstaltungen', $this->translation_domain ) : $options[ 'title' ], $options, $this->id_base );
	$query_args = array(
	    'posts_per_page' => $options[ 'limit' ],
	);
	if ( $options[ 'category' ] ) {
	    $query_args[ 'tax_query' ] = array( array(
		    'taxonomy' => 'eab_events_category',
		    'field' => 'id',
		    'terms' => ( int ) $options[ 'category' ],
	    ) );
	}

	if ( $options[ 'relative' ] && !empty( $options[ 'date' ] ) ) {
	    $date = date( 'Y-m-d', strtotime( $options[ 'date' ], eab_current_time() ) );
	} elseif ( !empty( $options[ 'date' ] ) ) {
	    $date = $options[ 'date' ];
	} else {
	    $date = date( 'Y-m-d', eab_current_time() );
	}

	$ddate_val = $date;
	$ddate = function() use ( $ddate_val ) { return $ddate_val; };

	add_filter( 'eab-collection-daily_events_date', $ddate );
	try {
	    $_events = Eab_CollectionFactory::get_daily_events( eab_current_time(), $query_args );
	} finally {
	    remove_filter( 'eab-collection-daily_events_date', $ddate );
	}

	if ( is_array( $_events ) && count( $_events ) > 0 ) {
	    echo wp_kses_post( $before_widget );
	    echo wp_kses_post( $before_title ) . esc_html( $title ) . wp_kses_post( $after_title );
	    echo '<div id="event-popular"><ul>';
	    foreach ( $_events as $_event ) {
		$thumbnail = $excerpt = false;
		if ( $options[ 'thumbnail' ] ) {
		    $raw = wp_get_attachment_image_src( get_post_thumbnail_id( $_event->get_id() ) );
		    $thumbnail = $raw ? esc_url( $raw[ 0 ] ) : false;
		}
		$excerpt = false;
		if ( !empty( $options[ 'excerpt' ] ) ) {
		    $words = ( int ) $options[ 'excerpt_words_limit' ] ? ( int ) $options[ 'excerpt_words_limit' ] : false;
		    $excerpt = eab_call_template( 'util_words_limit', $_event->get_excerpt_or_fallback(), $words );
		}
		echo '<li>';
		echo '<a href="' . esc_url( get_permalink( $_event->get_id() ) ) . '" class="' . ( $post instanceof WP_Post && $_event->get_id() == $post->ID ? 'current' : 'not_current' ) . '" >' .
		( $options[ 'thumbnail' ] && $thumbnail ? '<img src="' . $thumbnail . '" /><br />' : '' ) .
		esc_html( $_event->get_title() ) .
		'</a>';
		if ( !empty( $options[ 'dates' ] ) )
		    echo '<div class="psourceevents-date">' . wp_kses_post( Eab_Template::get_event_dates( $_event ) ) . '</div>';
		if ( !empty( $options[ 'excerpt' ] ) && !empty( $excerpt ) )
		    echo '<p>' . wp_kses_post( $excerpt ) . '</p>';
		do_action( 'eab-widgets-daily-after_event', $options, $_event, $this );
		echo '</li>';
	    }
	    echo '</ul></div>';
	    echo wp_kses_post( $after_widget );
	} else {
	    echo wp_kses_post( $before_widget ) .
	    wp_kses_post( $before_title ) . esc_html( $title ) . wp_kses_post( $after_title ) .
	    '<p class="eab-widget-no_events">' . __( 'Keine Ereignisse heute.', 'eab' ) . '</p>' .
	    $after_widget;
	}
    }

    function update( $new_instance, $old_instance ) {
	$instance = $old_instance;
	$new_instance = wp_parse_args( ( array ) $new_instance, $this->_defaults );

	$instance[ 'title' ] = isset( $new_instance[ 'title' ] ) ? sanitize_text_field( $new_instance[ 'title' ] ) : '';
	$instance[ 'excerpt' ] = !empty( $new_instance[ 'excerpt' ] ) ? 1 : 0;
	$instance[ 'excerpt_words_limit' ] = isset( $new_instance[ 'excerpt_words_limit' ] ) ? absint( $new_instance[ 'excerpt_words_limit' ] ) : 0;
	$instance[ 'thumbnail' ] = !empty( $new_instance[ 'thumbnail' ] ) ? 1 : 0;
	$instance[ 'limit' ] = max( 1, min( 10, absint( $new_instance[ 'limit' ] ) ) );
	$instance[ 'dates' ] = !empty( $new_instance[ 'dates' ] ) ? 1 : 0;
	$instance[ 'category' ] = isset( $new_instance[ 'category' ] ) ? absint( $new_instance[ 'category' ] ) : 0;
	$instance[ 'date' ] = isset( $new_instance[ 'date' ] ) ? sanitize_text_field( $new_instance[ 'date' ] ) : '';
	$instance[ 'relative' ] = !empty( $new_instance[ 'relative' ] ) ? 1 : 0;

	$instance = apply_filters( 'eab-widgets-daily-instance_update', $instance, $new_instance, $this );

	return $instance;
    }

    function form( $instance ) {
	$instance = apply_filters( 'eab-widgets-daily-instance_read', $instance, $this );
	$options = wp_parse_args( ( array ) $instance, $this->_defaults );
	if ( isset( $instance[ 'title' ] ) && !empty( $instance[ 'title' ] ) ) {
	    $options[ 'title' ] = strip_tags( $instance[ 'title' ] );
	}


	$categories = get_terms( 'eab_events_category' );
	if ( is_wp_error( $categories ) ) {
	    $categories = array();
	}
	?>
	<div class="eab-widget-settings">
	    <p>
		<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Widgettitel', $this->translation_domain ); ?></label>
		<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $options[ 'title' ] ); ?>" type="text" />
	    </p>
	    <fieldset>
		<legend><?php esc_html_e( 'Termin und Umfang', $this->translation_domain ); ?></legend>
		<p>
		    <label for="<?php echo esc_attr( $this->get_field_id( 'date' ) ); ?>"><?php esc_html_e( 'Datum', $this->translation_domain ); ?></label>
		    <input class="regular-text" type="text" placeholder="JJJJ-MM-TT" id="<?php echo esc_attr( $this->get_field_id( 'date' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'date' ) ); ?>" value="<?php echo esc_attr( $options[ 'date' ] ); ?>" />
		    <span class="description"><?php esc_html_e( 'Leer lassen, um den heutigen Tag zu verwenden.', $this->translation_domain ); ?></span>
		</p>
		<p>
		    <label for="<?php echo esc_attr( $this->get_field_id( 'relative' ) ); ?>"><input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'relative' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'relative' ) ); ?>" value="1" <?php checked( !empty( $options[ 'relative' ] ) ); ?> /> <?php esc_html_e( 'Datum relativ zum heutigen Tag auswerten', $this->translation_domain ); ?></label>
		    <span class="description"><?php esc_html_e( 'Zum Beispiel „tomorrow“ oder „+1 week“. Ohne diese Option das Datum im Format JJJJ-MM-TT eingeben.', $this->translation_domain ); ?></span>
		</p>
		<p>
		    <label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"><?php esc_html_e( 'Anzahl Veranstaltungen', $this->translation_domain ); ?></label>
		    <input class="small-text" type="number" min="1" max="10" step="1" id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" value="<?php echo esc_attr( max( 1, min( 10, absint( $options[ 'limit' ] ) ) ) ); ?>" />
		    <span class="description"><?php esc_html_e( 'Zwischen 1 und 10 Veranstaltungen.', $this->translation_domain ); ?></span>
		</p>
		<p>
		    <label for="<?php echo esc_attr( $this->get_field_id( 'category' ) ); ?>"><?php esc_html_e( 'Kategorie', $this->translation_domain ); ?></label>
		    <select id="<?php echo esc_attr( $this->get_field_id( 'category' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'category' ) ); ?>">
			<option value="0" <?php selected( absint( $options[ 'category' ] ), 0 ); ?>><?php esc_html_e( 'Alle Kategorien', $this->translation_domain ); ?></option>
			<?php foreach ( $categories as $category ) { ?>
			    <option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( absint( $options[ 'category' ] ), absint( $category->term_id ) ); ?>><?php echo esc_html( $category->name ); ?></option>
			<?php } ?>
		    </select>
		</p>
	    </fieldset>
	    <fieldset>
		<legend><?php esc_html_e( 'Zusätzliche Inhalte', $this->translation_domain ); ?></legend>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'dates' ) ); ?>"><input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'dates' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'dates' ) ); ?>" value="1" <?php checked( !empty( $options[ 'dates' ] ) ); ?> /> <?php esc_html_e( 'Datum der Veranstaltung anzeigen', $this->translation_domain ); ?></label></p>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'thumbnail' ) ); ?>"><input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'thumbnail' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'thumbnail' ) ); ?>" value="1" <?php checked( !empty( $options[ 'thumbnail' ] ) ); ?> /> <?php esc_html_e( 'Beitragsbild anzeigen', $this->translation_domain ); ?></label></p>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'excerpt' ) ); ?>"><input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'excerpt' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'excerpt' ) ); ?>" value="1" <?php checked( !empty( $options[ 'excerpt' ] ) ); ?> /> <?php esc_html_e( 'Auszug anzeigen', $this->translation_domain ); ?></label></p>
		<p data-eab-depends-on="excerpt"<?php echo empty( $options[ 'excerpt' ] ) ? ' hidden' : ''; ?>>
		    <label for="<?php echo esc_attr( $this->get_field_id( 'excerpt_words_limit' ) ); ?>"><?php esc_html_e( 'Maximale Wortzahl', $this->translation_domain ); ?></label>
		    <input class="small-text" type="number" min="0" step="1" id="<?php echo esc_attr( $this->get_field_id( 'excerpt_words_limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'excerpt_words_limit' ) ); ?>" value="<?php echo esc_attr( absint( $options[ 'excerpt_words_limit' ] ) ); ?>" />
		    <span class="description"><?php esc_html_e( '0 bedeutet: keine Begrenzung.', $this->translation_domain ); ?></span>
		</p>
	    </fieldset>
	    <?php do_action( 'eab-widgets-daily-widget_form', $options, $this ); ?>
	</div>
	<?php
    }

}
