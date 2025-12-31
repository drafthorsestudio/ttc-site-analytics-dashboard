<?php
/**
 * Drop this file in your wp-content/plugins/ttc-site-analytics-dashboard/ folder
 * Then access it via: https://yoursite.com/wp-content/plugins/ttc-site-analytics-dashboard/check-ttc-version.php
 */

echo "<h1>TTC Plugin Diagnostics</h1>";

// Check plugin file
$plugin_file = __DIR__ . '/ttc-site-analytics-dashboard.php';
if (file_exists($plugin_file)) {
    $content = file_get_contents($plugin_file);
    
    // Extract version
    if (preg_match('/Version:\s*([0-9.]+)/', $content, $matches)) {
        echo "<p><strong>Plugin Header Version:</strong> " . $matches[1] . "</p>";
    }
    
    // Extract constant
    if (preg_match("/define\('TTC_VERSION',\s*'([^']+)'/", $content, $matches)) {
        echo "<p><strong>TTC_VERSION Constant:</strong> " . $matches[1] . "</p>";
    }
    
    echo "<p><strong>File Modified:</strong> " . date('Y-m-d H:i:s', filemtime($plugin_file)) . "</p>";
} else {
    echo "<p style='color: red;'>Plugin file not found!</p>";
}

// Check scanner file
echo "<hr><h2>Scanner File Check</h2>";
$scanner_file = __DIR__ . '/includes/class-site-scanner.php';
if (file_exists($scanner_file)) {
    $content = file_get_contents($scanner_file);
    
    echo "<p><strong>File Size:</strong> " . number_format(strlen($content)) . " bytes</p>";
    echo "<p><strong>File Modified:</strong> " . date('Y-m-d H:i:s', filemtime($scanner_file)) . "</p>";
    
    if (strpos($content, 'set_time_limit(300)') !== false) {
        echo "<p style='color: green;'>✓ Has set_time_limit(300)</p>";
    } else {
        echo "<p style='color: red;'>✗ Missing set_time_limit(300)</p>";
    }
    
    if (strpos($content, 'Approaching time limit') !== false) {
        echo "<p style='color: green;'>✓ Has timeout protection logging</p>";
    } else {
        echo "<p style='color: red;'>✗ Missing timeout protection</p>";
    }
    
    if (strpos($content, "timeout' => 5") !== false) {
        echo "<p style='color: green;'>✓ Has 5-second page timeout</p>";
    } else {
        echo "<p style='color: red;'>✗ Still using old timeout</p>";
    }
} else {
    echo "<p style='color: red;'>Scanner file not found!</p>";
}

// Check site-health view
echo "<hr><h2>Site Health View Check</h2>";
$view_file = __DIR__ . '/admin/views/site-health.php';
if (file_exists($view_file)) {
    $content = file_get_contents($view_file);
    
    echo "<p><strong>File Size:</strong> " . number_format(strlen($content)) . " bytes</p>";
    echo "<p><strong>File Modified:</strong> " . date('Y-m-d H:i:s', filemtime($view_file)) . "</p>";
    
    if (strpos($content, 'Found on:') !== false) {
        echo "<p style='color: green;'>✓ Has 'Found on:' display</p>";
    } else {
        echo "<p style='color: red;'>✗ Missing new display format</p>";
    }
    
    if (strpos($content, 'Broken link:') !== false) {
        echo "<p style='color: green;'>✓ Has 'Broken link:' display</p>";
    } else {
        echo "<p style='color: red;'>✗ Missing broken link format</p>";
    }
} else {
    echo "<p style='color: red;'>View file not found!</p>";
}

echo "<hr>";
echo "<p><em>If everything shows green checkmarks but the changes still aren't working, there may be server-level caching (OpCache, object cache, etc.)</em></p>";
