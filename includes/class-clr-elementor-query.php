<?php
/**
 * Elementor custom query integration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CLR_Elementor_Query
 */
class CLR_Elementor_Query {

	/**
	 * Register Elementor query hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'elementor/query/clr_related_posts', array( __CLASS__, 'query_related_posts' ) );
		add_action( 'elementor/query/clr_item_posts', array( __CLASS__, 'query_posts_by_item' ) );
	}

	/**
	 * Elementor Query ID: clr_related_posts
	 *
	 * Shows posts/CPTs that share at least one selected list item with the current post.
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
		 * Filter item IDs used for Elementor related posts query.
		 *
		 * @param array<int, int> $item_ids Current post item IDs.
		 * @param int            $current_post_id Current post ID.
		 */
		$item_ids = apply_filters( 'clr_elementor_related_query_item_ids', $item_ids, $current_post_id );

		$post_ids = CLR_DB::get_post_ids_for_items( $item_ids, $current_post_id );

		if ( empty( $post_ids ) ) {
			self::force_empty_query( $query );
			return;
		}

		$query->set( 'post_type', self::get_supported_query_post_types() );
		$query->set( 'post_status', 'publish' );
		$query->set( 'post__in', $post_ids );
		$query->set( 'post__not_in', array( $current_post_id ) );
		$query->set( 'orderby', 'post__in' );
	}

	/**
	 * Elementor Query ID: clr_item_posts
	 *
	 * Shows posts/CPTs connected to an item ID from URL:
	 * example.com/page/?clr_item_id=12
	 *
	 * @param WP_Query $query Elementor WP_Query instance.
	 * @return void
	 */
	public static function query_posts_by_item( WP_Query $query ): void {
		$item_id = isset( $_GET['clr_item_id'] ) ? absint( $_GET['clr_item_id'] ) : 0;

		/**
		 * Filter item ID used for Elementor item posts query.
		 *
		 * @param int $item_id Item ID.
		 */
		$item_id = absint( apply_filters( 'clr_elementor_item_query_item_id', $item_id ) );

		if ( $item_id <= 0 ) {
			self::force_empty_query( $query );
			return;
		}

		$post_ids = CLR_DB::get_post_ids_for_item( $item_id );

		if ( empty( $post_ids ) ) {
			self::force_empty_query( $query );
			return;
		}

		$query->set( 'post_type', self::get_supported_query_post_types() );
		$query->set( 'post_status', 'publish' );
		$query->set( 'post__in', $post_ids );
		$query->set( 'orderby', 'post__in' );
	}

	/**
	 * Get current post ID safely.
	 *
	 * @return int
	 */
	private static function get_current_post_id(): int {
		$queried_id = get_queried_object_id();

		if ( $queried_id > 0 ) {
			return absint( $queried_id );
		}

		global $post;

		if ( $post instanceof WP_Post ) {
			return absint( $post->ID );
		}

		return 0;
	}

	/**
	 * Get post types allowed in Elementor custom queries.
	 *
	 * @return array<int, string>
	 */
	private static function get_supported_query_post_types(): array {
		$post_types = CLR_Metabox::get_supported_post_types();

		/**
		 * Filter post types used by Elementor CLR queries.
		 *
		 * @param array<int, string> $post_types Supported post types.
		 */
		$post_types = apply_filters( 'clr_elementor_query_post_types', $post_types );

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