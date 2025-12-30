<?php
/**
 * Settings Handler
 * Manages plugin settings and Google OAuth
 */

if (!defined('ABSPATH')) {
    exit;
}

class SAD_Settings {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_oauth_callback'));
        
        // Register admin-post handlers
        add_action('admin_post_sad_save_credentials', array($this, 'save_credentials'));
        add_action('admin_post_sad_disconnect_google', array($this, 'disconnect_google'));
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('sad_settings', 'sad_google_credentials');
        register_setting('sad_settings', 'sad_scan_frequency');
    }
    
    /**
     * Handle OAuth callback
     */
    public function handle_oauth_callback() {
        if (!isset($_GET['code']) || !isset($_GET['page']) || $_GET['page'] !== 'sad-settings') {
            return;
        }
        
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $code = sanitize_text_field($_GET['code']);
        $redirect_uri = admin_url('admin.php?page=sad-settings');
        
        $ga = SAD_Google_Analytics::get_instance();
        $result = $ga->handle_oauth_callback($code, $redirect_uri);
        
        if (is_wp_error($result)) {
            add_settings_error('sad_settings', 'oauth_error', $result->get_error_message(), 'error');
        } else {
            add_settings_error('sad_settings', 'oauth_success', 'Successfully connected to Google Analytics!', 'success');
        }
        
        // Redirect to remove code from URL
        wp_redirect(admin_url('admin.php?page=sad-settings&section=google'));
        exit;
    }
    
    /**
     * Save Google API credentials
     */
    public function save_credentials() {
        // Debug logging
        error_log('SAD: save_credentials called');
        
        // Verify nonce
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'sad_save_credentials')) {
            error_log('SAD: Nonce verification failed');
            wp_die('Security check failed. Please try again.');
        }
        
        if (!current_user_can('manage_options')) {
            error_log('SAD: User lacks permissions');
            wp_die('Unauthorized - You do not have permission to perform this action.');
        }
        
        if (!isset($_POST['sad_google_credentials'])) {
            error_log('SAD: No credentials in POST data');
            wp_die('No credentials provided.');
        }
        
        $credentials = stripslashes($_POST['sad_google_credentials']);
        error_log('SAD: Credentials length: ' . strlen($credentials));
        
        // Validate JSON
        $decoded = json_decode($credentials, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error_msg = 'Invalid JSON format: ' . json_last_error_msg();
            error_log('SAD: ' . $error_msg);
            add_settings_error('sad_settings', 'invalid_json', $error_msg, 'error');
            set_transient('sad_settings_errors', get_settings_errors(), 30);
            wp_redirect(admin_url('admin.php?page=sad-settings&section=google&error=json'));
            exit;
        }
        
        // Validate structure
        $validation_errors = $this->validate_credentials_structure($decoded);
        if (!empty($validation_errors)) {
            error_log('SAD: Validation errors: ' . print_r($validation_errors, true));
            foreach ($validation_errors as $error) {
                add_settings_error('sad_settings', 'validation_error', $error, 'error');
            }
            set_transient('sad_settings_errors', get_settings_errors(), 30);
            wp_redirect(admin_url('admin.php?page=sad-settings&section=google&error=validation'));
            exit;
        }
        
        update_option('sad_google_credentials', $credentials);
        error_log('SAD: Credentials saved successfully');
        add_settings_error('sad_settings', 'credentials_saved', 'Credentials saved successfully! You can now connect to Google Analytics.', 'success');
        set_transient('sad_settings_errors', get_settings_errors(), 30);
        
        wp_redirect(admin_url('admin.php?page=sad-settings&section=google&success=1'));
        exit;
    }
    
    /**
     * Validate credentials JSON structure
     */
    private function validate_credentials_structure($decoded) {
        $errors = array();
        
        // Check if it's a web application credential
        if (!isset($decoded['web'])) {
            $errors[] = 'Invalid credential type. Please make sure you created an "OAuth client ID" of type "Web application", not a Service Account or API Key.';
            return $errors;
        }
        
        $web = $decoded['web'];
        
        // Check required fields
        if (empty($web['client_id'])) {
            $errors[] = 'Missing client_id in credentials.';
        }
        
        if (empty($web['client_secret'])) {
            $errors[] = 'Missing client_secret in credentials.';
        }
        
        if (empty($web['redirect_uris']) || !is_array($web['redirect_uris'])) {
            $errors[] = 'Missing or invalid redirect_uris in credentials.';
        }
        
        // Check if redirect URI matches our WordPress admin URL
        $our_redirect_uri = admin_url('admin.php?page=sad-settings');
        if (!empty($web['redirect_uris'])) {
            $has_match = false;
            foreach ($web['redirect_uris'] as $uri) {
                if (strpos($uri, admin_url('admin.php?page=sad-settings')) !== false) {
                    $has_match = true;
                    break;
                }
            }
            
            if (!$has_match) {
                $errors[] = 'The redirect URI in your Google credentials does not match your WordPress admin URL. Expected: ' . $our_redirect_uri . '. Found: ' . implode(', ', $web['redirect_uris']);
            }
        }
        
        return $errors;
    }
    
    /**
     * Disconnect Google account
     */
    public function disconnect_google() {
        check_admin_referer('sad_disconnect_google');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $ga = SAD_Google_Analytics::get_instance();
        $ga->disconnect();
        
        add_settings_error('sad_settings', 'disconnected', 'Disconnected from Google Analytics', 'success');
        set_transient('sad_settings_errors', get_settings_errors(), 30);
        
        wp_redirect(admin_url('admin.php?page=sad-settings&section=google'));
        exit;
    }
    
    /**
     * Render settings page
     */
    public function render() {
        $active_section = isset($_GET['section']) ? sanitize_text_field($_GET['section']) : 'google';
        
        // Get any stored errors
        $errors = get_transient('sad_settings_errors');
        if ($errors) {
            delete_transient('sad_settings_errors');
            foreach ($errors as $error) {
                ?>
                <div class="notice notice-<?php echo esc_attr($error['type']); ?> is-dismissible">
                    <p><?php echo esc_html($error['message']); ?></p>
                </div>
                <?php
            }
        }
        ?>
        
        <div class="wrap">
            <h1><?php _e('Analytics Dashboard Settings', 'site-analytics-dashboard'); ?></h1>
            
            <nav class="nav-tab-wrapper">
                <a href="?page=sad-settings&section=google" class="nav-tab <?php echo $active_section === 'google' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Google API', 'site-analytics-dashboard'); ?>
                </a>
                <a href="?page=sad-settings&section=general" class="nav-tab <?php echo $active_section === 'general' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('General', 'site-analytics-dashboard'); ?>
                </a>
            </nav>
            
            <div class="tab-content">
                <?php
                if ($active_section === 'google') {
                    $this->render_google_section();
                } else {
                    $this->render_general_section();
                }
                ?>
            </div>
        </div>
        
        <?php
    }
    
    /**
     * Render Google API section
     */
    private function render_google_section() {
        $ga = SAD_Google_Analytics::get_instance();
        $is_authenticated = $ga->is_authenticated();
        $credentials = get_option('sad_google_credentials');
        
        // Validate credentials if they exist
        $credentials_valid = false;
        $validation_details = array();
        if ($credentials) {
            $decoded = json_decode($credentials, true);
            if ($decoded && isset($decoded['web'])) {
                $credentials_valid = true;
                $validation_details = $decoded['web'];
            }
        }
        ?>
        
        <div class="sad-settings-section">
            <h2><?php _e('Google Analytics 4 & Search Console', 'site-analytics-dashboard'); ?></h2>
            
            <!-- Setup Status -->
            <div class="card sad-setup-status">
                <h3><?php _e('Setup Status', 'site-analytics-dashboard'); ?></h3>
                <table class="widefat">
                    <tr>
                        <td><strong>1. Credentials Uploaded</strong></td>
                        <td>
                            <?php if ($credentials_valid): ?>
                                <span style="color: green;">✓ Valid</span>
                            <?php else: ?>
                                <span style="color: red;">✗ Missing or Invalid</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>2. Google Authorization</strong></td>
                        <td>
                            <?php if ($is_authenticated): ?>
                                <span style="color: green;">✓ Connected</span>
                            <?php else: ?>
                                <span style="color: orange;">⚠ Not Connected</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Required Redirect URI</strong></td>
                        <td>
                            <code style="background: #f0f0f0; padding: 4px 8px; display: inline-block;">
                                <?php echo esc_url(admin_url('admin.php?page=sad-settings')); ?>
                            </code>
                            <button type="button" class="button button-small" onclick="navigator.clipboard.writeText('<?php echo esc_js(admin_url('admin.php?page=sad-settings')); ?>'); alert('Copied to clipboard!');">
                                Copy
                            </button>
                        </td>
                    </tr>
                </table>
            </div>
            
            <?php if (!$is_authenticated): ?>
                
                <div class="card">
                    <h3><?php _e('Step 1: Create Google API Credentials', 'site-analytics-dashboard'); ?></h3>
                    <p><?php _e('Follow these steps carefully to create OAuth credentials:', 'site-analytics-dashboard'); ?></p>
                    
                    <div style="background: #f0f0f0; padding: 15px; border-left: 4px solid #2271b1; margin: 15px 0;">
                        <strong>⚠ Important:</strong> You must create an <strong>OAuth Client ID</strong> of type <strong>Web application</strong>, 
                        NOT a Service Account or API Key.
                    </div>
                    
                    <ol style="line-height: 1.8;">
                        <li>
                            Go to <a href="https://console.cloud.google.com/" target="_blank"><strong>Google Cloud Console</strong></a>
                        </li>
                        <li>
                            Create a new project or select an existing one
                        </li>
                        <li>
                            In the left menu, go to: <strong>APIs & Services → Library</strong><br>
                            Enable these APIs:
                            <ul style="margin: 5px 0 10px 20px;">
                                <li>Google Analytics Data API</li>
                                <li>Google Analytics Admin API</li>
                            </ul>
                        </li>
                        <li>
                            Go to: <strong>APIs & Services → Credentials</strong>
                        </li>
                        <li>
                            Click <strong>"+ CREATE CREDENTIALS"</strong> → Select <strong>"OAuth client ID"</strong>
                        </li>
                        <li>
                            If prompted, configure the OAuth consent screen first (External user type is fine)
                        </li>
                        <li>
                            For Application type, select: <strong>"Web application"</strong>
                        </li>
                        <li>
                            Name it: <code>Site Analytics Dashboard</code>
                        </li>
                        <li>
                            Under <strong>"Authorized redirect URIs"</strong>, click "Add URI" and paste:<br>
                            <code style="background: #ffeb3b; padding: 4px 8px; display: inline-block; margin: 5px 0;">
                                <?php echo esc_url(admin_url('admin.php?page=sad-settings')); ?>
                            </code>
                            <button type="button" class="button button-small" onclick="navigator.clipboard.writeText('<?php echo esc_js(admin_url('admin.php?page=sad-settings')); ?>'); alert('Copied!');">
                                Copy URI
                            </button>
                        </li>
                        <li>
                            Click <strong>"CREATE"</strong>
                        </li>
                        <li>
                            In the popup, click <strong>"DOWNLOAD JSON"</strong>
                        </li>
                    </ol>
                </div>
                
                <div class="card">
                    <h3><?php _e('Step 2: Upload Credentials JSON', 'site-analytics-dashboard'); ?></h3>
                    <p><?php _e('Open the downloaded JSON file and paste its entire contents below:', 'site-analytics-dashboard'); ?></p>
                    
                    <?php if ($credentials_valid): ?>
                        <div class="notice notice-success inline" style="margin: 15px 0;">
                            <p><strong>✓ Valid credentials detected</strong></p>
                            <ul style="margin: 5px 0 0 20px;">
                                <li>Client ID: <code><?php echo esc_html(substr($validation_details['client_id'], 0, 30)); ?>...</code></li>
                                <li>Redirect URIs: 
                                    <?php foreach ($validation_details['redirect_uris'] as $uri): ?>
                                        <br><code><?php echo esc_html($uri); ?></code>
                                    <?php endforeach; ?>
                                </li>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                        <input type="hidden" name="action" value="sad_save_credentials">
                        <?php wp_nonce_field('sad_save_credentials'); ?>
                        
                        <p>
                            <label for="sad_google_credentials">
                                <strong><?php _e('Paste credentials JSON:', 'site-analytics-dashboard'); ?></strong>
                            </label>
                        </p>
                        <textarea 
                            name="sad_google_credentials" 
                            id="sad_google_credentials" 
                            rows="10" 
                            cols="80" 
                            class="large-text code"
                            placeholder='{"web":{"client_id":"...","client_secret":"...","redirect_uris":["..."]}}'><?php echo esc_textarea($credentials); ?></textarea>
                        
                        <p>
                            <button type="submit" class="button button-primary">
                                <?php _e('Validate & Save Credentials', 'site-analytics-dashboard'); ?>
                            </button>
                        </p>
                    </form>
                </div>
                
                <?php if ($credentials_valid): ?>
                    <div class="card">
                        <h3><?php _e('Step 3: Authorize Access', 'site-analytics-dashboard'); ?></h3>
                        <p><?php _e('Your credentials are valid! Now click the button below to authorize this plugin to access your Google Analytics data.', 'site-analytics-dashboard'); ?></p>
                        
                        <?php
                        $auth_url = $ga->get_auth_url(admin_url('admin.php?page=sad-settings'));
                        if (!is_wp_error($auth_url)):
                        ?>
                            <a href="<?php echo esc_url($auth_url); ?>" class="button button-primary button-large">
                                <?php _e('🔗 Connect to Google Analytics', 'site-analytics-dashboard'); ?>
                            </a>
                            
                            <div style="background: #e7f3ff; padding: 15px; border-left: 4px solid #2196f3; margin: 15px 0;">
                                <strong>What happens next:</strong>
                                <ol style="margin: 10px 0 0 20px;">
                                    <li>You'll be redirected to Google's authorization page</li>
                                    <li>Sign in with your Google account</li>
                                    <li>Review and approve the permissions</li>
                                    <li>You'll be redirected back here automatically</li>
                                </ol>
                            </div>
                        <?php else: ?>
                            <div class="notice notice-error inline">
                                <p><strong>Error generating authorization URL:</strong></p>
                                <p><?php echo esc_html($auth_url->get_error_message()); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                
                <div class="card" style="border-left: 4px solid #00a32a;">
                    <h3 style="color: #00a32a;"><?php _e('✓ Successfully Connected to Google Analytics', 'site-analytics-dashboard'); ?></h3>
                    <p><?php _e('The plugin is authorized and will automatically fetch data from your configured GA4 properties.', 'site-analytics-dashboard'); ?></p>
                    
                    <?php if ($credentials_valid && isset($validation_details['client_id'])): ?>
                        <p>
                            <strong>Connected with Client ID:</strong><br>
                            <code><?php echo esc_html($validation_details['client_id']); ?></code>
                        </p>
                    <?php endif; ?>
                    
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top: 15px;">
                        <input type="hidden" name="action" value="sad_disconnect_google">
                        <?php wp_nonce_field('sad_disconnect_google'); ?>
                        
                        <button type="submit" class="button button-secondary" onclick="return confirm('Are you sure you want to disconnect from Google Analytics?');">
                            <?php _e('Disconnect', 'site-analytics-dashboard'); ?>
                        </button>
                    </form>
                </div>
                
            <?php endif; ?>
            
            <!-- Troubleshooting -->
            <div class="card">
                <h3><?php _e('Troubleshooting', 'site-analytics-dashboard'); ?></h3>
                <details>
                    <summary style="cursor: pointer; font-weight: 600; padding: 10px 0;"><strong>Common Issues & Solutions</strong></summary>
                    <div style="padding: 10px 0;">
                        <h4>❌ "redirect_uri_mismatch" error</h4>
                        <p><strong>Solution:</strong> The redirect URI in your Google Console must <em>exactly</em> match:<br>
                        <code style="background: #f0f0f0; padding: 4px;"><?php echo esc_url(admin_url('admin.php?page=sad-settings')); ?></code></p>
                        <p>Check for differences in http/https, www/non-www, or trailing slashes.</p>
                        
                        <h4>❌ "Invalid JSON format" error</h4>
                        <p><strong>Solution:</strong> Make sure you're copying the ENTIRE contents of the JSON file, including the opening { and closing }.</p>
                        
                        <h4>❌ "Invalid credential type" error</h4>
                        <p><strong>Solution:</strong> You need OAuth Client ID (Web application), not Service Account or API Key.</p>
                        
                        <h4>❌ Blank page after clicking "Connect"</h4>
                        <p><strong>Solution:</strong> Check your browser's JavaScript console for errors. Make sure you've enabled the Analytics APIs in Google Cloud Console.</p>
                    </div>
                </details>
            </div>
        </div>
        
        <?php
    }
    
    /**
     * Render general section
     */
    private function render_general_section() {
        ?>
        
        <form method="post" action="options.php">
            <?php settings_fields('sad_settings'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="sad_scan_frequency"><?php _e('Scan Frequency', 'site-analytics-dashboard'); ?></label>
                    </th>
                    <td>
                        <select name="sad_scan_frequency" id="sad_scan_frequency">
                            <option value="daily" <?php selected(get_option('sad_scan_frequency', 'daily'), 'daily'); ?>>
                                <?php _e('Daily', 'site-analytics-dashboard'); ?>
                            </option>
                            <option value="weekly" <?php selected(get_option('sad_scan_frequency'), 'weekly'); ?>>
                                <?php _e('Weekly', 'site-analytics-dashboard'); ?>
                            </option>
                        </select>
                        <p class="description">
                            <?php _e('How often should the plugin check for broken links and accessibility issues?', 'site-analytics-dashboard'); ?>
                        </p>
                    </td>
                </tr>
            </table>
            
            <?php submit_button(); ?>
        </form>
        
        <?php
    }
}
