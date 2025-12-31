<?php
/**
 * Cron Handler
 * Manages scheduled tasks for data collection
 */

if (!defined('ABSPATH')) {
    exit;
}

class TTC_Cron {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Register cron actions
        add_action('ttc_daily_analytics_fetch', array($this, 'fetch_daily_analytics'));
        add_action('ttc_weekly_link_check', array($this, 'check_broken_links'));
        add_action('ttc_weekly_accessibility_scan', array($this, 'scan_accessibility'));
    }
    
    /**
     * Schedule all cron events
     */
    public static function schedule_events() {
        // Daily analytics fetch at 2 AM
        if (!wp_next_scheduled('ttc_daily_analytics_fetch')) {
            wp_schedule_event(strtotime('tomorrow 2:00 AM'), 'daily', 'ttc_daily_analytics_fetch');
        }
        
        // Weekly link check on Mondays at 3 AM
        if (!wp_next_scheduled('ttc_weekly_link_check')) {
            wp_schedule_event(strtotime('next Monday 3:00 AM'), 'weekly', 'ttc_weekly_link_check');
        }
        
        // Weekly accessibility scan on Wednesdays at 3 AM
        if (!wp_next_scheduled('ttc_weekly_accessibility_scan')) {
            wp_schedule_event(strtotime('next Wednesday 3:00 AM'), 'weekly', 'ttc_weekly_accessibility_scan');
        }
    }
    
    /**
     * Clear all scheduled events
     */
    public static function clear_scheduled_events() {
        wp_clear_scheduled_hook('ttc_daily_analytics_fetch');
        wp_clear_scheduled_hook('ttc_weekly_link_check');
        wp_clear_scheduled_hook('ttc_weekly_accessibility_scan');
    }
    
    /**
     * Fetch daily analytics for all sites
     */
    public function fetch_daily_analytics() {
        $sites = TTC_Database::get_sites();
        
        foreach ($sites as $site) {
            if (!$site->ga4_property_id) {
                continue;
            }
            
            $ga = TTC_Google_Analytics::get_instance();
            
            // Fetch yesterday's data
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $data = $ga->fetch_data($site->ga4_property_id, $yesterday, $yesterday);
            
            if (!is_wp_error($data) && !empty($data)) {
                $analytics_data = $data[0];
                $analytics_data['site_id'] = $site->site_id;
                $analytics_data['property_id'] = $site->ga4_property_id;
                
                // Fetch 404 count
                $errors_404 = $ga->fetch_404_errors($site->ga4_property_id, $yesterday, $yesterday);
                if (!is_wp_error($errors_404)) {
                    $analytics_data['error_404_count'] = count($errors_404);
                }
                
                TTC_Database::save_analytics($analytics_data);
            }
        }
        
        // Log the cron run
        update_option('ttc_last_analytics_fetch', current_time('mysql'));
    }
    
    /**
     * Check for broken links on all sites
     */
    public function check_broken_links() {
        $sites = TTC_Database::get_sites();
        
        foreach ($sites as $site) {
            $checker = TTC_Link_Checker::get_instance();
            $checker->check_site($site->site_url);
        }
        
        update_option('ttc_last_link_check', current_time('mysql'));
    }
    
    /**
     * Run accessibility scans on all sites
     */
    public function scan_accessibility() {
        $sites = TTC_Database::get_sites();
        
        foreach ($sites as $site) {
            $scanner = TTC_Accessibility::get_instance();
            $scanner->scan_site($site->site_url);
        }
        
        update_option('ttc_last_accessibility_scan', current_time('mysql'));
    }
}
