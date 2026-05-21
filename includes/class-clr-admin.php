<?php
/**
 * Admin CRUD page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CLR_Admin
 */
class CLR_Admin {

	private const CAPABILITY = 'edit_posts';
	private const MENU_SLUG  = 'clr-items';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Register plugin option for Settings API compatibility.
	 *
	 * @return void
	 */
	public static function register_settings(): void {
		register_setting(
			'clr_settings',
			CLR_DELETE_DATA_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_yes_no' ),
				'default'           => 'no',
			)
		);
	}

	/**
	 * Sanitize yes/no option.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_yes_no( mixed $value ): string {
		return 'yes' === $value ? 'yes' : 'no';
	}

	/**
	 * Register admin menu.
	 *
	 * @return void
	 */
	public static function register_menu(): void {
		add_menu_page(
			esc_html__( 'Content Lists', 'content-list-relations' ),
			esc_html__( 'Content Lists', 'content-list-relations' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-list-view',
			26
		);
	}

	/**
	 * Enqueue admin assets for plugin admin page.
	 *
	 * @param string $hook Current admin hook.
	 * @return void
	 */
	public static function enqueue_assets( string $hook ): void {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'clr-admin',
			CLR_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			CLR_VERSION
		);

		wp_enqueue_script(
			'clr-admin',
			CLR_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			CLR_VERSION,
			true
		);
	}

	/**
	 * Handle create, update, delete, and settings requests.
	 *
	 * @return void
	 */
	public static function handle_actions(): void {
		if ( ! is_admin() ) {
			return;
		}

		if ( ! isset( $_POST['clr_action'] ) ) {
			return;
		}

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'content-list-relations' ) );
		}

		$action = sanitize_key( wp_unslash( $_POST['clr_action'] ) );

		if ( 'create' === $action ) {
			self::handle_create();
			return;
		}

		if ( 'update' === $action ) {
			self::handle_update();
			return;
		}

		if ( 'delete' === $action ) {
			self::handle_delete();
			return;
		}

		if ( 'save_settings' === $action ) {
			self::handle_save_settings();
			return;
		}
	}

	/**
	 * Handle create request.
	 *
	 * @return void
	 */
	private static function handle_create(): void {
		check_admin_referer( 'clr_create_item', 'clr_nonce' );

		$name = isset( $_POST['clr_name'] )
			? sanitize_text_field( wp_unslash( $_POST['clr_name'] ) )
			: '';

		if ( '' === $name ) {
			self::redirect_with_notice( 'empty_name' );
		}

		$item_id = CLR_DB::insert_item( $name );

		self::redirect_with_notice( $item_id > 0 ? 'created' : 'error' );
	}

	/**
	 * Handle update request.
	 *
	 * @return void
	 */
	private static function handle_update(): void {
		check_admin_referer( 'clr_update_item', 'clr_nonce' );

		$item_id = isset( $_POST['clr_item_id'] ) ? absint( $_POST['clr_item_id'] ) : 0;
		$name    = isset( $_POST['clr_name'] )
			? sanitize_text_field( wp_unslash( $_POST['clr_name'] ) )
			: '';

		if ( $item_id <= 0 || '' === $name ) {
			self::redirect_with_notice( 'invalid' );
		}

		$updated = CLR_DB::update_item( $item_id, $name );

		self::redirect_with_notice( $updated ? 'updated' : 'error' );
	}

	/**
	 * Handle delete request.
	 *
	 * @return void
	 */
	private static function handle_delete(): void {
		check_admin_referer( 'clr_delete_item', 'clr_nonce' );

		$item_id = isset( $_POST['clr_item_id'] ) ? absint( $_POST['clr_item_id'] ) : 0;

		if ( $item_id <= 0 ) {
			self::redirect_with_notice( 'invalid' );
		}

		$deleted = CLR_DB::delete_item( $item_id );

		self::redirect_with_notice( $deleted ? 'deleted' : 'error' );
	}

	/**
	 * Handle plugin settings save request.
	 *
	 * Only administrators/site managers should control uninstall data deletion.
	 *
	 * @return void
	 */
	private static function handle_save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to save these settings.', 'content-list-relations' ) );
		}

		check_admin_referer( 'clr_save_settings', 'clr_nonce' );

		$delete_on_uninstall = isset( $_POST['clr_delete_data_on_uninstall'] ) ? 'yes' : 'no';
		$delete_on_uninstall = self::sanitize_yes_no( $delete_on_uninstall );

		update_option( CLR_DELETE_DATA_OPTION, $delete_on_uninstall );

		self::redirect_with_notice( 'settings_saved' );
	}

	/**
	 * Redirect back to list page with notice.
	 *
	 * @param string $notice Notice key.
	 * @return never
	 */
	private static function redirect_with_notice( string $notice ): never {
		$url = add_query_arg(
			array(
				'page'       => self::MENU_SLUG,
				'clr_notice' => sanitize_key( $notice ),
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Render admin page.
	 *
	 * @return void
	 */
	public static function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'content-list-relations' ) );
		}

		$items             = CLR_DB::get_items();
		$editing_item      = self::get_editing_item();
		$related_item      = self::get_related_item();
		$related_posts     = $related_item ? CLR_DB::get_posts_for_item( absint( $related_item->id ) ) : array();
		$is_related_active = null !== $related_item;

		?>
		<div class="wrap clr-wrap">
			<div class="clr-page-header">
				<div>
					<h1><?php echo esc_html__( 'Content Lists', 'content-list-relations' ); ?></h1>
					<p><?php echo esc_html__( 'Manage reusable list items, connect them to posts and custom post types, and use them in Elementor queries.', 'content-list-relations' ); ?></p>
				</div>

				<a class="button button-primary" href="#clr-item-form">
					<?php echo esc_html__( 'Add New Item', 'content-list-relations' ); ?>
				</a>
			</div>

			<?php self::render_notice(); ?>
			<?php self::render_help_panel(); ?>
			<?php self::render_settings_panel(); ?>

			<?php if ( $is_related_active ) : ?>
				<div class="clr-card clr-related-panel">
					<div class="clr-card-header">
						<div>
							<h2>
								<?php
								printf(
									/* translators: %s: item name */
									esc_html__( 'Related Posts for: %s', 'content-list-relations' ),
									esc_html( $related_item->name )
								);
								?>
							</h2>
							<p>
								<?php
								printf(
									/* translators: %d: related posts count */
									esc_html__( '%d related item(s) found.', 'content-list-relations' ),
									absint( count( $related_posts ) )
								);
								?>
							</p>
						</div>

						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">
							<?php echo esc_html__( 'Close', 'content-list-relations' ); ?>
						</a>
					</div>

					<?php self::render_related_posts_table( $related_posts ); ?>
				</div>
			<?php endif; ?>

			<div class="clr-grid">
				<div class="clr-card" id="clr-item-form">
					<div class="clr-card-header">
						<h2>
							<?php
							echo $editing_item
								? esc_html__( 'Edit List Item', 'content-list-relations' )
								: esc_html__( 'Add New List Item', 'content-list-relations' );
							?>
						</h2>
					</div>

					<form method="post" action="">
						<?php
						if ( $editing_item ) {
							wp_nonce_field( 'clr_update_item', 'clr_nonce' );
							?>
							<input type="hidden" name="clr_action" value="update">
							<input type="hidden" name="clr_item_id" value="<?php echo esc_attr( (string) $editing_item->id ); ?>">
							<?php
						} else {
							wp_nonce_field( 'clr_create_item', 'clr_nonce' );
							?>
							<input type="hidden" name="clr_action" value="create">
							<?php
						}
						?>

						<div class="clr-field">
							<label for="clr_name"><?php echo esc_html__( 'Name', 'content-list-relations' ); ?></label>
							<input
								type="text"
								id="clr_name"
								name="clr_name"
								class="regular-text"
								required
								value="<?php echo esc_attr( $editing_item ? $editing_item->name : '' ); ?>"
								placeholder="<?php echo esc_attr__( 'Enter item name', 'content-list-relations' ); ?>"
							>
						</div>

						<div class="clr-form-actions">
							<?php
							submit_button(
								$editing_item
									? esc_html__( 'Update Item', 'content-list-relations' )
									: esc_html__( 'Add Item', 'content-list-relations' ),
								'primary',
								'submit',
								false
							);
							?>

							<?php if ( $editing_item ) : ?>
								<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">
									<?php echo esc_html__( 'Cancel', 'content-list-relations' ); ?>
								</a>
							<?php endif; ?>
						</div>
					</form>
				</div>

				<div class="clr-card clr-list-card">
					<div class="clr-card-header">
						<div>
							<h2><?php echo esc_html__( 'Items', 'content-list-relations' ); ?></h2>
							<p>
								<?php
								printf(
									/* translators: %d: items count */
									esc_html__( '%d item(s) available.', 'content-list-relations' ),
									absint( count( $items ) )
								);
								?>
							</p>
						</div>
					</div>

					<table class="widefat striped clr-items-table">
						<thead>
							<tr>
								<th class="clr-col-id"><?php echo esc_html__( 'ID', 'content-list-relations' ); ?></th>
								<th><?php echo esc_html__( 'Name', 'content-list-relations' ); ?></th>
								<th class="clr-col-related"><?php echo esc_html__( 'Related Posts', 'content-list-relations' ); ?></th>
								<th class="clr-col-actions"><?php echo esc_html__( 'Actions', 'content-list-relations' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $items ) ) : ?>
								<tr>
									<td colspan="4">
										<div class="clr-empty">
											<?php echo esc_html__( 'No items found. Add your first item from the form.', 'content-list-relations' ); ?>
										</div>
									</td>
								</tr>
							<?php else : ?>
								<?php foreach ( $items as $item ) : ?>
									<?php
									$item_id       = absint( $item->id );
									$related_count = CLR_DB::count_posts_for_item( $item_id );
									?>
									<tr>
										<td class="clr-muted">#<?php echo esc_html( (string) $item_id ); ?></td>
										<td>
											<strong><?php echo esc_html( $item->name ); ?></strong>
										</td>
										<td>
											<span class="clr-count-badge">
												<?php echo esc_html( (string) $related_count ); ?>
											</span>

											<a
												class="button button-small"
												href="<?php echo esc_url( self::get_related_url( $item_id ) ); ?>"
											>
												<?php echo esc_html__( 'View Related', 'content-list-relations' ); ?>
											</a>
										</td>
										<td class="clr-actions">
											<a
												class="button button-small"
												href="<?php echo esc_url( self::get_edit_url( $item_id ) ); ?>"
											>
												<?php echo esc_html__( 'Edit', 'content-list-relations' ); ?>
											</a>

											<form
												method="post"
												action=""
												class="clr-inline-form clr-delete-form"
												data-confirm-message="<?php echo esc_attr__( 'Are you sure you want to delete this item? Related post assignments will also be removed.', 'content-list-relations' ); ?>"
											>
												<?php wp_nonce_field( 'clr_delete_item', 'clr_nonce' ); ?>
												<input type="hidden" name="clr_action" value="delete">
												<input type="hidden" name="clr_item_id" value="<?php echo esc_attr( (string) $item_id ); ?>">
												<button type="submit" class="button button-small button-link-delete">
													<?php echo esc_html__( 'Delete', 'content-list-relations' ); ?>
												</button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Elementor help panel.
	 *
	 * @return void
	 */
	private static function render_help_panel(): void {
		?>
		<div class="clr-card clr-help-panel">
			<div class="clr-card-header">
				<div>
					<h2><?php echo esc_html__( 'Help: Elementor Related Posts Query', 'content-list-relations' ); ?></h2>
					<p><?php echo esc_html__( 'Use this Query ID in Elementor to show posts related to the current post.', 'content-list-relations' ); ?></p>
				</div>
			</div>

			<div class="clr-help-content">
				<p>
					<?php echo esc_html__( 'Elementor Query ID:', 'content-list-relations' ); ?>
					<code>clr_related_posts</code>
				</p>

				<p>
					<?php echo esc_html__( 'This query reads the selected list items of the current post, then displays other published posts or custom post types that share at least one of those items. The current post is excluded from results.', 'content-list-relations' ); ?>
				</p>

				<ol>
					<li><?php echo esc_html__( 'Edit your Elementor page or template.', 'content-list-relations' ); ?></li>
					<li><?php echo esc_html__( 'Add a Posts widget or Loop Grid widget.', 'content-list-relations' ); ?></li>
					<li><?php echo esc_html__( 'Open the Query section.', 'content-list-relations' ); ?></li>
					<li>
						<?php echo esc_html__( 'Set Query ID to:', 'content-list-relations' ); ?>
						<code>clr_related_posts</code>
					</li>
				</ol>
			</div>
		</div>
		<?php
	}

	/**
	 * Render plugin settings panel.
	 *
	 * @return void
	 */
	private static function render_settings_panel(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$delete_on_uninstall = get_option( CLR_DELETE_DATA_OPTION, 'no' );
		?>
		<div class="clr-card clr-settings-panel">
			<div class="clr-card-header">
				<div>
					<h2><?php echo esc_html__( 'Plugin Settings', 'content-list-relations' ); ?></h2>
					<p><?php echo esc_html__( 'Control what happens to plugin data when the plugin is deleted.', 'content-list-relations' ); ?></p>
				</div>
			</div>

			<form method="post" action="">
				<?php wp_nonce_field( 'clr_save_settings', 'clr_nonce' ); ?>

				<input type="hidden" name="clr_action" value="save_settings">

				<label class="clr-checkbox-row">
					<input
						type="checkbox"
						name="clr_delete_data_on_uninstall"
						value="yes"
						<?php checked( 'yes', $delete_on_uninstall ); ?>
					>
					<span>
						<?php echo esc_html__( 'Delete plugin tables when uninstalling the plugin.', 'content-list-relations' ); ?>
					</span>
				</label>

				<p class="description">
					<?php echo esc_html__( 'If disabled, the custom tables and their data will remain in the database after uninstall.', 'content-list-relations' ); ?>
				</p>

				<?php submit_button( esc_html__( 'Save Settings', 'content-list-relations' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render related posts table.
	 *
	 * @param array<int, object> $posts Related posts.
	 * @return void
	 */
	private static function render_related_posts_table( array $posts ): void {
		if ( empty( $posts ) ) {
			echo '<div class="clr-empty">';
			echo esc_html__( 'No related posts found for this item.', 'content-list-relations' );
			echo '</div>';
			return;
		}

		?>
		<table class="widefat striped clr-related-table">
			<thead>
				<tr>
					<th><?php echo esc_html__( 'Title', 'content-list-relations' ); ?></th>
					<th><?php echo esc_html__( 'Post Type', 'content-list-relations' ); ?></th>
					<th><?php echo esc_html__( 'Status', 'content-list-relations' ); ?></th>
					<th><?php echo esc_html__( 'Actions', 'content-list-relations' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $posts as $post ) : ?>
					<?php
					$post_id        = absint( $post->ID );
					$title          = '' !== $post->post_title ? $post->post_title : __( '(No title)', 'content-list-relations' );
					$post_type_obj  = get_post_type_object( $post->post_type );
					$post_type_name = $post_type_obj ? $post_type_obj->labels->singular_name : $post->post_type;
					$view_url       = get_permalink( $post_id );
					$edit_url       = current_user_can( 'edit_post', $post_id ) ? get_edit_post_link( $post_id, '' ) : '';
					?>
					<tr>
						<td>
							<strong><?php echo esc_html( $title ); ?></strong>
							<div class="clr-muted">ID: <?php echo esc_html( (string) $post_id ); ?></div>
						</td>
						<td><?php echo esc_html( $post_type_name ); ?></td>
						<td>
							<span class="clr-status-badge">
								<?php echo esc_html( $post->post_status ); ?>
							</span>
						</td>
						<td class="clr-actions">
							<?php if ( $view_url ) : ?>
								<a class="button button-small" href="<?php echo esc_url( $view_url ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo esc_html__( 'View', 'content-list-relations' ); ?>
								</a>
							<?php endif; ?>

							<?php if ( $edit_url ) : ?>
								<a class="button button-small button-primary" href="<?php echo esc_url( $edit_url ); ?>">
									<?php echo esc_html__( 'Edit', 'content-list-relations' ); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Get currently editing item.
	 *
	 * @return object|null
	 */
	private static function get_editing_item(): ?object {
		$item_id = isset( $_GET['clr_edit'] ) ? absint( $_GET['clr_edit'] ) : 0;

		if ( $item_id <= 0 ) {
			return null;
		}

		return CLR_DB::get_item( $item_id );
	}

	/**
	 * Get currently selected related item.
	 *
	 * @return object|null
	 */
	private static function get_related_item(): ?object {
		$item_id = isset( $_GET['clr_related'] ) ? absint( $_GET['clr_related'] ) : 0;

		if ( $item_id <= 0 ) {
			return null;
		}

		return CLR_DB::get_item( $item_id );
	}

	/**
	 * Get edit URL.
	 *
	 * @param int $item_id Item ID.
	 * @return string
	 */
	private static function get_edit_url( int $item_id ): string {
		return add_query_arg(
			array(
				'page'     => self::MENU_SLUG,
				'clr_edit' => $item_id,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Get related posts URL.
	 *
	 * @param int $item_id Item ID.
	 * @return string
	 */
	private static function get_related_url( int $item_id ): string {
		return add_query_arg(
			array(
				'page'        => self::MENU_SLUG,
				'clr_related' => $item_id,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Render admin notice.
	 *
	 * @return void
	 */
	private static function render_notice(): void {
		if ( ! isset( $_GET['clr_notice'] ) ) {
			return;
		}

		$notice = sanitize_key( wp_unslash( $_GET['clr_notice'] ) );

		$messages = array(
			'created'        => array( 'success', esc_html__( 'Item created successfully.', 'content-list-relations' ) ),
			'updated'        => array( 'success', esc_html__( 'Item updated successfully.', 'content-list-relations' ) ),
			'deleted'        => array( 'success', esc_html__( 'Item deleted successfully.', 'content-list-relations' ) ),
			'settings_saved' => array( 'success', esc_html__( 'Settings saved successfully.', 'content-list-relations' ) ),
			'empty_name'     => array( 'error', esc_html__( 'Name is required.', 'content-list-relations' ) ),
			'invalid'        => array( 'error', esc_html__( 'Invalid request.', 'content-list-relations' ) ),
			'error'          => array( 'error', esc_html__( 'Something went wrong.', 'content-list-relations' ) ),
		);

		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}

		$type    = $messages[ $notice ][0];
		$message = $messages[ $notice ][1];

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $type ),
			esc_html( $message )
		);
	}
}