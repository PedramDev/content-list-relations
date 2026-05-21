<?php
/**
 * Plugin Name: Content List Relations
 * Description: Manage custom list items and assign them to posts and custom post types using a local Select2 multi-select field. Includes Elementor related-posts query integration.
 * Version: 1.0.0
 * Author: Your Name
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: content-list-relations
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLR_VERSION', '1.0.0' );
define( 'CLR_PLUGIN_FILE', __FILE__ );
define( 'CLR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CLR_DELETE_DATA_OPTION', 'clr_delete_data_on_uninstall' );

require_once CLR_PLUGIN_DIR . 'includes/class-clr-db.php';
require_once CLR_PLUGIN_DIR . 'includes/class-clr-activator.php';
require_once CLR_PLUGIN_DIR . 'includes/class-clr-admin.php';
require_once CLR_PLUGIN_DIR . 'includes/class-clr-metabox.php';
require_once CLR_PLUGIN_DIR . 'includes/class-clr-elementor-related-query.php';

register_activation_hook( __FILE__, array( 'CLR_Activator', 'activate' ) );

/**
 * Bootstrap plugin.
 *
 * @return void
 */
function clr_bootstrap(): void {
	CLR_Admin::init();
	CLR_Metabox::init();
	CLR_Elementor_Related_Query::init();
}
add_action( 'plugins_loaded', 'clr_bootstrap' );