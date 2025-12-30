<?php
/**
 * Dashboard Handler
 * Renders the main dashboard with analytics and reports
 */

if (!defined('ABSPATH')) {
    exit;
}

class SAD_Dashboard {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Register AJAX handlers
        add_action('wp_ajax_sad_get_analytics', array($this, 'ajax_get_analytics'));
        add_action('wp_ajax_sad_fetch_now', array($this, 'ajax_fetch_now'));
    }
    
    /**
     * Render dashboard page
     */
    public function render() {
        $sites = SAD_Database::get_sites();
        $ga = SAD_Google_Analytics::get_instance();
        $is_connected = $ga->is_authenticated();
        
        ?>
        <div class="wrap">
            <h1><?php _e('Analytics Dashboard', 'site-analytics-dashboard'); ?></h1>
            
            <?php if (!$is_connected): ?>
                <div class="notice notice-warning">
                    <p>
                        <?php _e('Google Analytics is not connected.', 'site-analytics-dashboard'); ?>
                        <a href="<?php echo admin_url('admin.php?page=sad-settings&section=google'); ?>">
                            <?php _e('Connect now', 'site-analytics-dashboard'); ?>
                        </a>
                    </p>
                </div>
            <?php endif; ?>
            
            <?php if (empty($sites)): ?>
                <div class="notice notice-info">
                    <p>
                        <?php _e('No sites configured yet.', 'site-analytics-dashboard'); ?>
                        <a href="<?php echo admin_url('admin.php?page=sad-sites'); ?>">
                            <?php _e('Add your first site', 'site-analytics-dashboard'); ?>
                        </a>
                    </p>
                </div>
            <?php else: ?>
                
                <div class="sad-dashboard-filters">
                    <label for="sad-site-filter"><?php _e('Site:', 'site-analytics-dashboard'); ?></label>
                    <select id="sad-site-filter">
                        <option value=""><?php _e('All Sites', 'site-analytics-dashboard'); ?></option>
                        <?php foreach ($sites as $site): ?>
                            <option value="<?php echo esc_attr($site->site_id); ?>">
                                <?php echo esc_html($site->site_name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <label for="sad-date-range"><?php _e('Date Range:', 'site-analytics-dashboard'); ?></label>
                    <select id="sad-date-range">
                        <option value="7"><?php _e('Last 7 days', 'site-analytics-dashboard'); ?></option>
                        <option value="30" selected><?php _e('Last 30 days', 'site-analytics-dashboard'); ?></option>
                        <option value="90"><?php _e('Last 90 days', 'site-analytics-dashboard'); ?></option>
                    </select>
                    
                    <button type="button" class="button" id="sad-apply-filters">
                        <?php _e('Apply', 'site-analytics-dashboard'); ?>
                    </button>
                    
                    <button type="button" class="button button-primary" id="sad-fetch-now">
                        <?php _e('Fetch Latest Data', 'site-analytics-dashboard'); ?>
                    </button>
                </div>
                
                <!-- Summary Cards -->
                <div class="sad-summary-cards">
                    <div class="sad-card">
                        <h3><?php _e('Total Sessions', 'site-analytics-dashboard'); ?></h3>
                        <div class="sad-card-value" id="total-sessions">-</div>
                    </div>
                    <div class="sad-card">
                        <h3><?php _e('Total Users', 'site-analytics-dashboard'); ?></h3>
                        <div class="sad-card-value" id="total-users">-</div>
                    </div>
                    <div class="sad-card">
                        <h3><?php _e('Total Pageviews', 'site-analytics-dashboard'); ?></h3>
                        <div class="sad-card-value" id="total-pageviews">-</div>
                    </div>
                    <div class="sad-card">
                        <h3><?php _e('404 Errors', 'site-analytics-dashboard'); ?></h3>
                        <div class="sad-card-value" id="total-errors">-</div>
                    </div>
                </div>
                
                <!-- Charts -->
                <div class="sad-charts">
                    <div class="sad-chart-container">
                        <h3><?php _e('Sessions Over Time', 'site-analytics-dashboard'); ?></h3>
                        <canvas id="sessions-chart"></canvas>
                    </div>
                    
                    <div class="sad-chart-container">
                        <h3><?php _e('Users vs Pageviews', 'site-analytics-dashboard'); ?></h3>
                        <canvas id="users-pageviews-chart"></canvas>
                    </div>
                </div>
                
                <!-- Sites Overview -->
                <div class="sad-sites-overview">
                    <h3><?php _e('Sites Overview', 'site-analytics-dashboard'); ?></h3>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('Site Name', 'site-analytics-dashboard'); ?></th>
                                <th><?php _e('URL', 'site-analytics-dashboard'); ?></th>
                                <th><?php _e('Last Fetched', 'site-analytics-dashboard'); ?></th>
                                <th><?php _e('Status', 'site-analytics-dashboard'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sites as $site): ?>
                                <tr>
                                    <td><strong><?php echo esc_html($site->site_name); ?></strong></td>
                                    <td>
                                        <a href="<?php echo esc_url($site->site_url); ?>" target="_blank">
                                            <?php echo esc_html($site->site_url); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php
                                        $last_fetch = get_option('sad_last_analytics_fetch');
                                        echo $last_fetch ? esc_html(date('M j, Y g:i A', strtotime($last_fetch))) : '-';
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($site->active): ?>
                                            <span class="sad-status-active"><?php _e('Active', 'site-analytics-dashboard'); ?></span>
                                        <?php else: ?>
                                            <span class="sad-status-inactive"><?php _e('Inactive', 'site-analytics-dashboard'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * AJAX: Get analytics data
     */
    public function ajax_get_analytics() {
        check_ajax_referer('sad_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $site_id = isset($_POST['site_id']) ? sanitize_text_field($_POST['site_id']) : '';
        $days = isset($_POST['days']) ? intval($_POST['days']) : 30;
        
        $start_date = date('Y-m-d', strtotime("-{$days} days"));
        $end_date = date('Y-m-d', strtotime('-1 day'));
        
        global $wpdb;
        $table = $wpdb->prefix . 'sad_analytics';
        
        $where = '';
        if ($site_id) {
            $where = $wpdb->prepare('AND site_id = %s', $site_id);
        }
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table 
            WHERE date BETWEEN %s AND %s 
            $where
            ORDER BY date ASC",
            $start_date,
            $end_date
        ));
        
        // Calculate totals
        $totals = array(
            'sessions' => 0,
            'users' => 0,
            'pageviews' => 0,
            'errors' => 0
        );
        
        $chart_data = array(
            'labels' => array(),
            'sessions' => array(),
            'users' => array(),
            'pageviews' => array()
        );
        
        foreach ($results as $row) {
            $totals['sessions'] += $row->sessions;
            $totals['users'] += $row->users;
            $totals['pageviews'] += $row->pageviews;
            $totals['errors'] += $row->error_404_count;
            
            $chart_data['labels'][] = date('M j', strtotime($row->date));
            $chart_data['sessions'][] = $row->sessions;
            $chart_data['users'][] = $row->users;
            $chart_data['pageviews'][] = $row->pageviews;
        }
        
        wp_send_json_success(array(
            'totals' => $totals,
            'chart_data' => $chart_data
        ));
    }
    
    /**
     * AJAX: Fetch data now
     */
    public function ajax_fetch_now() {
        check_ajax_referer('sad_ajax_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $cron = SAD_Cron::get_instance();
        $cron->fetch_daily_analytics();
        
        wp_send_json_success('Data fetched successfully');
    }
}
