<?php
/**
 * Uninstall plugin data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$delete_data_option = 'clr_delete_data_on_uninstall';
$delete_data        = get_option( $delete_data_option, 'no' );

if ( 'yes' !== $delete_data ) {
	delete_option( $delete_data_option );
	return;
}

global $wpdb;

$items_table     = $wpdb->prefix . 'clr_items';
$relations_table = $wpdb->prefix . 'clr_post_items';

$wpdb->query( "DROP TABLE IF EXISTS {$relations_table}" );
$wpdb->query( "DROP TABLE IF EXISTS {$items_table}" );

delete_option( $delete_data_option );