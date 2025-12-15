<?php
// Staff performance report page
require_once '../config/session_config.php';
require_once '../config/database.php';

requireRole('staff');

// Get performance data
$pdo = getDB();
$staffId = $_SESSION['user_id'];

// Today's stats
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT COUNT(*) as cars_today,
           SUM(st.price) as revenue_today,
           AVG(TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time)) as avg_time_today
    FROM service_history sh
    JOIN service_types st ON sh.service_type_id = st.id
    WHERE sh.staff_id = ? AND DATE(sh.start_time) = ?
");
$stmt->execute([$staffId, $today]);
$todayStats = $stmt->fetch();

// This week's stats
$weekStart = date('Y-m-d', strtotime('monday this week'));
$stmt = $pdo->prepare("
    SELECT COUNT(*) as cars_week,
           SUM(st.price) as revenue_week,
           AVG(TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time)) as avg_time_week
    FROM service_history sh
    JOIN service_types st ON sh.service_type_id = st.id
    WHERE sh.staff_id = ? AND DATE(sh.start_time) >= ?
");
$stmt->execute([$staffId, $weekStart]);
$weekStats = $stmt->fetch();

// This month's stats
$monthStart = date('Y-m-01');
$stmt = $pdo->prepare("
    SELECT COUNT(*) as cars_month,
           SUM(st.price) as revenue_month,
           AVG(TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time)) as avg_time_month
    FROM service_history sh
    JOIN service_types st ON sh.service_type_id = st.id
    WHERE sh.staff_id = ? AND DATE(sh.start_time) >= ?
");
$stmt->execute([$staffId, $monthStart]);
$monthStats = $stmt->fetch();

// Total stats
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_cars,
           SUM(st.price) as total_revenue,
           AVG(TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time)) as avg_time_total
    FROM service_history sh
    JOIN service_types st ON sh.service_type_id = st.id
    WHERE sh.staff_id = ?
");
$stmt->execute([$staffId]);
$totalStats = $stmt->fetch();

// Recent services (last 10)
$stmt = $pdo->prepare("
    SELECT sh.*, c.first_name, c.last_name, v.plate_number, st.name as service_name
    FROM service_history sh
    JOIN customers c ON sh.customer_id = c.id
    JOIN vehicles v ON sh.vehicle_id = v.id
    JOIN service_types st ON sh.service_type_id = st.id
    WHERE sh.staff_id = ?
    ORDER BY sh.end_time DESC
    LIMIT 10
");
$stmt->execute([$staffId]);
$recentServices = $stmt->fetchAll();

// Calculate ratings (if ratings table exists, otherwise show N/A)
$averageRating = 'N/A'; // Placeholder - implement when ratings system is added
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Report - Car Wash Pro Staff</title>
    <link rel="stylesheet" href="../assets/css/unified-layout.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="background-blur" style="background-image: url('../assets/images/Mercedes.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat; background-attachment: fixed; filter: blur(0px); position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;"></div>
    <div class="overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.1); z-index: -1;"></div>

    <div class="admin-layout">
        <!-- LEFT SIDEBAR -->
        <aside class="admin-sidebar">
            <?php include 'sidebar.php'; ?>
        </aside>

        <!-- TOP HEADER BAR -->
        <header class="admin-header">
            <h1 class="header-title">Performance Report</h1>
            <div class="header-actions">
                <button class="notification-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM15 17H9a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V15a2 2 0 01-2 2z"></path>
                    </svg>
                </button>
                <button class="settings-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </button>
                <img src="../assets/images/default-avatar.png" alt="User" class="user-avatar" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNFNUU3RUIiLz4KPHBhdGggZD0iTTIwIDIwQzIyLjc2MTQgMjAgMjUgMTcuNzYxNCAyNSAxNUMyNSAxMi4yMzg2IDIyLjc2MTQgMTAgMjAgMTBDMTcuMjM4NiAxMCAxNSAxMi4yMzg2IDE1IDE1QzE1IDE3Ljc2MTQgMTcgMjAgMjAiIHN0cm9rZT0iIjlDQTNBRiIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiLz4KPHBhdGggZD0iTTMwIDI4QzMwIDI0LjY4NjMgMjYuNDI3MSAyMiAyMiAyMkgyNEMxMy41NzI5IDIyIDEwIDI0LjY4NjMgMTAgMjhWMzBIMzBWMjhaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPgo='">
            </div>
        </header>

        <!-- MAIN CONTENT AREA -->
        <main class="admin-main">
            <div class="container">
                <div class="modern-form-container">
                <h2 class="form-title">Performance Report</h2>

                <!-- Performance Overview -->
                <div class="performance-overview">
                    <div class="overview-card">
                        <h3>Today's Performance</h3>
                        <div class="metric-grid">
                            <div class="metric">
                                <span class="metric-value"><?php echo $todayStats['cars_today'] ?? 0; ?></span>
                                <span class="metric-label">Cars Washed</span>
                            </div>
                            <div class="metric">
                                <span class="metric-value">₱<?php echo number_format($todayStats['revenue_today'] ?? 0, 2); ?></span>
                                <span class="metric-label">Revenue</span>
                            </div>
                            <div class="metric">
                                <span class="metric-value"><?php echo round($todayStats['avg_time_today'] ?? 0); ?>m</span>
                                <span class="metric-label">Avg Time</span>
                            </div>
                        </div>
                    </div>

                    <div class="overview-card">
                        <h3>This Week</h3>
                        <div class="metric-grid">
                            <div class="metric">
                                <span class="metric-value"><?php echo $weekStats['cars_week'] ?? 0; ?></span>
                                <span class="metric-label">Cars Washed</span>
                            </div>
                            <div class="metric">
                                <span class="metric-value">₱<?php echo number_format($weekStats['revenue_week'] ?? 0, 2); ?></span>
                                <span class="metric-label">Revenue</span>
                            </div>
                            <div class="metric">
                                <span class="metric-value"><?php echo round($weekStats['avg_time_week'] ?? 0); ?>m</span>
                                <span class="metric-label">Avg Time</span>
                            </div>
                        </div>
                    </div>

                    <div class="overview-card">
                        <h3>This Month</h3>
                        <div class="metric-grid">
                            <div class="metric">
                                <span class="metric-value"><?php echo $monthStats['cars_month'] ?? 0; ?></span>
                                <span class="metric-label">Cars Washed</span>
                            </div>
                            <div class="metric">
                                <span class="metric-value">₱<?php echo number_format($monthStats['revenue_month'] ?? 0, 2); ?></span>
                                <span class="metric-label">Revenue</span>
                            </div>
                            <div class="metric">
                                <span class="metric-value"><?php echo round($monthStats['avg_time_month'] ?? 0); ?>m</span>
                                <span class="metric-label">Avg Time</span>
                            </div>
                        </div>
                    </div>

                    <div class="overview-card total-card">
                        <h3>All Time</h3>
                        <div class="metric-grid">
                            <div class="metric">
                                <span class="metric-value"><?php echo $totalStats['total_cars'] ?? 0; ?></span>
                                <span class="metric-label">Total Cars</span>
                            </div>
                            <div class="metric">
                                <span class="metric-value">₱<?php echo number_format($totalStats['total_revenue'] ?? 0, 2); ?></span>
                                <span class="metric-label">Total Revenue</span>
                            </div>
                            <div class="metric">
                                <span class="metric-value"><?php echo round($totalStats['avg_time_total'] ?? 0); ?>m</span>
                                <span class="metric-label">Avg Time</span>
                            </div>
                            <div class="metric">
                                <span class="metric-value"><?php echo $averageRating; ?></span>
                                <span class="metric-label">Avg Rating</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Services -->
                <div class="recent-services">
                    <h3>Recent Services</h3>
                    <?php if (empty($recentServices)): ?>
                        <div class="no-services">
                            <div class="empty-icon">🚗</div>
                            <h4>No services completed yet</h4>
                            <p>Your recent services will appear here.</p>
                        </div>
                    <?php else: ?>
                        <div class="services-table">
                            <table class="history-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Customer</th>
                                        <th>Vehicle</th>
                                        <th>Service</th>
                                        <th>Duration</th>
                                        <th>Earnings</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentServices as $service): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y', strtotime($service['start_time'])); ?></td>
                                            <td><?php echo htmlspecialchars($service['first_name'] . ' ' . $service['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($service['plate_number']); ?></td>
                                            <td><?php echo htmlspecialchars($service['service_name']); ?></td>
                                            <td><?php echo round((strtotime($service['end_time']) - strtotime($service['start_time'])) / 60); ?> min</td>
                                            <td>₱<?php echo number_format($service['price'] ?? 0, 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <style>
        .performance-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .overview-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .overview-card h3 {
            margin: 0 0 1.5rem 0;
            color: #2196f3;
            font-size: 1.2rem;
        }

        .total-card {
            background: linear-gradient(135deg, #2196f3, #21cbf3);
            color: white;
        }

        .total-card h3 {
            color: white;
        }

        .metric-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
        }

        .metric {
            text-align: center;
        }

        .metric-value {
            display: block;
            font-size: 1.8rem;
            font-weight: bold;
            color: #2196f3;
        }

        .total-card .metric-value {
            color: white;
        }

        .metric-label {
            font-size: 0.9rem;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .total-card .metric-label {
            color: rgba(255,255,255,0.8);
        }

        .recent-services {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .recent-services h3 {
            margin: 0 0 1.5rem 0;
            color: #2196f3;
        }

        .no-services {
            text-align: center;
            padding: 3rem;
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .services-table {
            overflow-x: auto;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table th,
        .history-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        .history-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        @media (max-width: 768px) {
            .performance-overview {
                grid-template-columns: 1fr;
            }

            .metric-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .history-table {
                font-size: 0.9rem;
            }

            .history-table th,
            .history-table td {
                padding: 0.5rem;
            }
        }
    </style>
</body>
</html>
