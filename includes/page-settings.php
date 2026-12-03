<?php
/**
 * MSLS translation links in the Bricks page settings.
 *
 * Shows the group "Translations" in the Bricks builder under Settings → Page
 * settings. The fields are Bricks controls, but the Multisite Language Switcher
 * (MSLS) remains the only data source:
 *
 * - Preselection: the current MSLS links are merged into the page settings
 *   via the core filter get_post_metadata when the builder loads.
 * - Saving: when the page settings are saved (core filter
 *   sanitize_post_meta__bricks_page_settings), changed links go through the
 *   MSLS save routine Main::save() – live immediately, even in Bricks drafts.
 *   The hejchris-msls values are removed afterwards and never end up
 *   permanently in the Bricks page settings.
 *
 * Only active if Bricks and MSLS are active. Nothing happens in the frontend.
 *
 * @package msls-integration-for-bricks
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/*
 * Key of the control group and at the same time the marker in the page settings.
 * The marker holds the state shown on load (JSON: locale => value).
 */
const HEJCHRIS_MSLS_KEY = 'hejchris-msls';

// Prefix of the option keys (e.g. "id-123"), so Bricks keeps the title sort order.
const HEJCHRIS_MSLS_ID_PREFIX = 'id-';

// Meta key of the Bricks page settings (equals BRICKS_DB_PAGE_SETTINGS).
const HEJCHRIS_MSLS_META_KEY = '_bricks_page_settings';

// Nonce action Bricks uses for builder Ajax requests (field "nonce").
const HEJCHRIS_MSLS_BRICKS_NONCE = 'bricks-nonce-builder';

/**
 * Checks whether Bricks and MSLS are active and the current site takes part in MSLS.
 *
 * Includes the version check from hejchris_msls_requirements_met(). In a theme,
 * Bricks (parent theme) loads after this file, so the check runs at hook time.
 *
 * @since 1.0.0
 *
 * @return bool
 */
function hejchris_msls_is_active(): bool {
	if ( ! hejchris_msls_requirements_met() ) {
		return false;
	}

	if ( ! class_exists( '\Bricks\Database' ) || ! function_exists( 'bricks_is_builder_main' ) ) {
		return false;
	}

	foreach ( array( 'msls_options', 'msls_blog_collection', 'msls_get_post', 'msls_post_type' ) as $function ) {
		if ( ! function_exists( $function ) ) {
			return false;
		}
	}

	if ( ! class_exists( '\lloc\Msls\Admin\Main' ) || ! class_exists( '\lloc\Msls\Options\Post\Post' ) ) {
		return false;
	}

	if ( msls_options()->is_excluded() ) {
		return false;
	}

	return null !== msls_blog_collection()->get_current_blog();
}

/**
 * Returns the post ID of a Bricks builder Ajax request with a valid nonce.
 *
 * Checks the nonce itself (same action and field as Bricks in
 * \Bricks\Ajax::verify_nonce()) and the Ajax action.
 *
 * @since 1.0.0
 *
 * @param string $action Expected Ajax action, e.g. bricks_save_post.
 * @return int Post ID or 0 if the request does not match.
 */
function hejchris_msls_bricks_ajax_post_id( string $action ): int {
	static $nonce_valid = null;

	if ( ! wp_doing_ajax() || ! isset( $_POST['nonce'], $_POST['action'], $_POST['postId'] ) ) {
		return 0;
	}

	if ( null === $nonce_valid ) {
		$nonce_valid = false !== wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), HEJCHRIS_MSLS_BRICKS_NONCE );
	}

	if ( ! $nonce_valid || sanitize_key( wp_unslash( $_POST['action'] ) ) !== $action ) {
		return 0;
	}

	return absint( wp_unslash( $_POST['postId'] ) );
}

/**
 * Returns the ID of the post currently loaded in the builder.
 *
 * Cases: builder main window (not the canvas) and the Bricks instant
 * navigation (Ajax bricks_get_partial_builder_data). Otherwise 0, so never in the frontend.
 *
 * @since 1.0.0
 *
 * @return int
 */
function hejchris_msls_edited_post_id(): int {
	if ( bricks_is_builder_main() ) {
		return (int) get_the_ID();
	}

	return hejchris_msls_bricks_ajax_post_id( 'bricks_get_partial_builder_data' );
}

/**
 * Checks whether the translations are offered for this post.
 *
 * Conditions: not a Bricks template, post type active in MSLS and editable
 * with Bricks, current user may edit the post.
 *
 * @since 1.0.0
 *
 * @param WP_Post $post Post.
 * @return bool
 */
function hejchris_msls_post_supported( WP_Post $post ): bool {
	$template_type = defined( 'BRICKS_DB_TEMPLATE_SLUG' ) ? BRICKS_DB_TEMPLATE_SLUG : 'bricks_template';

	if ( $template_type === $post->post_type ) {
		return false;
	}

	if ( ! in_array( $post->post_type, (array) msls_post_type()->get(), true ) ) {
		return false;
	}

	if ( ! method_exists( '\Bricks\Helpers', 'is_post_type_supported' ) || ! \Bricks\Helpers::is_post_type_supported( $post->ID ) ) {
		return false;
	}

	return current_user_can( 'edit_post', $post->ID );
}

/**
 * Returns the locale of the current site from MSLS.
 *
 * @since 1.0.0
 *
 * @return string
 */
function hejchris_msls_current_language(): string {
	$blog = msls_blog_collection()->get_current_blog();

	return null === $blog ? '' : (string) $blog->get_language();
}

/**
 * Returns the other languages from MSLS (without the current site).
 *
 * @since 1.0.0
 *
 * @return array<string, \lloc\Msls\Blog\Blog> Blogs by locale.
 */
function hejchris_msls_target_sites(): array {
	$sites   = array();
	$current = hejchris_msls_current_language();

	foreach ( msls_blog_collection()->get() as $blog ) {
		$language = (string) $blog->get_language();

		if ( '' === $language || $current === $language ) {
			continue;
		}

		$sites[ $language ] = $blog;
	}

	return $sites;
}

/**
 * Returns the current links of a post from MSLS.
 *
 * @since 1.0.0
 *
 * @param int $post_id Post ID on the current site.
 * @return array<string, int> Post IDs by locale.
 */
function hejchris_msls_links( int $post_id ): array {
	$links = array();

	foreach ( msls_get_post( $post_id )->get_arr() as $language => $target_id ) {
		$target_id = absint( $target_id );

		if ( $target_id ) {
			$links[ (string) $language ] = $target_id;
		}
	}

	return $links;
}

/**
 * Builds the control key for a language, e.g. hejchris-msls-en_US.
 *
 * @since 1.0.0
 *
 * @param string $language Locale.
 * @return string
 */
function hejchris_msls_control_key( string $language ): string {
	return HEJCHRIS_MSLS_KEY . '-' . preg_replace( '/[^A-Za-z0-9_]/', '', $language );
}

/**
 * Turns a post ID into an option key ("id-123", empty for 0).
 *
 * @since 1.0.0
 *
 * @param int $post_id Post ID.
 * @return string
 */
function hejchris_msls_value( int $post_id ): string {
	return $post_id > 0 ? HEJCHRIS_MSLS_ID_PREFIX . $post_id : '';
}

/**
 * Turns an option key ("id-123") back into a post ID.
 *
 * @since 1.0.0
 *
 * @param mixed $value Value from the page settings.
 * @return int Post ID or 0.
 */
function hejchris_msls_id( $value ): int {
	if ( ! is_string( $value ) || ! str_starts_with( $value, HEJCHRIS_MSLS_ID_PREFIX ) ) {
		return 0;
	}

	return absint( substr( $value, strlen( HEJCHRIS_MSLS_ID_PREFIX ) ) );
}

/**
 * Turns a title into plain text for the builder interface.
 *
 * @since 1.0.0
 *
 * @param string $title Title (may contain entities).
 * @param int    $id    Post ID for empty titles.
 * @return string
 */
function hejchris_msls_title_text( string $title, int $id ): string {
	$title = wp_strip_all_tags( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' ) );

	/* translators: %d: Post ID. */
	return '' === trim( $title ) ? sprintf( __( '(no title) #%d', 'msls-integration-for-bricks' ), $id ) : $title;
}

/**
 * Returns the post statuses the MSLS meta box also offers for selection.
 *
 * - Autocomplete mode: all non-internal statuses (like MetaBox::suggest()).
 * - Select mode, hierarchical: wp_dropdown_pages() → only "publish" by
 *   default, changeable via msls_meta_box_render_select_hierarchical.
 * - Select mode, non-hierarchical: all non-internal statuses.
 *
 * @since 1.0.0
 *
 * @param string $post_type Post type.
 * @return array<int, string>
 */
function hejchris_msls_statuses( string $post_type ): array {
	$all = array_values( get_post_stati( array( 'internal' => '' ) ) );

	if ( ! empty( msls_options()->activate_autocomplete ) ) {
		return $all;
	}

	$type = get_post_type_object( $post_type );

	if ( ! $type instanceof WP_Post_Type || ! $type->hierarchical ) {
		return $all;
	}

	// Same arguments as MetaBox::render_select(), so customizations of the MSLS filter apply here too.
	$args = (array) apply_filters(
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- MSLS hook, deliberately fired the same way as in the meta box.
		'msls_meta_box_render_select_hierarchical',
		array(
			'post_type'         => $post_type,
			'selected'          => 0,
			'name'              => 'msls_input_',
			'show_option_none'  => ' ',
			'option_none_value' => 0,
			'sort_column'       => 'menu_order, post_title',
			'echo'              => 0,
		)
	);

	$status = $args['post_status'] ?? 'publish';
	$status = is_string( $status ) ? explode( ',', $status ) : (array) $status;
	$status = array_values( array_filter( array_map( 'trim', array_filter( $status, 'is_string' ) ) ) );

	return $status ? $status : array( 'publish' );
}

/**
 * Builds the select options and the link for a target language.
 *
 * Loads all entries of the same post type on the target site with one query.
 * If an entry is already linked to another page of the current site, the
 * option label says so.
 *
 * @since 1.0.0
 *
 * @param \lloc\Msls\Blog\Blog $blog      Target site.
 * @param WP_Post              $post      Current post.
 * @param int                  $linked_id Currently linked post ID on the target site (0 = none).
 * @return array{options: array<string, string>, link_text: string, link_url: string, info: string}
 */
function hejchris_msls_target_data( $blog, WP_Post $post, int $linked_id ): array {
	$current_language = hejchris_msls_current_language();
	$target_blog_id   = (int) $blog->userblog_id;
	$options          = array();
	$conflicts        = array();
	$link_text        = '';
	$link_url         = '';
	$info             = __( 'No translation linked yet.', 'msls-integration-for-bricks' );

	switch_to_blog( $target_blog_id );

	$entries = get_posts(
		array(
			'post_type'              => $post->post_type,
			'post_status'            => hejchris_msls_statuses( $post->post_type ),
			'posts_per_page'         => -1,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	// Always offer the linked page, even if its status is not in the list.
	if ( $linked_id && ! in_array( $linked_id, wp_list_pluck( $entries, 'ID' ), true ) ) {
		$target = get_post( $linked_id );

		if ( $target instanceof WP_Post && $target->post_type === $post->post_type ) {
			$entries[] = $target;
		}
	}

	// Load the MSLS options of the target site in one go instead of one by one per entry.
	if ( $entries && function_exists( 'wp_prime_option_caches' ) && defined( 'lloc\Msls\Options\Post\Post::PREFIX' ) && defined( 'lloc\Msls\Options\Post\Post::SEPARATOR' ) ) {
		$names = array();

		foreach ( $entries as $entry ) {
			$names[] = \lloc\Msls\Options\Post\Post::PREFIX . \lloc\Msls\Options\Post\Post::SEPARATOR . $entry->ID;
		}

		wp_prime_option_caches( $names );
	}

	foreach ( $entries as $entry ) {
		$options[ hejchris_msls_value( $entry->ID ) ] = hejchris_msls_title_text( get_the_title( $entry ), $entry->ID );

		$other = absint( msls_get_post( $entry->ID )->get_arr()[ $current_language ] ?? 0 );

		if ( $other && $other !== $post->ID ) {
			$conflicts[ $entry->ID ] = $other;
		}
	}

	if ( $linked_id ) {
		$info = sprintf(
			/* translators: %s: Title of the linked page. */
			__( 'Saved: “%s”.', 'msls-integration-for-bricks' ),
			$options[ hejchris_msls_value( $linked_id ) ] ?? '#' . $linked_id
		);
		$link_text = __( 'Edit in builder', 'msls-integration-for-bricks' );
		$link_url  = hejchris_msls_edit_url( $linked_id, $post->post_type );
	} elseif ( 'auto-draft' !== $post->post_status && class_exists( '\lloc\Msls\Admin\Icon' ) ) {
		// Same link as the "+" in the MSLS meta box (original URL from MSLS).
		$link_text = __( 'Create translation', 'msls-integration-for-bricks' );
		$link_url  = ( new \lloc\Msls\Admin\Icon( $post->post_type ) )
			->set_language( (string) $blog->get_language() )
			->set_icon_type( 'action' )
			->set_id( $post->ID )
			->set_origin_language( $current_language )
			->get_edit_new();
	}

	restore_current_blog();

	// Titles of the pages on the current site the entries are already linked to.
	if ( $conflicts ) {
		$titles = array();

		foreach (
			get_posts(
				array(
					'post_type'              => 'any',
					'post_status'            => 'any',
					'post__in'               => array_values( array_unique( $conflicts ) ),
					'posts_per_page'         => -1,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			) as $other_page
		) {
			$titles[ $other_page->ID ] = hejchris_msls_title_text( get_the_title( $other_page ), $other_page->ID );
		}

		foreach ( $conflicts as $entry_id => $other ) {
			$key             = hejchris_msls_value( $entry_id );
			$options[ $key ] = sprintf(
				/* translators: 1: Title of the entry on the target site. 2: Title of the page it is already linked to. */
				__( '%1$s – linked to “%2$s”', 'msls-integration-for-bricks' ),
				$options[ $key ],
				$titles[ $other ] ?? '#' . $other
			);
		}
	}

	return array(
		'options'   => $options,
		'link_text' => $link_text,
		'link_url'  => $link_url,
		'info'      => $info,
	);
}

/**
 * Returns the edit URL of a page on the currently active (target) site.
 *
 * Bricks builder if the post type is editable with Bricks there,
 * otherwise the WordPress editor. Must run inside switch_to_blog().
 *
 * @since 1.0.0
 *
 * @param int    $target_id Post ID on the target site.
 * @param string $post_type Post type.
 * @return string Unescaped URL or empty.
 */
function hejchris_msls_edit_url( int $target_id, string $post_type ): string {
	$option       = defined( 'BRICKS_DB_GLOBAL_SETTINGS' ) ? BRICKS_DB_GLOBAL_SETTINGS : 'bricks_global_settings';
	$settings     = get_option( $option, array() );
	$bricks_types = is_array( $settings ) && isset( $settings['postTypes'] ) ? (array) $settings['postTypes'] : array();

	if ( in_array( $post_type, $bricks_types, true ) ) {
		$permalink = get_permalink( $target_id );

		if ( $permalink ) {
			return add_query_arg( defined( 'BRICKS_BUILDER_PARAM' ) ? BRICKS_BUILDER_PARAM : 'bricks', 'run', $permalink );
		}
	}

	return (string) get_edit_post_link( $target_id, 'raw' );
}

/**
 * Adds the group "Translations" to the page settings in the builder.
 *
 * Only runs in the builder (main window or instant navigation), not in the frontend.
 *
 * @since 1.0.0
 *
 * @link https://academy.bricksbuilder.io/article/filter-builder-settings-type-controls_data/
 *
 * @param mixed $data Controls and control groups of the page settings.
 * @return mixed
 */
function hejchris_msls_controls( $data ) {
	if ( ! is_array( $data ) || ! hejchris_msls_is_active() ) {
		return $data;
	}

	$post_id = hejchris_msls_edited_post_id();
	$post    = $post_id ? get_post( $post_id ) : null;

	if ( ! $post instanceof WP_Post || ! hejchris_msls_post_supported( $post ) ) {
		return $data;
	}

	$target_sites = hejchris_msls_target_sites();

	if ( ! $target_sites ) {
		return $data;
	}

	$links = hejchris_msls_links( $post->ID );
	$group = HEJCHRIS_MSLS_KEY;

	$data['controlGroups'][ $group ] = array(
		'title'      => esc_html__( 'Translations', 'msls-integration-for-bricks' ),
		'fullAccess' => true,
	);

	$data['controls'][ $group . '-notice' ] = array(
		'group'   => $group,
		'type'    => 'info',
		'content' => esc_html__( 'MSLS stores the links. “Apply” writes them live immediately, even if you are working in a Bricks draft.', 'msls-integration-for-bricks' ),
	);

	foreach ( $target_sites as $language => $blog ) {
		$key    = hejchris_msls_control_key( $language );
		$target = hejchris_msls_target_data( $blog, $post, $links[ $language ] ?? 0 );

		$data['controls'][ $key ] = array(
			'group'       => $group,
			'type'        => 'select',
			'label'       => sprintf( '%s (%s)', $blog->get_description(), strtoupper( (string) $blog->get_alpha2() ) ),
			'options'     => $target['options'],
			'searchable'  => true,
			'placeholder' => esc_html__( 'No link', 'msls-integration-for-bricks' ),
		);

		$link = array(
			'group'   => $group,
			'type'    => 'info',
			'content' => esc_html( $target['info'] ),
		);

		if ( '' !== $target['link_url'] ) {
			$link['buttonText'] = $target['link_text'];
			$link['buttonLink'] = esc_url( $target['link_url'] );
		}

		$data['controls'][ $key . '-link' ] = $link;
	}

	$data['controls'][ $group . '-apply' ] = array(
		'group'  => $group,
		'type'   => 'apply',
		'reload' => true,
		'label'  => esc_html__( 'Apply', 'msls-integration-for-bricks' ),
	);

	return $data;
}
add_filter( 'builder/settings/page/controls_data', 'hejchris_msls_controls' );

/**
 * Merges the current MSLS links into the page settings the builder loads.
 *
 * Only applies to get_post_meta( …, '_bricks_page_settings', true ) for the post
 * currently loaded in the builder. Runs after the Bricks drafts filter
 * (priority 10), whose return value ( array( $value ) ) is unpacked and repacked.
 *
 * @since 1.0.0
 *
 * @param mixed  $value     Previous return value (null = read from the database).
 * @param int    $object_id Post ID.
 * @param string $meta_key  Meta key.
 * @param bool   $single    Single value requested.
 * @return mixed
 */
function hejchris_msls_prefill_page_settings( $value, $object_id, $meta_key, $single ) {
	if ( HEJCHRIS_MSLS_META_KEY !== $meta_key || true !== $single || ! hejchris_msls_is_active() ) {
		return $value;
	}

	$post_id = hejchris_msls_edited_post_id();

	if ( ! $post_id || (int) $object_id !== $post_id ) {
		return $value;
	}

	$post = get_post( $post_id );

	if ( ! $post instanceof WP_Post || ! hejchris_msls_post_supported( $post ) ) {
		return $value;
	}

	if ( null === $value ) {
		remove_filter( 'get_post_metadata', 'hejchris_msls_prefill_page_settings', 20 );
		$settings = get_post_meta( $post_id, HEJCHRIS_MSLS_META_KEY, true );
		add_filter( 'get_post_metadata', 'hejchris_msls_prefill_page_settings', 20, 4 );
	} else {
		$settings = is_array( $value ) && array_key_exists( 0, $value ) ? $value[0] : $value;
	}

	if ( ! is_array( $settings ) ) {
		$settings = array();
	}

	$links = hejchris_msls_links( $post_id );
	$state = array();

	foreach ( array_keys( hejchris_msls_target_sites() ) as $language ) {
		$key                = hejchris_msls_control_key( $language );
		$state[ $language ] = hejchris_msls_value( $links[ $language ] ?? 0 );

		unset( $settings[ $key ] );

		if ( '' !== $state[ $language ] ) {
			$settings[ $key ] = $state[ $language ];
		}
	}

	if ( $state ) {
		$settings[ HEJCHRIS_MSLS_KEY ] = (string) wp_json_encode( $state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	return array( $settings );
}
add_filter( 'get_post_metadata', 'hejchris_msls_prefill_page_settings', 20, 4 );

/**
 * Applies changed links on save and removes the hejchris-msls values.
 *
 * Runs in update_metadata() before the Bricks drafts filter, so it also
 * applies in drafts. The hejchris-msls values are always removed so they never
 * end up permanently in the Bricks page settings.
 *
 * @since 1.0.0
 *
 * @param mixed $value Page settings (after sanitizing by Bricks).
 * @return mixed
 */
function hejchris_msls_save_page_settings( $value ) {
	static $done = array();

	if ( ! is_array( $value ) ) {
		return $value;
	}

	$input = array();

	foreach ( $value as $key => $content ) {
		if ( is_string( $key ) && str_starts_with( $key, HEJCHRIS_MSLS_KEY ) ) {
			$input[ $key ] = $content;
			unset( $value[ $key ] );
		}
	}

	if ( ! $input || ! hejchris_msls_is_active() ) {
		return $value;
	}

	$post_id = hejchris_msls_bricks_ajax_post_id( 'bricks_save_post' );

	// update_metadata() calls the sanitizing twice for new metas: apply only once.
	if ( ! $post_id || isset( $done[ $post_id ] ) ) {
		return $value;
	}

	$done[ $post_id ] = true;

	hejchris_msls_apply( $post_id, $input );

	return $value;
}
add_filter( 'sanitize_post_meta_' . HEJCHRIS_MSLS_META_KEY, 'hejchris_msls_save_page_settings', 20 );

/**
 * Evaluates the submitted selects and saves changes via MSLS.
 *
 * Only languages whose selection changed compared to the state shown on load
 * (marker) are applied. The base is the current MSLS state, so parallel
 * changes are not overwritten.
 *
 * @since 1.0.0
 *
 * @param int                  $post_id Post ID on the current site.
 * @param array<string, mixed> $input   hejchris-msls values from the page settings.
 * @return void
 */
function hejchris_msls_apply( int $post_id, array $input ): void {
	$post = get_post( $post_id );

	if ( ! $post instanceof WP_Post || ! hejchris_msls_post_supported( $post ) ) {
		return;
	}

	$marker = is_string( $input[ HEJCHRIS_MSLS_KEY ] ?? null ) ? json_decode( $input[ HEJCHRIS_MSLS_KEY ], true ) : null;

	if ( ! is_array( $marker ) ) {
		return;
	}

	$current    = hejchris_msls_links( $post_id );
	$new        = $current;
	$collection = msls_blog_collection();

	foreach ( hejchris_msls_target_sites() as $language => $blog ) {
		if ( ! array_key_exists( $language, $marker ) ) {
			continue;
		}

		$key       = hejchris_msls_control_key( $language );
		$submitted = is_string( $input[ $key ] ?? null ) ? $input[ $key ] : '';
		$loaded    = is_string( $marker[ $language ] ) ? $marker[ $language ] : '';

		if ( $submitted === $loaded ) {
			continue;
		}

		$target_id      = hejchris_msls_id( $submitted );
		$target_blog_id = (int) $blog->userblog_id;

		if ( $collection->get_blog_id( $language ) !== $target_blog_id ) {
			continue;
		}

		// An empty selection removes the link (as in core), invalid values are discarded.
		if ( '' === $submitted ) {
			unset( $new[ $language ] );
			continue;
		}

		if ( $target_id && hejchris_msls_target_valid( $target_blog_id, $target_id, $post->post_type ) ) {
			$new[ $language ] = $target_id;
		}
	}

	ksort( $current );
	ksort( $new );

	if ( $new === $current ) {
		return;
	}

	hejchris_msls_save( $post_id, $new );
}

/**
 * Checks a target page on the target site.
 *
 * It must exist, have the same post type, not have an internal status
 * (e.g. trash) and be editable by the user.
 *
 * @since 1.0.0
 *
 * @param int    $target_blog_id Site ID of the target site.
 * @param int    $target_id      Post ID on the target site.
 * @param string $post_type      Expected post type.
 * @return bool
 */
function hejchris_msls_target_valid( int $target_blog_id, int $target_id, string $post_type ): bool {
	switch_to_blog( $target_blog_id );

	$target = get_post( $target_id );
	$valid  = $target instanceof WP_Post
		&& $target->post_type === $post_type
		&& in_array( $target->post_status, get_post_stati( array( 'internal' => '' ) ), true )
		&& current_user_can( 'edit_post', $target_id );

	restore_current_blog();

	return $valid;
}

/**
 * Checks whether lloc\Msls\Admin\Main can be extended as expected.
 *
 * Requirements for the anonymous subclass: class not final,
 * get_input_array() and save() exist, not private/final/static,
 * constructor with the parameters Options and Collection.
 *
 * @since 1.0.0
 *
 * @return bool
 */
function hejchris_msls_main_compatible(): bool {
	static $compatible = null;

	if ( null !== $compatible ) {
		return $compatible;
	}

	$compatible = false;

	try {
		$class = new ReflectionClass( '\lloc\Msls\Admin\Main' );

		if ( $class->isFinal() || $class->isAbstract() || ! $class->hasMethod( 'get_input_array' ) || ! $class->hasMethod( 'save' ) ) {
			return $compatible;
		}

		$input_method = $class->getMethod( 'get_input_array' );
		$save_method  = $class->getMethod( 'save' );

		if ( $input_method->isPrivate() || $input_method->isFinal() || $input_method->isStatic() || 1 !== $input_method->getNumberOfParameters() ) {
			return $compatible;
		}

		if ( $input_method->hasReturnType() && 'array' !== (string) $input_method->getReturnType() ) {
			return $compatible;
		}

		if ( $save_method->isPrivate() || $save_method->isFinal() || $save_method->isStatic() || 2 !== $save_method->getNumberOfParameters() ) {
			return $compatible;
		}

		$constructor = $class->getConstructor();

		if ( null === $constructor ) {
			return $compatible;
		}

		$types = array();

		foreach ( $constructor->getParameters() as $parameter ) {
			$type    = $parameter->getType();
			$types[] = $type instanceof ReflectionNamedType ? ltrim( $type->getName(), '\\' ) : '';
		}

		$compatible = array( 'lloc\Msls\Options\Options', 'lloc\Msls\Blog\Collection' ) === $types;
	} catch ( ReflectionException $exception ) {
		$compatible = false;
	}

	return $compatible;
}

/**
 * Saves the links of a post via the MSLS save routine.
 *
 * MSLS only reads the values in Main::get_input_array() from the raw request
 * (filter_input_array). An anonymous subclass replaces exactly this method
 * and calls the unchanged Main::save(): own options, sync on the linked
 * sites, removal of old targets and the hook msls_main_save.
 * Must not run inside switch_to_blog().
 *
 * @since 1.0.0
 *
 * @param int                $post_id Post ID on the current site.
 * @param array<string, int> $links   Post IDs by locale (without the current language).
 * @return bool True if MSLS was called.
 */
function hejchris_msls_save( int $post_id, array $links ): bool {
	if ( ms_is_switched() || ! hejchris_msls_main_compatible() ) {
		return false;
	}

	$language = hejchris_msls_current_language();

	if ( '' === $language ) {
		return false;
	}

	$input = array( $language => $post_id );

	foreach ( $links as $target_language => $target_id ) {
		$target_id = absint( $target_id );

		if ( $target_id && $target_language !== $language ) {
			$input[ (string) $target_language ] = $target_id;
		}
	}

	$saver = new class( msls_options(), msls_blog_collection() ) extends \lloc\Msls\Admin\Main {

		/**
		 * Links that are saved instead of the request.
		 *
		 * @var array<string, int>
		 */
		public array $hejchris_msls_input = array();

		/**
		 * Returns the links instead of reading them from the request.
		 *
		 * @param int $object_id Post ID (not needed, the values are in hejchris_msls_input).
		 * @return array<string, int>
		 */
		public function get_input_array( $object_id ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Signature of Main.
			return $this->hejchris_msls_input;
		}

		/**
		 * Calls the unchanged MSLS save routine for posts.
		 *
		 * @param int $object_id Post ID.
		 * @return void
		 */
		public function hejchris_msls_save( int $object_id ): void {
			$this->save( $object_id, \lloc\Msls\Options\Post\Post::class );
		}
	};

	$saver->hejchris_msls_input = $input;
	$saver->hejchris_msls_save( $post_id );

	return true;
}
