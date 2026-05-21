<?php
/**
 * Elementor related posts query integration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CLR_Elementor_Related_Query
 */
class CLR_Elementor_Related_Query {

	/**
	 * Register Elementor custom query hook.
	 *
	 * Elementor Query ID:
	 * clr_related_posts
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'elementor/query/clr_related_posts', array( __CLASS__, 'query_related_posts' ) );
	}

	/**
	 * Modify Elementor query to show posts/CPTs related to the current post.
	 *
	 * Related means:
	 * - Current post has one or more selected CLR items.
	 * - Other posts have at least one of the same CLR items.
	 *
	 * @param WP_Query $query Elementor WP_Query instance.
	 * @return void
	 */
	public static function query_related_posts( WP_Query $query ): void {
		$current_post_id = self::get_current_post_id();

		if ( $current_post_id <= 0 ) {
			self::force_empty_query( $query );
			return;
		}

		$item_ids = CLR_DB::get_item_ids_for_post( $current_post_id );

		/**
		 * Filter item IDs used to find related posts.
		 *
		 * @param array<int, int> $item_ids Current post item IDs.
		 * @param int            $current_post_id Current post ID.
		 */
		$item_ids = apply_filters( 'clr_elementor_related_item_ids', $item_ids, $current_post_id );

		$related_post_ids = CLR_DB::get_published_post_ids_for_items( $item_ids, $current_post_id );

		if ( empty( $related_post_ids ) ) {
			self::force_empty_query( $query );
			return;
		}

		$query->set( 'post_type', self::get_query_post_types() );
		$query->set( 'post_status', 'publish' );
		$query->set( 'post__in', $related_post_ids );
		$query->set( 'post__not_in', array( $current_post_id ) );
		$query->set( 'orderby', 'post__in' );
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

		/**
		 * Filter post types included in Elementor related posts query.
		 *
		 * @param array<int, string> $post_types Post types.
		 */
		$post_types = apply_filters( 'clr_elementor_related_post_types', $post_types );

		return array_values(
			array_filter(
				array_map( 'sanitize_key', (array) $post_types )
			)
		);
	}

	/**
	 * Force Elementor query to return no posts.
	 *
	 * @param WP_Query $query Elementor WP_Query instance.
	 * @return void
	 */
	private static function force_empty_query( WP_Query $query ): void {
		$query->set( 'post__in', array( 0 ) );
	}
}