<?php
/**
 * Admin Handler
 * Manages admin menu and pages
 */

if (!defined('ABSPATH')) {
    exit;
}

class SAD_Admin {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Main menu page
        add_menu_page(
            __('Analytics Dashboard', 'site-analytics-dashboard'),
            __('Analytics Dashboard', 'site-analytics-dashboard'),
            'manage_options',
            'sad-dashboard',
            array($this, 'render_dashboard_page'),
            'dashicons-chart-line',
            30
        );
        
        // Dashboard submenu
        add_submenu_page(
            'sad-dashboard',
            __('Dashboard', 'site-analytics-dashboard'),
            __('Dashboard', 'site-analytics-dashboard'),
            'manage_options',
            'sad-dashboard',
            array($this, 'render_dashboard_page')
        );
        
        // Accounts submenu
        add_submenu_page(
            'sad-dashboard',
            __('Accounts', 'site-analytics-dashboard'),
            __('Accounts', 'site-analytics-dashboard'),
            'manage_options',
            'sad-accounts',
            array($this, 'render_accounts_page')
        );
        
        // Properties submenu
        add_submenu_page(
            'sad-dashboard',
            __('Properties', 'site-analytics-dashboard'),
            __('Properties', 'site-analytics-dashboard'),
            'manage_options',
            'sad-properties',
            array($this, 'render_properties_page')
        );
        
        // Settings submenu
        add_submenu_page(
            'sad-dashboard',
            __('Settings', 'site-analytics-dashboard'),
            __('Settings', 'site-analytics-dashboard'),
            'manage_options',
            'sad-settings',
            array($this, 'render_settings_page')
        );
        
        // Diagnostics submenu
        add_submenu_page(
            'sad-dashboard',
            __('Diagnostics', 'site-analytics-dashboard'),
            __('Diagnostics', 'site-analytics-dashboard'),
            'manage_options',
            'sad-diagnostics',
            array($this, 'render_diagnostics_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_scripts($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'sad-') === false) {
            return;
        }
        
        // Enqueue Chart.js for visualizations
        wp_enqueue_script(
            'chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
            array(),
            '4.4.0',
            true
        );
        
        // Enqueue admin styles
        wp_enqueue_style(
            'sad-admin-styles',
            SAD_PLUGIN_URL . 'admin/css/admin-styles.css',
            array(),
            SAD_VERSION
        );
        
        // Enqueue admin scripts
        wp_enqueue_script(
            'sad-admin-scripts',
            SAD_PLUGIN_URL . 'admin/js/admin-scripts.js',
            array('jquery', 'chartjs'),
            SAD_VERSION,
            true
        );
        
        // Localize script with AJAX URL and nonce
        wp_localize_script('sad-admin-scripts', 'sadAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('sad_ajax_nonce')
        ));
    }
    
    /**
     * Render dashboard page
     */
    public function render_dashboard_page() {
        $dashboard = SAD_Dashboard::get_instance();
        $dashboard->render();
    }
    
    /**
     * Render accounts page
     */
    public function render_accounts_page() {
        include SAD_PLUGIN_DIR . 'admin/views/accounts.php';
    }
    
    /**
     * Render properties page
     */
    public function render_properties_page() {
        include SAD_PLUGIN_DIR . 'admin/views/properties.php';
    }
    
    /**
     * Render sites page (deprecated, redirects to accounts)
     */
    public function render_sites_page() {
        wp_redirect(admin_url('admin.php?page=sad-accounts'));
        exit;
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        $settings = SAD_Settings::get_instance();
        $settings->render();
    }
    
    /**
     * Render diagnostics page
     */
    public function render_diagnostics_page() {
        include SAD_PLUGIN_DIR . 'admin/views/diagnostics.php';
    }
}
