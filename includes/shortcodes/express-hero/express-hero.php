<?php
defined( 'ABSPATH' ) || exit;

/**
** Shortcode: [express_hero]
** Cinema-style hero banner: a Swiper main slider (movie backdrop, title,
** overview, cast, CTA) linked to a secondary Swiper thumbnail nav slider.
** render_output() is also called directly by Exphero_Template for the
** page-template route, bypassing the has_shortcode() registration gate.
**/
class Exphero_Express_Hero {

	public $tag      = 'express_hero';
	public $use_ajax = false;
	public $libs     = [ 'swiper' ];

	public function render( $atts, $content = null ) {
		shortcode_atts( [], $atts, $this->tag );

		return self::render_output();
	}

	/**
	** Shared hero markup, used by both the shortcode and the page template.
	** Enqueues its own assets so either entry point loads CSS/JS on demand.
	**/
	public static function render_output() {
		Exphero_Asset_Loader::load( 'express-hero', false, [ 'swiper' ] );

		$settings = Exphero_Settings::get_settings();
		$movies   = self::get_slide_data( $settings['movies'] );

		if ( empty( $movies ) ) {
			return '';
		}

		$fonts     = Exphero_Settings::get_font_choices();
		$font_key  = isset( $fonts[ $settings['font'] ] ) ? $settings['font'] : 'montserrat';
		$font      = $fonts[ $font_key ];

		self::enqueue_font( $font );

		ob_start();
		?>
		<div class="exphero-hero" data-exphero-module="express_hero" style="--exphero-font-family: <?php echo esc_attr( $font['family'] ); ?>;">
			<div class="exphero-hero__inner">
				<div class="swiper exphero-hero__main">
					<div class="swiper-wrapper">
						<?php foreach ( $movies as $movie ) : ?>
							<div class="swiper-slide exphero-hero__slide">
								<div class="exphero-hero__bg" style="background-image:url('<?php echo esc_url( $movie['backdrop_url'] ); ?>');"></div>
								<div class="exphero-hero__content">
									<h1 class="exphero-hero__title"><?php echo esc_html( $movie['title'] ); ?></h1>
									<p class="exphero-hero__meta">
										<?php if ( $movie['year'] ) : ?>
											<span class="exphero-hero__year"><?php echo esc_html( $movie['year'] ); ?></span>
										<?php endif; ?>
									</p>
									<?php if ( $movie['overview'] ) : ?>
										<p class="exphero-hero__overview"><?php echo esc_html( $movie['overview'] ); ?></p>
									<?php endif; ?>
									<?php if ( ! empty( $movie['cast'] ) ) : ?>
										<p class="exphero-hero__cast">
											<?php
											printf(
												/* translators: %s: comma separated cast names */
												esc_html__( 'Starring: %s', 'exphero' ),
												esc_html( implode( ', ', $movie['cast'] ) )
											);
											?>
										</p>
									<?php endif; ?>
									<?php if ( $movie['permalink'] ) : ?>
										<a class="exphero-hero__cta" href="<?php echo esc_url( $movie['permalink'] ); ?>">
											<?php esc_html_e( 'More Info', 'exphero' ); ?>
										</a>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="swiper exphero-hero__thumbs">
					<div class="swiper-wrapper">
						<?php foreach ( $movies as $movie ) : ?>
							<div class="swiper-slide exphero-hero__thumb">
								<img src="<?php echo esc_url( $movie['poster_url'] ); ?>" alt="<?php echo esc_attr( $movie['title'] ); ?>" loading="lazy" />
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	** Resolve stored { tmdb_id, post_id } rows into render-ready movie data
	** from expressmovies post meta (populated once at selection time).
	**/
	private static function get_slide_data( array $movies ) {
		$slides = [];

		foreach ( $movies as $movie ) {
			$post_id = isset( $movie['post_id'] ) ? absint( $movie['post_id'] ) : 0;

			if ( ! $post_id || get_post_status( $post_id ) !== 'publish' ) {
				continue;
			}

			$cast = get_post_meta( $post_id, '_exphero_cast', true );

			$slides[] = [
				'title'        => get_the_title( $post_id ),
				'overview'     => wp_trim_words( get_post_field( 'post_content', $post_id ), 30 ),
				'year'         => get_post_meta( $post_id, '_exphero_release_year', true ),
				'cast'         => is_array( $cast ) ? $cast : [],
				'permalink'    => get_permalink( $post_id ),
				'backdrop_url' => Exphero_Tmdb_Client::image_url( get_post_meta( $post_id, '_exphero_backdrop_path', true ), 'w1280' ),
				'poster_url'   => Exphero_Tmdb_Client::image_url( get_post_meta( $post_id, '_exphero_poster_path', true ), 'w500' ),
			];
		}

		return $slides;
	}

	private static function enqueue_font( $font ) {
		$handle = 'exphero-google-font-' . sanitize_key( $font['google'] );

		wp_enqueue_style(
			$handle,
			'https://fonts.googleapis.com/css2?family=' . $font['google'] . '&display=swap',
			[],
			null
		);
	}
}
