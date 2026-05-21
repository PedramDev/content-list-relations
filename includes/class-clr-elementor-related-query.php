<?php
/**
 * Elementor and Element Pack related posts query integration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CLR_Elementor_Related_Query
 */
class CLR_Elementor_Related_Query {

	/**
	 * Register custom query hooks.
	 *
	 * Query ID:
	 * clr_related_posts
	 *
	 * @return void
	 */
	public static function init(): void {
		/*
		* Elementor Pro native widgets:
		* Posts, Portfolio, Loop Grid, Loop Carousel.
		*/
		add_action(
			'elementor/query/clr_related_posts',
			array( __CLASS__, 'query_related_posts' ),
			10,
			2
		);

		/*
		* BdThemes Element Pack widgets:
		* bdt-carousel, bdt-post-grid, bdt-post-slider, etc.
		*/
		add_action(
			'element_pack/query/clr_related_posts',
			array( __CLASS__, 'query_related_posts' ),
			10,
			2
		);
	}

	/**
	 * Modify query to show posts/CPTs related to the current post.
	 *
	 * @param WP_Query $query  Query instance.
	 * @param mixed    $widget Widget instance, if provided.
	 * @return void
	 */
	public static function query_related_posts( WP_Query $query, $widget = null ): void {
		$current_post_id = self::get_current_post_id();

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'CLR related query fired. Current post ID: ' . $current_post_id );
		}

		if ( $current_post_id <= 0 ) {
			self::force_empty_query( $query );
			return;
		}

		$item_ids = CLR_DB::get_item_ids_for_post( $current_post_id );

		$item_ids = apply_filters( 'clr_elementor_related_item_ids', $item_ids, $current_post_id );

		$related_post_ids = CLR_DB::get_published_post_ids_for_items( $item_ids, $current_post_id );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'CLR related post IDs: ' . wp_json_encode( $related_post_ids ) );
		}

		if ( empty( $related_post_ids ) ) {
			self::force_empty_query( $query );
			return;
		}

		$query->set( 'post_type', self::get_query_post_types() );
		$query->set( 'post_status', 'publish' );
		$query->set( 'post__in', $related_post_ids );
		$query->set( 'post__not_in', array( $current_post_id ) );
		$query->set( 'orderby', 'post__in' );
		$query->set( 'ignore_sticky_posts', true );
	}

	/**
	 * Get current post ID safely.
	 *
	 * @return int
	 */
	private static function get_current_post_id(): int {
		$queried_object_id = get_queried_object_id();

		if ( $queried_object_id > 0 ) {
			return absint( $queried_object_id );
		}

		global $post;

		if ( $post instanceof WP_Post ) {
			return absint( $post->ID );
		}

		return 0;
	}

	/**
	 * Get post types allowed in related query.
	 *
	 * @return array<int, string>
	 */
	private static function get_query_post_types(): array {
		$post_types = CLR_Metabox::get_supported_post_types();

		$post_types = apply_filters( 'clr_elementor_related_post_types', $post_types );

		return array_values(
			array_filter(
				array_map( 'sanitize_key', (array) $post_types )
			)
		);
	}

	/**
	 * Force query to return no posts.
	 *
	 * @param WP_Query $query Query instance.
	 * @return void
	 */
	private static function force_empty_query( WP_Query $query ): void {
		$query->set( 'post__in', array( 0 ) );
	}
}