<?php
/**
 * Database helper class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CLR_DB
 */
class CLR_DB {

	/**
	 * Get custom list items table name.
	 *
	 * @return string
	 */
	public static function items_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'clr_items';
	}

	/**
	 * Get post-item relation table name.
	 *
	 * @return string
	 */
	public static function relations_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'clr_post_items';
	}

	/**
	 * Fetch all list items.
	 *
	 * @return array<int, object>
	 */
	public static function get_items(): array {
		global $wpdb;

		$table = self::items_table();

		$items = $wpdb->get_results(
			"SELECT id, name FROM {$table} ORDER BY name ASC"
		);

		return is_array( $items ) ? $items : array();
	}

	/**
	 * Fetch one list item by ID.
	 *
	 * @param int $id Item ID.
	 * @return object|null
	 */
	public static function get_item( int $id ): ?object {
		global $wpdb;

		$table = self::items_table();

		$item = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, name FROM {$table} WHERE id = %d",
				$id
			)
		);

		return $item ?: null;
	}

	/**
	 * Insert a new item.
	 *
	 * @param string $name Item name.
	 * @return int Inserted item ID.
	 */
	public static function insert_item( string $name ): int {
		global $wpdb;

		$table = self::items_table();

		$inserted = $wpdb->insert(
			$table,
			array(
				'name'       => $name,
				'created_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			),
			array(
				'%s',
				'%s',
				'%s',
			)
		);

		if ( false === $inserted ) {
			return 0;
		}

		return absint( $wpdb->insert_id );
	}

	/**
	 * Update an item.
	 *
	 * @param int    $id   Item ID.
	 * @param string $name Item name.
	 * @return bool
	 */
	public static function update_item( int $id, string $name ): bool {
		global $wpdb;

		$table = self::items_table();

		$updated = $wpdb->update(
			$table,
			array(
				'name'       => $name,
				'updated_at' => current_time( 'mysql' ),
			),
			array(
				'id' => $id,
			),
			array(
				'%s',
				'%s',
			),
			array(
				'%d',
			)
		);

		return false !== $updated;
	}

	/**
	 * Delete an item and its post relations.
	 *
	 * @param int $id Item ID.
	 * @return bool
	 */
	public static function delete_item( int $id ): bool {
		global $wpdb;

		$items_table     = self::items_table();
		$relations_table = self::relations_table();

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$relations_table} WHERE item_id = %d",
				$id
			)
		);

		$deleted = $wpdb->delete(
			$items_table,
			array(
				'id' => $id,
			),
			array(
				'%d',
			)
		);

		return false !== $deleted;
	}

	/**
	 * Get selected item IDs for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int, int>
	 */
	public static function get_item_ids_for_post( int $post_id ): array {
		global $wpdb;

		$table = self::relations_table();

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT item_id FROM {$table} WHERE post_id = %d ORDER BY item_id ASC",
				$post_id
			)
		);

		if ( ! is_array( $ids ) ) {
			return array();
		}

		return array_map( 'absint', $ids );
	}

	/**
	 * Replace all selected items for a post.
	 *
	 * @param int             $post_id  Post ID.
	 * @param array<int, int> $item_ids Item IDs.
	 * @return void
	 */
	public static function replace_post_items( int $post_id, array $item_ids ): void {
		global $wpdb;

		$table = self::relations_table();

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE post_id = %d",
				$post_id
			)
		);

		$item_ids = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', $item_ids )
				)
			)
		);

		foreach ( $item_ids as $item_id ) {
			$wpdb->insert(
				$table,
				array(
					'post_id'    => $post_id,
					'item_id'    => $item_id,
					'created_at' => current_time( 'mysql' ),
				),
				array(
					'%d',
					'%d',
					'%s',
				)
			);
		}
	}

	/**
	 * Count related posts for an item.
	 *
	 * @param int $item_id Item ID.
	 * @return int
	 */
	public static function count_posts_for_item( int $item_id ): int {
		global $wpdb;

		$relations_table = self::relations_table();
		$posts_table     = $wpdb->posts;

		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*)
				FROM {$relations_table} r
				INNER JOIN {$posts_table} p ON p.ID = r.post_id
				WHERE r.item_id = %d
				AND p.post_status NOT IN ('trash', 'auto-draft')",
				$item_id
			)
		);

		return absint( $count );
	}

	/**
	 * Get related posts for an item.
	 *
	 * @param int $item_id Item ID.
	 * @return array<int, object>
	 */
	public static function get_posts_for_item( int $item_id ): array {
		global $wpdb;

		$relations_table = self::relations_table();
		$posts_table     = $wpdb->posts;

		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_title, p.post_type, p.post_status, p.post_date
				FROM {$relations_table} r
				INNER JOIN {$posts_table} p ON p.ID = r.post_id
				WHERE r.item_id = %d
				AND p.post_status NOT IN ('trash', 'auto-draft')
				ORDER BY p.post_type ASC, p.post_date DESC",
				$item_id
			)
		);

		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * Get published post IDs related to any of the given item IDs.
	 *
	 * Used by Elementor related-posts query.
	 *
	 * @param array<int, int> $item_ids        Item IDs.
	 * @param int            $exclude_post_id Post ID to exclude.
	 * @return array<int, int>
	 */
	public static function get_published_post_ids_for_items( array $item_ids, int $exclude_post_id = 0 ): array {
		global $wpdb;

		$item_ids = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', $item_ids )
				)
			)
		);

		if ( empty( $item_ids ) ) {
			return array();
		}

		$relations_table = self::relations_table();
		$posts_table     = $wpdb->posts;

		$placeholders = implode( ',', array_fill( 0, count( $item_ids ), '%d' ) );

		$params      = $item_ids;
		$exclude_sql = '';

		if ( $exclude_post_id > 0 ) {
			$exclude_sql = ' AND p.ID != %d';
			$params[]    = $exclude_post_id;
		}

		$sql = "SELECT DISTINCT p.ID
			FROM {$relations_table} r
			INNER JOIN {$posts_table} p ON p.ID = r.post_id
			WHERE r.item_id IN ({$placeholders})
			AND p.post_status = 'publish'
			{$exclude_sql}
			ORDER BY p.post_date DESC";

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				$sql,
				$params
			)
		);

		if ( ! is_array( $ids ) ) {
			return array();
		}

		return array_map( 'absint', $ids );
	}
}