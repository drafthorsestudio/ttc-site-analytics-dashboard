<?php
/**
 * Properties Management Page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Handle form submissions
if (isset($_POST['sad_save_property'])) {
    check_admin_referer('sad_save_property');
    
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }
    
    $property_data = array(
        'account_id' => sanitize_text_field($_POST['account_id']),
        'property_id' => sanitize_text_field($_POST['property_id']),
        'property_name' => sanitize_text_field($_POST['property_name']),
        'ga4_property_id' => sanitize_text_field($_POST['ga4_property_id']),
        'active' => isset($_POST['active']) ? 1 : 0
    );
    
    if (isset($_POST['id']) && $_POST['id']) {
        $property_data['id'] = intval($_POST['id']);
    }
    
    $result = SAD_Database::save_property($property_data);
    
    if ($result !== false) {
        echo '<div class="notice notice-success is-dismissible"><p>Property saved successfully!</p></div>';
    } else {
        echo '<div class="notice notice-error is-dismissible"><p>Error saving property.</p></div>';
    }
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    check_admin_referer('sad_delete_property_' . $_GET['id']);
    
    $property = SAD_Database::get_property($_GET['id']);
    if ($property) {
        SAD_Database::delete_property($property->property_id);
        echo '<div class="notice notice-success is-dismissible"><p>Property deleted successfully!</p></div>';
    }
}

// Get filter parameters
$filter_account = isset($_GET['account']) ? sanitize_text_field($_GET['account']) : '';
$editing = isset($_GET['edit']) ? sanitize_text_field($_GET['edit']) : '';
$edit_property = $editing ? SAD_Database::get_property($editing) : null;

// Get available GA4 properties
$ga = SAD_Google_Analytics::get_instance();
$ga4_properties = array();
$properties_error = null;
if ($ga->is_authenticated()) {
    try {
        $properties_result = $ga->get_properties();
        if (!is_wp_error($properties_result)) {
            $ga4_properties = $properties_result;
        } else {
            $properties_error = $properties_result->get_error_message();
        }
    } catch (Exception $e) {
        $properties_error = 'Error fetching properties: ' . $e->getMessage();
        error_log('SAD: Error fetching GA4 properties: ' . $e->getMessage());
    }
}

// Get accounts and properties
$accounts = SAD_Database::get_accounts(false);
$properties = $filter_account ? SAD_Database::get_properties($filter_account, false) : SAD_Database::get_properties(null, false);

?>

<div class="wrap">
    <h1>
        <?php _e('Manage Properties', 'site-analytics-dashboard'); ?>
        <?php if (!$editing): ?>
            <a href="?page=sad-properties&action=add<?php echo $filter_account ? '&account=' . urlencode($filter_account) : ''; ?>" class="page-title-action">
                <?php _e('Add New', 'site-analytics-dashboard'); ?>
            </a>
        <?php endif; ?>
    </h1>
    
    <p class="description">
        Properties are GA4 property IDs within an account (e.g., regional properties like "Central East ATTC", "Great Lakes ATTC").
    </p>
    
    <?php if ($properties_error): ?>
        <div class="notice notice-warning">
            <p><strong>Warning:</strong> Could not fetch GA4 properties from Google. <?php echo esc_html($properties_error); ?></p>
            <p>You can still add properties by entering the GA4 Property ID manually.</p>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['action']) && $_GET['action'] === 'add' || $editing): ?>
        
        <!-- Add/Edit Form -->
        <div class="card" style="max-width: 800px;">
            <h2><?php echo $editing ? __('Edit Property', 'site-analytics-dashboard') : __('Add New Property', 'site-analytics-dashboard'); ?></h2>
            
            <form method="post" action="">
                <?php wp_nonce_field('sad_save_property'); ?>
                <input type="hidden" name="sad_save_property" value="1">
                <?php if ($edit_property): ?>
                    <input type="hidden" name="id" value="<?php echo esc_attr($edit_property->id); ?>">
                <?php endif; ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="account_id"><?php _e('Account', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <select name="account_id" id="account_id" class="regular-text" required <?php echo $edit_property ? 'disabled' : ''; ?>>
                                <option value=""><?php _e('Select an account', 'site-analytics-dashboard'); ?></option>
                                <?php foreach ($accounts as $account): ?>
                                    <option value="<?php echo esc_attr($account->account_id); ?>"
                                            <?php selected($edit_property ? $edit_property->account_id : $filter_account, $account->account_id); ?>>
                                        <?php echo esc_html($account->account_name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($edit_property): ?>
                                <input type="hidden" name="account_id" value="<?php echo esc_attr($edit_property->account_id); ?>">
                            <?php endif; ?>
                            <p class="description">
                                <?php _e('Which account does this property belong to?', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="property_id"><?php _e('Property ID', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <input type="text" 
                                   name="property_id" 
                                   id="property_id" 
                                   class="regular-text" 
                                   value="<?php echo $edit_property ? esc_attr($edit_property->property_id) : ''; ?>"
                                   <?php echo $edit_property ? 'readonly' : ''; ?>
                                   required>
                            <p class="description">
                                <?php _e('Unique identifier (e.g., central_east, great_lakes). Cannot be changed after creation.', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="property_name"><?php _e('Property Name', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <input type="text" 
                                   name="property_name" 
                                   id="property_name" 
                                   class="regular-text" 
                                   value="<?php echo $edit_property ? esc_attr($edit_property->property_name) : ''; ?>"
                                   required>
                            <p class="description">
                                <?php _e('Display name (e.g., "Central East ATTC", "Great Lakes ATTC")', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="ga4_property_id"><?php _e('GA4 Property ID', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <?php if (!empty($ga4_properties)): ?>
                                <select name="ga4_property_id" id="ga4_property_id" class="regular-text" required>
                                    <option value=""><?php _e('Select a GA4 property', 'site-analytics-dashboard'); ?></option>
                                    <?php foreach ($ga4_properties as $property): ?>
                                        <option value="<?php echo esc_attr($property['id']); ?>"
                                                <?php selected($edit_property && $edit_property->ga4_property_id === $property['id']); ?>>
                                            <?php echo esc_html($property['name'] . ' (' . $property['account'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input type="text" 
                                       name="ga4_property_id" 
                                       id="ga4_property_id" 
                                       class="regular-text" 
                                       value="<?php echo $edit_property ? esc_attr($edit_property->ga4_property_id) : ''; ?>"
                                       placeholder="123456789"
                                       required>
                            <?php endif; ?>
                            <p class="description">
                                <?php _e('Google Analytics 4 Property ID (numeric ID)', 'site-analytics-dashboard'); ?>
                                <?php if (empty($ga4_properties) && !$ga->is_authenticated()): ?>
                                    <br>
                                    <a href="<?php echo admin_url('admin.php?page=sad-settings&section=google'); ?>">
                                        <?php _e('Connect to Google Analytics to see available properties', 'site-analytics-dashboard'); ?>
                                    </a>
                                <?php endif; ?>
                            </p>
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
                                       <?php checked($edit_property ? $edit_property->active : 1, 1); ?>>
                                <?php _e('Active (include in analytics collection)', 'site-analytics-dashboard'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">
                        <?php echo $editing ? __('Update Property', 'site-analytics-dashboard') : __('Add Property', 'site-analytics-dashboard'); ?>
                    </button>
                    <a href="?page=sad-properties<?php echo $filter_account ? '&account=' . urlencode($filter_account) : ''; ?>" class="button">
                        <?php _e('Cancel', 'site-analytics-dashboard'); ?>
                    </a>
                </p>
            </form>
        </div>
        
    <?php else: ?>
        
        <!-- Filter -->
        <?php if (count($accounts) > 1): ?>
            <div class="tablenav top">
                <div class="alignleft actions">
                    <label for="filter-account" class="screen-reader-text"><?php _e('Filter by account', 'site-analytics-dashboard'); ?></label>
                    <select name="account" id="filter-account" onchange="window.location.href='?page=sad-properties&account=' + this.value;">
                        <option value=""><?php _e('All Accounts', 'site-analytics-dashboard'); ?></option>
                        <?php foreach ($accounts as $account): ?>
                            <option value="<?php echo esc_attr($account->account_id); ?>" <?php selected($filter_account, $account->account_id); ?>>
                                <?php echo esc_html($account->account_name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Properties List -->
        <?php if (empty($properties)): ?>
            <div class="notice notice-info">
                <p>
                    <?php _e('No properties configured yet.', 'site-analytics-dashboard'); ?>
                    <?php if (empty($accounts)): ?>
                        <a href="<?php echo admin_url('admin.php?page=sad-accounts&action=add'); ?>">
                            <?php _e('Create an account first', 'site-analytics-dashboard'); ?>
                        </a>
                    <?php else: ?>
                        <a href="?page=sad-properties&action=add<?php echo $filter_account ? '&account=' . urlencode($filter_account) : ''; ?>">
                            <?php _e('Add your first property', 'site-analytics-dashboard'); ?>
                        </a>
                    <?php endif; ?>
                </p>
            </div>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Property Name', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('Account', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('GA4 Property ID', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('Status', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('Actions', 'site-analytics-dashboard'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($properties as $property): ?>
                        <?php $account = SAD_Database::get_account($property->account_id); ?>
                        <tr>
                            <td><strong><?php echo esc_html($property->property_name); ?></strong></td>
                            <td><?php echo $account ? esc_html($account->account_name) : '-'; ?></td>
                            <td><code><?php echo esc_html($property->ga4_property_id); ?></code></td>
                            <td>
                                <?php if ($property->active): ?>
                                    <span class="sad-status-active"><?php _e('Active', 'site-analytics-dashboard'); ?></span>
                                <?php else: ?>
                                    <span class="sad-status-inactive"><?php _e('Inactive', 'site-analytics-dashboard'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?page=sad-properties&edit=<?php echo esc_attr($property->property_id); ?>" class="button button-small">
                                    <?php _e('Edit', 'site-analytics-dashboard'); ?>
                                </a>
                                <a href="<?php echo wp_nonce_url('?page=sad-properties&action=delete&id=' . $property->property_id, 'sad_delete_property_' . $property->property_id); ?>" 
                                   class="button button-small button-link-delete"
                                   onclick="return confirm('<?php _e('Are you sure? This will also delete associated analytics data.', 'site-analytics-dashboard'); ?>');">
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
