<?php
/**
 * Diagnostics Page
 * Shows system information and helps troubleshoot issues
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get diagnostic information
$diagnostics = array();

// Check PHP version
$diagnostics['php_version'] = array(
    'label' => 'PHP Version',
    'value' => PHP_VERSION,
    'status' => version_compare(PHP_VERSION, '7.4', '>=') ? 'success' : 'error',
    'message' => version_compare(PHP_VERSION, '7.4', '>=') ? 'OK' : 'PHP 7.4 or higher required'
);

// Check WordPress version
global $wp_version;
$diagnostics['wp_version'] = array(
    'label' => 'WordPress Version',
    'value' => $wp_version,
    'status' => version_compare($wp_version, '5.8', '>=') ? 'success' : 'error',
    'message' => version_compare($wp_version, '5.8', '>=') ? 'OK' : 'WordPress 5.8 or higher required'
);

// Check if Composer dependencies are installed
$vendor_path = SAD_PLUGIN_DIR . 'vendor/autoload.php';
$vendor_dir_exists = is_dir(SAD_PLUGIN_DIR . 'vendor');
$autoload_exists = file_exists($vendor_path);
$diagnostics['composer'] = array(
    'label' => 'Composer Dependencies',
    'value' => $autoload_exists ? 'Installed' : ($vendor_dir_exists ? 'Partial (vendor/ exists but autoload.php missing)' : 'Not Installed'),
    'status' => $autoload_exists ? 'success' : 'error',
    'message' => $autoload_exists ? 'OK' : 'Run "composer install" in: ' . SAD_PLUGIN_DIR
);

// Check if Google Client library is available
$google_client_available = class_exists('Google_Client') || class_exists('Google\\Client');
$diagnostics['google_client'] = array(
    'label' => 'Google API Client',
    'value' => $google_client_available ? 'Available' : 'Not Available',
    'status' => $google_client_available ? 'success' : 'error',
    'message' => $google_client_available ? 'OK' : 'Composer autoloader may not be loaded'
);

// Check credentials
$credentials = get_option('sad_google_credentials');
$credentials_valid = false;
if ($credentials) {
    $decoded = json_decode($credentials, true);
    $credentials_valid = ($decoded && isset($decoded['web']));
}
$diagnostics['credentials'] = array(
    'label' => 'OAuth Credentials',
    'value' => $credentials_valid ? 'Valid' : ($credentials ? 'Invalid' : 'Not Configured'),
    'status' => $credentials_valid ? 'success' : 'warning',
    'message' => $credentials_valid ? 'OK' : 'Configure in Settings'
);

// Check authentication
$ga = SAD_Google_Analytics::get_instance();
$is_authenticated = $ga->is_authenticated();
$diagnostics['authentication'] = array(
    'label' => 'Google Authorization',
    'value' => $is_authenticated ? 'Connected' : 'Not Connected',
    'status' => $is_authenticated ? 'success' : 'warning',
    'message' => $is_authenticated ? 'OK' : 'Connect in Settings'
);

// Check database tables
global $wpdb;
$tables_to_check = array(
    'sad_sites',
    'sad_analytics',
    'sad_broken_links',
    'sad_accessibility',
    'sad_search_console'
);
$tables_exist = true;
foreach ($tables_to_check as $table) {
    $table_name = $wpdb->prefix . $table;
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
        $tables_exist = false;
        break;
    }
}
$diagnostics['database'] = array(
    'label' => 'Database Tables',
    'value' => $tables_exist ? 'All Present' : 'Missing',
    'status' => $tables_exist ? 'success' : 'error',
    'message' => $tables_exist ? 'OK' : 'Deactivate and reactivate plugin'
);

// Check sites configured
$sites = SAD_Database::get_sites(false);
$diagnostics['sites'] = array(
    'label' => 'Configured Sites',
    'value' => count($sites) . ' site(s)',
    'status' => count($sites) > 0 ? 'success' : 'warning',
    'message' => count($sites) > 0 ? 'OK' : 'Add sites to monitor'
);

// Check last data fetch
$last_fetch = get_option('sad_last_analytics_fetch');
$diagnostics['last_fetch'] = array(
    'label' => 'Last Data Fetch',
    'value' => $last_fetch ? date('Y-m-d H:i:s', strtotime($last_fetch)) : 'Never',
    'status' => $last_fetch ? 'success' : 'warning',
    'message' => $last_fetch ? 'OK' : 'Click "Fetch Latest Data" on Dashboard'
);

// Check cron
$next_scheduled = wp_next_scheduled('sad_daily_analytics_fetch');
$diagnostics['cron'] = array(
    'label' => 'Scheduled Tasks',
    'value' => $next_scheduled ? 'Active (next: ' . date('Y-m-d H:i', $next_scheduled) . ')' : 'Not Scheduled',
    'status' => $next_scheduled ? 'success' : 'warning',
    'message' => $next_scheduled ? 'OK' : 'Deactivate and reactivate plugin'
);

// Check write permissions
$upload_dir = wp_upload_dir();
$diagnostics['permissions'] = array(
    'label' => 'File Permissions',
    'value' => is_writable($upload_dir['basedir']) ? 'Writable' : 'Not Writable',
    'status' => is_writable($upload_dir['basedir']) ? 'success' : 'warning',
    'message' => is_writable($upload_dir['basedir']) ? 'OK' : 'Check file permissions'
);

?>

<div class="wrap">
    <h1><?php _e('System Diagnostics', 'site-analytics-dashboard'); ?></h1>
    
    <div class="card">
        <h2>System Status</h2>
        <table class="widefat">
            <thead>
                <tr>
                    <th width="30%">Component</th>
                    <th width="30%">Status</th>
                    <th width="40%">Details</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($diagnostics as $key => $item): ?>
                    <tr>
                        <td><strong><?php echo esc_html($item['label']); ?></strong></td>
                        <td>
                            <?php if ($item['status'] === 'success'): ?>
                                <span style="color: green;">✓ <?php echo esc_html($item['value']); ?></span>
                            <?php elseif ($item['status'] === 'error'): ?>
                                <span style="color: red;">✗ <?php echo esc_html($item['value']); ?></span>
                            <?php else: ?>
                                <span style="color: orange;">⚠ <?php echo esc_html($item['value']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($item['message']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($credentials_valid): ?>
        <div class="card">
            <h2>OAuth Credentials Details</h2>
            <?php
            $decoded = json_decode($credentials, true);
            $web = $decoded['web'];
            ?>
            <table class="widefat">
                <tr>
                    <td width="30%"><strong>Client ID</strong></td>
                    <td><code><?php echo esc_html($web['client_id']); ?></code></td>
                </tr>
                <tr>
                    <td><strong>Project ID</strong></td>
                    <td><code><?php echo esc_html($web['project_id'] ?? 'N/A'); ?></code></td>
                </tr>
                <tr>
                    <td><strong>Auth URI</strong></td>
                    <td><code><?php echo esc_html($web['auth_uri'] ?? 'N/A'); ?></code></td>
                </tr>
                <tr>
                    <td><strong>Token URI</strong></td>
                    <td><code><?php echo esc_html($web['token_uri'] ?? 'N/A'); ?></code></td>
                </tr>
                <tr>
                    <td><strong>Redirect URIs</strong></td>
                    <td>
                        <?php foreach ($web['redirect_uris'] as $uri): ?>
                            <code><?php echo esc_html($uri); ?></code><br>
                        <?php endforeach; ?>
                        <?php
                        $expected = admin_url('admin.php?page=sad-settings');
                        $has_match = false;
                        foreach ($web['redirect_uris'] as $uri) {
                            if (strpos($uri, $expected) !== false) {
                                $has_match = true;
                                break;
                            }
                        }
                        ?>
                        <br>
                        <?php if ($has_match): ?>
                            <span style="color: green;">✓ Contains WordPress redirect URI</span>
                        <?php else: ?>
                            <span style="color: red;">✗ Missing WordPress redirect URI: <?php echo esc_html($expected); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <h2>Composer / Vendor Directory Check</h2>
        <table class="widefat">
            <tr>
                <td width="40%"><strong>Plugin Directory</strong></td>
                <td><code><?php echo esc_html(SAD_PLUGIN_DIR); ?></code></td>
            </tr>
            <tr>
                <td><strong>Vendor Directory Exists</strong></td>
                <td>
                    <?php if (is_dir(SAD_PLUGIN_DIR . 'vendor')): ?>
                        <span style="color: green;">✓ Yes</span>
                        <br><code><?php echo esc_html(SAD_PLUGIN_DIR . 'vendor/'); ?></code>
                    <?php else: ?>
                        <span style="color: red;">✗ No</span>
                        <br>The vendor/ directory is missing. Run "composer install" in the plugin directory.
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td><strong>Autoload File Exists</strong></td>
                <td>
                    <?php if (file_exists(SAD_PLUGIN_DIR . 'vendor/autoload.php')): ?>
                        <span style="color: green;">✓ Yes</span>
                        <br><code><?php echo esc_html(SAD_PLUGIN_DIR . 'vendor/autoload.php'); ?></code>
                    <?php else: ?>
                        <span style="color: red;">✗ No</span>
                        <br>The autoload.php file is missing. Run "composer install".
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td><strong>Google API Client Directory</strong></td>
                <td>
                    <?php if (is_dir(SAD_PLUGIN_DIR . 'vendor/google')): ?>
                        <span style="color: green;">✓ Exists</span>
                        <br><code><?php echo esc_html(SAD_PLUGIN_DIR . 'vendor/google/'); ?></code>
                    <?php else: ?>
                        <span style="color: red;">✗ Missing</span>
                        <br>The Google API client libraries are not installed.
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td><strong>Google_Client Class</strong></td>
                <td>
                    <?php if (class_exists('Google_Client')): ?>
                        <span style="color: green;">✓ Available</span>
                    <?php elseif (class_exists('Google\Client')): ?>
                        <span style="color: green;">✓ Available (namespaced)</span>
                    <?php else: ?>
                        <span style="color: red;">✗ Not Found</span>
                        <br>The Google_Client class cannot be loaded. Check that autoloader is working.
                    <?php endif; ?>
                </td>
            </tr>
        </table>
        
        <?php if (!file_exists(SAD_PLUGIN_DIR . 'vendor/autoload.php')): ?>
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 15px 0;">
                <h3 style="margin-top: 0;">📦 How to Install Composer Dependencies</h3>
                
                <p><strong>Option 1: Via SSH/Command Line</strong></p>
                <pre style="background: #f0f0f0; padding: 10px; overflow-x: auto;">cd <?php echo esc_html(SAD_PLUGIN_DIR); ?>

composer install</pre>
                
                <p><strong>Option 2: Install Locally and Upload</strong></p>
                <ol>
                    <li>Download the plugin folder to your computer</li>
                    <li>Open terminal/command prompt in that folder</li>
                    <li>Run: <code>composer install</code></li>
                    <li>Upload the entire folder (including the new vendor/ directory) back to the server via FTP</li>
                    <li>Make sure to replace all files</li>
                </ol>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="card">
        <h2>Quick Actions</h2>
        <p>
            <a href="<?php echo admin_url('admin.php?page=sad-settings&section=google'); ?>" class="button button-primary">
                Go to Settings
            </a>
            <a href="<?php echo admin_url('admin.php?page=sad-dashboard'); ?>" class="button">
                Go to Dashboard
            </a>
            <a href="<?php echo admin_url('admin.php?page=sad-sites'); ?>" class="button">
                Manage Sites
            </a>
        </p>
    </div>
    
    <div class="card">
        <h2>Server Information</h2>
        <table class="widefat">
            <tr>
                <td width="30%"><strong>PHP Version</strong></td>
                <td><?php echo PHP_VERSION; ?></td>
            </tr>
            <tr>
                <td><strong>WordPress Version</strong></td>
                <td><?php echo $wp_version; ?></td>
            </tr>
            <tr>
                <td><strong>Plugin Version</strong></td>
                <td><?php echo SAD_VERSION; ?></td>
            </tr>
            <tr>
                <td><strong>Plugin Directory</strong></td>
                <td><code><?php echo SAD_PLUGIN_DIR; ?></code></td>
            </tr>
            <tr>
                <td><strong>Site URL</strong></td>
                <td><?php echo site_url(); ?></td>
            </tr>
            <tr>
                <td><strong>Admin URL</strong></td>
                <td><?php echo admin_url(); ?></td>
            </tr>
        </table>
    </div>
</div>
