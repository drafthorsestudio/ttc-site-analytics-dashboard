<?php
/**
 * Database Handler
 * Creates and manages custom database tables
 */

if (!defined('ABSPATH')) {
    exit;
}

class SAD_Database {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Constructor
    }
    
    /**
     * Create database tables
     */
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Table for storing accounts (formerly sites)
        $table_accounts = $wpdb->prefix . 'sad_accounts';
        $sql_accounts = "CREATE TABLE $table_accounts (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            account_id varchar(50) NOT NULL,
            account_name varchar(200) NOT NULL,
            website_url varchar(500) NOT NULL,
            search_console_url varchar(500),
            scan_frequency varchar(20) DEFAULT 'daily',
            active tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY account_id (account_id)
        ) $charset_collate;";
        
        // Table for storing properties (GA4 properties within accounts)
        $table_properties = $wpdb->prefix . 'sad_properties';
        $sql_properties = "CREATE TABLE $table_properties (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            account_id varchar(50) NOT NULL,
            property_id varchar(100) NOT NULL,
            property_name varchar(200) NOT NULL,
            ga4_property_id varchar(100) NOT NULL,
            active tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY account_id (account_id),
            KEY property_id (property_id)
        ) $charset_collate;";
        
        // Table for storing GA4 metrics (now linked to properties)
        $table_analytics = $wpdb->prefix . 'sad_analytics';
        $sql_analytics = "CREATE TABLE $table_analytics (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            account_id varchar(50) NOT NULL,
            property_id varchar(100) NOT NULL,
            date date NOT NULL,
            sessions int(11) DEFAULT 0,
            users int(11) DEFAULT 0,
            pageviews int(11) DEFAULT 0,
            bounce_rate decimal(5,2) DEFAULT 0.00,
            avg_session_duration int(11) DEFAULT 0,
            error_404_count int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY account_property_date (account_id, property_id, date),
            KEY property_date (property_id, date)
        ) $charset_collate;";
        
        // Table for storing broken links (account-level)
        $table_links = $wpdb->prefix . 'sad_broken_links';
        $sql_links = "CREATE TABLE $table_links (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            account_id varchar(50) NOT NULL,
            source_url varchar(500) NOT NULL,
            broken_url varchar(500) NOT NULL,
            status_code int(11) NOT NULL,
            link_type varchar(20) NOT NULL,
            detected_at datetime DEFAULT CURRENT_TIMESTAMP,
            resolved_at datetime DEFAULT NULL,
            status varchar(20) DEFAULT 'active',
            PRIMARY KEY  (id),
            KEY account_id (account_id),
            KEY status (status)
        ) $charset_collate;";
        
        // Table for storing accessibility issues (account-level)
        $table_accessibility = $wpdb->prefix . 'sad_accessibility';
        $sql_accessibility = "CREATE TABLE $table_accessibility (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            account_id varchar(50) NOT NULL,
            page_url varchar(500) NOT NULL,
            rule_id varchar(100) NOT NULL,
            impact varchar(20) NOT NULL,
            description text NOT NULL,
            selector text,
            detected_at datetime DEFAULT CURRENT_TIMESTAMP,
            resolved_at datetime DEFAULT NULL,
            status varchar(20) DEFAULT 'active',
            PRIMARY KEY  (id),
            KEY account_id (account_id),
            KEY impact (impact),
            KEY status (status)
        ) $charset_collate;";
        
        // Table for Search Console data (account-level)
        $table_search_console = $wpdb->prefix . 'sad_search_console';
        $sql_search_console = "CREATE TABLE $table_search_console (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            account_id varchar(50) NOT NULL,
            date date NOT NULL,
            clicks int(11) DEFAULT 0,
            impressions int(11) DEFAULT 0,
            ctr decimal(5,2) DEFAULT 0.00,
            position decimal(5,2) DEFAULT 0.00,
            crawl_errors int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY account_date (account_id, date)
        ) $charset_collate;";
        
        dbDelta($sql_accounts);
        dbDelta($sql_properties);
        dbDelta($sql_analytics);
        dbDelta($sql_links);
        dbDelta($sql_accessibility);
        dbDelta($sql_search_console);
        
        // Migration: Check if old sad_sites table exists and migrate data
        $old_table = $wpdb->prefix . 'sad_sites';
        if ($wpdb->get_var("SHOW TABLES LIKE '$old_table'") == $old_table) {
            self::migrate_from_sites_to_accounts();
        }
    }
    
    /**
     * Migrate data from old sad_sites table to new structure
     */
    private static function migrate_from_sites_to_accounts() {
        global $wpdb;
        
        $old_table = $wpdb->prefix . 'sad_sites';
        $accounts_table = $wpdb->prefix . 'sad_accounts';
        $properties_table = $wpdb->prefix . 'sad_properties';
        
        // Get all old sites
        $old_sites = $wpdb->get_results("SELECT * FROM $old_table");
        
        foreach ($old_sites as $site) {
            // Create account
            $wpdb->insert($accounts_table, array(
                'account_id' => $site->site_id,
                'account_name' => $site->site_name,
                'website_url' => $site->site_url,
                'search_console_url' => $site->search_console_url,
                'scan_frequency' => $site->scan_frequency,
                'active' => $site->active,
                'created_at' => $site->created_at,
                'updated_at' => $site->updated_at
            ));
            
            // If site had a GA4 property, create a property entry
            if (!empty($site->ga4_property_id)) {
                $wpdb->insert($properties_table, array(
                    'account_id' => $site->site_id,
                    'property_id' => 'prop_' . $site->site_id . '_1',
                    'property_name' => $site->site_name . ' - Property',
                    'ga4_property_id' => $site->ga4_property_id,
                    'active' => 1
                ));
            }
        }
        
        // Update analytics table to use account_id
        $analytics_table = $wpdb->prefix . 'sad_analytics';
        $wpdb->query("UPDATE $analytics_table SET account_id = site_id WHERE account_id = '' OR account_id IS NULL");
        
        error_log('SAD: Migrated ' . count($old_sites) . ' sites to accounts/properties structure');
    }
    
    /**
     * Get all configured accounts
     */
    public static function get_accounts($active_only = true) {
        global $wpdb;
        $table = $wpdb->prefix . 'sad_accounts';
        
        $where = $active_only ? 'WHERE active = 1' : '';
        $results = $wpdb->get_results("SELECT * FROM $table $where ORDER BY account_name ASC");
        
        return $results;
    }
    
    /**
     * Get account by ID
     */
    public static function get_account($account_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'sad_accounts';
        
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE account_id = %s", $account_id));
    }
    
    /**
     * Save or update account
     */
    public static function save_account($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'sad_accounts';
        
        if (isset($data['id']) && $data['id']) {
            // Update
            return $wpdb->update($table, $data, array('id' => $data['id']));
        } else {
            // Insert
            return $wpdb->insert($table, $data);
        }
    }
    
    /**
     * Delete account
     */
    public static function delete_account($account_id) {
        global $wpdb;
        $accounts_table = $wpdb->prefix . 'sad_accounts';
        $properties_table = $wpdb->prefix . 'sad_properties';
        
        // Delete associated properties
        $wpdb->delete($properties_table, array('account_id' => $account_id));
        
        // Delete account
        return $wpdb->delete($accounts_table, array('account_id' => $account_id));
    }
    
    /**
     * Get all properties for an account
     */
    public static function get_properties($account_id = null, $active_only = true) {
        global $wpdb;
        $table = $wpdb->prefix . 'sad_properties';
        
        $where = array();
        if ($account_id) {
            $where[] = $wpdb->prepare('account_id = %s', $account_id);
        }
        if ($active_only) {
            $where[] = 'active = 1';
        }
        
        $where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        return $wpdb->get_results("SELECT * FROM $table $where_sql ORDER BY property_name ASC");
    }
    
    /**
     * Get property by ID
     */
    public static function get_property($property_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'sad_properties';
        
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE property_id = %s", $property_id));
    }
    
    /**
     * Save or update property
     */
    public static function save_property($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'sad_properties';
        
        if (isset($data['id']) && $data['id']) {
            // Update
            return $wpdb->update($table, $data, array('id' => $data['id']));
        } else {
            // Insert
            return $wpdb->insert($table, $data);
        }
    }
    
    /**
     * Delete property
     */
    public static function delete_property($property_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'sad_properties';
        
        return $wpdb->delete($table, array('property_id' => $property_id));
    }
    
    /**
     * Get all configured sites (DEPRECATED - use get_accounts)
     */
    public static function get_sites($active_only = true) {
        return self::get_accounts($active_only);
    }
    
    /**
     * Get site by ID (DEPRECATED - use get_account)
     */
    public static function get_site($site_id) {
        return self::get_account($site_id);
    }
    
    /**
     * Save or update site configuration (DEPRECATED - use save_account)
     */
    public static function save_site($data) {
        return self::save_account($data);
    }
    
    /**
     * Save analytics data
     */
    public static function save_analytics($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'sad_analytics';
        
        // Check if data already exists for this property and date
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE account_id = %s AND property_id = %s AND date = %s",
            $data['account_id'],
            $data['property_id'],
            $data['date']
        ));
        
        if ($exists) {
            // Update existing record
            return $wpdb->update($table, $data, array('id' => $exists));
        } else {
            // Insert new record
            return $wpdb->insert($table, $data);
        }
    }
    
    /**
     * Get analytics data for a date range
     * Can filter by account_id and/or property_id
     */
    public static function get_analytics($account_id = null, $property_id = null, $start_date = null, $end_date = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'sad_analytics';
        
        $where = array();
        $params = array();
        
        if ($account_id) {
            $where[] = 'account_id = %s';
            $params[] = $account_id;
        }
        
        if ($property_id) {
            $where[] = 'property_id = %s';
            $params[] = $property_id;
        }
        
        if ($start_date && $end_date) {
            $where[] = 'date BETWEEN %s AND %s';
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        if (!empty($params)) {
            $query = $wpdb->prepare("SELECT * FROM $table $where_sql ORDER BY date ASC", $params);
        } else {
            $query = "SELECT * FROM $table $where_sql ORDER BY date ASC";
        }
        
        return $wpdb->get_results($query);
    }
}
