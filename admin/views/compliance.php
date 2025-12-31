<?php
/**
 * Compliance - Accessibility & Standards
 */

if (!defined('ABSPATH')) exit;

// Get filters
$selected_domain = isset($_GET['domain']) ? sanitize_text_field($_GET['domain']) : '';
$selected_severity = isset($_GET['severity']) ? sanitize_text_field($_GET['severity']) : '';

// Get unique domains
$domains = TTC_Database::get_unique_domains();

// Get compliance issues (using same issues table with different type)
$issues = TTC_Database::get_issues($selected_domain, 'accessibility', 'active');

// Debug logging
error_log('TTC Compliance: Filters - Domain: ' . $selected_domain . ', Severity: ' . $selected_severity);
error_log('TTC Compliance: Found ' . count($issues) . ' accessibility issues');

// Check if table exists and has data
global $wpdb;
$table = $wpdb->prefix . 'ttc_site_issues';
$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") == $table;
$total_rows = $table_exists ? $wpdb->get_var("SELECT COUNT(*) FROM $table") : 0;
$accessibility_rows = $table_exists ? $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE issue_type = %s", 'accessibility')) : 0;

error_log('TTC Compliance: Table exists: ' . ($table_exists ? 'yes' : 'no'));
error_log('TTC Compliance: Total rows in table: ' . $total_rows);
error_log('TTC Compliance: Accessibility rows: ' . $accessibility_rows);

// Filter by severity if selected
if ($selected_severity) {
    $issues = array_filter($issues, function($issue) use ($selected_severity) {
        return $issue->severity === $selected_severity;
    });
}

// Group by severity
$by_severity = array(
    'critical' => array(),
    'high' => array(),
    'medium' => array(),
    'low' => array()
);

foreach ($issues as $issue) {
    $severity = $issue->severity ?? 'medium';
    if (isset($by_severity[$severity])) {
        $by_severity[$severity][] = $issue;
    } else {
        $by_severity['medium'][] = $issue;
    }
}

$total_critical = count($by_severity['critical']);
$total_high = count($by_severity['high']);
$total_medium = count($by_severity['medium']);
$total_low = count($by_severity['low']);
$total_issues = count($issues);

?>

<div class="wrap">
    <h1><?php _e('Compliance & Accessibility', 'ttc-analytics'); ?></h1>
    
    <p class="description">
        Section 508 compliance and WCAG 2.1 accessibility standards monitoring for all TTC network sites.
    </p>
    
    <!-- Debug Panel -->
    <?php if (current_user_can('manage_options')): ?>
        <div style="background: #f0f0f1; padding: 15px; margin: 20px 0; border-left: 4px solid #2271b1;">
            <h3 style="margin-top: 0;">🔍 Debug Info</h3>
            <p>
                <strong>Issues Table:</strong> <?php echo $table_exists ? '✓ Exists' : '✗ Not Found'; ?><br>
                <strong>Total Rows:</strong> <?php echo $total_rows; ?><br>
                <strong>Accessibility Rows:</strong> <?php echo $accessibility_rows; ?><br>
                <strong>Current Filters:</strong> Domain=<?php echo $selected_domain ?: 'all'; ?>, Severity=<?php echo $selected_severity ?: 'all'; ?><br>
                <strong>Issues Found:</strong> <?php echo count($issues); ?>
            </p>
            <?php if ($accessibility_rows == 0): ?>
                <p style="color: #d63638;">
                    ⚠️ <strong>No accessibility issues in database.</strong> The scanning functionality hasn't run yet.<br>
                    <a href="#add-test-data" onclick="document.getElementById('test-data-form').style.display='block'; return false;">Add test data</a> to see how the interface works.
                </p>
                
                <form id="test-data-form" method="post" style="display: none; margin-top: 15px; background: white; padding: 15px; border: 1px solid #ccd0d4;">
                    <?php wp_nonce_field('ttc_add_test_compliance_data'); ?>
                    <h4>Add Sample Accessibility Test Data</h4>
                    <p>This will add 6 sample accessibility issues for testing:</p>
                    <button type="submit" name="add_test_compliance_data" class="button button-primary">Add Test Data</button>
                </form>
                
                <?php
                if (isset($_POST['add_test_compliance_data'])) {
                    check_admin_referer('ttc_add_test_compliance_data');
                    
                    $test_domains = !empty($domains) ? $domains : array('attcnetwork.org', 'pttcnetwork.org');
                    $test_issues = array(
                        array('domain' => $test_domains[0], 'issue_type' => 'accessibility', 'url' => '/about', 'details' => 'Missing alt text on hero image', 'severity' => 'critical'),
                        array('domain' => $test_domains[0], 'issue_type' => 'accessibility', 'url' => '/contact', 'details' => 'Form label not associated with input', 'severity' => 'high'),
                        array('domain' => $test_domains[0], 'issue_type' => 'accessibility', 'url' => '/resources', 'details' => 'Insufficient color contrast (3.2:1)', 'severity' => 'high'),
                        array('domain' => count($test_domains) > 1 ? $test_domains[1] : $test_domains[0], 'issue_type' => 'accessibility', 'url' => '/news', 'details' => 'Missing ARIA landmark', 'severity' => 'medium'),
                        array('domain' => count($test_domains) > 1 ? $test_domains[1] : $test_domains[0], 'issue_type' => 'accessibility', 'url' => '/events', 'details' => 'Link text is not descriptive ("click here")', 'severity' => 'medium'),
                        array('domain' => count($test_domains) > 1 ? $test_domains[1] : $test_domains[0], 'issue_type' => 'accessibility', 'url' => '/training', 'details' => 'Heading hierarchy skips level', 'severity' => 'low'),
                    );
                    
                    foreach ($test_issues as $issue) {
                        TTC_Database::save_issue($issue);
                    }
                    
                    echo '<div class="notice notice-success" style="margin-top: 15px;"><p>✓ Added 6 test accessibility issues! <a href="?page=ttc-compliance">Refresh page</a></p></div>';
                }
                ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <!-- Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin: 20px 0;">
        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-left: 4px solid #d63638;">
            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">Critical Issues</div>
            <div style="font-size: 32px; font-weight: 600; color: #d63638;"><?php echo $total_critical; ?></div>
        </div>
        
        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-left: 4px solid #f0b849;">
            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">High Priority</div>
            <div style="font-size: 32px; font-weight: 600; color: #f0b849;"><?php echo $total_high; ?></div>
        </div>
        
        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-left: 4px solid #826eb4;">
            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">Medium Priority</div>
            <div style="font-size: 32px; font-weight: 600; color: #826eb4;"><?php echo $total_medium; ?></div>
        </div>
        
        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-left: 4px solid #2271b1;">
            <div style="color: #50575e; font-size: 13px; margin-bottom: 5px;">Low Priority</div>
            <div style="font-size: 32px; font-weight: 600; color: #2271b1;"><?php echo $total_low; ?></div>
        </div>
    </div>
    
    <!-- Filters & Scan -->
    <div style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        <h2>Filter Compliance Issues</h2>
        
        <form method="get">
            <input type="hidden" name="page" value="ttc-compliance">
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 15px;">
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
                    <label><strong>Severity:</strong></label><br>
                    <select name="severity" style="width: 100%;">
                        <option value="">All Severities</option>
                        <option value="critical" <?php selected($selected_severity, 'critical'); ?>>Critical</option>
                        <option value="high" <?php selected($selected_severity, 'high'); ?>>High</option>
                        <option value="medium" <?php selected($selected_severity, 'medium'); ?>>Medium</option>
                        <option value="low" <?php selected($selected_severity, 'low'); ?>>Low</option>
                    </select>
                </div>
            </div>
            
            <p>
                <button type="submit" class="button">Apply Filters</button>
                <a href="?page=ttc-compliance" class="button">Reset</a>
                <button id="ttc-scan-compliance-btn" class="button button-primary" style="margin-left: 10px;">
                    Scan for Accessibility Issues
                </button>
                <span id="ttc-scan-compliance-status"></span>
            </p>
        </form>
        
        <script>
        jQuery(document).ready(function($) {
            $('#ttc-scan-compliance-btn').on('click', function(e) {
                e.preventDefault();
                var domain = $('select[name="domain"]').val();
                var $btn = $(this);
                var $status = $('#ttc-scan-compliance-status');
                
                if (!domain) {
                    alert('Please select a domain first');
                    return;
                }
                
                $btn.prop('disabled', true).text('Scanning...');
                $status.html('<span style="color: orange;">⏳ Checking accessibility on ' + domain + '...</span>');
                
                $.ajax({
                    url: ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'ttc_scan_domain',
                        nonce: '<?php echo wp_create_nonce('ttc_scan_domain'); ?>',
                        domain: domain,
                        scan_type: 'compliance'
                    },
                    success: function(response) {
                        if (response.success) {
                            $status.html('<span style="color: green;">✓ Scanned ' + response.data.pages_scanned + ' pages, found ' + response.data.issues_found + ' issues in ' + response.data.elapsed_time + 's</span>');
                            setTimeout(function() {
                                location.reload();
                            }, 2000);
                        } else {
                            $status.html('<span style="color: red;">✗ ' + response.data + '</span>');
                            $btn.prop('disabled', false).text('Scan for Accessibility Issues');
                        }
                    },
                    error: function() {
                        $status.html('<span style="color: red;">✗ Scan failed</span>');
                        $btn.prop('disabled', false).text('Scan for Accessibility Issues');
                    }
                });
            });
        });
        </script>
    </div>
    
    <!-- Issues by Severity -->
    <div class="nav-tab-wrapper">
        <a href="?page=ttc-compliance&severity=critical&domain=<?php echo urlencode($selected_domain); ?>" 
           class="nav-tab <?php echo $selected_severity === 'critical' ? 'nav-tab-active' : ''; ?>">
            Critical (<?php echo $total_critical; ?>)
        </a>
        <a href="?page=ttc-compliance&severity=high&domain=<?php echo urlencode($selected_domain); ?>" 
           class="nav-tab <?php echo $selected_severity === 'high' ? 'nav-tab-active' : ''; ?>">
            High (<?php echo $total_high; ?>)
        </a>
        <a href="?page=ttc-compliance&severity=medium&domain=<?php echo urlencode($selected_domain); ?>" 
           class="nav-tab <?php echo $selected_severity === 'medium' ? 'nav-tab-active' : ''; ?>">
            Medium (<?php echo $total_medium; ?>)
        </a>
        <a href="?page=ttc-compliance&domain=<?php echo urlencode($selected_domain); ?>" 
           class="nav-tab <?php echo empty($selected_severity) ? 'nav-tab-active' : ''; ?>">
            All (<?php echo $total_issues; ?>)
        </a>
    </div>
    
    <!-- Issues Table -->
    <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-top: none; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        <?php if (empty($issues)): ?>
            <p><?php _e('No accessibility issues found! All sites are compliant. 🎉', 'ttc-analytics'); ?></p>
            <p class="description">Run a scan to check for Section 508 and WCAG 2.1 compliance issues.</p>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width: 100px;">Severity</th>
                        <th style="width: 150px;">Domain</th>
                        <th>Issue</th>
                        <th style="width: 150px;">WCAG Criteria</th>
                        <th style="width: 150px;">Detected</th>
                        <th style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($issues as $issue): ?>
                        <tr>
                            <td>
                                <?php
                                $severity_badges = array(
                                    'critical' => '<span style="background: #d63638; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">CRITICAL</span>',
                                    'high' => '<span style="background: #f0b849; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">HIGH</span>',
                                    'medium' => '<span style="background: #826eb4; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">MEDIUM</span>',
                                    'low' => '<span style="background: #2271b1; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">LOW</span>'
                                );
                                echo $severity_badges[$issue->severity ?? 'medium'];
                                ?>
                            </td>
                            <td><?php echo esc_html($issue->domain); ?></td>
                            <td>
                                <strong><?php echo esc_html($issue->url); ?></strong>
                                <?php if ($issue->details): ?>
                                    <br><small style="color: #666;"><?php echo esc_html($issue->details); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><code>WCAG 2.1</code></td>
                            <td><?php echo esc_html(date('M j, Y', strtotime($issue->detected_at))); ?></td>
                            <td>
                                <form method="post" style="display: inline;">
                                    <?php wp_nonce_field('ttc_resolve_issue'); ?>
                                    <input type="hidden" name="issue_id" value="<?php echo $issue->id; ?>">
                                    <button type="submit" name="mark_resolved" class="button button-small">
                                        Resolve
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <!-- Compliance Standards -->
    <div style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        <h3>Compliance Standards Monitored</h3>
        <ul>
            <li><strong>Section 508</strong> - Federal accessibility requirements for electronic and information technology</li>
            <li><strong>WCAG 2.1 Level AA</strong> - Web Content Accessibility Guidelines</li>
            <li><strong>ADA Title III</strong> - Americans with Disabilities Act web accessibility</li>
        </ul>
        
        <h3>Common Issues Detected</h3>
        <ul>
            <li>Missing alt text on images</li>
            <li>Insufficient color contrast</li>
            <li>Missing form labels</li>
            <li>Keyboard navigation issues</li>
            <li>Missing ARIA landmarks</li>
            <li>Non-descriptive link text</li>
        </ul>
    </div>
</div>
