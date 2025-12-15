<?php
// Staff customers management
require_once '../config/session_config.php';
require_once '../classes/Customer.php';
require_once '../classes/Queue.php';

requireRole('staff');

$pageTitle = 'Customer Management';

$customer = new Customer();
$queue = new Queue();

// Get total registered customers
$totalCustomers = $customer->getTotalRegisteredCustomers();

// Get customers with their vehicles and service history
$customersWithDetails = $customer->getCustomersWithDetails(20);

// Get customers with unclaimed vehicles
$unclaimedCustomers = $queue->getUnclaimedCustomers();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management - Car Wash Pro Staff</title>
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
            <h1 class="header-title">Customer Management</h1>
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
                <!-- Customer Statistics -->
                <div class="queue-section">
                    <div class="section-header">
                        <h2 class="section-title">Customer Overview</h2>
                    </div>

                    <div class="queue-stats-section">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $totalCustomers; ?></h3>
                                    <p>Total Registered Customers</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-car"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo array_sum(array_column($customersWithDetails, 'total_vehicles')); ?></h3>
                                    <p>Total Vehicles</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-tools"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo array_sum(array_column($customersWithDetails, 'total_services')); ?></h3>
                                    <p>Total Services Completed</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Details Section -->
                <div class="queue-section">
                    <div class="section-header">
                        <h2 class="section-title">Customer Details & History</h2>
                        <p class="section-subtitle">Complete overview of all registered customers, their vehicles, and service history</p>
                    </div>

                    <div class="customer-cards-container">
                        <?php if (empty($customersWithDetails)): ?>
                            <div class="empty-state">
                                <i class="fas fa-users"></i>
                                <h4>No Customers Found</h4>
                                <p>No customers have been registered yet.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($customersWithDetails as $cust): ?>
                                <div class="customer-card">
                                    <div class="customer-header">
                                        <div class="customer-info">
                                            <h3><?php echo htmlspecialchars($cust['first_name'] . ' ' . $cust['last_name']); ?></h3>
                                            <div class="customer-meta">
                                                <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($cust['phone']); ?></span>
                                                <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($cust['email'] ?? 'N/A'); ?></span>
                                                <span><i class="fas fa-calendar"></i> Joined <?php echo date('M d, Y', strtotime($cust['created_at'])); ?></span>
                                            </div>
                                        </div>
                                        <div class="customer-stats">
                                            <div class="stat-item">
                                                <span class="stat-number"><?php echo $cust['total_vehicles']; ?></span>
                                                <span class="stat-label">Vehicles</span>
                                            </div>
                                            <div class="stat-item">
                                                <span class="stat-number"><?php echo $cust['total_services']; ?></span>
                                                <span class="stat-label">Services</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="customer-details">
                                        <div class="vehicles-section">
                                            <h4><i class="fas fa-car"></i> Vehicles</h4>
                                            <?php if ($cust['total_vehicles'] > 0): ?>
                                                <div class="vehicle-tags">
                                                    <?php
                                                    $plates = explode(', ', $cust['vehicle_plates']);
                                                    foreach ($plates as $plate): ?>
                                                        <span class="vehicle-tag"><?php echo htmlspecialchars($plate); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <p class="no-data">No vehicles registered</p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="service-history-section">
                                            <h4><i class="fas fa-history"></i> Recent Service History</h4>
                                            <?php
                                            $serviceHistory = $customer->getCustomerServiceHistory($cust['id'], 3);
                                            if (!empty($serviceHistory)): ?>
                                                <div class="service-history-list">
                                                    <?php foreach ($serviceHistory as $service): ?>
                                                        <div class="service-item">
                                                            <div class="service-info">
                                                                <span class="service-name"><?php echo htmlspecialchars($service['service_name']); ?></span>
                                                                <span class="service-price">₱<?php echo number_format($service['price'], 2); ?></span>
                                                            </div>
                                                            <div class="service-meta">
                                                                <span class="service-date"><?php echo date('M d, Y', strtotime($service['service_date'])); ?></span>
                                                                <span class="status-badge status-<?php echo str_replace('_', '-', $service['status']); ?>">
                                                                    <?php echo $service['status_display']; ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <p class="no-data">No service history</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Unclaimed Vehicles Section -->
                <div class="queue-section">
                    <div class="section-header">
                        <h2 class="section-title">Unclaimed Vehicles</h2>
                        <p class="section-subtitle">Vehicles that have been serviced but not yet claimed by customers</p>
                    </div>

                    <div class="queue-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Phone</th>
                                    <th>Vehicle</th>
                                    <th>Service</th>
                                    <th>Completed Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($unclaimedCustomers)): ?>
                                    <tr class="empty-row">
                                        <td colspan="6" class="text-center">
                                            <i class="fas fa-car"></i>
                                            <div class="empty-message">
                                                <h4>No Unclaimed Vehicles</h4>
                                                <p>All serviced vehicles have been claimed.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($unclaimedCustomers as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($item['phone']); ?></td>
                                            <td><?php echo htmlspecialchars($item['plate_number']); ?></td>
                                            <td><?php echo htmlspecialchars($item['service_name']); ?></td>
                                            <td><?php echo date('M d, Y H:i', strtotime($item['completed_at'])); ?></td>
                                            <td>
                                                <span class="status-badge status-to_be_claimed">
                                                    To Be Claimed
                                                </span>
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
</body>
</html>
