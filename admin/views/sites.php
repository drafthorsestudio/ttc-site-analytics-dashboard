<?php
/**
 * Sites Management Page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Handle form submissions
if (isset($_POST['sad_save_site'])) {
    check_admin_referer('sad_save_site');
    
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }
    
    $site_data = array(
        'site_id' => sanitize_text_field($_POST['site_id']),
        'site_name' => sanitize_text_field($_POST['site_name']),
        'site_url' => esc_url_raw($_POST['site_url']),
        'ga4_property_id' => sanitize_text_field($_POST['ga4_property_id']),
        'search_console_url' => esc_url_raw($_POST['search_console_url']),
        'scan_frequency' => sanitize_text_field($_POST['scan_frequency']),
        'active' => isset($_POST['active']) ? 1 : 0
    );
    
    if (isset($_POST['id']) && $_POST['id']) {
        $site_data['id'] = intval($_POST['id']);
    }
    
    $result = SAD_Database::save_site($site_data);
    
    if ($result !== false) {
        echo '<div class="notice notice-success is-dismissible"><p>Site saved successfully!</p></div>';
    } else {
        echo '<div class="notice notice-error is-dismissible"><p>Error saving site.</p></div>';
    }
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    check_admin_referer('sad_delete_site_' . $_GET['id']);
    
    global $wpdb;
    $wpdb->delete($wpdb->prefix . 'sad_sites', array('id' => intval($_GET['id'])));
    echo '<div class="notice notice-success is-dismissible"><p>Site deleted successfully!</p></div>';
}

$sites = SAD_Database::get_sites(false);
$editing = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$edit_site = $editing ? SAD_Database::get_site($editing) : null;

// Get available GA4 properties
$ga = SAD_Google_Analytics::get_instance();
$properties = array();
$properties_error = null;
if ($ga->is_authenticated()) {
    try {
        $properties_result = $ga->get_properties();
        if (!is_wp_error($properties_result)) {
            $properties = $properties_result;
        } else {
            $properties_error = $properties_result->get_error_message();
        }
    } catch (Exception $e) {
        $properties_error = 'Error fetching properties: ' . $e->getMessage();
        error_log('SAD: Error fetching GA4 properties: ' . $e->getMessage());
    }
}
?>

<div class="wrap">
    <h1>
        <?php _e('Manage Sites', 'site-analytics-dashboard'); ?>
        <?php if (!$editing): ?>
            <a href="?page=sad-sites&action=add" class="page-title-action">
                <?php _e('Add New', 'site-analytics-dashboard'); ?>
            </a>
        <?php endif; ?>
    </h1>
    
    <?php if ($properties_error): ?>
        <div class="notice notice-warning">
            <p><strong>Warning:</strong> Could not fetch GA4 properties. <?php echo esc_html($properties_error); ?></p>
            <p>You can still add sites by entering the Property ID manually.</p>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['action']) && $_GET['action'] === 'add' || $editing): ?>
        
        <!-- Add/Edit Form -->
        <div class="card" style="max-width: 800px;">
            <h2><?php echo $editing ? __('Edit Site', 'site-analytics-dashboard') : __('Add New Site', 'site-analytics-dashboard'); ?></h2>
            
            <form method="post" action="">
                <?php wp_nonce_field('sad_save_site'); ?>
                <input type="hidden" name="sad_save_site" value="1">
                <?php if ($edit_site): ?>
                    <input type="hidden" name="id" value="<?php echo esc_attr($edit_site->id); ?>">
                <?php endif; ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="site_id"><?php _e('Site ID', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <input type="text" 
                                   name="site_id" 
                                   id="site_id" 
                                   class="regular-text" 
                                   value="<?php echo $edit_site ? esc_attr($edit_site->site_id) : ''; ?>"
                                   <?php echo $edit_site ? 'readonly' : ''; ?>
                                   required>
                            <p class="description">
                                <?php _e('Unique identifier (e.g., site1, mywebsite). Cannot be changed after creation.', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="site_name"><?php _e('Site Name', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <input type="text" 
                                   name="site_name" 
                                   id="site_name" 
                                   class="regular-text" 
                                   value="<?php echo $edit_site ? esc_attr($edit_site->site_name) : ''; ?>"
                                   required>
                            <p class="description">
                                <?php _e('Display name for this site', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="site_url"><?php _e('Site URL', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <input type="url" 
                                   name="site_url" 
                                   id="site_url" 
                                   class="regular-text" 
                                   value="<?php echo $edit_site ? esc_url($edit_site->site_url) : ''; ?>"
                                   placeholder="https://example.com"
                                   required>
                            <p class="description">
                                <?php _e('Full URL of the site to monitor', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="ga4_property_id"><?php _e('GA4 Property ID', 'site-analytics-dashboard'); ?></label>
                        </th>
                        <td>
                            <?php if (!empty($properties)): ?>
                                <select name="ga4_property_id" id="ga4_property_id" class="regular-text">
                                    <option value=""><?php _e('Select a property', 'site-analytics-dashboard'); ?></option>
                                    <?php foreach ($properties as $property): ?>
                                        <option value="<?php echo esc_attr($property['id']); ?>"
                                                <?php selected($edit_site && $edit_site->ga4_property_id === $property['id']); ?>>
                                            <?php echo esc_html($property['name'] . ' (' . $property['account'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input type="text" 
                                       name="ga4_property_id" 
                                       id="ga4_property_id" 
                                       class="regular-text" 
                                       value="<?php echo $edit_site ? esc_attr($edit_site->ga4_property_id) : ''; ?>"
                                       placeholder="123456789">
                                <p class="description">
                                    <?php _e('Google Analytics 4 Property ID (numeric ID, not including "properties/")', 'site-analytics-dashboard'); ?>
                                    <?php if (!$ga->is_authenticated()): ?>
                                        <br>
                                        <a href="<?php echo admin_url('admin.php?page=sad-settings&section=google'); ?>">
                                            <?php _e('Connect to Google Analytics to see available properties', 'site-analytics-dashboard'); ?>
                                        </a>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="search_console_url"><?php _e('Search Console URL', 'site-analytics-dashboard'); ?></label>
                        </th>
                        <td>
                            <input type="url" 
                                   name="search_console_url" 
                                   id="search_console_url" 
                                   class="regular-text" 
                                   value="<?php echo $edit_site ? esc_url($edit_site->search_console_url) : ''; ?>"
                                   placeholder="sc-domain:example.com or https://example.com">
                            <p class="description">
                                <?php _e('Google Search Console property URL (exactly as it appears in Search Console)', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="scan_frequency"><?php _e('Scan Frequency', 'site-analytics-dashboard'); ?></label>
                        </th>
                        <td>
                            <select name="scan_frequency" id="scan_frequency">
                                <option value="daily" <?php selected($edit_site ? $edit_site->scan_frequency : 'daily', 'daily'); ?>>
                                    <?php _e('Daily', 'site-analytics-dashboard'); ?>
                                </option>
                                <option value="weekly" <?php selected($edit_site ? $edit_site->scan_frequency : '', 'weekly'); ?>>
                                    <?php _e('Weekly', 'site-analytics-dashboard'); ?>
                                </option>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <?php _e('Status', 'site-analytics-dashboard'); ?>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" 
                                       name="active" 
                                       value="1" 
                                       <?php checked($edit_site ? $edit_site->active : 1, 1); ?>>
                                <?php _e('Active (include in monitoring)', 'site-analytics-dashboard'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">
                        <?php echo $editing ? __('Update Site', 'site-analytics-dashboard') : __('Add Site', 'site-analytics-dashboard'); ?>
                    </button>
                    <a href="?page=sad-sites" class="button">
                        <?php _e('Cancel', 'site-analytics-dashboard'); ?>
                    </a>
                </p>
            </form>
        </div>
        
    <?php else: ?>
        
        <!-- Sites List -->
        <?php if (empty($sites)): ?>
            <p><?php _e('No sites configured yet.', 'site-analytics-dashboard'); ?></p>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Site Name', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('URL', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('GA4 Property', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('Status', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('Actions', 'site-analytics-dashboard'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sites as $site): ?>
                        <tr>
                            <td><strong><?php echo esc_html($site->site_name); ?></strong></td>
                            <td>
                                <a href="<?php echo esc_url($site->site_url); ?>" target="_blank">
                                    <?php echo esc_html($site->site_url); ?>
                                </a>
                            </td>
                            <td><?php echo esc_html($site->ga4_property_id ?: '-'); ?></td>
                            <td>
                                <?php if ($site->active): ?>
                                    <span class="sad-status-active"><?php _e('Active', 'site-analytics-dashboard'); ?></span>
                                <?php else: ?>
                                    <span class="sad-status-inactive"><?php _e('Inactive', 'site-analytics-dashboard'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?page=sad-sites&edit=<?php echo esc_attr($site->site_id); ?>" class="button button-small">
                                    <?php _e('Edit', 'site-analytics-dashboard'); ?>
                                </a>
                                <a href="<?php echo wp_nonce_url('?page=sad-sites&action=delete&id=' . $site->id, 'sad_delete_site_' . $site->id); ?>" 
                                   class="button button-small button-link-delete"
                                   onclick="return confirm('<?php _e('Are you sure you want to delete this site?', 'site-analytics-dashboard'); ?>');">
                                    <?php _e('Delete', 'site-analytics-dashboard'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
    <?php endif; ?>
</div>
