/**
 * Site Analytics Dashboard - Admin Scripts
 */

(function($) {
    'use strict';
    
    let sessionsChart = null;
    let usersPageviewsChart = null;
    
    /**
     * Initialize dashboard
     */
    function initDashboard() {
        // Load initial data
        loadAnalytics();
        
        // Apply filters button
        $('#sad-apply-filters').on('click', function() {
            loadAnalytics();
        });
        
        // Fetch now button
        $('#sad-fetch-now').on('click', function() {
            const $btn = $(this);
            const originalText = $btn.text();
            
            $btn.prop('disabled', true).text('Fetching...');
            
            $.ajax({
                url: sadAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'sad_fetch_now',
                    nonce: sadAjax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert('Data fetched successfully! Refreshing dashboard...');
                        loadAnalytics();
                    } else {
                        alert('Error: ' + response.data);
                    }
                },
                error: function() {
                    alert('Error fetching data. Please try again.');
                },
                complete: function() {
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        });
    }
    
    /**
     * Load analytics data via AJAX
     */
    function loadAnalytics() {
        const siteId = $('#sad-site-filter').val();
        const days = $('#sad-date-range').val();
        
        $.ajax({
            url: sadAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'sad_get_analytics',
                nonce: sadAjax.nonce,
                site_id: siteId,
                days: days
            },
            success: function(response) {
                if (response.success) {
                    updateSummaryCards(response.data.totals);
                    updateCharts(response.data.chart_data);
                } else {
                    console.error('Error loading analytics:', response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
            }
        });
    }
    
    /**
     * Update summary cards
     */
    function updateSummaryCards(totals) {
        $('#total-sessions').text(formatNumber(totals.sessions));
        $('#total-users').text(formatNumber(totals.users));
        $('#total-pageviews').text(formatNumber(totals.pageviews));
        $('#total-errors').text(formatNumber(totals.errors));
    }
    
    /**
     * Update charts
     */
    function updateCharts(chartData) {
        // Sessions chart
        const sessionsCtx = document.getElementById('sessions-chart');
        if (sessionsCtx) {
            if (sessionsChart) {
                sessionsChart.destroy();
            }
            
            sessionsChart = new Chart(sessionsCtx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: 'Sessions',
                        data: chartData.sessions,
                        borderColor: 'rgb(34, 113, 177)',
                        backgroundColor: 'rgba(34, 113, 177, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return formatNumber(value);
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Users vs Pageviews chart
        const usersPageviewsCtx = document.getElementById('users-pageviews-chart');
        if (usersPageviewsCtx) {
            if (usersPageviewsChart) {
                usersPageviewsChart.destroy();
            }
            
            usersPageviewsChart = new Chart(usersPageviewsCtx, {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Users',
                            data: chartData.users,
                            backgroundColor: 'rgba(34, 113, 177, 0.8)',
                        },
                        {
                            label: 'Pageviews',
                            data: chartData.pageviews,
                            backgroundColor: 'rgba(0, 163, 42, 0.8)',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return formatNumber(value);
                                }
                            }
                        }
                    }
                }
            });
        }
    }
    
    /**
     * Format number with commas
     */
    function formatNumber(num) {
        if (num === null || num === undefined) {
            return '0';
        }
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }
    
    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        // Only initialize if we're on the dashboard page
        if ($('#sad-site-filter').length) {
            initDashboard();
        }
    });
    
})(jQuery);
