<?php
/**
 * Cpsc Events (Media & Events post type support).
 *
 * The `media_event` post type and the `event_type` taxonomy are created in CPT UI.
 * This class adds the meta box, the 4:5 image size, the single-entry details and the shortcode.
 *
 * @package custom-post-shortcode-creator
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Cpsc_Events.
 */
class Cpsc_Events {

	const POST_TYPE = 'media_event';
	const TAXONOMY  = 'event_type';

	/**
	 * Member Variable
	 *
	 * @var instance
	 */
	private static $instance;

	/**
	 * Meta keys.
	 *
	 * @var array
	 */
	private $meta = array(
		'start'    => '_cpsc_event_date',
		'end'      => '_cpsc_event_end_date',
		'location' => '_cpsc_event_location',
		'link'     => '_cpsc_event_link',
	);

	/**
	 *  Initiator
	 */
	public static function get_instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'add_image_size' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_meta' ) );
		add_filter( 'the_content', array( $this, 'prepend_details' ) );
		add_shortcode( 'cpsc_recent_events', array( $this, 'render_shortcode' ) );
		add_filter( 'template_include', array( $this, 'load_single_template' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_single_styles' ) );
	}

	/**
	 * Use the plugin's single template for every media_event entry,
	 * unless the theme provides its own single-media_event.php.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public function load_single_template( $template ) {
		if ( is_singular( self::POST_TYPE ) && ! locate_template( 'single-' . self::POST_TYPE . '.php' ) ) {
			return CPSC_DIR . 'templates/single-media-event.php';
		}
		return $template;
	}

	/**
	 * Styles for the single entry template.
	 */
	public function enqueue_single_styles() {
		if ( is_singular( self::POST_TYPE ) ) {
			wp_enqueue_style( 'cpsc-event-single', CPSC_URL . 'assets/css/event-single.css', array(), CPSC_VER );
		}
	}

	/**
	 * URL of the Media & Events hub page.
	 *
	 * @return string
	 */
	public function get_hub_url() {
		$page = get_page_by_path( 'media-events' );
		return $page ? get_permalink( $page ) : home_url( '/media-events/' );
	}

	/**
	 * Details of an entry for the single template.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public function get_event_info( $post_id ) {
		$terms = get_the_terms( $post_id, self::TAXONOMY );
		return array(
			'dates'    => $this->format_dates( $post_id ),
			'location' => get_post_meta( $post_id, $this->meta['location'], true ),
			'link'     => get_post_meta( $post_id, $this->meta['link'], true ),
			'type'     => ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '',
		);
	}

	/**
	 * Portrait (4:5) image size so recap slides are not cropped square.
	 */
	public function add_image_size() {
		add_image_size( 'cpsc-portrait', 480, 600, true );
	}

	/**
	 * Add meta box.
	 */
	public function add_meta_box() {
		add_meta_box(
			'cpsc_event_details',
			__( 'Event Details', 'custom-post-shortcode-creator' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'side',
			'default'
		);
	}

	/**
	 * Render meta box.
	 *
	 * @param WP_Post $post Post object.
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'cpsc_event_meta_box', 'cpsc_event_meta_box_nonce' );

		$start    = get_post_meta( $post->ID, $this->meta['start'], true );
		$end      = get_post_meta( $post->ID, $this->meta['end'], true );
		$location = get_post_meta( $post->ID, $this->meta['location'], true );
		$link     = get_post_meta( $post->ID, $this->meta['link'], true );
		?>
		<div class="cpsc-meta-fields cpsc-meta-fields--side">
			<div class="cpsc-field-group" style="margin-bottom:12px;">
				<label for="<?php echo esc_attr( $this->meta['start'] ); ?>" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Event Start Date', 'custom-post-shortcode-creator' ); ?></label>
				<input type="date" id="<?php echo esc_attr( $this->meta['start'] ); ?>" name="<?php echo esc_attr( $this->meta['start'] ); ?>" value="<?php echo esc_attr( $start ); ?>" class="widefat" required />
			</div>
			<div class="cpsc-field-group" style="margin-bottom:12px;">
				<label for="<?php echo esc_attr( $this->meta['end'] ); ?>" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Event End Date (optional)', 'custom-post-shortcode-creator' ); ?></label>
				<input type="date" id="<?php echo esc_attr( $this->meta['end'] ); ?>" name="<?php echo esc_attr( $this->meta['end'] ); ?>" value="<?php echo esc_attr( $end ); ?>" class="widefat" />
			</div>
			<div class="cpsc-field-group" style="margin-bottom:12px;">
				<label for="<?php echo esc_attr( $this->meta['location'] ); ?>" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Location', 'custom-post-shortcode-creator' ); ?></label>
				<input type="text" id="<?php echo esc_attr( $this->meta['location'] ); ?>" name="<?php echo esc_attr( $this->meta['location'] ); ?>" value="<?php echo esc_attr( $location ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'City, Country', 'custom-post-shortcode-creator' ); ?>" />
			</div>
			<div class="cpsc-field-group" style="margin-bottom:12px;">
				<label for="<?php echo esc_attr( $this->meta['link'] ); ?>" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Official Event Link (optional)', 'custom-post-shortcode-creator' ); ?></label>
				<input type="url" id="<?php echo esc_attr( $this->meta['link'] ); ?>" name="<?php echo esc_attr( $this->meta['link'] ); ?>" value="<?php echo esc_attr( $link ); ?>" class="widefat" placeholder="https://" />
			</div>
		</div>
		<?php
	}

	/**
	 * Save meta box data.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_meta( $post_id ) {
		if ( ! isset( $_POST['cpsc_event_meta_box_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cpsc_event_meta_box_nonce'] ) ), 'cpsc_event_meta_box' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( array( 'start', 'end' ) as $key ) {
			$value = isset( $_POST[ $this->meta[ $key ] ] ) ? sanitize_text_field( wp_unslash( $_POST[ $this->meta[ $key ] ] ) ) : '';
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
				update_post_meta( $post_id, $this->meta[ $key ], $value );
			} else {
				delete_post_meta( $post_id, $this->meta[ $key ] );
			}
		}

		$location = isset( $_POST[ $this->meta['location'] ] ) ? sanitize_text_field( wp_unslash( $_POST[ $this->meta['location'] ] ) ) : '';
		if ( '' !== $location ) {
			update_post_meta( $post_id, $this->meta['location'], $location );
		} else {
			delete_post_meta( $post_id, $this->meta['location'] );
		}

		$link = isset( $_POST[ $this->meta['link'] ] ) ? esc_url_raw( wp_unslash( $_POST[ $this->meta['link'] ] ) ) : '';
		if ( '' !== $link ) {
			update_post_meta( $post_id, $this->meta['link'], $link );
		} else {
			delete_post_meta( $post_id, $this->meta['link'] );
		}
	}

	/**
	 * Human-readable date or date range.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function format_dates( $post_id ) {
		$start = get_post_meta( $post_id, $this->meta['start'], true );
		$end   = get_post_meta( $post_id, $this->meta['end'], true );
		if ( empty( $start ) ) {
			return '';
		}
		$start_ts = strtotime( $start );
		if ( empty( $end ) || $end === $start ) {
			return wp_date( 'd M Y', $start_ts );
		}
		$end_ts = strtotime( $end );
		if ( wp_date( 'M Y', $start_ts ) === wp_date( 'M Y', $end_ts ) ) {
			return wp_date( 'd', $start_ts ) . '–' . wp_date( 'd M Y', $end_ts );
		}
		return wp_date( 'd M Y', $start_ts ) . ' – ' . wp_date( 'd M Y', $end_ts );
	}

	/**
	 * Show date, location and official link above the content of a single entry.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function prepend_details( $content ) {
		if ( ! is_singular( self::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$id       = get_the_ID();
		$dates    = $this->format_dates( $id );
		$location = get_post_meta( $id, $this->meta['location'], true );
		$link     = get_post_meta( $id, $this->meta['link'], true );

		$parts = array();
		if ( $dates ) {
			$parts[] = '<span class="cpsc-event-meta__item"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>' . esc_html( $dates ) . '</span>';
		}
		if ( $location ) {
			$parts[] = '<span class="cpsc-event-meta__item"><span class="dashicons dashicons-location" aria-hidden="true"></span>' . esc_html( $location ) . '</span>';
		}
		if ( $link ) {
			$parts[] = '<a class="cpsc-event-meta__item" href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html__( 'Official event page', 'custom-post-shortcode-creator' ) . '</a>';
		}
		if ( empty( $parts ) ) {
			return $content;
		}
		return '<div class="cpsc-event-meta">' . implode( '', $parts ) . '</div>' . $content;
	}

	/**
	 * [cpsc_recent_events limit="-1" filter="yes" type="" view_all=""]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts = array() ) {
		if ( is_admin() ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'limit'    => -1,   // Number of entries, -1 for all.
				'filter'   => 'no', // yes shows the type chips and reads ?event_type=.
				'type'     => '',   // Fixed event_type slug.
				'view_all' => '',   // URL for a "View all" button.
			),
			$atts,
			'cpsc_recent_events'
		);

		$limit       = (int) $atts['limit'];
		$limit       = 0 === $limit ? -1 : $limit;
		$show_filter = 'yes' === strtolower( $atts['filter'] );
		$term        = sanitize_title( $atts['type'] );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $show_filter && isset( $_GET['event_type'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$term = sanitize_title( wp_unslash( $_GET['event_type'] ) );
		}

		$args = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'meta_query'     => array(
				'relation'  => 'OR',
				'cpsc_date' => array(
					'key'     => $this->meta['start'],
					'compare' => 'EXISTS',
					'type'    => 'DATE',
				),
				array(
					'key'     => $this->meta['start'],
					'compare' => 'NOT EXISTS',
				),
			),
			'orderby'        => array(
				'cpsc_date' => 'DESC',
				'date'      => 'DESC',
			),
		);
		if ( '' !== $term ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => self::TAXONOMY,
					'field'    => 'slug',
					'terms'    => $term,
				),
			);
		}

		$query  = new WP_Query( $args );
		$output = '<div class="sas-events-wrap">';

		if ( $show_filter ) {
			$output .= $this->render_chips( $term );
		}

		if ( $query->have_posts() ) {
			$output .= '<ul class="sas-workshops columns-3 sas-events">';
			while ( $query->have_posts() ) {
				$query->the_post();
				$id    = get_the_ID();
				$image = has_post_thumbnail()
					? get_the_post_thumbnail( $id, 'cpsc-portrait', array( 'loading' => 'lazy' ) )
					: '<img src="' . esc_url( CPSC_URL . 'assets/images/400x400.jpg' ) . '" alt="" loading="lazy">';
				$terms = get_the_terms( $id, self::TAXONOMY );
				$label = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : __( 'Event', 'custom-post-shortcode-creator' );
				$dates = $this->format_dates( $id );
				$url   = get_permalink( $id );

				$output .= '<li class="sas-workshop type-event">';
				$output .= '<div class="sas-workshop-thumbnail-wrap"><a href="' . esc_url( $url ) . '" class="sas-workshop-link">' . $image . '</a></div>';
				$output .= '<div class="sas-workshop-summary-wrap">';
				$output .= '<span class="sas-workshop-category">' . esc_html( $label ) . '</span> ';
				if ( $dates ) {
					$output .= '<span class="sas-workshop__event-date"><span class="dashicons dashicons-calendar-alt"></span>' . esc_html( $dates ) . '</span>';
				}
				$output .= '<a href="' . esc_url( $url ) . '" class="sas-workshop__link"><h2 class="sas-workshop__title">' . esc_html( get_the_title() ) . '</h2></a>';
				$output .= '<a href="' . esc_url( $url ) . '" class="sas-workshop__button">' . esc_html__( 'View Gallery', 'custom-post-shortcode-creator' ) . '</a>';
				$output .= '</div></li>';
			}
			$output .= '</ul>';
			wp_reset_postdata();
		} elseif ( $show_filter ) {
			$output .= '<p class="sas-events-empty">' . esc_html__( 'No events found here yet.', 'custom-post-shortcode-creator' ) . '</p>';
		} else {
			return '';
		}

		if ( ! empty( $atts['view_all'] ) ) {
			$output .= '<p class="sas-events-viewall"><a class="sas-workshop__button" href="' . esc_url( $atts['view_all'] ) . '">' . esc_html__( 'View All Events', 'custom-post-shortcode-creator' ) . '</a></p>';
		}

		return $output . '</div>';
	}

	/**
	 * Filter chips linking to ?event_type=slug.
	 *
	 * @param string $active Active term slug.
	 * @return string
	 */
	private function render_chips( $active ) {
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => true,
			)
		);
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return '';
		}
		$base = remove_query_arg( 'event_type', get_permalink( get_queried_object_id() ) );
		$html = '<div class="sas-events-chips"><a href="' . esc_url( $base ) . '" class="sas-chip' . ( '' === $active ? ' is-active' : '' ) . '">' . esc_html__( 'All', 'custom-post-shortcode-creator' ) . '</a>';
		foreach ( $terms as $t ) {
			$html .= '<a href="' . esc_url( add_query_arg( 'event_type', $t->slug, $base ) ) . '" class="sas-chip' . ( $active === $t->slug ? ' is-active' : '' ) . '">' . esc_html( $t->name ) . '</a>';
		}
		return $html . '</div>';
	}
}

Cpsc_Events::get_instance();
