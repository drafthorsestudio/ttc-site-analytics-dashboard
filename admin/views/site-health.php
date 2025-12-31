<?php
/**
 * Site Health - 404 Errors & Broken Links
 * Version: 1.1.0
 */

if (!defined('ABSPATH')) exit;

// Force no caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Handle actions
if (isset($_GET['action']) && $_GET['action'] === 'scan' && isset($_GET['domain'])) {
    check_admin_referer('ttc_scan_domain');
    $domain = sanitize_text_field($_GET['domain']);
    
    // Trigger scan (this will be enhanced later)
    do_action('ttc_scan_domain', $domain);
    
    wp_redirect(admin_url('admin.php?page=ttc-site-health&scanned=1'));
    exit;
}

// Handle mark as resolved
if (isset($_POST['mark_resolved']) && isset($_POST['issue_id'])) {
    check_admin_referer('ttc_resolve_issue');
    
    global $wpdb;
    $table = $wpdb->prefix . 'ttc_site_issues';
    $wpdb->update(
        $table,
        array('status' => 'resolved', 'resolved_at' => current_time('mysql')),
        array('id' => intval($_POST['issue_id']))
    );
    
    wp_redirect(admin_url('admin.php?page=ttc-site-health&resolved=1'));
    exit;
}

// Get filters
$selected_domain = isset($_GET['domain']) ? sanitize_text_field($_GET['domain']) : '';
$selected_type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';
$status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'active';

// Get unique domains
$domains = TTC_Database::get_unique_domains();

// Get issues (exclude accessibility issues - those are on Compliance page)
$issues = TTC_Database::get_issues($selected_domain, $selected_type, $status);

// Remove accessibility issues from Site Health
$issues = array_filter($issues, function($issue) {
    return $issue->issue_type !== 'accessibility';
});

// Debug logging
error_log('TTC Site Health: Filters - Domain: ' . $selected_domain . ', Type: ' . $selected_type . ', Status: ' . $status);
error_log('TTC Site Health: Found ' . count($issues) . ' issues (excluding accessibility)');

// Check if table exists and has data
global $wpdb;
$table = $wpdb->prefix . 'ttc_site_issues';
$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") == $table;
$total_rows = $table_exists ? $wpdb->get_var("SELECT COUNT(*) FROM $table") : 0;

error_log('TTC Site Health: Table exists: ' . ($table_exists ? 'yes' : 'no'));
error_log('TTC Site Health: Total rows in table: ' . $total_rows);

// Group by type
$issues_by_type = array(
    '404' => array(),
    'broken_link' => array(),
    'redirect_chain' => array(),
    'slow_page' => array()
);

foreach ($issues as $issue) {
    if (isset($issues_by_type[$issue->issue_type])) {
        $issues_by_type[$issue->issue_type][] = $issue;
    }
}

$total_404s = count($issues_by_type['404']);
$total_broken = count($issues_by_type['broken_link']);
$total_issues = count($issues);

?>

<div class="wrap">
    <h1><?php _e('Site Health', 'ttc-analytics'); ?></h1>
    
    <?php if (isset($_GET['scanned'])): ?>
        <div class="notice notice-success is-dismissible"><p>Scan initiated for selected domain!</p></div>
    <?php endif; ?>
    
    <?php if (isset($_GET['resolved'])): ?>
        <div class="notice notice-success is-dismissible"><p>Issue marked as resolved!</p></div>
    <?php endif; ?>
    
    <!-- Debug Panel -->
    <?php if (current_user_can('manage_options')): ?>
        <div style="background: #f0f0f1; padding: 15px; margin: 20px 0; border-left: 4px solid #2271b1;">
            <h3 style="margin-top: 0;">🔍 Debug Info</h3>
            <p>
                <strong>Issues Table:</strong> <?php echo $table_exists ? '✓ Exists' : '✗ Not Found'; ?><br>
                <strong>Total Rows:</strong> <?php echo $total_rows; ?><br>
                <strong>Current Filters:</strong> Domain=<?php echo $selected_domain ?: 'all'; ?>, Type=<?php echo $selected_type ?: 'all'; ?>, Status=<?php echo $status; ?><br>
                <strong>Issues Found:</strong> <?php echo count($issues); ?>
            </p>
            <?php if ($total_rows == 0): ?>
                <p style="color: #d63638;">
                    ⚠️ <strong>No data in issues table.</strong> The scanning functionality hasn't run yet.<br>
                    <a href="#add-test-data" onclick="document.getElementById('test-data-form').style.display='block'; return false;">Add test data</a> to see how the interface works.
                </p>
                
                <form id="test-data-form" method="post" style="display: none; margin-top: 15px; background: white; padding: 15px; border: 1px solid #ccd0d4;">
                    <?php wp_nonce_field('ttc_add_test_data'); ?>
                    <h4>Add Sample Test Data</h4>
                    <p>This will add 5 sample issues (404s and broken links) for testing the interface:</p>
                    <button type="submit" name="add_test_data" class="button button-primary">Add Test Data</button>
                </form>
                
                <?php
                if (isset($_POST['add_test_data'])) {
                    check_admin_referer('ttc_add_test_data');
                    
                    $test_domains = !empty($domains) ? $domains : array('attcnetwork.org', 'pttcnetwork.org');
                    $test_issues = array(
                        array('domain' => $test_domains[0], 'issue_type' => '404', 'url' => '/old-page', 'details' => 'Page not found', 'severity' => 'high'),
                        array('domain' => $test_domains[0], 'issue_type' => '404', 'url' => '/deleted-content', 'details' => 'Page not found', 'severity' => 'medium'),
                        array('domain' => $test_domains[0], 'issue_type' => 'broken_link', 'url' => '/page-with-broken-link', 'details' => 'Link to external site returns 404', 'severity' => 'medium'),
                        array('domain' => count($test_domains) > 1 ? $test_domains[1] : $test_domains[0], 'issue_type' => 'broken_link', 'url' => '/resources', 'details' => 'Broken PDF link', 'severity' => 'low'),
                        array('domain' => count($test_domains) > 1 ? $test_domains[1] : $test_domains[0], 'issue_type' => '404', 'url' => '/news/2020/old-article', 'details' => 'Page not found', 'severity' => 'low'),
                    );
                    
                    foreach ($test_issues as $issue) {
                        TTC_Database::save_issue($issue);
                    }
                    
                    echo '<div class="notice notice-success" style="margin-top: 15px;"><p>✓ Added 5 test issues! <a href="?page=ttc-site-health">Refresh page</a></p></div>';
                }
                ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <!-- Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;">
        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-left: 4px solid #d63638;">
            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">404 Errors</div>
            <div style="font-size: 32px; font-weight: 600; color: #d63638;"><?php echo $total_404s; ?></div>
        </div>
        
        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-left: 4px solid #f0b849;">
            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">Broken Links</div>
            <div style="font-size: 32px; font-weight: 600; color: #f0b849;"><?php echo $total_broken; ?></div>
        </div>
        
        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-left: 4px solid #2271b1;">
            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">Total Active Issues</div>
            <div style="font-size: 32px; font-weight: 600; color: #2271b1;"><?php echo $total_issues; ?></div>
        </div>
    </div>
    
    <!-- Filters & Actions -->
    <div style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h2 style="margin: 0;">Filter Issues</h2>
            
            <div>
                <?php if (!empty($domains)): ?>
                    <form method="get" style="display: inline-block; margin-right: 10px;">
                        <input type="hidden" name="page" value="ttc-site-health">
                        <select name="domain" id="ttc-scan-domain-select">
                            <option value="">Select domain to scan...</option>
                            <?php foreach ($domains as $domain): ?>
                                <option value="<?php echo esc_attr($domain); ?>">
                                    <?php echo esc_html($domain); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    
                    <button id="ttc-scan-health-btn" class="button button-primary" disabled>
                        Scan Site for Issues
                    </button>
                    <span id="ttc-scan-health-status"></span>
                    
                    <script>
                    jQuery(document).ready(function($) {
                        $('#ttc-scan-domain-select').on('change', function() {
                            $('#ttc-scan-health-btn').prop('disabled', !this.value);
                        });
                        
                        $('#ttc-scan-health-btn').on('click', function() {
                            var domain = $('#ttc-scan-domain-select').val();
                            var $btn = $(this);
                            var $status = $('#ttc-scan-health-status');
                            
                            if (!domain) return;
                            
                            $btn.prop('disabled', true).text('Scanning...');
                            $status.html('<span style="color: orange;">⏳ Crawling ' + domain + '...</span>');
                            
                            $.ajax({
                                url: ajaxurl,
                                method: 'POST',
                                data: {
                                    action: 'ttc_scan_domain',
                                    nonce: '<?php echo wp_create_nonce('ttc_scan_domain'); ?>',
                                    domain: domain,
                                    scan_type: 'health'
                                },
                                success: function(response) {
                                    if (response.success) {
                                        $status.html('<span style="color: green;">✓ Scanned ' + response.data.pages_scanned + ' pages, found ' + response.data.issues_found + ' issues in ' + response.data.elapsed_time + 's</span>');
                                        setTimeout(function() {
                                            location.reload();
                                        }, 2000);
                                    } else {
                                        $status.html('<span style="color: red;">✗ ' + response.data + '</span>');
                                        $btn.prop('disabled', false).text('Scan Site for Issues');
                                    }
                                },
                                error: function() {
                                    $status.html('<span style="color: red;">✗ Scan failed</span>');
                                    $btn.prop('disabled', false).text('Scan Site for Issues');
                                }
                            });
                        });
                    });
                    </script>
                <?php endif; ?>
            </div>
        </div>
        
        <form method="get">
            <input type="hidden" name="page" value="ttc-site-health">
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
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
                    <label><strong>Issue Type:</strong></label><br>
                    <select name="type" style="width: 100%;">
                        <option value="">All Types</option>
                        <option value="404" <?php selected($selected_type, '404'); ?>>404 Errors</option>
                        <option value="broken_link" <?php selected($selected_type, 'broken_link'); ?>>Broken Links</option>
                        <option value="redirect_chain" <?php selected($selected_type, 'redirect_chain'); ?>>Redirect Chains</option>
                        <option value="slow_page" <?php selected($selected_type, 'slow_page'); ?>>Slow Pages</option>
                    </select>
                </div>
                
                <div>
                    <label><strong>Status:</strong></label><br>
                    <select name="status" style="width: 100%;">
                        <option value="active" <?php selected($status, 'active'); ?>>Active</option>
                        <option value="resolved" <?php selected($status, 'resolved'); ?>>Resolved</option>
                        <option value="" <?php selected($status, ''); ?>>All</option>
                    </select>
                </div>
            </div>
            
            <p>
                <button type="submit" class="button">Apply Filters</button>
                <a href="?page=ttc-site-health" class="button">Reset</a>
            </p>
        </form>
    </div>
    
    <!-- Issues Tabs -->
    <div class="nav-tab-wrapper" style="margin-bottom: 0;">
        <a href="?page=ttc-site-health&type=404&domain=<?php echo urlencode($selected_domain); ?>" 
           class="nav-tab <?php echo $selected_type === '404' ? 'nav-tab-active' : ''; ?>">
            404 Errors (<?php echo $total_404s; ?>)
        </a>
        <a href="?page=ttc-site-health&type=broken_link&domain=<?php echo urlencode($selected_domain); ?>" 
           class="nav-tab <?php echo $selected_type === 'broken_link' ? 'nav-tab-active' : ''; ?>">
            Broken Links (<?php echo $total_broken; ?>)
        </a>
        <a href="?page=ttc-site-health&domain=<?php echo urlencode($selected_domain); ?>" 
           class="nav-tab <?php echo empty($selected_type) ? 'nav-tab-active' : ''; ?>">
            All Issues (<?php echo $total_issues; ?>)
        </a>
    </div>
    
    <!-- Issues Table -->
    <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-top: none; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        <?php if (empty($issues)): ?>
            <p><?php _e('No issues found! 🎉', 'ttc-analytics'); ?></p>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width: 120px;">Type</th>
                        <th style="width: 150px;">Domain</th>
                        <th>URL</th>
                        <th style="width: 100px;">Severity</th>
                        <th style="width: 150px;">Detected</th>
                        <th style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($issues as $issue): ?>
                        <tr>
                            <td>
                                <?php
                                $badges = array(
                                    '404' => '<span style="background: #d63638; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px;">404</span>',
                                    'broken_link' => '<span style="background: #f0b849; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px;">BROKEN LINK</span>',
                                    'redirect_chain' => '<span style="background: #826eb4; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px;">REDIRECT</span>',
                                    'slow_page' => '<span style="background: #2271b1; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px;">SLOW</span>'
                                );
                                echo $badges[$issue->issue_type] ?? esc_html($issue->issue_type);
                                ?>
                            </td>
                            <td><?php echo esc_html($issue->domain); ?></td>
                            <td>
                                <?php if ($issue->issue_type === '404' && strpos($issue->details, 'Link to 404:') === 0): ?>
                                    <!-- This is a link ON a page that goes to a 404 -->
                                    <strong>Found on page:</strong>
                                    <br><a href="<?php echo esc_url($issue->url); ?>" target="_blank">
                                        <?php echo esc_html($issue->url); ?>
                                    </a>
                                    <br><strong style="color: #d63638;">Bad link (404):</strong>
                                    <br><small style="color: #666; word-break: break-all;">
                                        <?php 
                                        $bad_link = str_replace('Link to 404: ', '', $issue->details);
                                        echo esc_html($bad_link);
                                        ?>
                                    </small>
                                <?php elseif ($issue->issue_type === '404'): ?>
                                    <!-- This is a page that IS a 404 -->
                                    <strong>404 Page:</strong>
                                    <br><a href="<?php echo esc_url($issue->url); ?>" target="_blank" style="color: #d63638;">
                                        <?php echo esc_html($issue->url); ?>
                                    </a>
                                <?php elseif ($issue->issue_type === 'broken_link'): ?>
                                    <!-- For broken links, show source page and broken destination -->
                                    <strong>Found on:</strong>
                                    <br><a href="<?php echo esc_url($issue->url); ?>" target="_blank">
                                        <?php echo esc_html($issue->url); ?>
                                    </a>
                                    <?php if ($issue->details): ?>
                                        <br><strong style="color: #d63638;">Broken link:</strong>
                                        <br><small style="color: #666; word-break: break-all;">
                                            <?php 
                                            // Extract URL from "Broken link to: URL" format
                                            $broken_url = str_replace('Broken link to: ', '', $issue->details);
                                            echo esc_html($broken_url);
                                            ?>
                                        </small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <!-- Other issue types -->
                                    <a href="<?php echo esc_url($issue->url); ?>" target="_blank">
                                        <?php echo esc_html($issue->url); ?>
                                    </a>
                                    <?php if ($issue->details): ?>
                                        <br><small style="color: #666;"><?php echo esc_html($issue->details); ?></small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $severity_colors = array(
                                    'high' => 'red',
                                    'medium' => 'orange',
                                    'low' => 'gray'
                                );
                                $color = $severity_colors[$issue->severity] ?? 'gray';
                                echo '<span style="color: ' . $color . ';">● ' . esc_html(ucfirst($issue->severity ?? 'medium')) . '</span>';
                                ?>
                            </td>
                            <td><?php echo esc_html(date('M j, Y', strtotime($issue->detected_at))); ?></td>
                            <td>
                                <?php if ($issue->status === 'active'): ?>
                                    <form method="post" style="display: inline;">
                                        <?php wp_nonce_field('ttc_resolve_issue'); ?>
                                        <input type="hidden" name="issue_id" value="<?php echo $issue->id; ?>">
                                        <button type="submit" name="mark_resolved" class="button button-small" 
                                                onclick="return confirm('Mark this issue as resolved?');">
                                            Resolve
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: green;">✓ Resolved</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <!-- How to Use -->
    <div style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        <h3>How to Use Site Health</h3>
        <ol>
            <li><strong>Select a domain</strong> from the dropdown and click "Scan" to check for issues</li>
            <li><strong>Review detected issues</strong> in the table below</li>
            <li><strong>Fix issues</strong> on your website (broken links, 404 pages, etc.)</li>
            <li><strong>Mark as resolved</strong> once fixed</li>
        </ol>
        <p><em>Note: Automated scanning runs weekly. You can manually trigger scans using the button above.</em></p>
    </div>
</div>
