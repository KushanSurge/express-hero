<?php
defined( 'ABSPATH' ) || exit;

/**
** Registers the "Express Hero" page template so it appears in the Page
** Attributes dropdown even though the template file lives in the plugin,
** and swaps it in via template_include when a page is assigned to it.
** Assets are enqueued conditionally on wp_enqueue_scripts (not inside the
** template file) so they load before wp_head regardless of when the
** template body itself runs.
**/
class Exphero_Template {

	const SLUG = 'express-hero-template.php';

	public function __construct() {
		add_filter( 'theme_page_templates', [ $this, 'register_template' ] );
		add_filter( 'template_include', [ $this, 'load_template' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'maybe_enqueue_assets' ] );
	}

	public function register_template( $templates ) {
		$templates[ self::SLUG ] = __( 'Express Hero', 'exphero' );
		return $templates;
	}

	public function load_template( $template ) {
		if ( is_page() && self::SLUG === get_page_template_slug() ) {
			$candidate = EXPHERO_DIR . 'templates/template-express-hero.php';

			if ( file_exists( $candidate ) ) {
				return $candidate;
			}
		}

		return $template;
	}

	public function maybe_enqueue_assets() {
		if ( is_page() && self::SLUG === get_page_template_slug() ) {
			Exphero_Asset_Loader::load( 'express-hero', false, [ 'swiper' ] );
		}
	}
}
