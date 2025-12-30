# Troubleshooting Guide - Site Analytics Dashboard

## Quick Diagnostic Steps

If you're experiencing issues, follow these steps in order:

### Step 1: Check Diagnostics Page

1. Go to **Analytics Dashboard → Diagnostics**
2. Look at the "System Status" table
3. Any item marked with a red ✗ needs attention
4. Follow the "Details" column for specific fixes

### Step 2: Verify Setup

The setup requires 3 things in order:
1. ✓ Composer dependencies installed
2. ✓ Valid OAuth credentials configured
3. ✓ Google authorization completed

Check each one systematically.

---

## Common Issues

### Issue: Blank Page / White Screen After Pasting Credentials

**Symptoms:**
- Page shows empty container after clicking "Validate & Save Credentials"
- No error message appears

**Most Common Causes:**

#### 1. Wrong Credential Type
**Problem:** You created a Service Account or API Key instead of OAuth Client ID

**How to Check:**
- Open your JSON file
- Look at the first line
- Should say: `{"web":{...}}`
- Should NOT say: `{"installed":{...}}` or `{"type":"service_account"...}`

**How to Fix:**
1. Go to Google Cloud Console → Credentials
2. Delete the existing credential
3. Click "+ CREATE CREDENTIALS" → "OAuth client ID"
4. Choose **"Web application"** (not Desktop, Android, etc.)
5. Download the new JSON

#### 2. Invalid JSON Format
**Problem:** JSON is malformed or incomplete

**How to Check:**
- Copy your JSON
- Paste into https://jsonlint.com/
- Click "Validate JSON"

**How to Fix:**
- Make sure you copied the ENTIRE file contents
- Check for missing { or } brackets
- Look for extra characters at beginning/end

#### 3. Missing Redirect URI
**Problem:** Your Google credentials don't include the WordPress redirect URI

**How to Check:**
Go to Diagnostics page, look at "OAuth Credentials Details" section

**How to Fix:**
1. Go to Google Cloud Console → Credentials
2. Click your OAuth Client ID
3. Under "Authorized redirect URIs", add:
   ```
   Your exact WordPress admin URL (shown in plugin)
   ```
4. Click Save
5. Wait 5 minutes
6. Download new JSON
7. Paste into plugin again

---

### Issue: "redirect_uri_mismatch" Error

**Symptoms:**
- Error appears after clicking "Connect to Google Analytics"
- Google shows error page

**Cause:**
The redirect URI in your Google Console doesn't exactly match your WordPress URL.

**How to Fix:**

1. **Get your exact redirect URI:**
   - Go to Settings → Google API tab
   - Find "Required Redirect URI" 
   - Click "Copy" button

2. **Update Google Console:**
   - Go to https://console.cloud.google.com/
   - APIs & Services → Credentials
   - Click your OAuth Client ID
   - Under "Authorized redirect URIs":
     - Remove any incorrect URIs
     - Click "ADD URI"
     - Paste the exact URI you copied
   - Click SAVE

3. **Common Mistakes:**
   - ✗ http://example.com vs ✓ https://example.com
   - ✗ www.example.com vs ✓ example.com
   - ✗ /wp-admin vs ✓ /wp-admin/admin.php?page=sad-settings
   - ✗ Trailing slash vs ✓ No trailing slash

4. **Wait and Retry:**
   - Wait 5 minutes for Google to propagate changes
   - Go back to Settings → Google API
   - Click "Connect to Google Analytics" again

---

### Issue: "Google API Client library not found"

**Symptoms:**
- Error message about missing library
- Cannot proceed with setup

**Cause:**
Composer dependencies not installed

**How to Fix:**

**Option 1: Using SSH**
```bash
cd /path/to/wordpress/wp-content/plugins/site-analytics-dashboard
composer install
```

**Option 2: Install Locally and Upload**
```bash
# On your computer
cd site-analytics-dashboard
composer install

# Then upload entire folder including /vendor/ directory
# via FTP to: /wp-content/plugins/site-analytics-dashboard/
```

**Option 3: cPanel or Hosting Control Panel**
Some hosts have Composer in their control panel. Check your hosting docs.

**Verify It Worked:**
- Go to Diagnostics page
- "Composer Dependencies" should show green ✓
- "Google API Client" should show green ✓

---

### Issue: No Data Showing on Dashboard

**Symptoms:**
- Dashboard shows "-" or 0 for all metrics
- Charts are empty

**Possible Causes:**

#### 1. Not Connected to Google
**Check:** Settings → Google API tab  
**Fix:** Complete the OAuth connection

#### 2. No Sites Configured
**Check:** Sites page  
**Fix:** Add at least one site with a valid GA4 Property ID

#### 3. Wrong Property ID
**Check:** Sites → Edit site → GA4 Property ID  
**Fix:** 
- Go to analytics.google.com
- Admin → Property → Property Settings
- Copy the Property ID (numeric value)
- Update in plugin

#### 4. No Data Collected Yet
**Check:** Dashboard → Last Fetched time  
**Fix:** Click "Fetch Latest Data" button

#### 5. GA4 Not Installed on Site
**Check:** Visit your site, view source, search for "gtag"  
**Fix:** Install GA4 tracking code on your monitored site

---

### Issue: Can't Find GA4 Property ID

**Where to Find It:**

**Method 1: Google Analytics UI**
1. Go to https://analytics.google.com/
2. Click "Admin" (gear icon, bottom left)
3. In the "Property" column, click "Property Settings"
4. Property ID is shown at the top (e.g., "123456789")

**Method 2: In the Plugin (if connected)**
1. Go to Sites → Add New
2. The GA4 Property ID dropdown shows all your properties
3. Select from the list (ID is automatically filled)

**Note:** Property ID is a number, NOT the "G-XXXXXXXXXX" measurement ID

---

### Issue: Cron Jobs Not Running

**Symptoms:**
- "Last Fetched" time never updates
- Data not collecting automatically

**Check:**
Go to Diagnostics → "Scheduled Tasks" row

**Causes & Fixes:**

#### WordPress Cron Not Triggering
WordPress cron requires site visitors to trigger it.

**Fix: Use Server Cron Instead**
```bash
# Add to your server crontab (crontab -e)
*/30 * * * * wget -q -O - https://your-site.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1
```

Then add to wp-config.php:
```php
define('DISABLE_WP_CRON', true);
```

#### Cron Not Scheduled
**Fix:** Deactivate and reactivate the plugin

---

### Issue: OAuth Token Expired

**Symptoms:**
- Was working, now shows errors
- "Access token expired" message

**Cause:**
Refresh token missing or invalid

**How to Fix:**
1. Go to Settings → Google API
2. Click "Disconnect"
3. Click "Connect to Google Analytics" again
4. Authorize again

This will get a fresh token with proper refresh capability.

---

## Debug Mode

To see detailed error messages:

1. Edit wp-config.php
2. Add these lines (above "/* That's all */" comment):
   ```php
   define('WP_DEBUG', true);
   define('WP_DEBUG_LOG', true);
   define('WP_DEBUG_DISPLAY', false);
   ```
3. Check errors in: `wp-content/debug.log`

---

## Still Having Issues?

### Collect This Information:

1. Go to **Diagnostics** page
2. Take a screenshot of the "System Status" table
3. If credentials are uploaded, screenshot "OAuth Credentials Details"
4. Note any error messages you see
5. Check browser console (F12) for JavaScript errors

### What to Check:

- PHP version: 7.4 or higher?
- WordPress version: 5.8 or higher?
- Composer installed: vendor/autoload.php exists?
- Credentials type: OAuth Client ID (Web)?
- Redirect URI: Exactly matches?
- APIs enabled: Analytics Data API and Analytics Admin API?

### Quick Reset:

If all else fails, start fresh:

1. Settings → Google API → Disconnect
2. Delete the credentials textarea content
3. Deactivate the plugin
4. Delete from Google Console (optional)
5. Create brand new OAuth credentials
6. Reactivate plugin
7. Follow setup steps carefully

---

## Pro Tips

### Verify Each Step
Don't skip ahead. Complete each step fully before moving to the next:
1. Composer dependencies → Check Diagnostics
2. Upload credentials → Look for "Valid" status
3. Connect to Google → See "Connected" status
4. Add sites → Verify GA4 property exists
5. Fetch data → Check for numbers on dashboard

### Use Copy Buttons
The plugin provides "Copy" buttons for important values. Use them to avoid typos.

### Wait for Google
After making changes in Google Cloud Console, wait 5 minutes before testing. Changes take time to propagate.

### Check Browser Console
Press F12 in your browser and check the Console tab for JavaScript errors. These can reveal issues with loading dependencies.

### One Thing at a Time
If multiple things are broken, fix them one at a time and verify each fix works before moving on.
