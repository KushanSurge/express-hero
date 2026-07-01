<?php
/**
 * Plugin Name: Express Hero
 * Plugin URI:  https://surge.global
 * Description: Customizable cinema-style hero banner powered by TMDB, available as a shortcode and a page template.
 * Version:     1.0.0
 * Author:      Surge Global
 * Text Domain: exphero
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

/**
** Plugin Constants
**/
define( 'EXPHERO_VERSION',    '1.0.0' );
define( 'EXPHERO_DIR',        plugin_dir_path( __FILE__ ) );
define( 'EXPHERO_URL',        plugin_dir_url( __FILE__ ) );
define( 'EXPHERO_TEXTDOMAIN', 'exphero' );

/**
** Dev Mode — set to true to enable the SurgeWP Dev admin pages
** and disable asset caching (versions become time()).
**/
define( 'EXPHERO_IS_DEV', true );

/**
** Load Core Files
**/
require_once EXPHERO_DIR . 'includes/core/lib-loader.php';
require_once EXPHERO_DIR . 'includes/core/asset-loader.php';
require_once EXPHERO_DIR . 'includes/core/loader.php';
require_once EXPHERO_DIR . 'includes/core/dev-admin.php';
require_once EXPHERO_DIR . 'includes/tmdb/class-exphero-tmdb-client.php';
require_once EXPHERO_DIR . 'includes/post-types/class-exphero-movie-cpt.php';
require_once EXPHERO_DIR . 'includes/admin/class-exphero-tmdb-ajax.php';
require_once EXPHERO_DIR . 'includes/admin/class-exphero-settings.php';
require_once EXPHERO_DIR . 'includes/template/class-exphero-template.php';

/**
** Boot Plugin
**/
add_action( 'plugins_loaded', 'exphero_init' );

function exphero_init() {
	Exphero_Loader::get_instance()->boot();

	new Exphero_Movie_Cpt();
	new Exphero_Tmdb_Ajax();
	new Exphero_Settings();
	new Exphero_Template();
}

/**
** Flush rewrite rules on activation/deactivation so the expressmovies CPT's
** permalinks work immediately, without requiring a manual Permalinks resave.
**/
register_activation_hook( __FILE__, 'exphero_activate' );

function exphero_activate() {
	require_once EXPHERO_DIR . 'includes/post-types/class-exphero-movie-cpt.php';
	( new Exphero_Movie_Cpt() )->register();
	flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/**
** Enqueue Common Assets
**/
add_action( 'wp_enqueue_scripts', 'exphero_enqueue_common_assets' );

function exphero_enqueue_common_assets() {
	$ver = EXPHERO_IS_DEV ? time() : EXPHERO_VERSION;

	wp_enqueue_style(
		'exphero-common-css',
		EXPHERO_URL . 'includes/common/exphero-common.css',
		[],
		$ver
	);

	wp_enqueue_script(
		'exphero-common-js',
		EXPHERO_URL . 'includes/common/exphero-common.js',
		[ 'jquery' ],
		$ver,
		true
	);

	wp_localize_script( 'exphero-common-js', 'exphero_data', [
		'ajax_url' => admin_url( 'admin-ajax.php' ),
		'nonce'    => wp_create_nonce( 'exphero_nonce' ),
	] );
}
