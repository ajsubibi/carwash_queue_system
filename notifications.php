<?php
// Staff notifications page
require_once '../config/session_config.php';
require_once '../classes/Queue.php';

requireRole('staff');

$queue = new Queue();

// Get notifications (recent queue updates, completed services, etc.)
$notifications = [];

// Get recent completed services by this staff member
$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT sh.*, c.first_name, c.last_name, c.phone, v.plate_number, st.name as service_name
    FROM service_history sh
    JOIN customers c ON sh.customer_id = c.id
    JOIN vehicles v ON sh.vehicle_id = v.id
    JOIN service_types st ON sh.service_type_id = st.id
    WHERE sh.staff_id = ? AND sh.end_time >= DATE_SUB(NOW(), INTERVAL 1 DAY)
    ORDER BY sh.end_time DESC
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$recentServices = $stmt->fetchAll();

// Get current queue status
$currentQueue = $queue->getAllQueueItems();
$waitingCount = count(array_filter($currentQueue, fn($item) => $item['status'] === 'waiting'));
$inProgressCount = count(array_filter($currentQueue, fn($item) => $item['status'] === 'in_progress'));

// Create notifications based on activity
if ($waitingCount > 0) {
    $notifications[] = [
        'type' => 'info',
        'message' => "There are {$waitingCount} customers waiting in queue.",
        'time' => 'Now'
    ];
}

if ($inProgressCount > 0) {
    $notifications[] = [
        'type' => 'warning',
        'message' => "You have {$inProgressCount} service(s) in progress.",
        'time' => 'Now'
    ];
}

foreach ($recentServices as $service) {
    $notifications[] = [
        'type' => 'success',
        'message' => "Completed service for {$service['first_name']} {$service['last_name']} - {$service['plate_number']} ({$service['service_name']})",
        'time' => date('g:i A', strtotime($service['end_time']))
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Car Wash Pro Staff</title>
    <link rel="stylesheet" href="../assets/css/manager.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-layout">
        <!-- LEFT SIDEBAR -->
        <aside class="admin-sidebar">
            <?php include 'sidebar.php'; ?>
        </aside>

        <!-- TOP HEADER BAR -->
        <header class="admin-header">
            <h1 class="header-title">Notifications</h1>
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
                <div class="page-header">
                </div>

                <?php if (empty($notifications)): ?>
                    <div class="empty-notifications">
                        <div class="empty-icon">🔔</div>
                        <h3>No new notifications</h3>
                        <p>You're all caught up!</p>
                    </div>
                <?php else: ?>
                    <div class="notifications-list">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-item notification-<?php echo $notification['type']; ?>">
                                <div class="notification-content">
                                    <p><?php echo htmlspecialchars($notification['message']); ?></p>
                                    <span class="notification-time"><?php echo $notification['time']; ?></span>
                                </div>
                                <div class="notification-icon">
                                    <?php
                                    switch ($notification['type']) {
                                        case 'success':
                                            echo '✅';
                                            break;
                                        case 'warning':
                                            echo '⚠️';
                                            break;
                                        case 'info':
                                            echo 'ℹ️';
                                            break;
                                        default:
                                            echo '🔔';
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>

    <style>
        .empty-notifications {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .notifications-list {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .notification-item {
            display: flex;
            align-items: center;
            padding: 1.5rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }

        .notification-success {
            border-left-color: #4caf50;
        }

        .notification-warning {
            border-left-color: #ff9800;
        }

        .notification-info {
            border-left-color: #2196f3;
        }

        .notification-content {
            flex: 1;
        }

        .notification-content p {
            margin: 0 0 0.5rem 0;
            font-weight: 500;
        }

        .notification-time {
            font-size: 0.9rem;
            color: #666;
        }

        .notification-icon {
            font-size: 1.5rem;
            margin-left: 1rem;
        }

        .quick-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        @media (max-width: 768px) {
            .quick-actions {
                flex-direction: column;
            }

            .notification-item {
                flex-direction: column;
                text-align: center;
            }

            .notification-icon {
                margin-left: 0;
                margin-top: 1rem;
            }
        }
    </style>

    <script>
        // Profile dropdown toggle function
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        // Close profile dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('profileDropdown');
            const avatar = event.target.closest('.user-avatar');
            if (!avatar && dropdown && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
            }
        });
    </script>
</body>
</html>
