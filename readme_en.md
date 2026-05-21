# Content List Relations

**Content List Relations** is a WordPress plugin for creating a custom list of items and connecting those items to posts and custom post types.

It is useful when you need custom content relationships without relying on WordPress taxonomies, categories, tags, or post meta.

## What does this plugin do?

The plugin lets you create and manage a reusable list of custom items, such as:

- Brands
- Cities
- Features
- Internal content groups
- Service types
- Vehicle models
- Editorial groups
- Any custom list that should remain independent from WordPress taxonomies

You can then assign one or more of these items to posts or custom post types.

## Example Use Case

Imagine your website has several content types, such as cars, articles, and service pages.

You want a custom list that can be shared across those content types.

For example:

- BMW
- Mercedes-Benz
- Toyota
- Luxembourg
- Used Cars
- Leasing

On each post edit screen, the plugin displays this list as a searchable Select2 multi-select field. The selected items are saved in a dedicated relationship table.

## Main Features

- Custom database table for list items
- Custom database table for post-to-item relationships
- Full item management inside the WordPress admin dashboard
- Add, edit, and delete list items
- Delete confirmation before removing an item
- Related post count for each item
- Admin view for posts related to each item
- View and Edit links for related posts
- Select2 multi-select field inside post edit screens
- Custom post type support
- Relationships stored in a dedicated table, not in post meta
- Elementor Query ID for showing posts related to the current post
- Optional table deletion on plugin uninstall

## Elementor Integration

The plugin provides this Elementor Query ID:

`clr_related_posts`

You can use this Query ID in widgets such as Posts or Loop Grid to display posts that share at least one selected list item with the current post.

### Example

If the current post has these selected items:

- BMW
- Leasing

Elementor can display other published posts that are also connected to BMW or Leasing.

The current post is automatically excluded from the results.

## How to Use with Elementor

1. Edit your Elementor page or template.
2. Add a Posts widget or Loop Grid widget.
3. Open the Query section.
4. Set the Query ID to:

   `clr_related_posts`

5. The widget output will be filtered based on the relationships stored by this plugin.

> Elementor Query ID support is typically available in Elementor Pro widgets that expose the Query ID field. Elementor documents this behavior through the `elementor/query/{query_id}` custom query hook.

## Database Structure

The plugin creates two custom database tables.

### Items Table

`{prefix}_clr_items`

This table stores the custom list items.

Columns:

- `id`
- `name`
- `created_at`
- `updated_at`

### Relationship Table

`{prefix}_clr_post_items`

This table stores relationships between posts and list items.

Columns:

- `id`
- `post_id`
- `item_id`
- `created_at`

A unique key exists on the combination of `post_id` and `item_id`, preventing duplicate assignments for the same post and item.

## Custom Post Type Support

By default, the plugin is enabled for all post types where:

- `public => true`
- `show_ui => true`

Attachments are excluded.

You can customize the supported post types with this filter:

```php
add_filter( 'clr_supported_post_types', function( $post_types ) {
	return array( 'post', 'product', 'car' );
} );
```

## Permissions

The item management page is available to users with this capability:

`edit_posts`

This typically includes:

- Administrator
- Editor
- Author

When saving selected items for a post, WordPress checks whether the user can edit that specific post:

`current_user_can( 'edit_post', $post_id )`

The uninstall table-deletion setting is only available to users with:

`manage_options`

This is typically limited to Administrators.

## Installation

1. Create this folder:

   `wp-content/plugins/content-list-relations/`

2. Copy the plugin files into that folder.

3. Copy the local Select2 files into:

   `assets/vendor/select2/select2.min.css`

   `assets/vendor/select2/select2.min.js`

4. Go to the WordPress admin dashboard.

5. Activate **Content List Relations** from the Plugins screen.

6. The required database tables will be created automatically on activation.

## Select2

The plugin loads Select2 locally and does not use a CDN.

Required files:

- `assets/vendor/select2/select2.min.css`
- `assets/vendor/select2/select2.min.js`

## Uninstall Behavior

The plugin includes this setting:

`Delete plugin tables when uninstalling the plugin`

This option is disabled by default.

If disabled, the custom tables remain in the database after the plugin is deleted.

If enabled, these tables are deleted during uninstall:

- `{prefix}_clr_items`
- `{prefix}_clr_post_items`

## Security Notes

The plugin follows WordPress security best practices:

- Direct access to PHP files is blocked
- Capabilities are checked for privileged actions
- Admin forms use nonce verification
- Post-saving actions verify the user can edit the post
- Inputs are sanitized
- Outputs are escaped
- SQL queries with dynamic values use `$wpdb->prepare()`
- Relationships are stored in a dedicated table with a unique key

## Author

Developed and maintained by **Pedram Karimi**.

GitHub: `PedramDev`

Links:

- GitHub Profile: https://github.com/PedramDev
- Project Repository: https://github.com/PedramDev/content-list-relations

## Production Testing Checklist

Before using the plugin on a production website, test:

- Plugin activation
- Database table creation
- Adding a new item
- Editing an item
- Deleting an item with confirmation
- Assigning items to standard posts
- Assigning items to custom post types
- Saving and reloading selected items
- Viewing related posts for each item
- Elementor Query ID: `clr_related_posts`
- Uninstall with table deletion disabled
- Uninstall with table deletion enabled

