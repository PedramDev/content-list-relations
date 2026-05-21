# Content List Relations

A WordPress plugin that creates a custom list table and lets users assign list items to posts and custom post types through a local Select2 multi-select field.

It also provides an Elementor custom Query ID for showing posts related to the current post.

## Requirements

- WordPress 6.0+
- PHP 8.0+
- Elementor Pro is required only if you want to use Elementor widgets that support Query ID, such as Posts or Loop Grid.

## Installation

1. Create this folder:

   `wp-content/plugins/content-list-relations/`

2. Copy all plugin files into that folder.

3. Copy your local Select2 files into:

   `assets/vendor/select2/select2.min.css`

   `assets/vendor/select2/select2.min.js`

4. Go to WordPress Admin > Plugins.

5. Activate **Content List Relations**.

6. After activation, the plugin creates these database tables:

   - `{prefix}_clr_items`
   - `{prefix}_clr_post_items`

## Usage

### Manage List Items

Go to:

`WordPress Admin > Content Lists`

Users with the `edit_posts` capability can:

- Add list items
- Edit list items
- Delete list items
- View related posts for each item

Before deletion, a browser confirmation message is shown.

When an item is deleted, all post relations for that item are also deleted.

### Assign Items to Posts

In the edit screen of posts and supported custom post types, a metabox named **Content List Items** appears.

It contains a Select2 multi-select field.

Selected values are stored in the custom relation table:

`{prefix}_clr_post_items`

The plugin does not store these relations in `postmeta`.

## Database Tables

### `{prefix}_clr_items`

Stores the main list.

Columns:

- `id`
- `name`
- `created_at`
- `updated_at`

Indexes:

- Primary key: `id`
- Index: `name`

### `{prefix}_clr_post_items`

Stores relations between posts and list items.

Columns:

- `id`
- `post_id`
- `item_id`
- `created_at`

Indexes:

- Primary key: `id`
- Unique key: `(post_id, item_id)`
- Index: `post_id`
- Index: `item_id`

The unique key prevents duplicate assignments for the same post and item.

## Permissions

The admin CRUD page is available to users with:

`edit_posts`

This normally includes:

- Administrator
- Editor
- Author

For saving post assignments, WordPress checks:

`current_user_can( 'edit_post', $post_id )`

So each user can only save assignments for posts they are allowed to edit.

The uninstall data deletion setting is only available to users with:

`manage_options`

This normally means Administrator.

## Elementor Related Posts Query

This plugin provides a custom Elementor Query ID for showing posts related to the current post.

Use this Query ID:

`clr_related_posts`

### How it works

1. The current post has selected list items.
2. The plugin finds other published posts or custom post types that share at least one selected item.
3. The current post itself is excluded from the results.
4. The results are passed to Elementor through `post__in`.

### Elementor Usage

1. Edit your Elementor page or template.
2. Add a Posts widget or Loop Grid widget.
3. Open the Query section.
4. Set Query ID to:

   `clr_related_posts`

## Custom Post Type Support

By default, the metabox appears on all public post types with `show_ui = true`, except attachments.

You can customize supported post types with this filter:

```php
add_filter( 'clr_supported_post_types', function( $post_types ) {
	return array( 'post', 'product', 'book' );
} );
```

## Extension Points

### `clr_supported_post_types`

Controls which post types show the metabox.

Example:

```php
add_filter( 'clr_supported_post_types', function( $post_types ) {
	return array( 'post', 'my_custom_post_type' );
} );
```

### `clr_elementor_related_post_types`

Controls which post types are included in the Elementor related posts query.

Example:

```php
add_filter( 'clr_elementor_related_post_types', function( $post_types ) {
	return array( 'post', 'product' );
} );
```

### `clr_elementor_related_item_ids`

Controls which item IDs are used to find related posts for the current post.

Example:

```php
add_filter( 'clr_elementor_related_item_ids', function( $item_ids, $current_post_id ) {
	return $item_ids;
}, 10, 2 );
```

## Security Notes

The plugin follows standard WordPress security practices:

- Every PHP file blocks direct access.
- Admin write actions use nonce verification.
- Admin CRUD actions check `current_user_can( 'edit_posts' )`.
- Plugin settings save checks `current_user_can( 'manage_options' )`.
- Post save actions check `current_user_can( 'edit_post', $post_id )`.
- Inputs are sanitized.
- Outputs are escaped.
- Database writes use WordPress database APIs.
- User-controlled SQL values are prepared with `$wpdb->prepare()`.
- Relations are stored in a dedicated table with a unique key on `(post_id, item_id)`.

## Select2

This plugin loads Select2 locally from:

- `assets/vendor/select2/select2.min.css`
- `assets/vendor/select2/select2.min.js`

No CDN is used.

## Uninstall Behavior

The plugin includes this setting:

`Delete plugin tables when uninstalling the plugin`

By default, this setting is disabled.

If disabled, uninstalling the plugin will keep these tables in the database:

- `{prefix}_clr_items`
- `{prefix}_clr_post_items`

If enabled, uninstalling the plugin will delete:

- `{prefix}_clr_items`
- `{prefix}_clr_post_items`

The plugin option `clr_delete_data_on_uninstall` is always deleted during uninstall.

## Testing Checklist

Before using on production, test:

- Plugin activation
- Table creation
- Add item
- Edit item
- Delete item with confirmation
- Assign items to normal posts
- Assign items to custom post types
- Re-open post and confirm selected items are restored
- View related posts from the Content Lists page
- Elementor Query ID: `clr_related_posts`
- Uninstall with table deletion disabled
- Uninstall with table deletion enabled

## Author

Developed and maintained by **Pedram Karimi**.

Pedram Karimi is a web and WordPress developer publishing code under the GitHub username `PedramDev`.

### Links

- GitHub: https://github.com/PedramDev
- Repository: https://github.com/PedramDev/automax.lu