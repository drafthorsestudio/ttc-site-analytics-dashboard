<?php
/**
 * Plugin Name: TTC Site Analytics Dashboard
 * Plugin URI: https://kcwebprogrammers.com
 * Description: Centralized dashboard for monitoring ATTC and PTTC sites - analytics by center, 404s, broken links, and 508 compliance
 * Version: 1.1.0
 * Author: KC Web Programmers
 * Author URI: https://kcwebprogrammers.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ttc-analytics
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TTC_VERSION', '1.1.0');
define('TTC_DIR', plugin_dir_path(__FILE__));
define('TTC_URL', plugin_dir_url(__FILE__));
define('TTC_BASENAME', plugin_basename(__FILE__));

// Load Composer autoloader
if (file_exists(TTC_DIR . 'vendor/autoload.php')) {
    require_once TTC_DIR . 'vendor/autoload.php';
}

/**
 * Main Plugin Class
 */
class TTC_Site_Analytics_Dashboard {
    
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
        require_once TTC_DIR . 'includes/class-database.php';
        require_once TTC_DIR . 'includes/class-google-analytics.php';
        require_once TTC_DIR . 'includes/class-search-console.php';
        require_once TTC_DIR . 'includes/class-link-checker.php';
        require_once TTC_DIR . 'includes/class-accessibility.php';
        require_once TTC_DIR . 'includes/class-cron.php';
        require_once TTC_DIR . 'includes/class-site-scanner.php';
        
        // Admin includes
        if (is_admin()) {
            require_once TTC_DIR . 'admin/class-admin.php';
            require_once TTC_DIR . 'admin/class-settings.php';
            require_once TTC_DIR . 'admin/class-dashboard.php';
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
        TTC_Database::get_instance();
        
        // Initialize settings (must be early for admin-post handlers)
        if (is_admin()) {
            TTC_Settings::get_instance();
        }
        
        // Initialize admin
        if (is_admin()) {
            TTC_Admin::get_instance();
            // Initialize dashboard to register AJAX handlers
            TTC_Dashboard::get_instance();
            // Initialize scanner to register AJAX handlers
            TTC_Site_Scanner::get_instance();
        }
        
        // Initialize cron jobs
        TTC_Cron::get_instance();
    }
    
    /**
     * Activation hook
     */
    public function activate() {
        // Create database tables
        TTC_Database::create_tables();
        
        // Schedule cron jobs
        TTC_Cron::schedule_events();
        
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
        TTC_Cron::clear_scheduled_events();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Set default options
     */
    private function set_default_options() {
        $defaults = array(
            'ttc_version' => TTC_VERSION,
            'ttc_google_credentials' => '',
            'ttc_scan_frequency' => 'daily',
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
function ttc_analytics_init() {
    return TTC_Site_Analytics_Dashboard::get_instance();
}

// Start the plugin
ttc_analytics_init();
