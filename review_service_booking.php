<?php
// Review service booking information
require_once '../config/session_config.php';
require_once __DIR__ . '/Customer.php';
require_once __DIR__ . '/Vehicle.php';
require_once __DIR__ . '/Service.php';

$message = '';
$customer = null;
$vehicle = null;
$service = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['customer_id']) && isset($_POST['vehicle_id']) && isset($_POST['service_type_id'])) {
    $customer_id = intval($_POST['customer_id']);
    $vehicle_id = intval($_POST['vehicle_id']);
    $service_type_id = intval($_POST['service_type_id']);

    if (!empty($customer_id) && !empty($vehicle_id) && !empty($service_type_id)) {
        $customerClass = new Customer();
        $vehicleClass = new Vehicle();
        $serviceClass = new Service();

        $customer = $customerClass->getById($customer_id);
        $vehicle = $vehicleClass->getById($vehicle_id);
        $service = $serviceClass->getServiceTypeById($service_type_id);

        if (!$customer) {
            $message = 'Customer not found.';
        } elseif (!$vehicle) {
            $message = 'Vehicle not found.';
        } elseif ($vehicle['customer_id'] != $customer_id) {
            $message = 'Vehicle does not belong to this customer.';
        } elseif (!$service) {
            $message = 'Service not found.';
        }
    } else {
        $message = 'Invalid data provided.';
    }
} else {
    $message = 'Invalid access. Please book a service first.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Service Booking - Car Wash Pro</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="background-blur" style="background-image: url('../assets/images/Mercedes.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat; background-attachment: fixed; filter: blur(1.5px); position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;"></div>
    <header class="header header-relative" style="background: transparent;">
        <div class="container">
            <nav class="nav">
                <a href="../index.php" class="btn btn-secondary">← Home</a>
                <a href="../register.php" class="btn btn-primary">Register Now</a>
            </nav>
    </header>

    <main>
        <div class="container">
            <div class="customer-search">
                <h2>Review Service Booking</h2>
                <?php if ($customer && $vehicle && $service): ?>
                    <p>Please review the details below before confirming your service booking.</p>
                <?php endif; ?>

                <?php if ($message): ?>
                    <div class="info-message"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <?php if ($customer && $vehicle && $service): ?>
                    <!-- Review Information -->
                    <div class="review-section">
                        <h3>Booking Details</h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="label">Customer Name:</span>
                                <span class="value"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Phone Number:</span>
                                <span class="value"><?php echo htmlspecialchars($customer['phone']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Vehicle:</span>
                                <span class="value"><?php echo htmlspecialchars($vehicle['plate_number']); ?> (<?php echo htmlspecialchars($vehicle['vehicle_type_name']); ?>)</span>
                            </div>
                            <?php if ($vehicle['brand']): ?>
                                <div class="info-item">
                                    <span class="label">Brand:</span>
                                    <span class="value"><?php echo htmlspecialchars($vehicle['brand']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($vehicle['model']): ?>
                                <div class="info-item">
                                    <span class="label">Model:</span>
                                    <span class="value"><?php echo htmlspecialchars($vehicle['model']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($vehicle['color']): ?>
                                <div class="info-item">
                                    <span class="label">Color:</span>
                                    <span class="value"><?php echo htmlspecialchars($vehicle['color']); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="info-item">
                                <span class="label">Service Type:</span>
                                <span class="value"><?php echo htmlspecialchars($service['name']); ?> - ₱<?php echo number_format($service['price'], 2); ?> (<?php echo $service['duration_minutes']; ?> min)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Confirm Booking Form -->
                    <div class="form-container">
                        <form method="POST" action="../queue.php">
                            <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                            <input type="hidden" name="vehicle_id" value="<?php echo $vehicle['id']; ?>">
                            <input type="hidden" name="service_type_id" value="<?php echo $service['id']; ?>">
                            <input type="hidden" name="service_only" value="1">

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Confirm</button>
                                <a href="book_service.php?customer_id=<?php echo $customer['id']; ?>&vehicle_id=<?php echo $vehicle['id']; ?>" class="btn btn-secondary">Back to Service Selection</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>


</body>
</html>

<style>
    .customer-search {
        max-width: 800px;
        margin: 0 auto;
    }

    .customer-search h2 {
        color: white;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
    }

    .customer-search p {
        color: white;
        text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
    }

    .info-message {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1rem;
        background-color: #e3f2fd;
        color: #1976d2;
        border: 1px solid #2196f3;
    }

    .review-section {
        background: white;
        border-radius: 12px;
        padding: 2rem;
        margin: 2rem 0;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }

    .info-item {
        display: flex;
        justify-content: space-between;
        padding: 0.5rem 0;
        border-bottom: 1px solid #e0e0e0;
    }

    .info-item:last-child {
        border-bottom: none;
    }

    .label {
        font-weight: 500;
        color: #555;
    }

    .value {
        color: #333;
    }

    .form-container {
        background: white;
        border-radius: 12px;
        padding: 2rem;
        margin: 2rem 0;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }

    .btn {
        display: inline-block;
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 500;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 1rem;
    }

    .btn-primary {
        background-color: #2196f3;
        color: white;
    }

    .btn-primary:hover {
        background-color: #1976d2;
    }

    .btn-secondary {
        background-color: #757575;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #616161;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        justify-content: center;
        margin-top: 2rem;
    }

    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }

        .form-actions {
            flex-direction: column;
        }
    }
</style>
