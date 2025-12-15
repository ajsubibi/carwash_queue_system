<?php
// Admin notification management page
require_once '../config/session_config.php';
require_once '../classes/Notification.php';

requireRole('admin');

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $notification = new Notification();
    $action = $_POST['action'];

    if ($action === 'mark_read' && isset($_POST['notification_ids'])) {
        foreach ($_POST['notification_ids'] as $id) {
            $notification->markAsRead($id, $_SESSION['user_id']);
        }
    } elseif ($action === 'delete' && isset($_POST['notification_ids'])) {
        foreach ($_POST['notification_ids'] as $id) {
            $notification->delete($id, $_SESSION['user_id']);
        }
    } elseif ($action === 'mark_all_read') {
        $notification->markAllAsRead($_SESSION['user_id']);
    }

    // Redirect to avoid form resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$page = (int)($_GET['page'] ?? 1);
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get notification data
$notification = new Notification();
$stats = $notification->getStats($_SESSION['user_id']);
$notifications = $notification->getByUserIdFiltered($_SESSION['user_id'], $per_page, $offset, $filter);
$total_notifications = $notification->getTotalCount($_SESSION['user_id'], $filter);
$total_pages = ceil($total_notifications / $per_page);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Car Wash Pro Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        .notifications-page {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .notifications-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e5e7eb;
        }

        .notifications-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
        }

        .filters-section {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }

        .filters-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .filters-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }

        .filter-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .filter-btn {
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            background: white;
            color: #6b7280;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .bulk-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .bulk-action-btn {
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            background: white;
            color: #6b7280;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .bulk-action-btn:hover {
            background: #f3f4f6;
        }

        .bulk-action-btn.danger:hover {
            background: #fee2e2;
            color: #dc2626;
            border-color: #dc2626;
        }

        .notifications-list {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
            overflow: hidden;
        }

        .notification-item {
            padding: 1.5rem;
            border-bottom: 1px solid #f3f4f6;
            transition: background-color 0.2s ease;
            position: relative;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item.unread {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
        }

        .notification-item:hover {
            background: #f8f9fa;
        }

        .notification-checkbox {
            position: absolute;
            top: 1.5rem;
            left: 1.5rem;
        }

        .notification-content {
            margin-left: 2rem;
            margin-right: 2rem;
        }

        .notification-message {
            font-size: 1rem;
            color: #1f2937;
            line-height: 1.5;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .notification-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-time {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .notification-type {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: #e5e7eb;
            color: #374151;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .notification-type.queue {
            background: #dbeafe;
            color: #1e40af;
        }

        .notification-type.service {
            background: #dcfce7;
            color: #166534;
        }

        .notification-type.deletion {
            background: #fee2e2;
            color: #dc2626;
        }

        .notification-actions {
            display: flex;
            gap: 0.5rem;
        }

        .notification-action-btn {
            padding: 0.375rem 0.75rem;
            border: 1px solid #d1d5db;
            background: white;
            color: #6b7280;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
        }

        .notification-action-btn:hover {
            background: #f3f4f6;
        }

        .notification-action-btn.primary {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .notification-action-btn.primary:hover {
            background: #2563eb;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .pagination-btn {
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            background: white;
            color: #6b7280;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .pagination-btn:hover,
        .pagination-btn.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .pagination-info {
            font-size: 0.875rem;
            color: #6b7280;
            margin: 0 1rem;
        }

        @media (max-width: 768px) {
            .notifications-page {
                padding: 1rem;
            }

            .notifications-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .filters-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .filter-buttons {
                flex-wrap: wrap;
            }

            .bulk-actions {
                flex-wrap: wrap;
            }

            .notification-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
        }
    </style>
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
                <div class="search-container">
                    <input type="text" class="search-input" placeholder="Search...">
                    <svg class="search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>

                <div class="profile-dropdown">
                    <img src="../assets/images/default-avatar.png" alt="User" class="user-avatar" onclick="toggleProfileDropdown()" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNFNUU3RUIiLz4KPHBhdGggZD0iTTIwIDIwQzIyLjc2MTQgMjAgMjUgMTcuNzYxNCAyNSAxNUMyNSAxMi4yMzg2IDIyLjc2MTQgMTAgMjAgMTBDMTcuMjM4NiAxMCAxNSAxMi4yMzg2IDE1IDE1QzE1IDE3Ljc2MTQgMTcgMjAgMjAiIHN0cm9rZT0iIzlDQTNBRiIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiLz4KPHBhdGggZD0iTTMwIDI4QzMwIDI0LjY4NjMgMjYuNDI3MSAyMiAyMiAyMkgyNEMxMy41NzI5IDIyIDEwIDI0LjY4NjMgMTAgMjhWMzBIMzBWMjhaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPgo='">
                    <div class="profile-dropdown-content" id="profileDropdown">
                        <a href="profile.php" class="profile-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            Profile
                        </a>
                        <a href="settings.php" class="profile-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            Settings
                        </a>
                        <a href="../login/logout.php" class="profile-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- MAIN CONTENT AREA -->
        <main class="admin-main">
            <div class="notifications-page">
                <!-- Filters and Actions -->
                <div class="filters-section">
                    <div class="filters-header">
                        <h3 class="filters-title">Notifications</h3>
                        <div class="bulk-actions">
                            <form method="POST" style="display: inline;">
                                <button type="submit" name="action" value="mark_all_read" class="bulk-action-btn">
                                    Mark All as Read
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="filter-buttons">
                        <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">
                            All (<?php echo $stats['total'] ?? 0; ?>)
                        </a>
                        <a href="?filter=unread" class="filter-btn <?php echo $filter === 'unread' ? 'active' : ''; ?>">
                            Unread (<?php echo $stats['unread'] ?? 0; ?>)
                        </a>
                        <a href="?filter=read" class="filter-btn <?php echo $filter === 'read' ? 'active' : ''; ?>">
                            Read
                        </a>
                        <a href="?filter=today" class="filter-btn <?php echo $filter === 'today' ? 'active' : ''; ?>">
                            Today
                        </a>
                        <a href="?filter=week" class="filter-btn <?php echo $filter === 'week' ? 'active' : ''; ?>">
                            This Week
                        </a>
                    </div>
                </div>

                <!-- Notifications List -->
                <div class="notifications-list">
                    <?php if (!empty($notifications)): ?>
                        <form method="POST" id="bulkForm">
                            <?php foreach ($notifications as $notif): ?>
                                <div class="notification-item <?php echo !$notif['is_read'] ? 'unread' : ''; ?>">
                                    <input type="checkbox" name="notification_ids[]" value="<?php echo $notif['id']; ?>" class="notification-checkbox">
                                    <div class="notification-content">
                                        <div class="notification-message">
                                            <?php echo htmlspecialchars($notif['message']); ?>
                                        </div>
                                        <div class="notification-meta">
                                            <div class="notification-time">
                                                <?php echo date('M j, Y \a\t g:i A', strtotime($notif['created_at'])); ?>
                                            </div>
                                            <div class="notification-actions">
                                                <?php if (!$notif['is_read']): ?>
                                                    <button type="button" onclick="markAsRead(<?php echo $notif['id']; ?>)" class="notification-action-btn primary">
                                                        Mark as Read
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (isset($notif['related_id']) && $notif['related_type']): ?>
                                                    <a href="<?php echo getRelatedLink($notif['related_type'], $notif['related_id']); ?>" class="notification-action-btn">
                                                        View Details
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <!-- Bulk Actions Footer -->
                            <div style="padding: 1rem 1.5rem; border-top: 1px solid #e5e7eb; background: #f8f9fa; display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <button type="submit" name="action" value="mark_read" class="bulk-action-btn">
                                        Mark Selected as Read
                                    </button>
                                    <button type="submit" name="action" value="delete" class="bulk-action-btn danger">
                                        Delete Selected
                                    </button>
                                </div>
                                <div class="pagination-info">
                                    Showing <?php echo ($offset + 1) . ' - ' . min($offset + $per_page, $total_notifications); ?> of <?php echo $total_notifications; ?> notifications
                                </div>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">🔔</div>
                            <h4>No notifications found</h4>
                            <p><?php echo $filter === 'all' ? 'You\'re all caught up!' : 'No notifications match your current filter.'; ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&filter=<?php echo $filter; ?>" class="pagination-btn">Previous</a>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <a href="?page=<?php echo $i; ?>&filter=<?php echo $filter; ?>" class="pagination-btn <?php echo $i === $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&filter=<?php echo $filter; ?>" class="pagination-btn">Next</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Profile dropdown functionality
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        window.onclick = function(event) {
            if (!event.target.matches('.user-avatar')) {
                const dropdowns = document.getElementsByClassName('profile-dropdown-content');
                for (let i = 0; i < dropdowns.length; i++) {
                    const openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }

        // Close profile dropdown when clicking outside (additional handler)
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('profileDropdown');
            const avatar = event.target.closest('.user-avatar');
            if (!avatar && dropdown && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
            }
        });

        // Mark notification as read
        function markAsRead(notificationId) {
            fetch('mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'notification_id=' + notificationId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reload the page to update the UI
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error marking notification as read:', error);
            });
        }

        // Helper function to get related links
        function getRelatedLink(type, id) {
            switch(type) {
                case 'queue':
                    return 'queue_management.php';
                case 'service':
                    return 'manage_services.php';
                case 'deletion':
                    return 'deletion_requests.php';
                default:
                    return '#';
            }
        }
    </script>
</body>
</html>

<?php
// Helper function for related links
function getRelatedLink($type, $id) {
    switch($type) {
        case 'queue':
            return 'queue_management.php';
        case 'service':
            return 'manage_services.php';
        case 'deletion':
            return 'deletion_requests.php';
        default:
            return '#';
    }
}
?>
