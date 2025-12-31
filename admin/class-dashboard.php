<?php
/**
 * Dashboard Handler - Property-First with Visualizations
 */

if (!defined('ABSPATH')) exit;

class TTC_Dashboard {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_ajax_ttc_get_analytics', array($this, 'ajax_get_analytics'));
        add_action('wp_ajax_ttc_fetch_now', array($this, 'ajax_fetch_now'));
    }
    
    public function render() {
        $properties = TTC_Database::get_properties();
        $ga = TTC_Google_Analytics::get_instance();
        $is_connected = $ga->is_authenticated();
        
        // Get filter values
        $selected_domain = isset($_GET['domain']) ? sanitize_text_field($_GET['domain']) : '';
        $selected_tag = isset($_GET['tag']) ? sanitize_text_field($_GET['tag']) : '';
        $selected_properties = isset($_GET['properties']) ? array_map('sanitize_text_field', $_GET['properties']) : array();
        
        // Apply filters
        $filtered_properties = $properties;
        if ($selected_domain) {
            $filtered_properties = array_filter($filtered_properties, function($p) use ($selected_domain) {
                return $p->domain === $selected_domain;
            });
        }
        if ($selected_tag) {
            $filtered_properties = array_filter($filtered_properties, function($p) use ($selected_tag) {
                $tags = json_decode($p->tags, true);
                return is_array($tags) && in_array($selected_tag, $tags);
            });
        }
        
        // Get unique domains and tags for filters
        $domains = TTC_Database::get_unique_domains();
        $tags = TTC_Database::get_unique_tags();
        
        // Get date range
        $end_date = date('Y-m-d');
        $start_date = date('Y-m-d', strtotime('-30 days'));
        
        ?>
        <div class="wrap">
            <h1><?php _e('TTC Analytics Dashboard', 'ttc-analytics'); ?></h1>
            
            <?php if (!$is_connected): ?>
                <div class="notice notice-warning">
                    <p>
                        <?php _e('Google Analytics is not connected.', 'ttc-analytics'); ?>
                        <a href="<?php echo admin_url('admin.php?page=ttc-settings'); ?>">
                            <?php _e('Connect now', 'ttc-analytics'); ?>
                        </a>
                    </p>
                </div>
            <?php endif; ?>
            
            <?php if (empty($properties)): ?>
                <div class="notice notice-info">
                    <p>
                        <?php _e('No properties configured yet.', 'ttc-analytics'); ?>
                        <a href="<?php echo admin_url('admin.php?page=ttc-properties&action=add'); ?>">
                            <?php _e('Add your first property', 'ttc-analytics'); ?>
                        </a>
                    </p>
                </div>
            <?php else: ?>
                
                <!-- Filters -->
                <div class="ttc-dashboard-filters" style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                    <h2 style="margin-top: 0;">Filter & Compare Properties</h2>
                    <form method="get" id="ttc-filter-form">
                        <input type="hidden" name="page" value="ttc-dashboard">
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px;">
                            <div>
                                <label><strong>Domain:</strong></label><br>
                                <select name="domain" style="width: 100%;">
                                    <option value="">All Domains</option>
                                    <?php foreach ($domains as $domain): ?>
                                        <option value="<?php echo esc_attr($domain); ?>" <?php selected($selected_domain, $domain); ?>>
                                            <?php echo esc_html($domain); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label><strong>Tag:</strong></label><br>
                                <select name="tag" style="width: 100%;">
                                    <option value="">All Tags</option>
                                    <?php foreach ($tags as $tag): ?>
                                        <option value="<?php echo esc_attr($tag); ?>" <?php selected($selected_tag, $tag); ?>>
                                            <?php echo esc_html($tag); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label><strong>Date Range:</strong></label><br>
                                <select id="ttc-date-range" style="width: 100%;">
                                    <option value="7">Last 7 Days</option>
                                    <option value="30" selected>Last 30 Days</option>
                                    <option value="90">Last 90 Days</option>
                                </select>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label><strong>Compare Specific Properties:</strong></label><br>
                            <select name="properties[]" multiple size="6" style="width: 100%; max-width: 600px;">
                                <?php foreach ($filtered_properties as $prop): ?>
                                    <option value="<?php echo esc_attr($prop->property_id); ?>" 
                                            <?php echo in_array($prop->property_id, $selected_properties) ? 'selected' : ''; ?>>
                                        <?php echo esc_html($prop->property_name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">Hold Ctrl/Cmd to select multiple properties for comparison</p>
                        </div>
                        
                        <button type="submit" class="button button-primary">Apply Filters</button>
                        <a href="?page=ttc-dashboard" class="button">Reset</a>
                    </form>
                </div>
                
                <!-- Summary Stats -->
                <div class="ttc-summary-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;">
                    <?php
                    // Get aggregate stats for filtered properties
                    $property_ids = array_column($filtered_properties, 'property_id');
                    if (!empty($property_ids)) {
                        $analytics_data = TTC_Database::get_analytics($property_ids, $start_date, $end_date);
                        
                        $total_sessions = 0;
                        $total_users = 0;
                        $total_pageviews = 0;
                        
                        foreach ($analytics_data as $row) {
                            $total_sessions += $row->sessions;
                            $total_users += $row->users;
                            $total_pageviews += $row->pageviews;
                        }
                        ?>
                        
                        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">Total Sessions</div>
                            <div style="font-size: 32px; font-weight: 600; color: #1d2327;"><?php echo number_format($total_sessions); ?></div>
                        </div>
                        
                        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">Total Users</div>
                            <div style="font-size: 32px; font-weight: 600; color: #1d2327;"><?php echo number_format($total_users); ?></div>
                        </div>
                        
                        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">Total Pageviews</div>
                            <div style="font-size: 32px; font-weight: 600; color: #1d2327;"><?php echo number_format($total_pageviews); ?></div>
                        </div>
                        
                        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">Active Properties</div>
                            <div style="font-size: 32px; font-weight: 600; color: #1d2327;"><?php echo count($filtered_properties); ?></div>
                        </div>
                    <?php } ?>
                </div>
                
                <!-- Charts -->
                <?php if (!empty($selected_properties)): ?>
                    <div class="ttc-charts" style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                        <h2>Property Comparison</h2>
                        <div style="position: relative; height: 400px; width: 100%;">
                            <canvas id="ttc-comparison-chart"></canvas>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="ttc-charts" style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                        <h2>Traffic Over Time (All Filtered Properties)</h2>
                        <div style="position: relative; height: 400px; width: 100%;">
                            <canvas id="ttc-aggregate-chart"></canvas>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Properties Table -->
                <div class="ttc-properties-table" style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                    <h2>Properties Overview</h2>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th>Property Name</th>
                                <th>Domain</th>
                                <th>Last 30 Days Sessions</th>
                                <th>Last 30 Days Users</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($filtered_properties as $property): ?>
                                <?php
                                $prop_data = TTC_Database::get_analytics($property->property_id, $start_date, $end_date);
                                $prop_sessions = array_sum(array_column($prop_data, 'sessions'));
                                $prop_users = array_sum(array_column($prop_data, 'users'));
                                ?>
                                <tr>
                                    <td><strong><?php echo esc_html($property->property_name); ?></strong></td>
                                    <td><?php echo esc_html($property->domain); ?></td>
                                    <td><?php echo number_format($prop_sessions); ?></td>
                                    <td><?php echo number_format($prop_users); ?></td>
                                    <td><?php echo esc_html($property->updated_at); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Fetch Data Button -->
                <div class="ttc-dashboard-actions" style="margin-top: 20px;">
                    <button id="ttc-fetch-now" class="button button-primary">
                        Fetch Latest Data from Google Analytics
                    </button>
                    <span id="ttc-fetch-status"></span>
                    <?php
                    $last_fetch = get_option('ttc_last_fetch');
                    if ($last_fetch) {
                        echo '<p class="description">Last fetch: ' . esc_html($last_fetch) . '</p>';
                    }
                    ?>
                </div>
                
                <script>
                jQuery(document).ready(function($) {
                    console.log('TTC: Dashboard JS loaded');
                    console.log('TTC: ajaxurl =', typeof ttcAjax !== 'undefined' ? ttcAjax.ajaxurl : 'UNDEFINED');
                    
                    // Fetch button
                    $('#ttc-fetch-now').on('click', function(e) {
                        e.preventDefault();
                        var $btn = $(this);
                        var $status = $('#ttc-fetch-status');
                        
                        console.log('TTC: Fetch button clicked');
                        
                        $btn.prop('disabled', true).text('Fetching...');
                        $status.html('<span style="color: orange;">Fetching data from Google Analytics...</span>');
                        
                        $.ajax({
                            url: ttcAjax.ajaxurl,
                            method: 'POST',
                            data: {
                                action: 'ttc_fetch_now',
                                nonce: ttcAjax.nonce
                            },
                            success: function(response) {
                                console.log('TTC: AJAX success', response);
                                if (response.success) {
                                    $status.html('<span style="color: green;">✓ ' + response.data + '</span>');
                                    setTimeout(function() {
                                        location.reload();
                                    }, 2000);
                                } else {
                                    $status.html('<span style="color: red;">✗ ' + response.data + '</span>');
                                }
                                $btn.prop('disabled', false).text('Fetch Latest Data from Google Analytics');
                            },
                            error: function(xhr, status, error) {
                                console.log('TTC: AJAX error', xhr, status, error);
                                $status.html('<span style="color: red;">✗ Error: ' + error + '</span>');
                                $btn.prop('disabled', false).text('Fetch Latest Data from Google Analytics');
                            }
                        });
                    });
                    
                    // Chart.js visualization
                    <?php
                    if (!empty($selected_properties)) {
                        // Comparison chart for selected properties
                        $chart_data = array();
                        foreach ($selected_properties as $prop_id) {
                            $prop = array_values(array_filter($properties, function($p) use ($prop_id) {
                                return $p->property_id === $prop_id;
                            }))[0] ?? null;
                            
                            if ($prop) {
                                $data = TTC_Database::get_analytics($prop_id, $start_date, $end_date);
                                $chart_data[$prop->property_name] = array(
                                    'dates' => array_column($data, 'date'),
                                    'sessions' => array_column($data, 'sessions'),
                                    'users' => array_column($data, 'users')
                                );
                            }
                        }
                        ?>
                        
                        if (typeof Chart !== 'undefined') {
                            var ctx = document.getElementById('ttc-comparison-chart').getContext('2d');
                            var datasets = [];
                            var colors = ['#2271b1', '#d63638', '#00a32a', '#f0b849', '#826eb4', '#c84e00'];
                            var colorIndex = 0;
                            
                            <?php foreach ($chart_data as $name => $data): ?>
                                datasets.push({
                                    label: '<?php echo esc_js($name); ?>',
                                    data: <?php echo json_encode($data['sessions']); ?>,
                                    borderColor: colors[colorIndex % colors.length],
                                    backgroundColor: 'transparent',
                                    tension: 0.4
                                });
                                colorIndex++;
                            <?php endforeach; ?>
                            
                            new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels: <?php echo json_encode($chart_data[array_key_first($chart_data)]['dates'] ?? []); ?>,
                                    datasets: datasets
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        title: {
                                            display: true,
                                            text: 'Sessions Comparison'
                                        },
                                        legend: {
                                            position: 'top'
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true
                                        }
                                    }
                                }
                            });
                        }
                        
                    <?php } else {
                        // Aggregate chart for all filtered properties
                        $aggregate_data = array();
                        if (!empty($property_ids)) {
                            $all_data = TTC_Database::get_analytics($property_ids, $start_date, $end_date);
                            
                            // Group by date
                            foreach ($all_data as $row) {
                                if (!isset($aggregate_data[$row->date])) {
                                    $aggregate_data[$row->date] = array('sessions' => 0, 'users' => 0);
                                }
                                $aggregate_data[$row->date]['sessions'] += $row->sessions;
                                $aggregate_data[$row->date]['users'] += $row->users;
                            }
                            ksort($aggregate_data);
                        }
                        ?>
                        
                        if (typeof Chart !== 'undefined') {
                            var ctx = document.getElementById('ttc-aggregate-chart').getContext('2d');
                            new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels: <?php echo json_encode(array_keys($aggregate_data)); ?>,
                                    datasets: [{
                                        label: 'Sessions',
                                        data: <?php echo json_encode(array_column($aggregate_data, 'sessions')); ?>,
                                        borderColor: '#2271b1',
                                        backgroundColor: 'rgba(34, 113, 177, 0.1)',
                                        tension: 0.4,
                                        fill: true
                                    }, {
                                        label: 'Users',
                                        data: <?php echo json_encode(array_column($aggregate_data, 'users')); ?>,
                                        borderColor: '#00a32a',
                                        backgroundColor: 'rgba(0, 163, 42, 0.1)',
                                        tension: 0.4,
                                        fill: true
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        title: {
                                            display: true,
                                            text: 'Aggregate Traffic (All Filtered Properties)'
                                        },
                                        legend: {
                                            position: 'top'
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true
                                        }
                                    }
                                }
                            });
                        }
                    <?php } ?>
                });
                </script>
                
            <?php endif; ?>
        </div>
        <?php
    }
    
    public function ajax_fetch_now() {
        error_log('TTC: ajax_fetch_now called - START');
        error_log('TTC: POST data: ' . print_r($_POST, true));
        
        $nonce_check = check_ajax_referer('ttc_ajax_nonce', 'nonce', false);
        
        if (!$nonce_check) {
            error_log('TTC: Nonce check failed');
            wp_send_json_error('Security check failed');
            return;
        }
        
        error_log('TTC: Nonce verified successfully');
        
        $ga = TTC_Google_Analytics::get_instance();
        
        if (!$ga->is_authenticated()) {
            error_log('TTC: ajax_fetch_now - Not authenticated');
            wp_send_json_error('Not connected to Google Analytics');
            return;
        }
        
        error_log('TTC: GA authenticated');
        
        $properties = TTC_Database::get_properties();
        
        if (empty($properties)) {
            error_log('TTC: ajax_fetch_now - No properties found');
            wp_send_json_error('No properties configured');
            return;
        }
        
        error_log('TTC: Found ' . count($properties) . ' properties');
        
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $count = 0;
        $errors = array();
        
        foreach ($properties as $property) {
            error_log('TTC: Fetching data for property: ' . $property->property_name . ' (GA4 ID: ' . $property->ga4_property_id . ')');
            
            $data = $ga->fetch_data($property->ga4_property_id, $yesterday, $yesterday);
            
            if (is_wp_error($data)) {
                $error_msg = $data->get_error_message();
                error_log('TTC: Error fetching property ' . $property->property_name . ': ' . $error_msg);
                $errors[] = $property->property_name . ': ' . $error_msg;
            } elseif (!empty($data)) {
                $analytics_data = $data[0];
                $analytics_data['property_id'] = $property->property_id;
                TTC_Database::save_analytics($analytics_data);
                $count++;
                error_log('TTC: Successfully saved data for ' . $property->property_name);
            } else {
                error_log('TTC: No data returned for ' . $property->property_name);
            }
        }
        
        update_option('ttc_last_fetch', current_time('mysql'));
        
        error_log('TTC: Fetch complete. Success: ' . $count . ', Errors: ' . count($errors));
        
        if (!empty($errors)) {
            wp_send_json_error("Fetched $count properties. Errors: " . implode('; ', $errors));
        } else {
            wp_send_json_success("Successfully fetched data for $count properties");
        }
    }
    
    public function ajax_get_analytics() {
        check_ajax_referer('ttc_ajax_nonce', 'nonce', false);
        
        $property_id = isset($_POST['property_id']) ? sanitize_text_field($_POST['property_id']) : '';
        $start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : date('Y-m-d', strtotime('-30 days'));
        $end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : date('Y-m-d');
        
        if (empty($property_id)) {
            wp_send_json_error('Property ID required');
        }
        
        $data = TTC_Database::get_analytics($property_id, $start_date, $end_date);
        
        wp_send_json_success($data);
    }
}
