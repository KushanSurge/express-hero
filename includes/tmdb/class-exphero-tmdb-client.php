<?php
defined( 'ABSPATH' ) || exit;

/**
** TMDB Client — all requests run server-side via wp_remote_get().
** The API key never reaches the browser. Responses are cached in transients
** to keep the plugin well under TMDB rate limits.
**/
class Exphero_Tmdb_Client {

	const API_BASE   = 'https://api.themoviedb.org/3';
	const IMAGE_BASE = 'https://image.tmdb.org/t/p/';

	const SEARCH_CACHE_TTL = 12 * HOUR_IN_SECONDS;
	const MOVIE_CACHE_TTL  = 24 * HOUR_IN_SECONDS;

	/**
	** Return the stored TMDB v3 API key, or empty string if not configured.
	**/
	public static function get_api_key() {
		$settings = get_option( 'exphero_settings', [] );
		return isset( $settings['api_key'] ) ? trim( $settings['api_key'] ) : '';
	}

	/**
	** Search movies by title. Returns a plain array of results
	** ( id, title, overview, poster_path, backdrop_path, release_date )
	** or a WP_Error if the request failed.
	**/
	public static function search_movies( $query ) {
		$query = trim( (string) $query );

		if ( '' === $query ) {
			return [];
		}

		$cache_key = 'exphero_search_' . md5( $query );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$response = self::request( '/search/movie', [
			'query'         => $query,
			'include_adult' => 'false',
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$results = isset( $response['results'] ) && is_array( $response['results'] ) ? $response['results'] : [];

		set_transient( $cache_key, $results, self::SEARCH_CACHE_TTL );

		return $results;
	}

	/**
	** Fetch full movie details plus credits (cast) in a single call.
	** Returns an associative array or a WP_Error.
	**/
	public static function get_movie_details( $tmdb_id ) {
		$tmdb_id = absint( $tmdb_id );

		if ( ! $tmdb_id ) {
			return new WP_Error( 'exphero_invalid_id', __( 'Invalid TMDB movie ID.', 'exphero' ) );
		}

		$cache_key = 'exphero_movie_' . $tmdb_id;
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$response = self::request( '/movie/' . $tmdb_id, [
			'append_to_response' => 'credits',
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		set_transient( $cache_key, $response, self::MOVIE_CACHE_TTL );

		return $response;
	}

	/**
	** Build a full image URL from a TMDB path (e.g. poster_path/backdrop_path).
	**/
	public static function image_url( $path, $size = 'w1280' ) {
		if ( empty( $path ) ) {
			return '';
		}

		return self::IMAGE_BASE . $size . $path;
	}

	/**
	** Perform an authenticated GET request against the TMDB API.
	**/
	private static function request( $endpoint, array $params = [] ) {
		$api_key = self::get_api_key();

		if ( '' === $api_key ) {
			return new WP_Error( 'exphero_no_api_key', __( 'TMDB API key is not configured.', 'exphero' ) );
		}

		$params['api_key'] = $api_key;

		$url = add_query_arg( $params, self::API_BASE . $endpoint );

		$response = wp_remote_get( $url, [ 'timeout' => 8 ] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 || ! is_array( $body ) ) {
			$message = is_array( $body ) && isset( $body['status_message'] )
				? $body['status_message']
				: __( 'Unexpected TMDB API response.', 'exphero' );

			return new WP_Error( 'exphero_tmdb_error', $message, [ 'status' => $code ] );
		}

		return $body;
	}
}
