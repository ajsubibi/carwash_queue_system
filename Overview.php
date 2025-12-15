<?php
// Staff active queue management
require_once '../config/session_config.php';
require_once '../config/database.php';
require_once '../classes/Queue.php';

requireRole('staff');

$pageTitle = 'DASHBOARD';

$queue = new Queue();
$currentQueue = $queue->getAllQueueItemsForStaff();

// Calculate statistics for current staff member
$staffId = $_SESSION['user_id'];
$totalWaiting = count(array_filter($currentQueue, fn($item) => $item['status'] === 'waiting' && ($item['assigned_staff_id'] === null || $item['assigned_staff_id'] == $staffId)));
$totalInProgress = count(array_filter($currentQueue, fn($item) => $item['status'] === 'in_progress' && $item['assigned_staff_id'] == $staffId));
$totalReadyForPickup = count(array_filter($currentQueue, fn($item) => $item['status'] === 'to_be_claimed' && $item['assigned_staff_id'] == $staffId));
$totalClaimed = count(array_filter($currentQueue, fn($item) => $item['status'] === 'claimed' && $item['assigned_staff_id'] == $staffId));

// Calculate completed today for this staff member
$totalCompletedToday = count(array_filter($currentQueue, fn($item) => $item['status'] === 'claimed' && $item['assigned_staff_id'] == $staffId && isset($item['completed_at']) && date('Y-m-d', strtotime($item['completed_at'])) === date('Y-m-d')));

// Calculate total unique customers served today by this staff member
$totalCustomersToday = count(array_unique(array_column(array_filter($currentQueue, fn($item) => $item['status'] === 'claimed' && $item['assigned_staff_id'] == $staffId && isset($item['completed_at']) && date('Y-m-d', strtotime($item['completed_at'])) === date('Y-m-d')), 'customer_id')));

// Calculate total revenue from claimed services today only
$db = getDB();
$stmt = $db->prepare("
    SELECT COALESCE(SUM(st.price), 0) as today_revenue
    FROM queue q
    JOIN service_types st ON q.service_type_id = st.id
    WHERE q.status = 'claimed' AND DATE(q.claimed_at) = CURDATE()
");
$stmt->execute();
$revenueResult = $stmt->fetch();
$totalRevenue = $revenueResult['today_revenue'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $queueId = (int)($_POST['queue_id'] ?? 0);

    if ($action === 'start' && $queueId > 0) {
        try {
            $queue->startService($queueId, $_SESSION['user_id']);
            header('Location: Overview.php?success=started');
            exit();
        } catch (Exception $e) {
            $error = 'Failed to start service: ' . $e->getMessage();
        }
    } elseif ($action === 'complete' && $queueId > 0) {
        try {
            $queue->completeService($queueId);
            header('Location: Overview.php?success=completed');
            exit();
        } catch (Exception $e) {
            $error = 'Failed to complete service: ' . $e->getMessage();
        }
    } elseif ($action === 'claim' && $queueId > 0) {
        try {
            $queue->markAsPaid($queueId);
            header('Location: Overview.php?success=claimed');
            exit();
        } catch (Exception $e) {
            $error = 'Failed to claim service: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overview - Car Wash Pro Staff</title>
    <link rel="stylesheet" href="../assets/css/manager.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <?php include 'sidebar.php'; ?>
        </aside>

        <!-- Header -->
        <header class="admin-header">
            <h1 class="header-title">Overview</h1>
            <div class="header-actions">
                <div class="profile-dropdown">
                    <img src="../assets/images/profiles/default.jpg" alt="Profile" class="user-avatar" onclick="toggleProfileDropdown(); return false;">
                    <div id="profileDropdown" class="profile-dropdown-content" style="display: none;">
                        <a href="profile.php" class="profile-dropdown-item">
                            Profile
                        </a>
                        <a href="settings.php" class="profile-dropdown-item">
                            Settings
                        </a>
                        <a href="../login/logout.php" class="profile-dropdown-item">
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="admin-main">
                <div class="container">
                    <!-- Messages -->
                    <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php
                            switch ($_GET['success']) {
                                case 'started': echo 'Service started successfully.'; break;
                                case 'completed': echo 'Service completed successfully.'; break;
                                case 'claimed': echo 'Service claimed and payment recorded successfully.'; break;
                            }
                            ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Queue Management Section -->
                    <div class="queue-section">
                        <div class="section-header">
                        </div>



                        <!-- Queue Statistics -->
                        <div class="queue-stats-section">
                            <div class="stats-grid">
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="stat-content">
                                        <h3><?php echo $totalWaiting; ?></h3>
                                        <p>Waiting</p>
                                    </div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-tools"></i>
                                    </div>
                                    <div class="stat-content">
                                        <h3><?php echo $totalInProgress; ?></h3>
                                        <p>In Progress</p>
                                    </div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-hand-holding"></i>
                                    </div>
                                    <div class="stat-content">
                                        <h3><?php echo $totalReadyForPickup; ?></h3>
                                        <p>Ready for Pick Up</p>
                                    </div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-car"></i>
                                    </div>
                                    <div class="stat-content">
                                        <h3><?php echo $totalCompletedToday; ?></h3>
                                        <p>Total Cars Washed Today</p>
                                    </div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div class="stat-content">
                                        <h3><?php echo $totalCustomersToday; ?></h3>
                                        <p>Total Customers Today</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Queue Items List -->
                        <div class="queue-table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Position</th>
                                        <th>Customer</th>
                                        <th>Vehicle</th>
                                        <th>Service</th>
                                        <th>Assigned To</th>
                                        <th>Status</th>
                                        <th>EST. WAIT TIME TO FINISH</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($currentQueue)): ?>
                                        <tr class="empty-row">
                                            <td colspan="8" class="text-center">
                                                <i class="fas fa-car"></i>
                                                <div class="empty-message">
                                                    <h4>No Items in Queue</h4>
                                                    <p>All vehicles have been serviced.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($currentQueue as $item): ?>
                                            <tr class="queue-row status-<?php echo $item['status']; ?>">
                                                <td><?php echo $item['position']; ?></td>
                                                <td><?php echo htmlspecialchars(($item['first_name'] ?? '') . ' ' . ($item['last_name'] ?? '')); ?><br><small><?php echo htmlspecialchars($item['phone']); ?></small></td>
                                                <td><?php echo htmlspecialchars($item['plate_number']); ?></td>
                                                <td><?php echo htmlspecialchars($item['service_name']); ?> (₱<?php echo number_format($item['price'] ?? 0, 2); ?>)</td>
                                                <td><?php echo htmlspecialchars($item['assigned_staff_name'] ?? 'Not yet assigned'); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $item['status']; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $item['status'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($item['status'] === 'waiting'): ?>
                                                        <?php echo $item['estimated_wait_to_finish']; ?> min
                                                    <?php elseif ($item['status'] === 'in_progress'): ?>
                                                        <?php echo $item['estimated_wait_to_finish']; ?> min
                                                    <?php elseif ($item['status'] === 'to_be_claimed'): ?>
                                                        Ready to claim
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <form method="POST" action="" style="display: inline;">
                                                        <input type="hidden" name="queue_id" value="<?php echo $item['id']; ?>">
                                                        <?php if ($item['status'] === 'waiting'): ?>
                                                            <button type="submit" name="action" value="start" class="btn btn-primary btn-small"
                                                                    onclick="return confirm('Start service for this customer?')">Accept</button>
                                                        <?php elseif ($item['status'] === 'in_progress' && $item['assigned_staff_id'] == $_SESSION['user_id']): ?>
                                                            <button type="submit" name="action" value="complete" class="btn btn-primary btn-small"
                                                                    onclick="return confirm('Mark service as completed?')">Complete</button>
                                                        <?php elseif ($item['status'] === 'in_progress' && $item['assigned_staff_id'] != $_SESSION['user_id'] && $item['assigned_staff_id'] !== null): ?>
                                                            <span class="btn btn-secondary btn-small disabled">Assigned to: <?php echo htmlspecialchars($item['assigned_staff_name']); ?></span>
                                                        <?php elseif ($item['status'] === 'to_be_claimed' && $item['assigned_staff_id'] == $_SESSION['user_id']): ?>
                                                            <button type="submit" name="action" value="claim" class="btn btn-success btn-small"
                                                                    onclick="return confirm('Mark service as claimed and record payment?')">Claimed</button>
                                                        <?php elseif ($item['status'] === 'to_be_claimed' && $item['assigned_staff_id'] != $_SESSION['user_id'] && $item['assigned_staff_id'] !== null): ?>
                                                            <span class="btn btn-secondary btn-small disabled">Assigned to: <?php echo htmlspecialchars($item['assigned_staff_name']); ?></span>
                                                        <?php endif; ?>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
    </div>

   


    <script>
        // Profile dropdown functionality
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) {
                const currentDisplay = dropdown.style.display;
                if (currentDisplay === 'block') {
                    dropdown.style.display = 'none';
                    console.log('Dropdown hidden');
                } else {
                    dropdown.style.display = 'block';
                    console.log('Dropdown shown');
                }
            } else {
                console.error('Profile dropdown element not found');
            }
            return false; // Prevent default behavior
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('profileDropdown');
            const avatar = document.querySelector('.user-avatar');

            if (dropdown && avatar && dropdown.style.display === 'block') {
                if (!avatar.contains(event.target) && !dropdown.contains(event.target)) {
                    dropdown.style.display = 'none';
                    console.log('Dropdown closed by clicking outside');
                }
            }
        });

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const avatar = document.querySelector('.user-avatar');
            const dropdown = document.getElementById('profileDropdown');

            console.log('Page loaded. Elements found:', {
                avatar: !!avatar,
                dropdown: !!dropdown
            });

            if (avatar) {
                avatar.style.cursor = 'pointer';
                console.log('Avatar cursor set to pointer');
            }
        });

        function callNextCustomer() {
            // Find the first waiting customer
            const waitingItems = document.querySelectorAll('tr:has(.status-waiting)');
            if (waitingItems.length > 0) {
                const firstItem = waitingItems[0];
                const position = firstItem.cells[0].textContent;
                alert(`Calling customer in position ${position}`);
                // You could add audio notification here
            } else {
                alert('No waiting customers in queue.');
            }
        }
    </script>
</body>
</html>
