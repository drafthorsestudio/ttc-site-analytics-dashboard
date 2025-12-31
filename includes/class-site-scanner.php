<?php
/**
 * Site Scanner - Crawl sites for 404s, broken links, and accessibility issues
 */

if (!defined('ABSPATH')) exit;

class TTC_Site_Scanner {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_ajax_ttc_scan_domain', array($this, 'ajax_scan_domain'));
    }
    
    /**
     * AJAX handler to scan a domain
     */
    public function ajax_scan_domain() {
        check_ajax_referer('ttc_scan_domain', 'nonce');
        
        $domain = isset($_POST['domain']) ? sanitize_text_field($_POST['domain']) : '';
        $scan_type = isset($_POST['scan_type']) ? sanitize_text_field($_POST['scan_type']) : 'all';
        
        if (empty($domain)) {
            wp_send_json_error('Domain required');
        }
        
        error_log('TTC Scanner: Starting scan for ' . $domain . ' (type: ' . $scan_type . ')');
        
        // Start the scan
        $results = $this->scan_domain($domain, $scan_type);
        
        if (is_wp_error($results)) {
            error_log('TTC Scanner: Error - ' . $results->get_error_message());
            wp_send_json_error($results->get_error_message());
        }
        
        error_log('TTC Scanner: Scan complete - ' . $results['issues_found'] . ' issues found');
        wp_send_json_success($results);
    }
    
    /**
     * Scan a domain for issues
     */
    public function scan_domain($domain, $scan_type = 'all') {
        set_time_limit(300); // Allow 5 minutes for scan
        
        $start_time = microtime(true);
        $issues_found = 0;
        
        // Get pages to scan (start with homepage)
        $base_url = 'https://' . $domain;
        $pages_to_scan = array($base_url);
        $scanned_pages = array();
        
        // Different limits based on scan type
        $max_pages = ($scan_type === 'compliance') ? 20 : 200;
        
        error_log('TTC Scanner: Crawling ' . $domain . ' (max ' . $max_pages . ' pages, type: ' . $scan_type . ')');
        
        try {
            while (!empty($pages_to_scan) && count($scanned_pages) < $max_pages) {
                $url = array_shift($pages_to_scan);
                
                if (in_array($url, $scanned_pages)) {
                    continue;
                }
                
                $scanned_pages[] = $url;
                error_log('TTC Scanner: Scanning page ' . count($scanned_pages) . '/' . $max_pages . ': ' . $url);
                
                // Check if we're running out of time
                if ((microtime(true) - $start_time) > 280) { // 280 seconds = 4:40
                    error_log('TTC Scanner: Approaching time limit, stopping early at ' . count($scanned_pages) . ' pages');
                    break;
                }
                
                // Fetch the page
                $response = wp_remote_get($url, array(
                    'timeout' => 5, // Reduced from 10 to scan faster
                    'sslverify' => false,
                    'redirection' => 3, // Limit redirects
                    'user-agent' => 'TTC-Scanner/1.0',
                    'httpversion' => '1.1'
                ));
                
                if (is_wp_error($response)) {
                    error_log('TTC Scanner: Failed to fetch ' . $url . ' - ' . $response->get_error_message());
                    // Continue to next page instead of stopping
                    continue;
                }
                
                $status_code = wp_remote_retrieve_response_code($response);
                $body = wp_remote_retrieve_body($response);
                
                // Check for 404s
                if ($scan_type === 'all' || $scan_type === 'health') {
                    if ($status_code == 404) {
                        TTC_Database::save_issue(array(
                            'domain' => $domain,
                            'issue_type' => '404',
                            'url' => $url,
                            'details' => 'Page returns 404 Not Found',
                            'severity' => 'high',
                            'status' => 'active'
                        ));
                        $issues_found++;
                        error_log('TTC Scanner: Found 404 - ' . $url);
                    }
                }
                
                // Check for broken links
                if (($scan_type === 'all' || $scan_type === 'health') && $status_code == 200) {
                    $broken_links = $this->check_links_on_page($body, $base_url, $domain, $url); // Pass source URL
                    foreach ($broken_links as $broken_link_data) {
                        TTC_Database::save_issue(array(
                            'domain' => $domain,
                            'issue_type' => $broken_link_data['is_404'] ? '404' : 'broken_link',
                            'url' => $url, // Source page where link was found
                            'details' => ($broken_link_data['is_404'] ? 'Link to 404: ' : 'Broken link to: ') . $broken_link_data['url'],
                            'severity' => $broken_link_data['is_404'] ? 'high' : 'medium',
                            'status' => 'active'
                        ));
                        $issues_found++;
                        error_log('TTC Scanner: Found broken link on ' . $url . ' -> ' . $broken_link_data['url']);
                    }
                }
                
                // Check for accessibility issues
                if (($scan_type === 'all' || $scan_type === 'compliance') && $status_code == 200) {
                    $accessibility_issues = $this->check_accessibility($body, $url, $domain);
                    $issues_found += count($accessibility_issues);
                }
                
                // Find more pages to scan
                if ($status_code == 200 && count($scanned_pages) < $max_pages) {
                    $new_pages = $this->extract_internal_links($body, $base_url, $domain);
                    foreach ($new_pages as $new_page) {
                        if (!in_array($new_page, $pages_to_scan) && !in_array($new_page, $scanned_pages)) {
                            $pages_to_scan[] = $new_page;
                        }
                    }
                }
            }
        } catch (Exception $e) {
            error_log('TTC Scanner: Exception during scan - ' . $e->getMessage());
            return new WP_Error('scan_exception', 'Scan interrupted: ' . $e->getMessage());
        }
        
        $elapsed = round(microtime(true) - $start_time, 2);
        
        error_log('TTC Scanner: Scan completed successfully - ' . count($scanned_pages) . ' pages, ' . $issues_found . ' issues, ' . $elapsed . 's');
        
        return array(
            'pages_scanned' => count($scanned_pages),
            'issues_found' => $issues_found,
            'elapsed_time' => $elapsed,
            'domain' => $domain
        );
    }
    
    /**
     * Check links on a page
     */
    private function check_links_on_page($html, $base_url, $domain, $source_url) {
        $broken_links = array();
        
        // Extract all links
        preg_match_all('/<a[^>]+href=["\'](.*?)["\'][^>]*>/i', $html, $matches);
        
        if (!empty($matches[1])) {
            $links = array_unique($matches[1]);
            $checked = 0;
            $total_links = count($links);
            
            error_log('TTC Scanner: Found ' . $total_links . ' unique links on page, will check up to 15');
            
            foreach ($links as $link) {
                if ($checked >= 15) break;
                
                $original_link = $link;
                
                // Skip pure anchors and javascript
                if (strpos($link, '#') === 0 || strpos($link, 'javascript:') === 0) {
                    continue;
                }
                
                // Validate mailto: links (should have @)
                if (strpos($link, 'mailto:') === 0) {
                    if (strpos($link, '@') === false) {
                        error_log('TTC Scanner: Malformed mailto link on ' . $source_url . ' -> ' . $link);
                        $broken_links[] = array(
                            'url' => $link,
                            'is_404' => false,
                            'error' => 'Malformed mailto link (missing @)'
                        );
                    }
                    continue; // Don't try to fetch mailto links
                }
                
                // Validate tel: links (should have + or be numeric after tel:)
                if (strpos($link, 'tel:') === 0) {
                    $phone = substr($link, 4); // Remove 'tel:'
                    // Valid if starts with + OR is all digits/dashes/spaces
                    if (strpos($phone, '+') !== 0 && !preg_match('/^[0-9\s\-\(\)]+$/', $phone)) {
                        error_log('TTC Scanner: Malformed tel link on ' . $source_url . ' -> ' . $link);
                        $broken_links[] = array(
                            'url' => $link,
                            'is_404' => false,
                            'error' => 'Malformed tel link (should start with + or be numeric)'
                        );
                    }
                    continue; // Don't try to fetch tel links
                }
                
                // Make absolute URL
                if (strpos($link, 'http') !== 0) {
                    $link = rtrim($base_url, '/') . '/' . ltrim($link, '/');
                }
                
                // Check if link is broken
                $response = wp_remote_head($link, array(
                    'timeout' => 5,
                    'sslverify' => false,
                    'redirection' => 2
                ));
                
                $status_code = is_wp_error($response) ? 'error' : wp_remote_retrieve_response_code($response);
                
                if (is_wp_error($response)) {
                    error_log('TTC Scanner: Broken link (error) on ' . $source_url . ' -> ' . $link . ' - ' . $response->get_error_message());
                    $broken_links[] = array(
                        'url' => $link,
                        'is_404' => false,
                        'error' => $response->get_error_message()
                    );
                } elseif ($status_code == 404) {
                    error_log('TTC Scanner: Link to 404 on ' . $source_url . ' -> ' . $link);
                    $broken_links[] = array(
                        'url' => $link,
                        'is_404' => true,
                        'status' => 404
                    );
                } elseif ($status_code >= 400) {
                    error_log('TTC Scanner: Broken link (' . $status_code . ') on ' . $source_url . ' -> ' . $link);
                    $broken_links[] = array(
                        'url' => $link,
                        'is_404' => false,
                        'status' => $status_code
                    );
                }
                
                $checked++;
            }
            
            error_log('TTC Scanner: Checked ' . $checked . ' links, found ' . count($broken_links) . ' broken');
        }
        
        return $broken_links;
    }
    
    /**
     * Check for accessibility issues
     */
    private function check_accessibility($html, $url, $domain) {
        $issues = array();
        
        // Check 1: Images without alt text
        preg_match_all('/<img(?![^>]*alt=)[^>]*>/i', $html, $img_no_alt);
        if (!empty($img_no_alt[0])) {
            TTC_Database::save_issue(array(
                'domain' => $domain,
                'issue_type' => 'accessibility',
                'url' => $url,
                'details' => 'Found ' . count($img_no_alt[0]) . ' images without alt text',
                'severity' => 'high',
                'status' => 'active'
            ));
            $issues[] = 'missing_alt';
            error_log('TTC Scanner: Found ' . count($img_no_alt[0]) . ' images without alt on ' . $url);
        }
        
        // Check 2: Form inputs without labels
        preg_match_all('/<input(?![^>]*id=)[^>]*>/i', $html, $inputs_no_id);
        if (!empty($inputs_no_id[0])) {
            TTC_Database::save_issue(array(
                'domain' => $domain,
                'issue_type' => 'accessibility',
                'url' => $url,
                'details' => 'Found ' . count($inputs_no_id[0]) . ' form inputs without ID (may lack labels)',
                'severity' => 'medium',
                'status' => 'active'
            ));
            $issues[] = 'missing_labels';
        }
        
        // Check 3: Empty links
        preg_match_all('/<a[^>]*href=[^>]*>\s*<\/a>/i', $html, $empty_links);
        if (!empty($empty_links[0])) {
            TTC_Database::save_issue(array(
                'domain' => $domain,
                'issue_type' => 'accessibility',
                'url' => $url,
                'details' => 'Found ' . count($empty_links[0]) . ' empty links (no text)',
                'severity' => 'medium',
                'status' => 'active'
            ));
            $issues[] = 'empty_links';
        }
        
        // Check 4: Missing language attribute
        if (stripos($html, '<html') !== false && stripos($html, 'lang=') === false) {
            TTC_Database::save_issue(array(
                'domain' => $domain,
                'issue_type' => 'accessibility',
                'url' => $url,
                'details' => 'HTML element missing lang attribute',
                'severity' => 'medium',
                'status' => 'active'
            ));
            $issues[] = 'missing_lang';
        }
        
        return $issues;
    }
    
    /**
     * Extract internal links from HTML
     */
    private function extract_internal_links($html, $base_url, $domain) {
        $internal_links = array();
        
        preg_match_all('/<a[^>]+href=["\'](.*?)["\'][^>]*>/i', $html, $matches);
        
        if (!empty($matches[1])) {
            foreach ($matches[1] as $link) {
                // Skip anchors
                if (strpos($link, '#') === 0) continue;
                
                // Make absolute
                if (strpos($link, 'http') !== 0) {
                    $link = rtrim($base_url, '/') . '/' . ltrim($link, '/');
                }
                
                // Only keep if it's on the same domain
                if (strpos($link, $domain) !== false) {
                    // Remove query strings and fragments for uniqueness
                    $link = strtok($link, '?');
                    $link = strtok($link, '#');
                    $internal_links[] = $link;
                }
            }
        }
        
        return array_unique($internal_links);
    }
}
