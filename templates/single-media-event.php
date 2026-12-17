<?php
/**
 * Single Media & Events template.
 *
 * Used for every `media_event` entry. A theme can override it by adding
 * `single-media_event.php` to the theme or child theme.
 *
 * @package custom-post-shortcode-creator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cpsc_events = Cpsc_Events::get_instance();

while ( have_posts() ) :
	the_post();
	remove_filter( 'the_content', array( $cpsc_events, 'prepend_details' ) );

	$post_id  = get_the_ID();
	$info     = $cpsc_events->get_event_info( $post_id );
	$hub      = $cpsc_events->get_hub_url();
	$cta_url  = apply_filters( 'cpsc_event_cta_url', home_url( '/health-consultation/' ) );
	$all_url  = $hub;
	$has_body = '' !== trim( wp_strip_all_tags( get_the_content() ) ) || has_block( 'gallery', get_the_content() ) || has_block( 'image', get_the_content() );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'cpsc-event' ); ?>>

		<header class="cpsc-hero">
			<div class="cpsc-hero__inner">
				<div class="cpsc-hero__text">
					<p class="cpsc-crumb">
						<a href="<?php echo esc_url( $hub ); ?>"><?php esc_html_e( 'Media & Events', 'custom-post-shortcode-creator' ); ?></a>
						<?php if ( $info['type'] ) : ?>
							/ <?php echo esc_html( $info['type'] ); ?>
						<?php endif; ?>
					</p>
					<h1 class="cpsc-hero__title"><?php the_title(); ?></h1>
					<dl class="cpsc-facts">
						<?php if ( $info['dates'] ) : ?>
							<dt><?php esc_html_e( 'Dates', 'custom-post-shortcode-creator' ); ?></dt><dd><?php echo esc_html( $info['dates'] ); ?></dd>
						<?php endif; ?>
						<?php if ( $info['location'] ) : ?>
							<dt><?php esc_html_e( 'Venue', 'custom-post-shortcode-creator' ); ?></dt><dd><?php echo esc_html( $info['location'] ); ?></dd>
						<?php endif; ?>
						<?php if ( $info['type'] ) : ?>
							<dt><?php esc_html_e( 'Type', 'custom-post-shortcode-creator' ); ?></dt><dd><?php echo esc_html( $info['type'] ); ?></dd>
						<?php endif; ?>
					</dl>
					<div class="cpsc-actions">
						<?php if ( $info['link'] ) : ?>
							<a class="cpsc-btn" href="<?php echo esc_url( $info['link'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Visit the official event site', 'custom-post-shortcode-creator' ); ?></a>
						<?php endif; ?>
						<?php if ( $has_body ) : ?>
							<a class="cpsc-link" href="#cpsc-photos"><?php esc_html_e( 'See the photos', 'custom-post-shortcode-creator' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="cpsc-hero__image">
						<?php the_post_thumbnail( 'large' ); ?>
					</div>
				<?php endif; ?>
			</div>
		</header>

		<?php if ( has_excerpt() ) : ?>
			<section class="cpsc-intro">
				<p><?php echo esc_html( get_the_excerpt() ); ?></p>
			</section>
		<?php endif; ?>

		<?php if ( $has_body ) : ?>
			<section class="cpsc-body" id="cpsc-photos">
				<div class="cpsc-body__inner">
					<?php the_content(); ?>
				</div>
			</section>
		<?php endif; ?>

		<section class="cpsc-cta">
			<h2><?php esc_html_e( 'Ayurveda for modern integrative healthcare', 'custom-post-shortcode-creator' ); ?></h2>
			<div class="cpsc-actions cpsc-actions--center">
				<a class="cpsc-btn" href="<?php echo esc_url( $cta_url ); ?>"><?php esc_html_e( 'Book consultation', 'custom-post-shortcode-creator' ); ?></a>
				<a class="cpsc-link cpsc-link--dark" href="<?php echo esc_url( $all_url ); ?>"><?php esc_html_e( 'See all events', 'custom-post-shortcode-creator' ); ?></a>
			</div>
		</section>
	</article>
	<?php
endwhile;

get_footer();
