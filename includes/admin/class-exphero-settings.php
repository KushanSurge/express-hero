<?php
defined( 'ABSPATH' ) || exit;

/**
** Express Hero settings page: TMDB API key, heading font, and the repeatable
** movie selector. Saving the movie repeater auto-creates an 'expressmovies'
** post per newly selected TMDB title (looked up by _exphero_tmdb_id so an
** existing linked post is never recreated or overwritten).
**/
class Exphero_Settings {

	const OPTION_KEY   = 'exphero_settings';
	const MENU_SLUG    = 'exphero-settings';
	const OPTION_GROUP = 'exphero_settings_group';

	public function __construct() {
		// Priority 5: must run before core's _add_post_type_submenus (priority 9)
		// so our own settings page — not the expressmovies CPT list — claims the
		// top-level menu's landing link and first submenu slot.
		add_action( 'admin_menu', [ $this, 'register_menu' ], 5 );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	** Available heading fonts. Shared with the frontend renderer so the
	** chosen font's Google Fonts stylesheet + family name stay in sync.
	**/
	public static function get_font_choices() {
		return [
			'montserrat' => [
				'label'  => 'Montserrat',
				'family' => "'Montserrat', sans-serif",
				'google' => 'Montserrat:wght@400;600;700;800',
			],
			'playfair' => [
				'label'  => 'Playfair Display',
				'family' => "'Playfair Display', serif",
				'google' => 'Playfair+Display:wght@400;600;700;800',
			],
			'poppins' => [
				'label'  => 'Poppins',
				'family' => "'Poppins', sans-serif",
				'google' => 'Poppins:wght@400;600;700;800',
			],
			'cormorant' => [
				'label'  => 'Cormorant Garamond',
				'family' => "'Cormorant Garamond', serif",
				'google' => 'Cormorant+Garamond:wght@400;600;700',
			],
		];
	}

	public static function get_settings() {
		$defaults = [
			'api_key' => '',
			'font'    => 'montserrat',
			'movies'  => [],
		];

		return wp_parse_args( get_option( self::OPTION_KEY, [] ), $defaults );
	}

	public function register_menu() {
		add_menu_page(
			__( 'Express Hero', 'exphero' ),
			__( 'Express Hero', 'exphero' ),
			'manage_options',
			self::MENU_SLUG,
			[ $this, 'render_page' ],
			'dashicons-format-video',
			25
		);

		// Explicit first submenu entry, so the CPT's own "Movies" submenu
		// (attached by core to this same parent slug) lands second, not first.
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Express Hero Settings', 'exphero' ),
			__( 'Settings', 'exphero' ),
			'manage_options',
			self::MENU_SLUG,
			[ $this, 'render_page' ]
		);
	}

	public function register_settings() {
		register_setting( self::OPTION_GROUP, self::OPTION_KEY, [
			'sanitize_callback' => [ $this, 'sanitize' ],
			'default'           => self::get_settings(),
		] );

		add_settings_section( 'exphero_main', '', '__return_false', self::MENU_SLUG );

		add_settings_field(
			'exphero_api_key',
			__( 'TMDB API Key', 'exphero' ),
			[ $this, 'render_api_key_field' ],
			self::MENU_SLUG,
			'exphero_main'
		);

		add_settings_field(
			'exphero_font',
			__( 'Heading Font', 'exphero' ),
			[ $this, 'render_font_field' ],
			self::MENU_SLUG,
			'exphero_main'
		);

		add_settings_field(
			'exphero_movies',
			__( 'Hero Movies', 'exphero' ),
			[ $this, 'render_movies_field' ],
			self::MENU_SLUG,
			'exphero_main'
		);
	}

	public function render_api_key_field() {
		$settings = self::get_settings();
		$has_key  = ! empty( $settings['api_key'] );
		?>
		<input
			type="password"
			class="regular-text"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[api_key]"
			value=""
			placeholder="<?php echo $has_key ? esc_attr__( '•••••••••••••••• (unchanged)', 'exphero' ) : ''; ?>"
			autocomplete="new-password"
		/>
		<p class="description">
			<?php if ( $has_key ) : ?>
				<?php esc_html_e( 'A TMDB API key is currently set. Leave blank to keep it, or enter a new key to replace it.', 'exphero' ); ?>
			<?php else : ?>
				<?php esc_html_e( 'Your TMDB v3 API key. Stored server-side only, never sent to the browser or shown once saved.', 'exphero' ); ?>
			<?php endif; ?>
		</p>
		<?php
	}

	public function render_font_field() {
		$settings = self::get_settings();
		$fonts    = self::get_font_choices();
		?>
		<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[font]">
			<?php foreach ( $fonts as $key => $font ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['font'], $key ); ?>>
					<?php echo esc_html( $font['label'] ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	public function render_movies_field() {
		$settings = self::get_settings();
		$movies   = ! empty( $settings['movies'] ) ? $settings['movies'] : [];
		?>
		<div id="exphero-movie-repeater" data-name="<?php echo esc_attr( self::OPTION_KEY ); ?>[movies]">
			<div class="exphero-movie-rows">
				<?php foreach ( $movies as $movie ) : ?>
					<?php
					$movie['title'] = ! empty( $movie['post_id'] ) ? get_the_title( $movie['post_id'] ) : '';
					$this->render_movie_row( $movie );
					?>
				<?php endforeach; ?>
			</div>
			<p>
				<button type="button" class="button" id="exphero-add-movie">
					<?php esc_html_e( '+ Add Movie', 'exphero' ); ?>
				</button>
			</p>
		</div>

		<template id="exphero-movie-row-template">
			<?php $this->render_movie_row( [ 'tmdb_id' => '', 'title' => '' ], true ); ?>
		</template>
		<?php
	}

	private function render_movie_row( $movie, $is_template = false ) {
		$tmdb_id = isset( $movie['tmdb_id'] ) ? absint( $movie['tmdb_id'] ) : 0;
		$title   = isset( $movie['title'] ) ? $movie['title'] : '';
		$name    = esc_attr( self::OPTION_KEY ) . '[movies][]';
		?>
		<div class="exphero-movie-row">
			<select class="exphero-movie-select" name="<?php echo esc_attr( $name ); ?>[tmdb_id]" style="width: 320px;">
				<?php if ( ! $is_template && $tmdb_id ) : ?>
					<option value="<?php echo esc_attr( $tmdb_id ); ?>" selected="selected">
						<?php echo esc_html( $title ); ?>
					</option>
				<?php endif; ?>
			</select>
			<button type="button" class="button exphero-remove-movie">
				<?php esc_html_e( 'Remove', 'exphero' ); ?>
			</button>
		</div>
		<?php
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap exphero-settings-wrap">
			<h1><?php esc_html_e( 'Express Hero', 'exphero' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::MENU_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook_suffix ) {
			return;
		}

		$ver = EXPHERO_IS_DEV ? time() : EXPHERO_VERSION;

		wp_enqueue_style( 'exphero-select2-css', EXPHERO_URL . 'assets/libs/select2/select2.min.css', [], $ver );
		wp_enqueue_script( 'exphero-select2-js', EXPHERO_URL . 'assets/libs/select2/select2.min.js', [ 'jquery' ], $ver, true );

		wp_enqueue_style( 'exphero-admin-settings-css', EXPHERO_URL . 'includes/admin/admin-settings.css', [ 'exphero-select2-css' ], $ver );
		wp_enqueue_script(
			'exphero-admin-settings-js',
			EXPHERO_URL . 'includes/admin/admin-settings.js',
			[ 'jquery', 'exphero-select2-js' ],
			$ver,
			true
		);

		wp_localize_script( 'exphero-admin-settings-js', 'exphero_admin_data', [
			'ajax_url'          => admin_url( 'admin-ajax.php' ),
			'nonce'             => wp_create_nonce( Exphero_Tmdb_Ajax::NONCE ),
			'action'            => Exphero_Tmdb_Ajax::ACTION,
			'i18n_placeholder'  => __( 'Search for a movie…', 'exphero' ),
		] );
	}

	/**
	** Sanitize + auto-create/link expressmovies posts for each submitted movie row.
	** Existing links (matched by TMDB ID) are never re-fetched or overwritten.
	**/
	public function sanitize( $input ) {
		$existing    = self::get_settings();
		$submitted   = isset( $input['api_key'] ) ? trim( sanitize_text_field( $input['api_key'] ) ) : '';

		$output = [
			// Password field always posts empty when unchanged — keep the stored
			// key unless the admin actually typed a new one.
			'api_key' => '' !== $submitted ? $submitted : $existing['api_key'],
			'font'    => isset( $input['font'] ) && array_key_exists( $input['font'], self::get_font_choices() )
				? $input['font']
				: 'montserrat',
			'movies'  => [],
		];

		$rows = isset( $input['movies'] ) && is_array( $input['movies'] ) ? $input['movies'] : [];
		$seen = [];

		foreach ( $rows as $row ) {
			$tmdb_id = isset( $row['tmdb_id'] ) ? absint( $row['tmdb_id'] ) : 0;

			if ( ! $tmdb_id || isset( $seen[ $tmdb_id ] ) ) {
				continue;
			}

			$seen[ $tmdb_id ] = true;

			$post_id = $this->get_or_create_movie_post( $tmdb_id );

			if ( ! $post_id ) {
				continue;
			}

			$output['movies'][] = [
				'tmdb_id' => $tmdb_id,
				'post_id' => $post_id,
			];
		}

		return $output;
	}

	private function get_or_create_movie_post( $tmdb_id ) {
		$existing = get_posts( [
			'post_type'      => Exphero_Movie_Cpt::POST_TYPE,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_exphero_tmdb_id',
			'meta_value'     => $tmdb_id,
		] );

		if ( ! empty( $existing ) ) {
			return (int) $existing[0];
		}

		$details = Exphero_Tmdb_Client::get_movie_details( $tmdb_id );

		if ( is_wp_error( $details ) ) {
			add_settings_error(
				self::OPTION_KEY,
				'exphero_tmdb_fetch_failed',
				sprintf(
					/* translators: %s: TMDB error message */
					__( 'Could not fetch TMDB movie %1$d: %2$s', 'exphero' ),
					$tmdb_id,
					$details->get_error_message()
				)
			);
			return 0;
		}

		$title      = isset( $details['title'] ) ? sanitize_text_field( $details['title'] ) : __( 'Untitled', 'exphero' );
		$overview   = isset( $details['overview'] ) ? sanitize_textarea_field( $details['overview'] ) : '';
		$year       = ! empty( $details['release_date'] ) ? substr( sanitize_text_field( $details['release_date'] ), 0, 4 ) : '';
		$backdrop   = isset( $details['backdrop_path'] ) ? sanitize_text_field( $details['backdrop_path'] ) : '';
		$poster     = isset( $details['poster_path'] ) ? sanitize_text_field( $details['poster_path'] ) : '';

		$cast = [];
		if ( ! empty( $details['credits']['cast'] ) && is_array( $details['credits']['cast'] ) ) {
			foreach ( array_slice( $details['credits']['cast'], 0, 5 ) as $cast_member ) {
				if ( ! empty( $cast_member['name'] ) ) {
					$cast[] = sanitize_text_field( $cast_member['name'] );
				}
			}
		}

		$post_id = wp_insert_post( [
			'post_type'    => Exphero_Movie_Cpt::POST_TYPE,
			'post_title'   => $title,
			'post_content' => $overview,
			'post_status'  => 'publish',
		], true );

		if ( is_wp_error( $post_id ) ) {
			add_settings_error( self::OPTION_KEY, 'exphero_post_create_failed', $post_id->get_error_message() );
			return 0;
		}

		update_post_meta( $post_id, '_exphero_tmdb_id', $tmdb_id );
		update_post_meta( $post_id, '_exphero_backdrop_path', $backdrop );
		update_post_meta( $post_id, '_exphero_poster_path', $poster );
		update_post_meta( $post_id, '_exphero_release_year', $year );
		update_post_meta( $post_id, '_exphero_cast', $cast );

		return (int) $post_id;
	}
}
