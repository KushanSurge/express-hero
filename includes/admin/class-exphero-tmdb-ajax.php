<?php
defined( 'ABSPATH' ) || exit;

/**
** AJAX search endpoint used by the Select2 field in the Express Hero settings
** repeater. Admin-only: gated by nonce + manage_options, never exposed to the
** public-facing wp_ajax_nopriv hook.
**/
class Exphero_Tmdb_Ajax {

	const ACTION = 'exphero_tmdb_search';
	const NONCE  = 'exphero_admin_nonce';

	public function __construct() {
		add_action( 'wp_ajax_' . self::ACTION, [ $this, 'handle_search' ] );
	}

	public function handle_search() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'exphero' ) ], 403 );
		}

		$query = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';

		if ( strlen( $query ) < 2 ) {
			wp_send_json_success( [] );
		}

		$results = Exphero_Tmdb_Client::search_movies( $query );

		if ( is_wp_error( $results ) ) {
			wp_send_json_error( [ 'message' => $results->get_error_message() ] );
		}

		$formatted = [];

		foreach ( (array) $results as $movie ) {
			if ( empty( $movie['id'] ) || empty( $movie['title'] ) ) {
				continue;
			}

			$year = ! empty( $movie['release_date'] ) ? substr( $movie['release_date'], 0, 4 ) : '';

			$formatted[] = [
				'id'   => absint( $movie['id'] ),
				'text' => $year ? sprintf( '%s (%s)', $movie['title'], $year ) : $movie['title'],
			];
		}

		wp_send_json_success( $formatted );
	}
}
