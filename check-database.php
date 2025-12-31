<?php
/**
 * Check what's actually in the database
 * Upload to: wp-content/plugins/ttc-site-analytics-dashboard/
 * Access via: https://yoursite.com/wp-content/plugins/ttc-site-analytics-dashboard/check-database.php
 */

// Load WordPress
require_once(__DIR__ . '/../../../wp-load.php');

echo "<h1>Database Check</h1>";

global $wpdb;
$table = $wpdb->prefix . 'ttc_site_issues';

// Get 5 most recent issues
$issues = $wpdb->get_results("SELECT * FROM $table ORDER BY detected_at DESC LIMIT 5");

echo "<h2>Latest 5 Issues in Database:</h2>";
echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr><th>ID</th><th>Type</th><th>Domain</th><th>URL</th><th>Details</th><th>Detected</th></tr>";

foreach ($issues as $issue) {
    echo "<tr>";
    echo "<td>" . $issue->id . "</td>";
    echo "<td>" . $issue->issue_type . "</td>";
    echo "<td>" . $issue->domain . "</td>";
    echo "<td style='max-width: 300px; word-break: break-all;'>" . $issue->url . "</td>";
    echo "<td style='max-width: 400px;'>" . $issue->details . "</td>";
    echo "<td>" . $issue->detected_at . "</td>";
    echo "</tr>";
}

echo "</table>";

// Show what PHP is seeing vs what should display
echo "<h2>How One Broken Link Should Display:</h2>";
$broken_link = $wpdb->get_row("SELECT * FROM $table WHERE issue_type = 'broken_link' LIMIT 1");
if ($broken_link) {
    echo "<h3>Raw Database Data:</h3>";
    echo "<pre>";
    print_r($broken_link);
    echo "</pre>";
    
    echo "<h3>Expected Display:</h3>";
    echo "<strong>Found on:</strong><br>";
    echo $broken_link->url . "<br>";
    echo "<strong style='color: #d63638;'>Broken link:</strong><br>";
    $broken_url = str_replace('Broken link to: ', '', $broken_link->details);
    echo "<small>" . $broken_url . "</small>";
}

echo "<hr>";
echo "<h2>OpCache Status:</h2>";
if (function_exists('opcache_get_status')) {
    $status = opcache_get_status();
    if ($status) {
        echo "<p style='color: orange;'>⚠️ OpCache is ENABLED</p>";
        echo "<p>This is likely causing the display issue!</p>";
        echo "<p>You may need to:</p>";
        echo "<ul>";
        echo "<li>Run: <code>opcache_reset()</code> (if allowed)</li>";
        echo "<li>Or restart PHP-FPM</li>";
        echo "<li>Or wait for OpCache TTL to expire</li>";
        echo "</ul>";
        
        if (isset($_GET['clear_opcache'])) {
            if (opcache_reset()) {
                echo "<p style='color: green;'>✓ OpCache cleared! Try refreshing the dashboard now.</p>";
            } else {
                echo "<p style='color: red;'>✗ Failed to clear OpCache (permission denied)</p>";
            }
        } else {
            echo "<p><a href='?clear_opcache=1' style='background: #2271b1; color: white; padding: 10px 20px; text-decoration: none; display: inline-block;'>Clear OpCache Now</a></p>";
        }
    } else {
        echo "<p style='color: green;'>✓ OpCache is disabled</p>";
    }
} else {
    echo "<p>OpCache not available</p>";
}
