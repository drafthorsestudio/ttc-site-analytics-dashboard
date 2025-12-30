<?php
/**
 * Google Analytics 4 API Integration
 * Handles authentication and data retrieval from GA4
 */

if (!defined('ABSPATH')) {
    exit;
}

class SAD_Google_Analytics {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Constructor
    }
    
    /**
     * Get Google API client
     * Requires google/apiclient package via Composer
     */
    private function get_client() {
        // Check if Google API client is available
        if (!class_exists('Google_Client')) {
            return new WP_Error('missing_library', 'Google API Client library not found. Please run: composer require google/apiclient:<br><br>From your plugin directory: <code>cd ' . SAD_PLUGIN_DIR . ' && composer install</code>');
        }
        
        try {
            $client = new Google_Client();
            $client->setApplicationName('Site Analytics Dashboard');
            $client->setScopes(['https://www.googleapis.com/auth/analytics.readonly']);
            $client->setAccessType('offline');
            $client->setPrompt('select_account consent');
            
            // Load credentials from settings
            $credentials = get_option('sad_google_credentials');
            if (!$credentials) {
                return new WP_Error('no_credentials', 'No credentials configured. Please upload your Google OAuth credentials JSON first.');
            }
            
            $decoded = json_decode($credentials, true);
            if (!$decoded || !isset($decoded['web'])) {
                return new WP_Error('invalid_credentials', 'Invalid credentials format. Make sure you uploaded OAuth Client ID (Web application) credentials, not Service Account or API Key.');
            }
            
            $client->setAuthConfig($decoded);
            
            // Load access token
            $token = get_option('sad_google_access_token');
            if ($token) {
                $client->setAccessToken($token);
                
                // Refresh token if expired
                if ($client->isAccessTokenExpired()) {
                    if ($client->getRefreshToken()) {
                        try {
                            $new_token = $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
                            if (isset($new_token['error'])) {
                                return new WP_Error('token_refresh_failed', 'Failed to refresh access token: ' . $new_token['error_description']);
                            }
                            update_option('sad_google_access_token', $client->getAccessToken());
                        } catch (Exception $e) {
                            return new WP_Error('token_refresh_exception', 'Token refresh exception: ' . $e->getMessage());
                        }
                    } else {
                        return new WP_Error('no_refresh_token', 'Access token expired and no refresh token available. Please reconnect to Google Analytics.');
                    }
                }
            }
            
            return $client;
            
        } catch (Exception $e) {
            return new WP_Error('client_exception', 'Error creating Google Client: ' . $e->getMessage());
        }
    }
    
    /**
     * Generate OAuth authorization URL
     */
    public function get_auth_url($redirect_uri) {
        $client = $this->get_client();
        if (is_wp_error($client)) {
            return $client;
        }
        
        $client->setRedirectUri($redirect_uri);
        return $client->createAuthUrl();
    }
    
    /**
     * Handle OAuth callback
     */
    public function handle_oauth_callback($code, $redirect_uri) {
        $client = $this->get_client();
        if (is_wp_error($client)) {
            return $client;
        }
        
        $client->setRedirectUri($redirect_uri);
        
        try {
            $token = $client->fetchAccessTokenWithAuthCode($code);
            
            if (isset($token['error'])) {
                return new WP_Error('oauth_error', $token['error_description']);
            }
            
            update_option('sad_google_access_token', $token);
            return true;
        } catch (Exception $e) {
            return new WP_Error('oauth_exception', $e->getMessage());
        }
    }
    
    /**
     * Check if authenticated
     */
    public function is_authenticated() {
        $token = get_option('sad_google_access_token');
        return !empty($token);
    }
    
    /**
     * Disconnect account
     */
    public function disconnect() {
        delete_option('sad_google_access_token');
        return true;
    }
    
    /**
     * Fetch GA4 data for a property
     */
    public function fetch_data($property_id, $start_date, $end_date) {
        $client = $this->get_client();
        if (is_wp_error($client)) {
            return $client;
        }
        
        if (!$this->is_authenticated()) {
            return new WP_Error('not_authenticated', 'Not authenticated with Google Analytics');
        }
        
        try {
            // Check for Analytics Data service
            if (!class_exists('Google_Service_AnalyticsData')) {
                if (!class_exists('Google\Service\AnalyticsData')) {
                    return new WP_Error('service_unavailable', 'Google Analytics Data service not found.');
                }
                $analytics = new \Google\Service\AnalyticsData($client);
            } else {
                $analytics = new Google_Service_AnalyticsData($client);
            }
            
            // Build the request
            $request = new Google_Service_AnalyticsData_RunReportRequest();
            $request->setDateRanges([
                new Google_Service_AnalyticsData_DateRange([
                    'startDate' => $start_date,
                    'endDate' => $end_date
                ])
            ]);
            
            // Set dimensions
            $request->setDimensions([
                new Google_Service_AnalyticsData_Dimension(['name' => 'date'])
            ]);
            
            // Set metrics
            $request->setMetrics([
                new Google_Service_AnalyticsData_Metric(['name' => 'sessions']),
                new Google_Service_AnalyticsData_Metric(['name' => 'totalUsers']),
                new Google_Service_AnalyticsData_Metric(['name' => 'screenPageViews']),
                new Google_Service_AnalyticsData_Metric(['name' => 'bounceRate']),
                new Google_Service_AnalyticsData_Metric(['name' => 'averageSessionDuration']),
            ]);
            
            // Execute the request
            $response = $analytics->properties->runReport('properties/' . $property_id, $request);
            
            return $this->process_response($response);
            
        } catch (Exception $e) {
            error_log('SAD: Exception in fetch_data: ' . $e->getMessage());
            return new WP_Error('api_error', 'Error fetching data: ' . $e->getMessage());
        }
    }
    
    /**
     * Fetch 404 errors from GA4
     */
    public function fetch_404_errors($property_id, $start_date, $end_date) {
        $client = $this->get_client();
        if (is_wp_error($client)) {
            return $client;
        }
        
        if (!$this->is_authenticated()) {
            return new WP_Error('not_authenticated', 'Not authenticated with Google Analytics');
        }
        
        try {
            $analytics = new Google_Service_AnalyticsData($client);
            
            $request = new Google_Service_AnalyticsData_RunReportRequest();
            $request->setDateRanges([
                new Google_Service_AnalyticsData_DateRange([
                    'startDate' => $start_date,
                    'endDate' => $end_date
                ])
            ]);
            
            // Set dimensions for 404 tracking
            $request->setDimensions([
                new Google_Service_AnalyticsData_Dimension(['name' => 'pagePath']),
                new Google_Service_AnalyticsData_Dimension(['name' => 'pageTitle'])
            ]);
            
            // Set metrics
            $request->setMetrics([
                new Google_Service_AnalyticsData_Metric(['name' => 'screenPageViews'])
            ]);
            
            // Filter for 404 pages (assuming page title or path contains "404" or "not found")
            $request->setDimensionFilter(
                new Google_Service_AnalyticsData_FilterExpression([
                    'orGroup' => new Google_Service_AnalyticsData_FilterExpressionList([
                        'expressions' => [
                            new Google_Service_AnalyticsData_FilterExpression([
                                'filter' => new Google_Service_AnalyticsData_Filter([
                                    'fieldName' => 'pageTitle',
                                    'stringFilter' => new Google_Service_AnalyticsData_StringFilter([
                                        'matchType' => 'CONTAINS',
                                        'value' => '404'
                                    ])
                                ])
                            ]),
                            new Google_Service_AnalyticsData_FilterExpression([
                                'filter' => new Google_Service_AnalyticsData_Filter([
                                    'fieldName' => 'pageTitle',
                                    'stringFilter' => new Google_Service_AnalyticsData_StringFilter([
                                        'matchType' => 'CONTAINS',
                                        'value' => 'not found',
                                        'caseSensitive' => false
                                    ])
                                ])
                            ])
                        ]
                    ])
                ])
            );
            
            $response = $analytics->properties->runReport('properties/' . $property_id, $request);
            
            return $this->process_404_response($response);
            
        } catch (Exception $e) {
            return new WP_Error('api_error', $e->getMessage());
        }
    }
    
    /**
     * Process API response
     */
    private function process_response($response) {
        $data = array();
        
        if ($response->getRows()) {
            foreach ($response->getRows() as $row) {
                $date = $row->getDimensionValues()[0]->getValue();
                $metrics = $row->getMetricValues();
                
                $data[] = array(
                    'date' => date('Y-m-d', strtotime($date)),
                    'sessions' => (int) $metrics[0]->getValue(),
                    'users' => (int) $metrics[1]->getValue(),
                    'pageviews' => (int) $metrics[2]->getValue(),
                    'bounce_rate' => round((float) $metrics[3]->getValue() * 100, 2),
                    'avg_session_duration' => (int) $metrics[4]->getValue(),
                );
            }
        }
        
        return $data;
    }
    
    /**
     * Process 404 response
     */
    private function process_404_response($response) {
        $data = array();
        
        if ($response->getRows()) {
            foreach ($response->getRows() as $row) {
                $dimensions = $row->getDimensionValues();
                $metrics = $row->getMetricValues();
                
                $data[] = array(
                    'path' => $dimensions[0]->getValue(),
                    'title' => $dimensions[1]->getValue(),
                    'pageviews' => (int) $metrics[0]->getValue(),
                );
            }
        }
        
        return $data;
    }
    
    /**
     * Get available properties for the authenticated account
     */
    public function get_properties() {
        $client = $this->get_client();
        if (is_wp_error($client)) {
            return $client;
        }
        
        if (!$this->is_authenticated()) {
            return new WP_Error('not_authenticated', 'Not authenticated with Google Analytics');
        }
        
        try {
            // Check if Analytics Admin service is available
            if (!class_exists('Google_Service_AnalyticsAdmin')) {
                if (!class_exists('Google\Service\AnalyticsAdmin')) {
                    return new WP_Error('service_unavailable', 'Google Analytics Admin service class not found. This may indicate an incomplete Composer installation.');
                }
                // Use namespaced version
                $analytics = new \Google\Service\AnalyticsAdmin($client);
            } else {
                $analytics = new Google_Service_AnalyticsAdmin($client);
            }
            
            $accounts = $analytics->accounts->listAccounts();
            
            if (!$accounts) {
                return new WP_Error('no_accounts', 'No Google Analytics accounts found. Make sure you have access to at least one GA4 property.');
            }
            
            $properties = array();
            
            $account_list = $accounts->getAccounts();
            if (empty($account_list)) {
                return new WP_Error('no_accounts', 'No Google Analytics accounts accessible with this credential.');
            }
            
            foreach ($account_list as $account) {
                try {
                    $account_name = $account->getName();
                    $account_properties = $analytics->properties->listAccountsProperties(
                        'accounts/' . str_replace('accounts/', '', $account_name)
                    );
                    
                    if ($account_properties) {
                        foreach ($account_properties->getProperties() as $property) {
                            $properties[] = array(
                                'id' => str_replace('properties/', '', $property->getName()),
                                'name' => $property->getDisplayName(),
                                'account' => $account->getDisplayName()
                            );
                        }
                    }
                } catch (Exception $e) {
                    // Log error but continue with other accounts
                    error_log('SAD: Error fetching properties for account ' . $account->getDisplayName() . ': ' . $e->getMessage());
                }
            }
            
            if (empty($properties)) {
                return new WP_Error('no_properties', 'No GA4 properties found. Make sure you have created at least one GA4 property in your Google Analytics account.');
            }
            
            return $properties;
            
        } catch (Exception $e) {
            // Catch all exceptions (includes Google_Service_Exception if it exists)
            $error_message = $e->getMessage();
            $error_code = method_exists($e, 'getCode') ? $e->getCode() : 0;
            
            error_log('SAD: Exception in get_properties: ' . $error_message . ' (Code: ' . $error_code . ')');
            
            // Provide more helpful error message
            if (strpos($error_message, 'analyticsadmin') !== false || strpos($error_message, 'AnalyticsAdmin') !== false) {
                return new WP_Error('api_not_enabled', 'Google Analytics Admin API may not be enabled. Please enable it in Google Cloud Console: https://console.cloud.google.com/apis/library/analyticsadmin.googleapis.com');
            }
            
            return new WP_Error('api_error', 'Error fetching properties: ' . $error_message);
        }
    }
}
