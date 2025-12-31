<?php
/**
 * Properties Management
 */
if (!defined('ABSPATH')) exit;

// Form submission
if (isset($_POST['save_property'])) {
    check_admin_referer('ttc_save_property');
    
    $tags = array_filter(array_map('trim', explode(',', sanitize_text_field($_POST['tags']))));
    
    $data = array(
        'property_id' => sanitize_text_field($_POST['property_id']),
        'property_name' => sanitize_text_field($_POST['property_name']),
        'ga4_property_id' => sanitize_text_field($_POST['ga4_property_id']),
        'domain' => sanitize_text_field($_POST['domain']),
        'tags' => json_encode($tags),
        'notes' => sanitize_textarea_field($_POST['notes']),
        'active' => isset($_POST['active']) ? 1 : 0
    );
    
    if (isset($_GET['id'])) {
        $prop = TTC_Database::get_property($_GET['id']);
        if ($prop) $data['id'] = $prop->id;
    }
    
    TTC_Database::save_property($data);
    wp_redirect(admin_url('admin.php?page=ttc-properties'));
    exit;
}

// Get data
$properties = TTC_Database::get_properties();
$ga = TTC_Google_Analytics::get_instance();
$ga4_properties = $ga->is_authenticated() ? $ga->get_properties() : array();
if (is_wp_error($ga4_properties)) $ga4_properties = array();

$editing = isset($_GET['action']) && in_array($_GET['action'], ['add', 'edit']);
$property = isset($_GET['id']) ? TTC_Database::get_property($_GET['id']) : null;
?>

<div class="wrap">
    <?php if ($editing): ?>
        <h1><?php echo $property ? 'Edit Property' : 'Add Property'; ?></h1>
        <form method="post">
            <?php wp_nonce_field('ttc_save_property'); ?>
            <table class="form-table">
                <tr>
                    <th>Property Name *</th>
                    <td><input type="text" name="property_name" class="regular-text" value="<?php echo $property ? esc_attr($property->property_name) : ''; ?>" required></td>
                </tr>
                <tr>
                    <th>Property ID *</th>
                    <td><input type="text" name="property_id" class="regular-text" value="<?php echo $property ? esc_attr($property->property_id) : ''; ?>" <?php echo $property ? 'readonly' : ''; ?> required></td>
                </tr>
                <tr>
                    <th>GA4 Property ID *</th>
                    <td>
                        <?php if (!empty($ga4_properties)): ?>
                            <select name="ga4_property_id" class="regular-text" required>
                                <option value="">Select...</option>
                                <?php foreach ($ga4_properties as $ga4): ?>
                                    <option value="<?php echo esc_attr($ga4['id']); ?>" <?php selected($property && $property->ga4_property_id == $ga4['id']); ?>>
                                        <?php echo esc_html($ga4['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" name="ga4_property_id" class="regular-text" value="<?php echo $property ? esc_attr($property->ga4_property_id) : ''; ?>" required>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th>Domain *</th>
                    <td>
                        <select name="domain" class="regular-text" required>
                            <option value="">Select...</option>
                            <option value="attcnetwork.org" <?php selected($property && $property->domain == 'attcnetwork.org'); ?>>attcnetwork.org</option>
                            <option value="pttcnetwork.org" <?php selected($property && $property->domain == 'pttcnetwork.org'); ?>>pttcnetwork.org</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th>Tags</th>
                    <td>
                        <?php $tags = $property ? json_decode($property->tags, true) : array(); ?>
                        <input type="text" name="tags" class="regular-text" value="<?php echo is_array($tags) ? esc_attr(implode(', ', $tags)) : ''; ?>" placeholder="attc, center, central_east">
                    </td>
                </tr>
                <tr>
                    <th>Notes</th>
                    <td><textarea name="notes" rows="3" class="large-text"><?php echo $property ? esc_textarea($property->notes) : ''; ?></textarea></td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td><label><input type="checkbox" name="active" value="1" <?php checked(!$property || $property->active); ?>> Active</label></td>
                </tr>
            </table>
            <p><button type="submit" name="save_property" class="button button-primary"><?php echo $property ? 'Update' : 'Add'; ?> Property</button>
            <a href="?page=ttc-properties" class="button">Cancel</a></p>
        </form>
    <?php else: ?>
        <h1>Properties <a href="?page=ttc-properties&action=add" class="page-title-action">Add New</a></h1>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr><th>Name</th><th>Domain</th><th>Tags</th><th>GA4 ID</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($properties as $p): ?>
                    <?php $tags = json_decode($p->tags, true) ?: array(); ?>
                    <tr>
                        <td><strong><?php echo esc_html($p->property_name); ?></strong></td>
                        <td><?php echo esc_html($p->domain); ?></td>
                        <td><?php foreach ($tags as $t): ?><span style="background:#eee;padding:2px 6px;margin:2px;display:inline-block"><?php echo esc_html($t); ?></span><?php endforeach; ?></td>
                        <td><code><?php echo esc_html($p->ga4_property_id); ?></code></td>
                        <td>
                            <a href="?page=ttc-properties&action=edit&id=<?php echo esc_attr($p->property_id); ?>">Edit</a> |
                            <a href="<?php echo wp_nonce_url('?page=ttc-properties&action=delete&id=' . $p->property_id, 'ttc_delete_' . $p->property_id); ?>" onclick="return confirm('Delete?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
