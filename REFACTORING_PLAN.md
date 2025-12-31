# TTC Site Analytics Dashboard - Refactoring Plan

## Overview
Simplifying from Account→Properties hierarchy to flat Properties structure for ATTC/PTTC monitoring.

## Actual Google Analytics Setup
- **1 Google Account** with **22 GA4 Properties total**:
  - ATTC: 1 sitewide + 10 centers = 11 properties
  - PTTC: 1 sitewide + 10 centers = 11 properties

## New Database Structure

### wp_ttc_properties
Stores all 22 GA4 properties:
- `property_id` (unique: "attc_sitewide", "attc_central_east", "pttc_great_lakes", etc.)
- `property_name` ("ATTC Sitewide", "Central East ATTC", "Great Lakes PTTC")
- `ga4_property_id` (actual GA4 number from Google)
- `site` ("attc" or "pttc")
- `center` ("sitewide", "central_east", "great_lakes", etc.)
- `website_url` (https://attcnetwork.org or https://pttcnetwork.org)
- `active`

### wp_ttc_analytics
Analytics data linked to properties:
- `property_id`
- `date`
- metrics (sessions, users, pageviews, etc.)

### Site-level tables (404s, accessibility, links)
- Tracked at site level ("attc" or "pttc")
- Not per-property since they're crawling the whole website

## UI Flow

### Properties Page
List all 22 properties with filters:
- Filter by Site (ATTC / PTTC / All)
- Filter by Center (Central East / Great Lakes / Sitewide / etc.)
- Shows: Property Name, Site, Center, GA4 Property ID, Status
- Actions: Edit, Delete

### Dashboard
1. **Site Selector**: ATTC or PTTC
2. **Center Selector**: 
   - "All Centers" (shows aggregate + sitewide)
   - "Sitewide Only"
   - Individual centers (Central East, Great Lakes, etc.)
3. **Charts**:
   - When "All Centers" selected: Show all 11 properties as separate lines/bars
   - When specific center: Show that center's data
   - When "Sitewide": Show sitewide property data

## Files to Update

### Core Files
- [x] `site-analytics-dashboard.php` → Rename constants, update class names to TTC_*
- [x] `includes/class-ttc-database.php` → NEW simplified structure
- [ ] `includes/class-ttc-google-analytics.php` → Rename from SAD_*
- [ ] `includes/class-ttc-cron.php` → Update to fetch all properties
- [ ] Other includes classes → Rename

### Admin Files
- [ ] `admin/class-ttc-admin.php` → Update menu, remove Accounts page
- [ ] `admin/class-ttc-settings.php` → Update option names to ttc_sad_*
- [ ] `admin/class-ttc-dashboard.php` → NEW dashboard with site/center filtering
- [ ] `admin/views/properties.php` → Simplified property management
- [ ] Delete `admin/views/accounts.php` (not needed)

### Frontend Assets
- [ ] `admin/css/admin-styles.css` → Keep as-is
- [ ] `admin/js/admin-scripts.js` → Update to handle site/center filtering

## Migration Strategy

For existing installations:
1. Detect old `wp_sad_*` tables
2. Map data to new structure:
   - Old "sites" → Create properties with center="sitewide"
   - Analytics data → Migrate to new table
3. Clean up old tables

## Quick Implementation Path

**Phase 1: Core Structure** (Do This First)
1. Rename all SAD_* to TTC_* in includes files
2. Update database.php with new structure
3. Test database creation

**Phase 2: Properties Management**
1. Create simplified properties.php view
2. Test adding/editing/deleting properties
3. Add 22 properties manually or via import

**Phase 3: Analytics Collection**
1. Update cron to loop through all 22 properties
2. Fetch data from each GA4 property
3. Store in analytics table

**Phase 4: Dashboard**
1. Add site selector dropdown
2. Add center selector
3. Build charts for multi-property comparison
4. Add aggregation logic

**Phase 5: Site-wide Features** (Later)
1. 404 tracking (crawl whole site)
2. Broken links (crawl whole site)
3. 508 compliance (scan whole site)

## Example Properties Setup

```
Site: attc, Center: sitewide, Property ID: attc_sitewide, GA4: 123456789
Site: attc, Center: central_east, Property ID: attc_central_east, GA4: 234567890
Site: attc, Center: great_lakes, Property ID: attc_great_lakes, GA4: 345678901
... (8 more ATTC centers)
Site: pttc, Center: sitewide, Property ID: pttc_sitewide, GA4: 456789012
Site: pttc, Center: central_east, Property ID: pttc_central_east, GA4: 567890123
... (10 more PTTC centers)
```

## Dashboard Mockup

```
[Site: ATTC ▼] [Center: All Centers ▼] [Date Range: Last 30 days ▼] [Fetch Latest Data]

Total Metrics (Across All Centers)
[1.2M Sessions] [850K Users] [3.5M Pageviews] [245 404 Errors]

Center Performance Comparison
[Line Chart showing all 10 centers + sitewide over time]

Top Performing Centers
[Bar chart: sessions by center]

Site-wide Issues
[404 Pages] [Broken Links] [Accessibility Issues]
```

## Next Steps

1. Want me to complete the refactoring with all TTC_* naming?
2. Should I create a property import/setup tool for easy bulk adding?
3. Dashboard design - any specific visualizations you need?
