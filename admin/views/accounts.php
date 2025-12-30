<?php
/**
 * Accounts Management Page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Handle form submissions
if (isset($_POST['sad_save_account'])) {
    check_admin_referer('sad_save_account');
    
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }
    
    $account_data = array(
        'account_id' => sanitize_text_field($_POST['account_id']),
        'account_name' => sanitize_text_field($_POST['account_name']),
        'website_url' => esc_url_raw($_POST['website_url']),
        'search_console_url' => esc_url_raw($_POST['search_console_url']),
        'scan_frequency' => sanitize_text_field($_POST['scan_frequency']),
        'active' => isset($_POST['active']) ? 1 : 0
    );
    
    if (isset($_POST['id']) && $_POST['id']) {
        $account_data['id'] = intval($_POST['id']);
    }
    
    $result = SAD_Database::save_account($account_data);
    
    if ($result !== false) {
        echo '<div class="notice notice-success is-dismissible"><p>Account saved successfully!</p></div>';
    } else {
        echo '<div class="notice notice-error is-dismissible"><p>Error saving account.</p></div>';
    }
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    check_admin_referer('sad_delete_account_' . $_GET['id']);
    
    $account = SAD_Database::get_account($_GET['id']);
    if ($account) {
        SAD_Database::delete_account($account->account_id);
        echo '<div class="notice notice-success is-dismissible"><p>Account deleted successfully!</p></div>';
    }
}

$accounts = SAD_Database::get_accounts(false);
$editing = isset($_GET['edit']) ? sanitize_text_field($_GET['edit']) : '';
$edit_account = $editing ? SAD_Database::get_account($editing) : null;

?>

<div class="wrap">
    <h1>
        <?php _e('Manage Accounts', 'site-analytics-dashboard'); ?>
        <?php if (!$editing): ?>
            <a href="?page=sad-accounts&action=add" class="page-title-action">
                <?php _e('Add New', 'site-analytics-dashboard'); ?>
            </a>
        <?php endif; ?>
    </h1>
    
    <p class="description">
        An account represents a website/organization. Each account can have multiple GA4 properties (e.g., regional properties).
    </p>
    
    <?php if (isset($_GET['action']) && $_GET['action'] === 'add' || $editing): ?>
        
        <!-- Add/Edit Form -->
        <div class="card" style="max-width: 800px;">
            <h2><?php echo $editing ? __('Edit Account', 'site-analytics-dashboard') : __('Add New Account', 'site-analytics-dashboard'); ?></h2>
            
            <form method="post" action="">
                <?php wp_nonce_field('sad_save_account'); ?>
                <input type="hidden" name="sad_save_account" value="1">
                <?php if ($edit_account): ?>
                    <input type="hidden" name="id" value="<?php echo esc_attr($edit_account->id); ?>">
                <?php endif; ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="account_id"><?php _e('Account ID', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <input type="text" 
                                   name="account_id" 
                                   id="account_id" 
                                   class="regular-text" 
                                   value="<?php echo $edit_account ? esc_attr($edit_account->account_id) : ''; ?>"
                                   <?php echo $edit_account ? 'readonly' : ''; ?>
                                   required>
                            <p class="description">
                                <?php _e('Unique identifier (e.g., attc, pttc). Cannot be changed after creation.', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="account_name"><?php _e('Account Name', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <input type="text" 
                                   name="account_name" 
                                   id="account_name" 
                                   class="regular-text" 
                                   value="<?php echo $edit_account ? esc_attr($edit_account->account_name) : ''; ?>"
                                   required>
                            <p class="description">
                                <?php _e('Display name (e.g., "ATTC Network", "PTTC Network")', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="website_url"><?php _e('Website URL', 'site-analytics-dashboard'); ?> *</label>
                        </th>
                        <td>
                            <input type="url" 
                                   name="website_url" 
                                   id="website_url" 
                                   class="regular-text" 
                                   value="<?php echo $edit_account ? esc_url($edit_account->website_url) : ''; ?>"
                                   placeholder="https://example.com"
                                   required>
                            <p class="description">
                                <?php _e('Full URL of the website to monitor (for 404s, accessibility, broken links)', 'site-analytics-dashboard'); ?>
                            </p>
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
                                   value="<?php echo $edit_account ? esc_url($edit_account->search_console_url) : ''; ?>"
                                   placeholder="sc-domain:example.com or https://example.com">
                            <p class="description">
                                <?php _e('Google Search Console property URL (Phase 2)', 'site-analytics-dashboard'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="scan_frequency"><?php _e('Scan Frequency', 'site-analytics-dashboard'); ?></label>
                        </th>
                        <td>
                            <select name="scan_frequency" id="scan_frequency">
                                <option value="daily" <?php selected($edit_account ? $edit_account->scan_frequency : 'daily', 'daily'); ?>>
                                    <?php _e('Daily', 'site-analytics-dashboard'); ?>
                                </option>
                                <option value="weekly" <?php selected($edit_account ? $edit_account->scan_frequency : '', 'weekly'); ?>>
                                    <?php _e('Weekly', 'site-analytics-dashboard'); ?>
                                </option>
                            </select>
                            <p class="description">
                                <?php _e('How often to scan for broken links and accessibility issues', 'site-analytics-dashboard'); ?>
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
                                       <?php checked($edit_account ? $edit_account->active : 1, 1); ?>>
                                <?php _e('Active (include in monitoring)', 'site-analytics-dashboard'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">
                        <?php echo $editing ? __('Update Account', 'site-analytics-dashboard') : __('Add Account', 'site-analytics-dashboard'); ?>
                    </button>
                    <a href="?page=sad-accounts" class="button">
                        <?php _e('Cancel', 'site-analytics-dashboard'); ?>
                    </a>
                </p>
            </form>
        </div>
        
    <?php else: ?>
        
        <!-- Accounts List -->
        <?php if (empty($accounts)): ?>
            <div class="notice notice-info">
                <p><?php _e('No accounts configured yet. Add your first account to get started.', 'site-analytics-dashboard'); ?></p>
            </div>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Account Name', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('Website URL', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('Properties', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('Status', 'site-analytics-dashboard'); ?></th>
                        <th><?php _e('Actions', 'site-analytics-dashboard'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $account): ?>
                        <?php
                        $properties = SAD_Database::get_properties($account->account_id);
                        $property_count = count($properties);
                        ?>
                        <tr>
                            <td><strong><?php echo esc_html($account->account_name); ?></strong></td>
                            <td>
                                <a href="<?php echo esc_url($account->website_url); ?>" target="_blank">
                                    <?php echo esc_html($account->website_url); ?>
                                </a>
                            </td>
                            <td>
                                <?php echo $property_count; ?> 
                                <?php echo $property_count === 1 ? 'property' : 'properties'; ?>
                                <?php if ($property_count > 0): ?>
                                    <br><a href="<?php echo admin_url('admin.php?page=sad-properties&account=' . urlencode($account->account_id)); ?>">
                                        View properties
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($account->active): ?>
                                    <span class="sad-status-active"><?php _e('Active', 'site-analytics-dashboard'); ?></span>
                                <?php else: ?>
                                    <span class="sad-status-inactive"><?php _e('Inactive', 'site-analytics-dashboard'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?page=sad-accounts&edit=<?php echo esc_attr($account->account_id); ?>" class="button button-small">
                                    <?php _e('Edit', 'site-analytics-dashboard'); ?>
                                </a>
                                <a href="<?php echo wp_nonce_url('?page=sad-accounts&action=delete&id=' . $account->account_id, 'sad_delete_account_' . $account->account_id); ?>" 
                                   class="button button-small button-link-delete"
                                   onclick="return confirm('<?php _e('Are you sure? This will also delete all associated properties and data.', 'site-analytics-dashboard'); ?>');">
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
