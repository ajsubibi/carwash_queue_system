<?php
// Staff service type management - toggle availability only
require_once '../config/session_config.php';
require_once '../classes/Service.php';

requireRole(['staff', 'manager']);

$service = new Service();
$services = $service->getAllServiceTypesIncludingInactive();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_availability') {
        $serviceId = (int)$_POST['service_id'];

        try {
            $service->toggleServiceTypeStatus($serviceId);
            $message = 'Service availability updated successfully.';
            $services = $service->getAllServiceTypesIncludingInactive(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to update service availability: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Availability - Car Wash Pro Staff</title>
    <link rel="stylesheet" href="../assets/css/manager.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <?php include 'sidebar.php'; ?>
        </aside>

        <!-- Header -->
        <header class="admin-header">
            <h1 class="header-title">Service Availability Management</h1>
            <div class="header-actions">
                <div class="profile-dropdown">
                    <img src="../assets/images/profiles/default.jpg" alt="Profile" class="user-avatar" onclick="toggleProfileDropdown()">
                    <div id="profileDropdown" class="profile-dropdown-content">
                        <a href="profile.php" class="profile-dropdown-item">
                            Profile
                        </a>
                        <a href="#" class="profile-dropdown-item">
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
                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Service Management Section -->
                <div class="queue-section">
                    <div class="section-header">
                        <h2 class="section-title">Manage Service Availability</h2>
                        <p class="section-subtitle">Toggle services on/off to control what customers can select during registration.</p>
                    </div>

                    <!-- Service Types List -->
                    <div class="queue-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Service Name</th>
                                    <th>Description</th>
                                    <th>Duration</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($services)): ?>
                                    <tr class="empty-row">
                                        <td colspan="6" class="text-center">
                                            <i class="fas fa-tools"></i>
                                            <div class="empty-message">
                                                <h4>No Service Types Found</h4>
                                                <p>No service types have been configured.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($services as $svc): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($svc['name']); ?></td>
                                            <td><?php echo htmlspecialchars($svc['description'] ?? 'N/A'); ?></td>
                                            <td><?php echo $svc['duration_minutes']; ?> min</td>
                                            <td>₱<?php echo number_format($svc['price'], 2); ?></td>
                                            <td>
                                                <span class="status-badge <?php echo $svc['active'] ? 'status-active' : 'status-inactive'; ?>">
                                                    <?php echo $svc['active'] ? 'Available' : 'Unavailable'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="action" value="toggle_availability">
                                                    <input type="hidden" name="service_id" value="<?php echo $svc['id']; ?>">
                                                    <button type="submit" class="btn btn-secondary btn-small"
                                                            onclick="return confirm('Are you sure you want to <?php echo $svc['active'] ? 'make this service unavailable' : 'make this service available'; ?>?')">
                                                        <?php echo $svc['active'] ? 'Make Unavailable' : 'Make Available'; ?>
                                                    </button>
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
    </script>

    <style>
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .info-text {
            color: #666;
            margin-bottom: 1rem;
            font-style: italic;
        }

        .btn-small {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
        }
    </style>
</body>
</html>
