# Site Analytics Dashboard - Technical Documentation

## Architecture Overview

### Design Philosophy

This plugin follows a **centralized monitoring hub** architecture where:
1. One WordPress site serves as the dashboard
2. Multiple external sites are monitored via APIs
3. No direct database access to monitored sites needed
4. Data is collected, stored, and visualized centrally

### Technology Stack

- **Backend:** PHP 7.4+ with WordPress hooks/filters
- **Frontend:** JavaScript (jQuery), Chart.js for visualizations
- **Database:** MySQL custom tables via wpdb
- **APIs:** Google Analytics Data API, Google Analytics Admin API
- **Scheduling:** WordPress wp_cron (with server cron recommended)
- **Dependencies:** Google API PHP Client (via Composer)

## File Structure

```
site-analytics-dashboard/
├── site-analytics-dashboard.php    # Main plugin file
├── composer.json                    # Dependencies
├── README.md                        # User documentation
├── INSTALL.md                       # Installation guide
├── includes/                        # Core functionality
│   ├── class-sad-database.php       # Database operations
│   ├── class-sad-google-analytics.php  # GA4 API integration
│   ├── class-sad-search-console.php    # GSC integration (Phase 2)
│   ├── class-sad-link-checker.php      # Link checking (Phase 2)
│   ├── class-sad-accessibility.php     # Accessibility scan (Phase 3)
│   └── class-sad-cron.php             # Scheduled tasks
├── admin/                           # Admin interface
│   ├── class-sad-admin.php          # Admin menu/pages
│   ├── class-sad-settings.php       # Settings page
│   ├── class-sad-dashboard.php      # Dashboard page
│   ├── views/                       # Template files
│   │   └── sites.php                # Sites management
│   ├── css/
│   │   └── admin-styles.css         # Admin styling
│   └── js/
│       └── admin-scripts.js         # Dashboard interactions
└── assets/                          # (Future: images, icons)
```

## Database Schema

### wp_sad_sites
Stores site configurations.

```sql
CREATE TABLE wp_sad_sites (
    id BIGINT(20) AUTO_INCREMENT PRIMARY KEY,
    site_id VARCHAR(50) NOT NULL UNIQUE,
    site_name VARCHAR(200) NOT NULL,
    site_url VARCHAR(500) NOT NULL,
    ga4_property_id VARCHAR(100),
    search_console_url VARCHAR(500),
    scan_frequency VARCHAR(20) DEFAULT 'daily',
    active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### wp_sad_analytics
Stores daily analytics metrics from GA4.

```sql
CREATE TABLE wp_sad_analytics (
    id BIGINT(20) AUTO_INCREMENT PRIMARY KEY,
    site_id VARCHAR(50) NOT NULL,
    property_id VARCHAR(100) NOT NULL,
    date DATE NOT NULL,
    sessions INT(11) DEFAULT 0,
    users INT(11) DEFAULT 0,
    pageviews INT(11) DEFAULT 0,
    bounce_rate DECIMAL(5,2) DEFAULT 0.00,
    avg_session_duration INT(11) DEFAULT 0,
    error_404_count INT(11) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY site_date (site_id, date),
    KEY property_id (property_id)
);
```

### wp_sad_broken_links
Stores detected broken links (Phase 2).

```sql
CREATE TABLE wp_sad_broken_links (
    id BIGINT(20) AUTO_INCREMENT PRIMARY KEY,
    site_id VARCHAR(50) NOT NULL,
    source_url VARCHAR(500) NOT NULL,
    broken_url VARCHAR(500) NOT NULL,
    status_code INT(11) NOT NULL,
    link_type VARCHAR(20) NOT NULL,
    detected_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME DEFAULT NULL,
    status VARCHAR(20) DEFAULT 'active',
    KEY site_id (site_id),
    KEY status (status)
);
```

### wp_sad_accessibility
Stores accessibility issues (Phase 3).

```sql
CREATE TABLE wp_sad_accessibility (
    id BIGINT(20) AUTO_INCREMENT PRIMARY KEY,
    site_id VARCHAR(50) NOT NULL,
    page_url VARCHAR(500) NOT NULL,
    rule_id VARCHAR(100) NOT NULL,
    impact VARCHAR(20) NOT NULL,
    description TEXT NOT NULL,
    selector TEXT,
    detected_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME DEFAULT NULL,
    status VARCHAR(20) DEFAULT 'active',
    KEY site_id (site_id),
    KEY impact (impact),
    KEY status (status)
);
```

### wp_sad_search_console
Stores Search Console metrics (Phase 2).

```sql
CREATE TABLE wp_sad_search_console (
    id BIGINT(20) AUTO_INCREMENT PRIMARY KEY,
    site_id VARCHAR(50) NOT NULL,
    date DATE NOT NULL,
    clicks INT(11) DEFAULT 0,
    impressions INT(11) DEFAULT 0,
    ctr DECIMAL(5,2) DEFAULT 0.00,
    position DECIMAL(5,2) DEFAULT 0.00,
    crawl_errors INT(11) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY site_date (site_id, date)
);
```

## API Integration

### Google Analytics 4 API

**Authentication Flow:**
1. Admin uploads OAuth credentials JSON
2. Plugin generates authorization URL
3. User clicks "Connect" → redirects to Google
4. User authorizes → Google redirects back with code
5. Plugin exchanges code for access/refresh tokens
6. Tokens stored in wp_options (encrypted)

**Data Collection:**
```php
// Fetch analytics data
$ga = SAD_Google_Analytics::get_instance();
$data = $ga->fetch_data($property_id, $start_date, $end_date);

// Returns array of daily metrics:
[
    [
        'date' => '2024-01-15',
        'sessions' => 1234,
        'users' => 890,
        'pageviews' => 4567,
        'bounce_rate' => 45.67,
        'avg_session_duration' => 180
    ],
    // ...
]
```

**404 Error Tracking:**
```php
// Fetch 404 errors
$errors = $ga->fetch_404_errors($property_id, $start_date, $end_date);

// Returns array of 404 pages:
[
    [
        'path' => '/old-page',
        'title' => '404 Not Found',
        'pageviews' => 23
    ],
    // ...
]
```

**Available Properties:**
```php
// Get list of GA4 properties user has access to
$properties = $ga->get_properties();

// Returns:
[
    [
        'id' => '123456789',
        'name' => 'My Website',
        'account' => 'My Account'
    ],
    // ...
]
```

### Google Search Console API (Phase 2)

**Planned implementation:**
```php
$gsc = SAD_Search_Console::get_instance();
$data = $gsc->fetch_data($site_url, $start_date, $end_date);
```

Will fetch:
- Click/impression data
- Average position
- Crawl errors
- Index coverage issues

## Scheduled Tasks

### Cron Jobs

**Daily Analytics Fetch:**
```php
// Hook: sad_daily_analytics_fetch
// Schedule: Daily at 2:00 AM
// Function: SAD_Cron::fetch_daily_analytics()
```

Fetches yesterday's analytics data for all active sites.

**Weekly Link Check:**
```php
// Hook: sad_weekly_link_check
// Schedule: Mondays at 3:00 AM
// Function: SAD_Cron::check_broken_links()
```

Crawls all active sites for broken links (Phase 2).

**Weekly Accessibility Scan:**
```php
// Hook: sad_weekly_accessibility_scan
// Schedule: Wednesdays at 3:00 AM
// Function: SAD_Cron::scan_accessibility()
```

Runs accessibility audits on all active sites (Phase 3).

### Manual Triggers

Admin can manually trigger data collection via AJAX:

```javascript
// Fetch latest data
jQuery.ajax({
    url: sadAjax.ajaxurl,
    type: 'POST',
    data: {
        action: 'sad_fetch_now',
        nonce: sadAjax.nonce
    }
});
```

## WordPress Hooks & Filters

### Actions

**Plugin Activation:**
```php
register_activation_hook(__FILE__, function() {
    // Creates database tables
    SAD_Database::create_tables();
    
    // Schedules cron jobs
    SAD_Cron::schedule_events();
});
```

**Plugin Deactivation:**
```php
register_deactivation_hook(__FILE__, function() {
    // Clears scheduled cron jobs
    SAD_Cron::clear_scheduled_events();
});
```

### Custom Filters (Future)

```php
// Filter analytics data before saving
apply_filters('sad_before_save_analytics', $data, $site_id);

// Filter dashboard metrics
apply_filters('sad_dashboard_metrics', $metrics);

// Filter chart data
apply_filters('sad_chart_data', $chart_data, $site_id);
```

## AJAX Endpoints

### Get Analytics Data
```javascript
// Endpoint: wp_ajax_sad_get_analytics
// Capability: manage_options
// Returns: { totals, chart_data }

jQuery.ajax({
    url: sadAjax.ajaxurl,
    type: 'POST',
    data: {
        action: 'sad_get_analytics',
        nonce: sadAjax.nonce,
        site_id: 'site1',
        days: 30
    },
    success: function(response) {
        console.log(response.data.totals);
        console.log(response.data.chart_data);
    }
});
```

### Fetch Now
```javascript
// Endpoint: wp_ajax_sad_fetch_now
// Capability: manage_options
// Returns: success message

jQuery.ajax({
    url: sadAjax.ajaxurl,
    type: 'POST',
    data: {
        action: 'sad_fetch_now',
        nonce: sadAjax.nonce
    }
});
```

## Security Considerations

### Data Sanitization
```php
// All user inputs sanitized
$site_id = sanitize_text_field($_POST['site_id']);
$site_url = esc_url_raw($_POST['site_url']);
```

### Capability Checks
```php
// All admin pages check capabilities
if (!current_user_can('manage_options')) {
    wp_die('Unauthorized');
}
```

### Nonce Verification
```php
// All forms and AJAX use nonces
check_admin_referer('sad_save_site');
check_ajax_referer('sad_ajax_nonce', 'nonce');
```

### OAuth Token Storage
```php
// Tokens stored in wp_options (WordPress handles encryption)
update_option('sad_google_access_token', $token);
```

## Extending the Plugin

### Adding New Data Sources

1. Create new class in `includes/`
2. Implement data fetching method
3. Add database table for storage
4. Update cron to schedule collection
5. Add dashboard visualization

Example:
```php
class SAD_Custom_Analytics {
    public function fetch_data($site_url) {
        // Fetch from API
        // Parse response
        // Return standardized format
    }
}
```

### Adding Dashboard Widgets

```php
// In admin/class-sad-dashboard.php
private function render_custom_widget() {
    ?>
    <div class="sad-widget">
        <h3>Custom Metric</h3>
        <div id="custom-value"></div>
    </div>
    <?php
}
```

### Custom Reports

Create new admin page:
```php
add_submenu_page(
    'sad-dashboard',
    'Custom Report',
    'Custom Report',
    'manage_options',
    'sad-custom-report',
    array($this, 'render_custom_report')
);
```

## Performance Optimization

### Database Queries
- Indexed columns for fast lookups
- Batch inserts for bulk data
- Query only necessary date ranges

### Caching
```php
// Cache expensive API calls
$transient_key = 'sad_properties_' . md5($user_id);
$properties = get_transient($transient_key);

if (false === $properties) {
    $properties = $ga->get_properties();
    set_transient($transient_key, $properties, HOUR_IN_SECONDS);
}
```

### Async Loading
- Dashboard loads data via AJAX
- Charts render client-side
- Progressive enhancement

## Testing

### Manual Testing Checklist

- [ ] Plugin activates without errors
- [ ] Database tables created
- [ ] Google OAuth flow completes
- [ ] Can add/edit/delete sites
- [ ] Manual data fetch works
- [ ] Dashboard displays data
- [ ] Charts render correctly
- [ ] Cron jobs scheduled
- [ ] Settings save properly

### Debug Mode

Enable WordPress debug mode for development:
```php
// wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Check logs at: `wp-content/debug.log`

## Roadmap

### Phase 2: Link Checker & Search Console
- Crawl sites for broken links
- Detect 404, 500, timeout errors
- Track external link status
- Integrate Search Console API
- Display crawl errors

### Phase 3: Accessibility Scanner
- Integrate axe-core or Pa11y
- Run WCAG 2.1 AA compliance checks
- Track issues by severity
- Generate remediation reports
- Monitor fixes over time

### Phase 4: Advanced Features
- Export to PDF/CSV
- Email notifications
- Custom alert thresholds
- Team collaboration
- API webhooks
- Mobile app

## Contributing

To contribute:
1. Fork the repository
2. Create feature branch
3. Follow WordPress coding standards
4. Test thoroughly
5. Submit pull request

## License

GPL v2 or later

## Support

For questions or issues, refer to README.md or contact the development team.
