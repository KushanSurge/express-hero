<?php
defined( 'ABSPATH' ) || exit;

/**
** Registers the 'expressmovies' CPT. Posts under this type are auto-generated
** from TMDB data when a movie is selected in the Express Hero settings repeater,
** and provide the permalink used by the hero's CTA button.
**/
class Exphero_Movie_Cpt {

	const POST_TYPE = 'expressmovies';

	public function __construct() {
		add_action( 'init', [ $this, 'register' ] );
	}

	public function register() {
		register_post_type( self::POST_TYPE, [
			'label'        => __( 'Movies', 'exphero' ),
			'labels'       => [
				'name'          => __( 'Movies', 'exphero' ),
				'singular_name' => __( 'Movie', 'exphero' ),
				'add_new_item'  => __( 'Add New Movie', 'exphero' ),
				'edit_item'     => __( 'Edit Movie', 'exphero' ),
				'search_items'  => __( 'Search Movies', 'exphero' ),
				'not_found'     => __( 'No movies found.', 'exphero' ),
			],
			'public'       => true,
			'has_archive'  => false,
			'show_in_menu' => 'exphero-settings',
			'supports'     => [ 'title', 'editor', 'thumbnail' ],
			'rewrite'      => [ 'slug' => 'movies' ],
			'menu_icon'    => 'dashicons-video-alt3',
		] );
	}
}
