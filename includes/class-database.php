<?php
/**
 * Database Handler - Property-First Structure
 */

if (!defined('ABSPATH')) exit;

class TTC_Database {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Properties (main entity)
        $properties = $wpdb->prefix . 'ttc_properties';
        $sql_properties = "CREATE TABLE $properties (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            property_id varchar(50) NOT NULL,
            property_name varchar(200) NOT NULL,
            ga4_property_id varchar(100) NOT NULL,
            domain varchar(200) NOT NULL,
            tags longtext,
            notes text,
            active tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY property_id (property_id),
            KEY domain (domain)
        ) $charset_collate;";
        
        // Analytics data
        $analytics = $wpdb->prefix . 'ttc_analytics';
        $sql_analytics = "CREATE TABLE $analytics (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            property_id varchar(50) NOT NULL,
            date date NOT NULL,
            sessions int(11) DEFAULT 0,
            users int(11) DEFAULT 0,
            pageviews int(11) DEFAULT 0,
            bounce_rate decimal(5,2) DEFAULT 0.00,
            avg_session_duration int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY property_date (property_id, date)
        ) $charset_collate;";
        
        // Site issues
        $issues = $wpdb->prefix . 'ttc_site_issues';
        $sql_issues = "CREATE TABLE $issues (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            domain varchar(200) NOT NULL,
            issue_type varchar(50) NOT NULL,
            url varchar(500) NOT NULL,
            details text,
            severity varchar(20),
            status varchar(20) DEFAULT 'active',
            detected_at datetime DEFAULT CURRENT_TIMESTAMP,
            resolved_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY domain_type (domain, issue_type)
        ) $charset_collate;";
        
        dbDelta($sql_properties);
        dbDelta($sql_analytics);
        dbDelta($sql_issues);
    }
    
    // ========== PROPERTIES ==========
    
    public static function get_properties($filters = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'ttc_properties';
        
        $where = array();
        $params = array();
        
        if (!empty($filters['domain'])) {
            $where[] = 'domain = %s';
            $params[] = $filters['domain'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = '(property_name LIKE %s OR property_id LIKE %s OR tags LIKE %s)';
            $search = '%' . $wpdb->esc_like($filters['search']) . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        if (!empty($filters['tag'])) {
            $where[] = 'tags LIKE %s';
            $params[] = '%' . $wpdb->esc_like($filters['tag']) . '%';
        }
        
        if (isset($filters['active'])) {
            $where[] = 'active = %d';
            $params[] = $filters['active'];
        } else {
            $where[] = 'active = 1';
        }
        
        $where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        if (!empty($params)) {
            $query = $wpdb->prepare("SELECT * FROM $table $where_sql ORDER BY domain, property_name", $params);
        } else {
            $query = "SELECT * FROM $table $where_sql ORDER BY domain, property_name";
        }
        
        return $wpdb->get_results($query);
    }
    
    public static function get_property($property_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ttc_properties';
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE property_id = %s", $property_id));
    }
    
    public static function save_property($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'ttc_properties';
        
        if (isset($data['tags']) && is_array($data['tags'])) {
            $data['tags'] = json_encode($data['tags']);
        }
        
        if (!empty($data['id'])) {
            $id = $data['id'];
            unset($data['id']);
            return $wpdb->update($table, $data, array('id' => $id));
        } else {
            return $wpdb->insert($table, $data);
        }
    }
    
    public static function delete_property($property_id) {
        global $wpdb;
        $wpdb->delete($wpdb->prefix . 'ttc_analytics', array('property_id' => $property_id));
        return $wpdb->delete($wpdb->prefix . 'ttc_properties', array('property_id' => $property_id));
    }
    
    public static function get_unique_domains() {
        global $wpdb;
        return $wpdb->get_col("SELECT DISTINCT domain FROM {$wpdb->prefix}ttc_properties WHERE active = 1 ORDER BY domain");
    }
    
    public static function get_unique_tags() {
        global $wpdb;
        $results = $wpdb->get_col("SELECT tags FROM {$wpdb->prefix}ttc_properties WHERE active = 1 AND tags IS NOT NULL");
        
        $all_tags = array();
        foreach ($results as $tags_json) {
            $tags = json_decode($tags_json, true);
            if (is_array($tags)) {
                $all_tags = array_merge($all_tags, $tags);
            }
        }
        
        return array_values(array_unique($all_tags));
    }
    
    // ========== ANALYTICS ==========
    
    public static function save_analytics($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'ttc_analytics';
        
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE property_id = %s AND date = %s",
            $data['property_id'],
            $data['date']
        ));
        
        if ($exists) {
            unset($data['created_at']);
            return $wpdb->update($table, $data, array('id' => $exists));
        } else {
            return $wpdb->insert($table, $data);
        }
    }
    
    public static function get_analytics($property_ids, $start_date, $end_date) {
        global $wpdb;
        $table = $wpdb->prefix . 'ttc_analytics';
        
        if (is_array($property_ids)) {
            $placeholders = implode(',', array_fill(0, count($property_ids), '%s'));
            $params = array_merge($property_ids, array($start_date, $end_date));
            $query = $wpdb->prepare(
                "SELECT * FROM $table WHERE property_id IN ($placeholders) AND date BETWEEN %s AND %s ORDER BY date ASC",
                $params
            );
        } else {
            $query = $wpdb->prepare(
                "SELECT * FROM $table WHERE property_id = %s AND date BETWEEN %s AND %s ORDER BY date ASC",
                $property_ids,
                $start_date,
                $end_date
            );
        }
        
        return $wpdb->get_results($query);
    }
    
    // ========== SITE ISSUES ==========
    
    public static function save_issue($data) {
        global $wpdb;
        return $wpdb->insert($wpdb->prefix . 'ttc_site_issues', $data);
    }
    
    public static function get_issues($domain = null, $type = null, $status = 'active') {
        global $wpdb;
        $table = $wpdb->prefix . 'ttc_site_issues';
        
        $where = array();
        $params = array();
        
        if ($domain) {
            $where[] = 'domain = %s';
            $params[] = $domain;
        }
        
        if ($type) {
            $where[] = 'issue_type = %s';
            $params[] = $type;
        }
        
        if ($status) {
            $where[] = 'status = %s';
            $params[] = $status;
        }
        
        $where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        if (!empty($params)) {
            $query = $wpdb->prepare("SELECT * FROM $table $where_sql ORDER BY detected_at DESC", $params);
        } else {
            $query = "SELECT * FROM $table $where_sql ORDER BY detected_at DESC";
        }
        
        return $wpdb->get_results($query);
    }
}
