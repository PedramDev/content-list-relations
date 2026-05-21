<?php
/**
 * Plugin activation logic.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CLR_Activator
 */
class CLR_Activator {

	/**
	 * Create custom database tables and default options.
	 *
	 * @return void
	 */
	public static function activate(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$items_table     = CLR_DB::items_table();
		$relations_table = CLR_DB::relations_table();

		$sql_items = "CREATE TABLE {$items_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY name (name)
		) {$charset_collate};";

		$sql_relations = "CREATE TABLE {$relations_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id BIGINT(20) UNSIGNED NOT NULL,
			item_id BIGINT(20) UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY post_item_unique (post_id, item_id),
			KEY post_id (post_id),
			KEY item_id (item_id)
		) {$charset_collate};";

		dbDelta( $sql_items );
		dbDelta( $sql_relations );

		add_option( CLR_DELETE_DATA_OPTION, 'no' );
	}
}