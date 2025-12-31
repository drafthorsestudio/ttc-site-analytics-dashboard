<?php
/**
 * Admin Handler
 * Manages admin menu and pages
 */

if (!defined('ABSPATH')) {
    exit;
}

class TTC_Admin {
    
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
            __('TTC Analytics', 'ttc-analytics'),
            __('TTC Analytics', 'ttc-analytics'),
            'manage_options',
            'ttc-analytics',
            array($this, 'render_analytics_page'),
            'dashicons-chart-line',
            30
        );
        
        // Analytics submenu
        add_submenu_page(
            'ttc-analytics',
            __('Analytics', 'ttc-analytics'),
            __('Analytics', 'ttc-analytics'),
            'manage_options',
            'ttc-analytics',
            array($this, 'render_analytics_page')
        );
        
        // Site Health submenu
        add_submenu_page(
            'ttc-analytics',
            __('Site Health', 'ttc-analytics'),
            __('Site Health', 'ttc-analytics'),
            'manage_options',
            'ttc-site-health',
            array($this, 'render_site_health_page')
        );
        
        // Compliance submenu
        add_submenu_page(
            'ttc-analytics',
            __('Compliance', 'ttc-analytics'),
            __('Compliance', 'ttc-analytics'),
            'manage_options',
            'ttc-compliance',
            array($this, 'render_compliance_page')
        );
        
        // Properties submenu
        add_submenu_page(
            'ttc-analytics',
            __('Properties', 'ttc-analytics'),
            __('Properties', 'ttc-analytics'),
            'manage_options',
            'ttc-properties',
            array($this, 'render_properties_page')
        );
        
        // Settings submenu
        add_submenu_page(
            'ttc-analytics',
            __('Settings', 'ttc-analytics'),
            __('Settings', 'ttc-analytics'),
            'manage_options',
            'ttc-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_scripts($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'ttc-') === false) {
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
            'ttc-admin-styles',
            TTC_URL . 'admin/css/admin-styles.css',
            array(),
            TTC_VERSION . '-' . time() // Force cache bust
        );
        
        // Enqueue admin scripts
        wp_enqueue_script(
            'ttc-admin-scripts',
            TTC_URL . 'admin/js/admin-scripts.js',
            array('jquery', 'chartjs'),
            TTC_VERSION . '-' . time(), // Force cache bust
            true
        );
        
        // Localize script with AJAX URL and nonce
        wp_localize_script('ttc-admin-scripts', 'ttcAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ttc_ajax_nonce')
        ));
    }
    
    /**
     * Render analytics page
     */
    public function render_analytics_page() {
        $dashboard = TTC_Dashboard::get_instance();
        $dashboard->render();
    }
    
    /**
     * Render site health page
     */
    public function render_site_health_page() {
        include TTC_DIR . 'admin/views/site-health.php';
    }
    
    /**
     * Render compliance page
     */
    public function render_compliance_page() {
        include TTC_DIR . 'admin/views/compliance.php';
    }
    
    /**
     * Render properties page
     */
    public function render_properties_page() {
        include TTC_DIR . 'admin/views/properties.php';
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        $settings = TTC_Settings::get_instance();
        $settings->render();
    }
}
