<?php
// Staff queue management - combined Active Queue + Control Panel
require_once '../config/session_config.php';
require_once '../classes/Queue.php';

requireRole('staff');

// Prevent all caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$queue = new Queue();
$message = '';
$error = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $queueId = (int)($_POST['queue_id'] ?? 0);

    if ($action === 'start' && $queueId > 0) {
        try {
            $queue->startService($queueId, $_SESSION['user_id']);
            header('Location: queue_management.php?success=started');
            exit();
        } catch (Exception $e) {
            $error = 'Failed to start service: ' . $e->getMessage();
        }
    } elseif ($action === 'complete' && $queueId > 0) {
        try {
            $queue->completeService($queueId);
            header('Location: queue_management.php?success=completed');
            exit();
        } catch (Exception $e) {
            $error = 'Failed to complete service: ' . $e->getMessage();
        }
    } elseif ($action === 'claim' && $queueId > 0) {
        try {
            $queue->claimService($queueId);
            header('Location: queue_management.php?success=claimed');
            exit();
        } catch (Exception $e) {
            $error = 'Failed to claim service: ' . $e->getMessage();
        }
    }

    // Other actions like call_next, mark_claimed, etc.
}

// Get all queue items for staff view (with assigned staff names)
$currentQueue = $queue->getAllQueueItemsForStaff();
$currentServices = $queue->getStaffCurrentServices($_SESSION['user_id']);
$allQueueItems = $queue->getAllQueueItems();

// Filter logic
$filter = $_GET['filter'] ?? 'all';
$filteredQueue = $currentQueue;
if ($filter === 'waiting') {
    $filteredQueue = array_filter($currentQueue, fn($item) => $item['status'] === 'waiting');
} elseif ($filter === 'in_progress') {
    $filteredQueue = array_filter($currentQueue, fn($item) => $item['status'] === 'in_progress');
} elseif ($filter === 'to_be_claimed') {
    $filteredQueue = array_filter($currentQueue, fn($item) => $item['status'] === 'to_be_claimed');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Management - Car Wash Pro Staff</title>
    <link rel="stylesheet" href="../assets/css/unified-layout.css">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
</head>
<body>
    <div class="admin-layout">
        <!-- LEFT SIDEBAR -->
        <aside class="admin-sidebar">
            <?php include 'sidebar.php'; ?>
        </aside>

        <!-- TOP HEADER BAR -->
        <header class="admin-header">
            <h1 class="header-title">Queue Management</h1>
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
            <?php if ($message): ?>
                <div class="info-message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Active Queue Section -->
            <div class="queue-split-container">
                <div class="queue-section active-queue">
                    <h3>Active Queue</h3>
                    <div class="queue-list">
                        <?php foreach ($filteredQueue as $item): ?>
                            <div class="queue-item-card">
                                <div class="queue-item-header">
                                    <span class="position-badge">#<?php echo $item['position']; ?></span>
                                    <span class="status-badge status-<?php echo $item['status']; ?>"><?php echo ucfirst($item['status']); ?></span>
                                </div>
                                <div class="queue-item-content">
                                    <div class="customer-info">
                                        <strong><?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></strong>
                                    </div>
                                    <div class="vehicle-info">
                                        <strong><?php echo htmlspecialchars($item['plate_number']); ?></strong>
                                    </div>
                                    <div class="assigned-staff-info">
                                        <small>Assigned to: <?php echo htmlspecialchars($item['assigned_staff_name']); ?></small>
                                    </div>
                                </div>
                                <div class="queue-item-actions">
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="queue_id" value="<?php echo $item['id']; ?>">
                                        <?php if ($item['status'] === 'waiting'): ?>
                                            <button type="submit" name="action" value="start" class="btn btn-primary btn-small">Accept</button>
                                        <?php elseif ($item['status'] === 'in_progress' && $item['assigned_staff_id'] == $_SESSION['user_id']): ?>
                                            <button type="submit" name="action" value="complete" class="btn btn-primary btn-small">Complete</button>
                                        <?php elseif ($item['status'] === 'in_progress' && $item['assigned_staff_id'] != $_SESSION['user_id'] && $item['assigned_staff_id'] !== null): ?>
                                            <span class="btn btn-secondary btn-small disabled">Assigned to: <?php echo htmlspecialchars($item['assigned_staff_name']); ?></span>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Ready to Claim Section -->
                <div class="queue-section ready-to-claim">
                    <h3>Ready to Claim</h3>
                    <div class="queue-list">
                        <?php foreach ($currentQueue as $item): ?>
                            <?php if ($item['status'] === 'to_be_claimed'): ?>
                                <div class="queue-item-card ready">
                                    <div class="queue-item-header">
                                        <span class="status-badge status-<?php echo $item['status']; ?>"><?php echo ucfirst($item['status']); ?></span>
                                    </div>
                                    <div class="queue-item-content">
                                        <div class="customer-info">
                                            <strong><?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></strong>
                                        </div>
                                        <div class="vehicle-info">
                                            <strong><?php echo htmlspecialchars($item['plate_number']); ?></strong>
                                        </div>
                                        <div class="assigned-staff-info">
                                            <small>Assigned to: <?php echo htmlspecialchars($item['assigned_staff_name']); ?></small>
                                        </div>
                                    </div>
                                    <div class="queue-item-actions">
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="queue_id" value="<?php echo $item['id']; ?>">
                                            <?php if ($item['assigned_staff_id'] == $_SESSION['user_id']): ?>
                                                <button type="submit" name="action" value="mark_paid" class="btn btn-success btn-small">Done</button>
                                            <?php elseif ($item['assigned_staff_id'] != $_SESSION['user_id'] && $item['assigned_staff_id'] !== null): ?>
                                                <span class="btn btn-secondary btn-small disabled">Assigned to: <?php echo htmlspecialchars($item['assigned_staff_name']); ?></span>
                                            <?php endif; ?>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
