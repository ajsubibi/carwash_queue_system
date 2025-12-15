<?php
// Manager Dashboard
require_once '../config/session_config.php';
require_once '../classes/Queue.php';
require_once '../classes/Service.php';
require_once '../classes/User.php';
require_once '../classes/KPI.php';
require_once '../classes/DeletionRequest.php';

requireRole('manager');

$pageTitle = 'Dashboard';

$queue = new Queue();
$service = new Service();
$user = new User();
$kpi = new KPI();
$deletionRequest = new DeletionRequest();

$stats = $queue->getStats();
$serviceStats = $service->getServiceStats();
$users = $user->getAll();

// Get rejected deletion requests for this manager
$rejectedRequests = $deletionRequest->getRejectedForManager($_SESSION['user_id']);

// Get KPI data
$dailyRevenue = $kpi->getDailyRevenue();
$monthlyTrend = $kpi->getMonthlyRevenueTrend();
$dailyRevenueLast30Days = $kpi->getDailyRevenueLast30Days();
$serviceEfficiency = $kpi->getServiceEfficiency();
$peakHours = $kpi->getPeakHours();
$customerSatisfaction = $kpi->getCustomerSatisfaction();
$topServicesByRevenue = $kpi->getTopServicesByRevenue();
$queuePerformance = $kpi->getQueuePerformance();

// Get data for the four trend charts
$revenuePerStaff = $kpi->getRevenuePerStaff(); // Revenue per staff member today
$servicePopularity = $kpi->getServiceTypePopularity(); // Service type popularity today
$queueTrend = $kpi->getDailyQueueTrendCurrentWeek(); // Daily queue trend for current week
$staffPerformance = $kpi->getStaffPerformanceKPIs(); // Staff performance data
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - Car Wash Pro</title>
    <link rel="stylesheet" href="../assets/css/manager.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="manager-layout">
        <!-- Sidebar -->
        <aside class="manager-sidebar">
            <?php include 'sidebar.php'; ?>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <?php include 'header.php'; ?>

            <!-- Dashboard Content -->
            <main class="admin-main">
                <div class="container">
                    <!-- Alerts Section -->
                    <?php if (!empty($rejectedRequests)): ?>
                        <div class="alerts-section">
                            <div class="alerts-header">
                                <i class="fas fa-bell"></i>
                                <h3>Deletion Request Updates</h3>
                            </div>
                            <div class="alerts-container">
                                <?php foreach ($rejectedRequests as $request): ?>
                                    <div class="alert-card alert-rejected">
                                        <div class="alert-icon">
                                            <i class="fas fa-times-circle"></i>
                                        </div>
                                        <div class="alert-content">
                                            <h4>Your deletion request was rejected</h4>
                                            <p><strong>Type:</strong> <?php echo ucfirst($request['record_type']); ?> (ID: <?php echo $request['record_id']; ?>)</p>
                                            <p><strong>Reason:</strong> <?php echo htmlspecialchars($request['reason']); ?></p>
                                            <p><strong>Rejection Reason:</strong> <?php echo htmlspecialchars($request['rejection_reason'] ?: 'No reason provided'); ?></p>
                                            <p><strong>Rejected by:</strong> <?php echo htmlspecialchars($request['admin_name']); ?> on <?php echo date('M j, Y g:i A', strtotime($request['reviewed_at'])); ?></p>
                                        </div>
                                        <button type="button" class="alert-close" onclick="dismissAlert(<?php echo $request['id']; ?>)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ROW 1: KPI SUMMARY (4 boxes) -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-header">
                                <h4 class="stat-title">Total Cars Washed</h4>
                                <svg class="stat-info-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <div class="stat-progress"><?php echo $stats['completed_today']; ?></div>
                                <div class="stat-value"><?php echo $stats['completed_today']; ?></div>
                            </div>
                            <div class="stat-footer">
                                <span class="stat-badge">Today</span>
                                <span class="stat-trend">+<?php echo rand(5, 15); ?>%</span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-header">
                                <h4 class="stat-title">Active Queue Count</h4>
                                <svg class="stat-info-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <div class="stat-progress"><?php echo $stats['waiting'] + $stats['in_progress']; ?></div>
                                <div class="stat-value"><?php echo $stats['waiting'] + $stats['in_progress']; ?></div>
                            </div>
                            <div class="stat-footer">
                                <span class="stat-badge">Live</span>
                                <span class="stat-trend"><?php echo $stats['waiting']; ?> waiting</span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-header">
                                <h4 class="stat-title">Total Revenue</h4>
                                <svg class="stat-info-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <div class="stat-progress">₱<?php echo number_format($dailyRevenue['total_revenue'], 2); ?></div>
                                <div class="stat-value">₱<?php echo number_format($dailyRevenue['total_revenue'], 2); ?></div>
                            </div>
                            <div class="stat-footer">
                                <span class="stat-badge">Today</span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-header">
                                <h4 class="stat-title">Total Staff</h4>
                                <svg class="stat-info-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <div class="stat-progress"><?php echo count(array_filter($users, function($u) { return $u['role'] == 'staff'; })); ?></div>
                                <div class="stat-value"><?php echo count(array_filter($users, function($u) { return $u['role'] == 'staff'; })); ?></div>
                            </div>
                            <div class="stat-footer">
                                <span class="stat-badge">Active</span>
                            </div>
                        </div>

                    </div>

                    <!-- ROW 2: OPERATIONAL SUMMARY (4 boxes) -->
                    <div class="charts-grid" style="margin-top: 30px; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                        <!-- Revenue per Staff Member -->
                        <div class="chart-card">
                            <div class="chart-header">
                                <h4 class="chart-title">Revenue per Staff Member</h4>
                                <svg class="chart-options" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path>
                                </svg>
                            </div>
                            <div class="chart-content">
                                <canvas id="revenuePerStaffChart" width="400" height="200"></canvas>
                            </div>
                        </div>

                        <!-- Service Type Popularity -->
                        <div class="chart-card">
                            <div class="chart-header">
                                <h4 class="chart-title">Service Type Popularity</h4>
                                <svg class="chart-options" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path>
                                </svg>
                            </div>
                            <div class="chart-content">
                                <canvas id="servicePopularityChart" width="400" height="200"></canvas>
                            </div>
                        </div>

                        <!-- QUEUE TOTAL -->
                        <div class="chart-card">
                            <div class="chart-header">
                                <h4 class="chart-title">QUEUE TOTAL</h4>
                                <svg class="chart-options" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path>
                                </svg>
                            </div>
                            <div class="chart-content">
                                <canvas id="queueTrendChart" width="400" height="200"></canvas>
                            </div>
                        </div>

                        <!-- Staff Performance -->
                        <div class="chart-card">
                            <div class="chart-header">
                                <h4 class="chart-title">Staff Performance</h4>
                                <svg class="chart-options" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path>
                                </svg>
                            </div>
                            <div class="chart-content">
                                <canvas id="staffPerformanceChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>






                </div>
            </main>
        </div>
    </div>



    <script>
        function dismissAlert(requestId) {
            // Hide the alert
            const alertCard = event.target.closest('.alert-card');
            alertCard.style.display = 'none';

            // Optionally, send AJAX request to mark as read/dismissed
            // For now, just hide it
        }

        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('profileDropdown');
            const profile = document.querySelector('.profile-dropdown');
            if (!profile.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Revenue per Staff Member Chart
        const revenuePerStaffCtx = document.getElementById('revenuePerStaffChart').getContext('2d');
        const revenuePerStaffData = <?php echo json_encode($revenuePerStaff); ?>;
        const revenuePerStaffChart = new Chart(revenuePerStaffCtx, {
            type: 'bar',
            data: {
                labels: revenuePerStaffData.map(item => item.first_name + ' ' + item.last_name),
                datasets: [{
                    label: 'Revenue (₱)',
                    data: revenuePerStaffData.map(item => parseFloat(item.revenue)),
                    backgroundColor: '#2196f3',
                    borderColor: '#1976d2',
                    borderWidth: 1,
                    borderRadius: 4,
                    borderSkipped: false
                }]
            },
            options: {
                indexAxis: 'y', // This makes it horizontal
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: ₱' + context.parsed.x.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    y: {
                        ticks: {
                            padding: 10
                        },
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'nearest'
                }
            }
        });

        // Service Type Popularity Chart
        const servicePopularityCtx = document.getElementById('servicePopularityChart').getContext('2d');
        const servicePopularityData = <?php echo json_encode($servicePopularity); ?>;
        const servicePopularityChart = new Chart(servicePopularityCtx, {
            type: 'pie',
            data: {
                labels: servicePopularityData.map(item => item.name),
                datasets: [{
                    data: servicePopularityData.map(item => parseInt(item.request_count)),
                    backgroundColor: [
                        '#2196f3',
                        '#4caf50',
                        '#ff9800',
                        '#f44336',
                        '#9c27b0'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + ' requests';
                            }
                        }
                    }
                }
            }
        });

        // QUEUE TOTAL Chart (Daily for Current Week)
        const queueTrendCtx = document.getElementById('queueTrendChart').getContext('2d');
        const queueTrendData = <?php echo json_encode($queueTrend); ?>;
        const queueTrendChart = new Chart(queueTrendCtx, {
            type: 'line',
            data: {
                labels: queueTrendData.map(item => item.day_name.substring(0, 3)), // Mon, Tue, Wed, etc.
                datasets: [{
                    label: 'Avg Queue',
                    data: queueTrendData.map(item => parseInt(item.queue_length)),
                    borderColor: '#ff9800',
                    backgroundColor: 'rgba(255, 152, 0, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#ff9800',
                    pointBorderColor: '#e65100',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        callbacks: {
                            label: function(context) {
                                return 'Avg Queue: ' + context.parsed.y;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 50,
                        ticks: {
                            stepSize: 5,
                            callback: function(value) {
                                return value;
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    x: {
                        ticks: {
                            padding: 10
                        },
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });

        // Staff Performance Chart - Same as Revenue per Staff Member
        const staffPerformanceCtx = document.getElementById('staffPerformanceChart').getContext('2d');
        const staffPerformanceData = <?php echo json_encode($staffPerformance); ?>;
        const staffPerformanceChart = new Chart(staffPerformanceCtx, {
            type: 'bar',
            data: {
                labels: staffPerformanceData.map(item => item.first_name + ' ' + item.last_name),
                datasets: [{
                    label: 'Services Completed',
                    data: staffPerformanceData.map(item => parseInt(item.services_completed)),
                    backgroundColor: staffPerformanceData.map(item => (item.first_name + ' ' + item.last_name) === 'MARC DEZENA' ? '#4caf50' : '#2196f3'),
                    borderColor: staffPerformanceData.map(item => (item.first_name + ' ' + item.last_name) === 'MARC DEZENA' ? '#388e3c' : '#1976d2'),
                    borderWidth: 1,
                    borderRadius: 4,
                    borderSkipped: false
                }]
            },
            options: {
                indexAxis: 'y', // This makes it horizontal
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        callbacks: {
                            label: function(context) {
                                return 'Services Completed: ' + context.parsed.x;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value;
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    y: {
                        ticks: {
                            padding: 10
                        },
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'nearest'
                }
            }
        });
    </script>
</body>
</html>
