# Site Analytics Dashboard - Quick Start Guide

## Overview

This plugin creates a centralized dashboard on a dedicated WordPress site that monitors multiple external websites via APIs. You don't need WordPress on the monitored sites - the plugin connects to them through Google Analytics, crawling, and API calls.

## What You'll Need

1. A WordPress site (separate from the sites you want to monitor)
2. FTP/SSH access to upload the plugin
3. Composer installed on your server (or locally to prepare files)
4. A Google Cloud Console account (free)
5. Google Analytics 4 tracking codes on the sites you want to monitor

## Installation Steps

### Part 1: Prepare the Plugin (5 minutes)

**Option A: On Your Computer (Recommended)**
```bash
# 1. Download/extract the plugin folder
cd site-analytics-dashboard

# 2. Install dependencies
composer install

# 3. Upload the entire folder to your server at:
#    /wp-content/plugins/site-analytics-dashboard/
```

**Option B: On Your Server**
```bash
# 1. SSH into your server
ssh user@yourserver.com

# 2. Navigate to plugins directory
cd /path/to/wordpress/wp-content/plugins/

# 3. Upload the plugin folder (via FTP or git)
# Then install dependencies:
cd site-analytics-dashboard
composer install
```

### Part 2: Activate Plugin (1 minute)

1. Log into WordPress admin: `https://your-dashboard-site.com/wp-admin`
2. Go to **Plugins** → Find "Site Analytics Dashboard"
3. Click **Activate**
4. You'll see a new menu item "Analytics Dashboard" in the sidebar

### Part 3: Set Up Google API (10 minutes)

**Step 3.1: Create Google Cloud Project**

1. Go to https://console.cloud.google.com/
2. Click project dropdown → "New Project"
3. Name it: "Site Analytics Dashboard"
4. Click **Create**

**Step 3.2: Enable APIs**

1. In the left menu: APIs & Services → Library
2. Search and enable each:
   - "Google Analytics Data API" → Enable
   - "Google Analytics Admin API" → Enable

**Step 3.3: Create OAuth Credentials**

1. APIs & Services → Credentials
2. Click **+ CREATE CREDENTIALS** → OAuth client ID
3. If prompted, configure consent screen:
   - User Type: External
   - App name: Site Analytics Dashboard
   - User support email: your email
   - Developer email: your email
   - Click **Save and Continue** through all steps
4. Back to Credentials → Create OAuth client ID:
   - Application type: **Web application**
   - Name: Site Analytics Dashboard
   - Authorized redirect URIs → Add URI:
     ```
     https://YOUR-DASHBOARD-SITE.com/wp-admin/admin.php?page=sad-settings
     ```
     ⚠️ Replace with your actual WordPress URL
5. Click **Create**
6. **DOWNLOAD JSON** file (important!)

**Step 3.4: Configure Plugin**

1. WordPress Admin → Analytics Dashboard → Settings
2. Click "Google API" tab
3. Open the JSON file you downloaded
4. Copy **entire contents** and paste into textarea
5. Click **Save Credentials**
6. Click **Connect to Google Analytics** button
7. Google will ask you to sign in and authorize
8. Click **Allow**
9. You'll be redirected back - success!

### Part 4: Add Your Sites (5 minutes per site)

1. Analytics Dashboard → **Sites** → **Add New**
2. Fill in the form:

   **Site ID:** `site1`  
   *(Use a simple, unique identifier - letters, numbers, hyphens only)*

   **Site Name:** `Main Company Website`  
   *(Human-readable name for display)*

   **Site URL:** `https://example.com`  
   *(Full URL of the site to monitor)*

   **GA4 Property ID:**  
   *(Select from dropdown - it shows your available properties)*  
   If not showing, manually enter the property ID:
   - Go to analytics.google.com
   - Admin → Property → Property Settings
   - Property ID is the number (e.g., `123456789`)

   **Search Console URL:** (Optional - for Phase 2)  
   `sc-domain:example.com` or `https://example.com`

   **Scan Frequency:** `Daily`

   **Status:** ✓ Active

3. Click **Add Site**
4. Repeat for each site you want to monitor

### Part 5: Initial Data Fetch (2 minutes)

1. Go to Analytics Dashboard → **Dashboard**
2. Click **Fetch Latest Data** button
3. Wait 10-30 seconds
4. Page will alert when complete
5. Data should now appear in charts!

## Verifying Everything Works

### Check 1: Connection Status
- Settings → Google API tab
- Should show "Connected to Google Analytics"

### Check 2: Sites List
- Sites → Should see your sites listed
- Each should show "Active" status

### Check 3: Dashboard Data
- Dashboard → Should see:
  - Numbers in summary cards
  - Charts with data points
  - Sites overview table

### Check 4: Automated Tasks
- Dashboard → Check "Last Fetched" time
- Should update daily automatically

## What Happens Next?

### Automated Collection
The plugin will automatically:
- **Every day at 2 AM:** Fetch analytics data from yesterday
- **Weekly (Mondays):** Check for broken links (Phase 2)
- **Weekly (Wednesdays):** Scan accessibility (Phase 3)

### Manual Fetch
You can always click "Fetch Latest Data" for immediate updates.

### Historical Data
Data is stored in the WordPress database, so you can view trends over time.

## Common Issues & Fixes

### Issue: "Google API Client library not found"
**Fix:** Run `composer install` in the plugin directory

### Issue: OAuth redirect error
**Fix:** Make sure redirect URI in Google Console exactly matches your WordPress URL (including https://)

### Issue: No properties showing in dropdown
**Fix:** 
1. Make sure you're signed into Google with correct account
2. Verify that account has access to GA4 properties
3. Try disconnecting and reconnecting

### Issue: No data appearing
**Fix:**
1. Verify GA4 tracking code is on monitored site
2. Check Property ID is correct
3. Click "Fetch Latest Data" manually
4. Wait - new sites need 24-48 hours to collect data

### Issue: Charts not rendering
**Fix:**
1. Clear browser cache
2. Check browser console for JavaScript errors
3. Verify Chart.js is loading (check admin-styles.css is enqueueing)

## Next Steps

Once Phase 1 is working:
1. Monitor dashboard daily for trends
2. Set up server cron for more reliable scheduling (see README)
3. Wait for Phase 2 (broken link checker)
4. Wait for Phase 3 (accessibility scanner)

## Getting Help

Check the main README.md for:
- Detailed troubleshooting
- API documentation
- Database schema
- Development roadmap

## Quick Reference

**Plugin Files Location:**
```
/wp-content/plugins/site-analytics-dashboard/
```

**WordPress Admin Pages:**
- Dashboard: `/wp-admin/admin.php?page=sad-dashboard`
- Sites: `/wp-admin/admin.php?page=sad-sites`
- Settings: `/wp-admin/admin.php?page=sad-settings`

**Google Cloud Console:**
https://console.cloud.google.com/

**Google Analytics:**
https://analytics.google.com/

---

**Installation Time:** ~25 minutes total  
**Difficulty:** Intermediate (requires API setup)  
**Support:** See README.md for detailed documentation
