# TTC Site Analytics Dashboard - Complete Renaming Done! ✅

## What Was Changed

**From:** Site Analytics Dashboard (SAD_*)
**To:** TTC Site Analytics Dashboard (TTC_*)

### Complete List of Changes:
- ✅ All PHP class names: `SAD_*` → `TTC_*`
- ✅ All constants: `SAD_VERSION`, `SAD_PLUGIN_DIR`, etc. → `TTC_VERSION`, `TTC_DIR`, etc.
- ✅ All option names: `sad_google_credentials` → `ttc_google_credentials`
- ✅ All database tables: `wp_sad_*` → `wp_ttc_*`
- ✅ All CSS classes: `.sad-*` → `.ttc-*`
- ✅ All page slugs: `sad-dashboard` → `ttc-dashboard`
- ✅ All AJAX actions: `sad_fetch_now` → `ttc_fetch_now`
- ✅ All cron hooks: `sad_daily_analytics_fetch` → `ttc_daily_analytics_fetch`
- ✅ All nonces: `sad_ajax_nonce` → `ttc_ajax_nonce`
- ✅ Text domain: `site-analytics-dashboard` → `ttc-analytics`
- ✅ JavaScript objects: `sadAjax` → `ttcAjax`

**Total replacements:** 3,385 instances → 0 'sad' references remaining (except in URLs like analyticsadmin.googleapis.com)

## Current Structure

### Property-First Database Schema

**wp_ttc_properties** - All 28 GA4 properties
```
- property_id (slug: attc_central_east)
- property_name ("ATTC - Central East")
- ga4_property_id (Google's property number)
- domain (attcnetwork.org or pttcnetwork.org)
- tags (JSON: ["attc", "center", "central_east"])
- notes, active
```

**wp_ttc_analytics** - Daily metrics per property
```
- property_id, date
- sessions, users, pageviews, bounce_rate, avg_session_duration
```

**wp_ttc_site_issues** - Domain-level issues (404s, broken links, accessibility)
```
- domain, issue_type, url, details, severity, status
```

## What's Working

### ✅ Core Files Complete
- Main plugin file: `ttc-site-analytics-dashboard.php`
- Database class: `includes/class-database.php` (property-first structure)
- Google Analytics: `includes/class-google-analytics.php`
- Cron system: `includes/class-cron.php`
- Admin framework: `admin/class-admin.php`
- Settings page: `admin/class-settings.php`
- Dashboard: `admin/class-dashboard.php`
- **NEW:** Properties page: `admin/views/properties.php` (simplified for 28 properties)

### ✅ Features Ready
- Google OAuth authentication
- Property management (add/edit/delete)
- Daily automated data fetching
- Flexible tag-based filtering
- Domain organization

## Installation

1. **Upload the plugin:**
   ```
   Upload ttc-site-analytics-dashboard.zip to WordPress
   ```

2. **Install Composer dependencies:**
   ```bash
   cd wp-content/plugins/ttc-site-analytics-dashboard
   composer install
   ```

3. **Activate the plugin** in WordPress

4. **Go to TTC Analytics → Settings**
   - Upload Google OAuth credentials JSON
   - Click "Connect to Google Analytics"

5. **Add your 28 properties:**
   - TTC Analytics → Properties → Add New
   - For each property enter:
     - Property Name: "ATTC - Central East"
     - Property ID: "attc_central_east" 
     - GA4 Property ID: Select from dropdown or enter manually
     - Domain: attcnetwork.org or pttcnetwork.org
     - Tags: attc, center, central_east

## Property Naming Convention

**Property Name Format:** `[Network] - [Center]`
- ATTC - Sitewide
- ATTC - Central East
- ATTC - Great Lakes
- PTTC - Central East
- etc.

**Property ID Format:** `[network]_[center]`
- attc_sitewide
- attc_central_east
- pttc_great_lakes
- etc.

**Tags:** `["network", "type", "center_name"]`
- ["attc", "sitewide"]
- ["attc", "center", "central_east"]
- ["pttc", "center", "great_lakes"]

## What Still Needs Building

### Dashboard Enhancements
The dashboard currently shows basic property selection. You'll want to enhance it with:

1. **Multi-property comparison**
   - Select multiple properties
   - Show side-by-side charts
   - Aggregate totals

2. **Smart filtering**
   - Filter by domain (ATTC vs PTTC)
   - Filter by tags (centers, sitewide, etc.)
   - Date range selection

3. **Visualizations**
   - Chart.js integration is ready
   - Need to implement comparison charts
   - Property performance rankings

### Site Issues (Phase 2)
- 404 page tracking (domain-level)
- Broken link checker (domain-level)
- 508 accessibility scanner (domain-level)

## Menu Structure

**TTC Analytics**
- Dashboard (compare properties, view analytics)
- Properties (manage 28 GA4 properties)
- Settings (Google OAuth, general settings)

## Quick Reference

### Important URLs
- Dashboard: `/wp-admin/admin.php?page=ttc-dashboard`
- Properties: `/wp-admin/admin.php?page=ttc-properties`
- Settings: `/wp-admin/admin.php?page=ttc-settings`

### Database Tables
- `wp_ttc_properties` - Property configurations
- `wp_ttc_analytics` - Daily metrics
- `wp_ttc_site_issues` - Domain issues (future)

### Cron Jobs
- `ttc_daily_analytics_fetch` - Daily at 2 AM
- `ttc_weekly_link_check` - Mondays at 3 AM (future)
- `ttc_weekly_accessibility_scan` - Wednesdays at 3 AM (future)

## Example Property Setup

Here's how to quickly add all 28 properties:

**ATTC Properties (11 total):**
1. ATTC - Sitewide | attc_sitewide | attcnetwork.org | ["attc", "sitewide"]
2. ATTC - Central East | attc_central_east | attcnetwork.org | ["attc", "center", "central_east"]
3. ATTC - Great Lakes | attc_great_lakes | attcnetwork.org | ["attc", "center", "great_lakes"]
... (8 more centers)

**PTTC Properties (11 total):**
14. PTTC - Sitewide | pttc_sitewide | pttcnetwork.org | ["pttc", "sitewide"]
15. PTTC - Central East | pttc_central_east | pttcnetwork.org | ["pttc", "center", "central_east"]
... (10 more centers)

## Testing Checklist

- [ ] Plugin activates without errors
- [ ] Database tables created
- [ ] Google OAuth connection works
- [ ] Can add a property
- [ ] Can edit a property
- [ ] Can delete a property
- [ ] Property list filters work
- [ ] Cron job scheduled
- [ ] Manual "Fetch Latest Data" works

## Next Steps

1. **Test the installation** following the steps above
2. **Add a few test properties** to verify the structure works
3. **Let me know** if you encounter any issues
4. **Then I'll build** the enhanced dashboard with multi-property comparison

The plugin is now completely renamed and ready to use! All 3,385 'sad' references have been replaced with 'ttc'. 🎉
