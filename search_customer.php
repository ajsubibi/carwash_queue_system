nn<?php
// Search customer page
require_once '../config/session_config.php';
require_once __DIR__ . '/Customer.php';
require_once __DIR__ . '/Vehicle.php';
require_once __DIR__ . '/Queue.php';

$message = '';
$customer = null;
$vehicles = [];

if (isset($_GET['phone'])) {
    $phone = trim($_GET['phone']);

    if (!empty($phone)) {
        $customerClass = new Customer();
        $vehicleClass = new Vehicle();
        $queueClass = new Queue();

        $customer = $customerClass->getByPhone($phone);

        if ($customer) {
            $vehicles = $vehicleClass->getByCustomerId($customer['id']);

            // Check queue status for each vehicle
            foreach ($vehicles as &$vehicle) {
                $vehicle['can_book'] = $queueClass->canSubmitVehicle($vehicle['id']);
                $vehicle['in_queue'] = !$vehicle['can_book'];

                // Get latest queue entry to show actual status
                $latestQueue = $queueClass->getLatestQueueForVehicle($vehicle['id']);
                $vehicle['latest_status'] = $latestQueue ? $latestQueue['status'] : null;
                $vehicle['latest_queue_id'] = $latestQueue ? $latestQueue['id'] : null;
            }
        } else {
            $message = 'Customer not found with phone number: ' . htmlspecialchars($phone);
        }
    } else {
        $message = 'Please provide a phone number to search.';
    }
} else {
    $message = 'Please provide a phone number to search for a customer.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Customer - Car Wash Pro</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            position: relative;
        }
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('../assets/images/Mercedes.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            filter: blur(2px);
            z-index: -1;
        }
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.3);
            z-index: -1;
        }
    </style>
</head>
<body>
    <header class="header header-relative" style="background: transparent;">
        <div class="container">
            <nav class="nav">
                <a href="../index.php" class="btn btn-secondary">← Home</a>
                <a href="../register.php" class="btn btn-secondary">Register</a>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="form-container" style="margin-top: -10px;">
                <h2>Customer Search</h2>

                <!-- Search Form -->
                <form method="GET" action="search_customer.php" class="registration-form">
                    <div class="form-section">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">Phone Number *</label>
                                <input type="tel" id="phone" name="phone" required
                                       pattern="[\+]?[\d\s\-\(\)]+" placeholder="+63 917 123 4567"
                                       value="<?php echo htmlspecialchars($_GET['phone'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-buttons">
                        <button type="submit" class="btn btn-primary">Search Customer</button>
                    </div>
                </form>

                <?php if ($customer): ?>
                    <!-- Customer Information -->
                    <div class="form-section" style="margin-top: 2rem;">
                        <h3>Customer Details</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Name</label>
                                <input type="text" value="<?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>" readonly style="background-color: #f5f5f5;">
                            </div>
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="tel" value="<?php echo htmlspecialchars($customer['phone']); ?>" readonly style="background-color: #f5f5f5;">
                            </div>
                        </div>
                        <?php if ($customer['email']): ?>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" value="<?php echo htmlspecialchars($customer['email']); ?>" readonly style="background-color: #f5f5f5;">
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Vehicles Section -->
                    <div class="form-section">
                        <h3>Registered Vehicles</h3>
                        <?php if (!empty($vehicles)): ?>
                            <div class="vehicles-list" style="margin-top: 1rem;">
                                <?php foreach ($vehicles as $vehicle): ?>
                                    <div class="vehicle-item" style="border: 1px solid #ddd; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem; background-color: #fafafa;">
                                        <h4 style="margin-bottom: 1rem; color: #2196F3;"><?php echo htmlspecialchars($vehicle['vehicle_type_name']); ?></h4>
                                        <div class="vehicle-details" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                                            <?php if ($vehicle['plate_number']): ?>
                                                <div><strong>Plate Number:</strong> <?php echo htmlspecialchars($vehicle['plate_number']); ?></div>
                                            <?php endif; ?>
                                            <?php if ($vehicle['brand']): ?>
                                                <div><strong>Brand:</strong> <?php echo htmlspecialchars($vehicle['brand']); ?></div>
                                            <?php endif; ?>
                                            <?php if ($vehicle['model']): ?>
                                                <div><strong>Model:</strong> <?php echo htmlspecialchars($vehicle['model']); ?></div>
                                            <?php endif; ?>
                                            <?php if ($vehicle['color']): ?>
                                                <div><strong>Color:</strong> <?php echo htmlspecialchars($vehicle['color']); ?></div>
                                            <?php endif; ?>
                                            <?php if ($vehicle['latest_status']): ?>
                                                <div style="color: <?php echo ($vehicle['latest_status'] === 'waiting' || $vehicle['latest_status'] === 'in_progress') ? '#f44336' : '#4caf50'; ?>;">
                                                    <strong>Status:</strong>
                                                    <?php
                                                    switch ($vehicle['latest_status']) {
                                                        case 'waiting':
                                                            echo 'Waiting in queue';
                                                            break;
                                                        case 'in_progress':
                                                            echo 'Service in progress';
                                                            break;
                                                        case 'to_be_claimed':
                                                            echo 'Ready for pickup';
                                                            break;
                                                        case 'claimed':
                                                            echo 'Service completed';
                                                            break;
                                                        default:
                                                            echo htmlspecialchars($vehicle['latest_status']);
                                                    }
                                                    ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="vehicle-actions" style="margin-top: 1.5rem; text-align: center;">
                                            <?php if ($vehicle['can_book']): ?>
                                                <a href="book_service.php?customer_id=<?php echo $customer['id']; ?>&vehicle_id=<?php echo $vehicle['id']; ?>" class="btn btn-primary">Book Service</a>
                                            <?php else: ?>
                                                <button class="btn btn-secondary" disabled style="background-color: #ccc; cursor: not-allowed;">Currently in Queue</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state" style="text-align: center; padding: 2rem; color: #666; background-color: #f9f9f9; border-radius: 8px; margin-top: 1rem;">
                                <div style="font-size: 2rem; margin-bottom: 0.5rem;">🚗</div>
                                <p>No vehicles registered yet.</p>
                            </div>
                        <?php endif; ?>

                        <!-- Action Buttons -->
                        <div class="form-buttons" style="margin-top: 2rem;">
                            <a href="add_vehicle.php?customer_id=<?php echo $customer['id']; ?>" class="btn btn-primary">Add New Vehicle</a>
                            <a href="../register.php" class="btn btn-secondary">Register for Service</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>


