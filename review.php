<?php
// Review and confirm registration
require_once 'config/session_config.php';
require_once 'classes/Service.php';
require_once 'classes/Customer.php';
require_once 'classes/Vehicle.php';
require_once 'classes/Queue.php';

if (!isset($_SESSION['registration_data'])) {
    header('Location: register.php');
    exit();
}

// Mark that user has reached the review step
$_SESSION['in_review_process'] = true;

$formData = $_SESSION['registration_data'];
$service = new Service();
$vehicleTypes = $service->getAllVehicleTypes();
$services = $service->getAllServiceTypes();

$selectedVehicleType = null;
$selectedService = null;

foreach ($vehicleTypes as $type) {
    if ($type['id'] == $formData['vehicle_type_id']) {
        $selectedVehicleType = $type;
        break;
    }
}

foreach ($services as $svc) {
    if ($svc['id'] == $formData['service_type_id']) {
        $selectedService = $svc;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    // Clear all session data and redirect to home
    unset($_SESSION['registration_data']);
    unset($_SESSION['in_review_process']);
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    try {
        $customerClass = new Customer();
        $vehicleClass = new Vehicle();
        $queueClass = new Queue();

        // Check if customer exists
        $existingCustomer = $customerClass->getByPhone($formData['phone']);

        if (!$existingCustomer) {
            // Create new customer
            $customerId = $customerClass->create([
                'first_name' => $formData['first_name'],
                'last_name' => $formData['last_name'],
                'phone' => $formData['phone'],
                'email' => $formData['email']
            ]);
        } else {
            $customerId = $existingCustomer['id'];
        }

        // Check if vehicle exists
        $existingVehicle = $vehicleClass->getByPlateNumber($formData['plate_number']);

        if (!$existingVehicle || $existingVehicle['customer_id'] != $customerId) {
            // Create new vehicle
            $vehicleId = $vehicleClass->create([
                'customer_id' => $customerId,
                'plate_number' => $formData['plate_number'],
                'vehicle_type_id' => $formData['vehicle_type_id'],
                'brand' => $formData['brand'],
                'model' => $formData['model'],
                'color' => $formData['color']
            ]);
        } else {
            $vehicleId = $existingVehicle['id'];
        }

        // Add to queue
        $queueId = $queueClass->addToQueue($customerId, $vehicleId, $formData['service_type_id']);

        // Clear session data
        unset($_SESSION['registration_data']);

        // Redirect to queue view
        header('Location: queue.php?joined=1');
        exit();

    } catch (Exception $e) {
        $error = 'An error occurred while processing your request. Please try again.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review & Confirm - Car Wash Pro</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background-image: url('assets/images/Mercedes.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            font-family: 'Poppins', sans-serif;
        }

        .header {
            background: transparent;
            padding: 1rem 0;
        }

        .review-container {
            max-width: 900px;
            margin: 2rem auto;
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }

        .review-container h2 {
            font-size: 2rem;
            color: #333;
            margin-bottom: 0.5rem;
            text-align: center;
        }

        .review-container > p {
            text-align: center;
            color: #666;
            margin-bottom: 2rem;
        }

        .review-sections {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .review-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 12px;
            border-left: 4px solid #2196f3;
        }

        .review-section h3 {
            font-size: 1.3rem;
            color: #2196f3;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .review-item {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .review-item:last-child {
            border-bottom: none;
        }

        .review-item .label {
            font-weight: 500;
            color: #555;
        }

        .review-item .value {
            color: #333;
            text-align: right;
            font-weight: 400;
        }

        .confirm-form {
            text-align: center;
            margin: 2rem 0;
        }

        .btn-large {
            padding: 1rem 3rem;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .review-actions {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1.5rem;
        }

        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #c62828;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .review-container {
                margin: 1rem;
                padding: 2rem 1.5rem;
            }

            .review-container h2 {
                font-size: 1.5rem;
            }

            .review-item {
                flex-direction: column;
                gap: 0.3rem;
            }

            .review-item .value {
                text-align: left;
            }

            .review-actions {
                flex-direction: column;
            }

            .review-actions .btn,
            .review-actions form {
                width: 100%;
            }

            .review-actions button,
            .review-actions a {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="nav">
                <a href="register.php" class="btn btn-secondary">← Back to Form</a>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="review-container">
                <h2>Review Your Information</h2>
                <p>Please review your details before confirming your booking.</p>

                <?php if (isset($error)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="review-sections">
                    <!-- Customer Information -->
                    <div class="review-section">
                        <h3>Customer Information</h3>
                        <div class="review-item">
                            <span class="label">Name:</span>
                            <span class="value"><?php echo htmlspecialchars($formData['first_name'] . ' ' . $formData['last_name']); ?></span>
                        </div>
                        <div class="review-item">
                            <span class="label">Phone:</span>
                            <span class="value"><?php echo htmlspecialchars($formData['phone']); ?></span>
                        </div>
                        <?php if (!empty($formData['email'])): ?>
                            <div class="review-item">
                                <span class="label">Email:</span>
                                <span class="value"><?php echo htmlspecialchars($formData['email']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Vehicle Information -->
                    <div class="review-section">
                        <h3>Vehicle Information</h3>
                        <div class="review-item">
                            <span class="label">License Plate:</span>
                            <span class="value"><?php echo htmlspecialchars($formData['plate_number']); ?></span>
                        </div>
                        <div class="review-item">
                            <span class="label">Vehicle Type:</span>
                            <span class="value"><?php echo htmlspecialchars($selectedVehicleType['name']); ?></span>
                        </div>
                        <?php if (!empty($formData['brand'])): ?>
                            <div class="review-item">
                                <span class="label">Brand:</span>
                                <span class="value"><?php echo htmlspecialchars($formData['brand']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($formData['model'])): ?>
                            <div class="review-item">
                                <span class="label">Model:</span>
                                <span class="value"><?php echo htmlspecialchars($formData['model']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($formData['color'])): ?>
                            <div class="review-item">
                                <span class="label">Color:</span>
                                <span class="value"><?php echo htmlspecialchars($formData['color']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Service Information -->
                    <div class="review-section">
                        <h3>Service Information</h3>
                        <div class="review-item">
                            <span class="label">Service:</span>
                            <span class="value"><?php echo htmlspecialchars($selectedService['name']); ?></span>
                        </div>
                        <div class="review-item">
                            <span class="label">Duration:</span>
                            <span class="value"><?php echo $selectedService['duration_minutes']; ?> minutes</span>
                        </div>
                        <div class="review-item">
                            <span class="label">Price:</span>
                            <span class="value">₱<?php echo number_format($selectedService['price'], 2); ?></span>
                        </div>
                        <div class="review-item">
                            <span class="label">Description:</span>
                            <span class="value"><?php echo htmlspecialchars($selectedService['description']); ?></span>
                        </div>
                    </div>
                </div>

                <form method="POST" action="" class="confirm-form">
                    <button type="submit" name="confirm" class="btn btn-primary btn-large">Confirm and Join Queue</button>
                </form>

                <div class="review-actions">
                    <a href="register.php" class="btn btn-secondary">Edit Information</a>
                    <a href="queue.php" class="btn btn-secondary">View Current Queue</a>
                    <form method="POST" action="" style="display: inline;">
                        <button type="submit" name="cancel" class="btn btn-secondary" onclick="return confirm('Are you sure you want to cancel? All entered information will be lost.')">Cancel</button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>