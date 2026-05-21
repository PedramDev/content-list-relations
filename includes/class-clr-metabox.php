<?php
/**
 * Post edit metabox.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CLR_Metabox
 */
class CLR_Metabox {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_metaboxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_post_items' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Get supported post types.
	 *
	 * @return array<int, string>
	 */
	public static function get_supported_post_types(): array {
		$post_types = get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			),
			'names'
		);

		unset( $post_types['attachment'] );

		/**
		 * Filter supported post types for Content List Relations.
		 *
		 * @param array<int|string, string> $post_types Supported post types.
		 */
		$post_types = apply_filters( 'clr_supported_post_types', $post_types );

		$post_types = array_values(
			array_filter(
				array_map( 'sanitize_key', (array) $post_types )
			)
		);

		return $post_types;
	}

	/**
	 * Register metabox for posts and custom post types.
	 *
	 * @return void
	 */
	public static function register_metaboxes(): void {
		foreach ( self::get_supported_post_types() as $post_type ) {
			add_meta_box(
				'clr-post-items',
				esc_html__( 'Content List Items', 'content-list-relations' ),
				array( __CLASS__, 'render_metabox' ),
				$post_type,
				'side',
				'default'
			);
		}
	}

	/**
	 * Enqueue local Select2 and plugin admin assets.
	 *
	 * @param string $hook Current admin hook.
	 * @return void
	 */
	public static function enqueue_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( ! $screen || ! in_array( $screen->post_type, self::get_supported_post_types(), true ) ) {
			return;
		}

		wp_enqueue_style(
			'select2',
			CLR_PLUGIN_URL . 'assets/vendor/select2/select2.min.css',
			array(),
			'4.1.0'
		);

		wp_enqueue_script(
			'select2',
			CLR_PLUGIN_URL . 'assets/vendor/select2/select2.min.js',
			array( 'jquery' ),
			'4.1.0',
			true
		);

		wp_enqueue_style(
			'clr-admin',
			CLR_PLUGIN_URL . 'assets/css/admin.css',
			array( 'select2' ),
			CLR_VERSION
		);

		wp_enqueue_script(
			'clr-admin',
			CLR_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'select2' ),
			CLR_VERSION,
			true
		);

		wp_localize_script(
			'clr-admin',
			'clrAdmin',
			array(
				'selectPlaceholder' => esc_html__( 'Select items...', 'content-list-relations' ),
			)
		);
	}

	/**
	 * Render metabox HTML.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_metabox( WP_Post $post ): void {
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			echo esc_html__( 'You do not have permission to edit this post.', 'content-list-relations' );
			return;
		}

		$items        = CLR_DB::get_items();
		$selected_ids = CLR_DB::get_item_ids_for_post( absint( $post->ID ) );

		wp_nonce_field( 'clr_save_post_items', 'clr_post_items_nonce' );

		if ( empty( $items ) ) {
			echo '<p>';
			echo esc_html__( 'No list items are available. Add items from Content Lists menu first.', 'content-list-relations' );
			echo '</p>';
			return;
		}

		?>
		<p>
			<label for="clr_post_items">
				<?php echo esc_html__( 'Select related list items:', 'content-list-relations' ); ?>
			</label>
		</p>

		<select
			id="clr_post_items"
			name="clr_post_items[]"
			class="clr-select2"
			multiple="multiple"
			style="width: 100%;"
			data-placeholder="<?php echo esc_attr__( 'Select items...', 'content-list-relations' ); ?>"
		>
			<?php foreach ( $items as $item ) : ?>
				<option
					value="<?php echo esc_attr( (string) $item->id ); ?>"
					<?php selected( in_array( absint( $item->id ), $selected_ids, true ) ); ?>
				>
					<?php echo esc_html( $item->name ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Save post-item relations.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function save_post_items( int $post_id, WP_Post $post ): void {
		if ( ! in_array( $post->post_type, self::get_supported_post_types(), true ) ) {
			return;
		}

		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['clr_post_items_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['clr_post_items_nonce'] ) );

		if ( ! wp_verify_nonce( $nonce, 'clr_save_post_items' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$item_ids = array();

		if ( isset( $_POST['clr_post_items'] ) && is_array( $_POST['clr_post_items'] ) ) {
			$item_ids = array_map(
				'absint',
				wp_unslash( $_POST['clr_post_items'] )
			);
		}

		CLR_DB::replace_post_items( absint( $post_id ), $item_ids );
	}
}