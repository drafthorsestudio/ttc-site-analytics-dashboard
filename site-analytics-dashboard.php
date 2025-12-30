<?php
/**
 * Plugin Name: Site Analytics Dashboard
 * Plugin URI: https://yoursite.com
 * Description: Centralized dashboard for monitoring multiple sites - analytics, 404s, broken links, and 508 compliance
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yoursite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: site-analytics-dashboard
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SAD_VERSION', '1.0.0');
define('SAD_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SAD_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SAD_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Load Composer autoloader
if (file_exists(SAD_PLUGIN_DIR . 'vendor/autoload.php')) {
    require_once SAD_PLUGIN_DIR . 'vendor/autoload.php';
}

/**
 * Main Plugin Class
 */
class Site_Analytics_Dashboard {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Load required files
     */
    private function load_dependencies() {
        // Core includes
        require_once SAD_PLUGIN_DIR . 'includes/class-sad-database.php';
        require_once SAD_PLUGIN_DIR . 'includes/class-sad-google-analytics.php';
        require_once SAD_PLUGIN_DIR . 'includes/class-sad-search-console.php';
        require_once SAD_PLUGIN_DIR . 'includes/class-sad-link-checker.php';
        require_once SAD_PLUGIN_DIR . 'includes/class-sad-accessibility.php';
        require_once SAD_PLUGIN_DIR . 'includes/class-sad-cron.php';
        
        // Admin includes
        if (is_admin()) {
            require_once SAD_PLUGIN_DIR . 'admin/class-sad-admin.php';
            require_once SAD_PLUGIN_DIR . 'admin/class-sad-settings.php';
            require_once SAD_PLUGIN_DIR . 'admin/class-sad-dashboard.php';
        }
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'init'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Initialize database
        SAD_Database::get_instance();
        
        // Initialize settings (must be early for admin-post handlers)
        if (is_admin()) {
            SAD_Settings::get_instance();
        }
        
        // Initialize admin
        if (is_admin()) {
            SAD_Admin::get_instance();
        }
        
        // Initialize cron jobs
        SAD_Cron::get_instance();
    }
    
    /**
     * Activation hook
     */
    public function activate() {
        // Create database tables
        SAD_Database::create_tables();
        
        // Schedule cron jobs
        SAD_Cron::schedule_events();
        
        // Set default options
        $this->set_default_options();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Deactivation hook
     */
    public function deactivate() {
        // Clear scheduled cron jobs
        SAD_Cron::clear_scheduled_events();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Set default options
     */
    private function set_default_options() {
        $defaults = array(
            'sad_version' => SAD_VERSION,
            'sad_sites' => array(),
            'sad_google_credentials' => '',
            'sad_scan_frequency' => 'daily',
        );
        
        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
    }
}

/**
 * Initialize the plugin
 */
function sad_init() {
    return Site_Analytics_Dashboard::get_instance();
}

// Start the plugin
sad_init();
