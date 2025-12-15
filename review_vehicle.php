<?php
require_once '../config/session_config.php';
require_once __DIR__ . '/Vehicle.php';
require_once __DIR__ . '/Customer.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id']);
    $plate_number = trim($_POST['plate_number']);
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $color = trim($_POST['color']);

    // Load customer to get phone for redirect
    $customerClass = new Customer();
    $customer = $customerClass->getById($customer_id);

    // If user confirmed registration
    if (isset($_POST['confirm'])) {
        $vehicleClass = new Vehicle();
        $vehicleId = $vehicleClass->create([
            'customer_id' => $customer_id,
            'plate_number' => $plate_number,
            'vehicle_type_id' => 1, // Default vehicle type
            'brand' => $brand,
            'model' => $model,
            'color' => $color
        ]);

        if ($vehicleId) {
            // Store a success message
            $_SESSION['success_message'] = 'Vehicle successfully registered.';
            header("Location: search_customer.php?phone=" . urlencode($customer['phone']));
            exit;
        } else {
            $error = 'Failed to register vehicle. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Vehicle - Car Wash Pro</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="background-blur" style="background-image: url('../assets/images/Mercedes.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat; background-attachment: fixed; filter: blur(2px); position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;"></div>
    <header class="header header-relative" style="background: transparent;">
        <div class="container">
            <nav class="nav">
                <a href="../index.php" class="btn btn-secondary">← Home</a>
                <a href="../register.php" class="btn btn-primary">Register Now</a>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="form-container" style="max-width: 600px; margin: 2rem auto;">
                <h2 style="color: #333; text-align: center; margin-bottom: 1rem;">Review Vehicle Details</h2>
                <p style="color: #666; text-align: center; margin-bottom: 2rem;">Please check the details before saving the vehicle.</p>

                <div class="review-box" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem;">
                    <div class="review-item" style="display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid #dee2e6;">
                        <span style="font-weight: 500; color: #495057;">Plate Number:</span>
                        <span style="color: #212529; font-weight: 600;"><?php echo htmlspecialchars($_POST['plate_number']); ?></span>
                    </div>
                    <div class="review-item" style="display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid #dee2e6;">
                        <span style="font-weight: 500; color: #495057;">Brand:</span>
                        <span style="color: #212529;"><?php echo htmlspecialchars($_POST['brand']); ?></span>
                    </div>
                    <div class="review-item" style="display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid #dee2e6;">
                        <span style="font-weight: 500; color: #495057;">Model:</span>
                        <span style="color: #212529;"><?php echo htmlspecialchars($_POST['model']); ?></span>
                    </div>
                    <div class="review-item" style="display: flex; justify-content: space-between;">
                        <span style="font-weight: 500; color: #495057;">Color:</span>
                        <span style="color: #212529;"><?php echo htmlspecialchars($_POST['color']); ?></span>
                    </div>
                </div>

                <form method="POST">
                    <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>">
                    <input type="hidden" name="plate_number" value="<?php echo htmlspecialchars($plate_number); ?>">
                    <input type="hidden" name="brand" value="<?php echo htmlspecialchars($brand); ?>">
                    <input type="hidden" name="model" value="<?php echo htmlspecialchars($model); ?>">
                    <input type="hidden" name="color" value="<?php echo htmlspecialchars($color); ?>">

                    <div class="form-actions" style="display: flex; gap: 1rem; justify-content: center;">
                        <button type="submit" name="confirm" class="btn btn-primary" style="flex: 1;">Register Vehicle</button>
                        <a href="add_vehicle.php?customer_id=<?php echo $customer_id; ?>&plate_number=<?php echo urlencode($plate_number); ?>&brand=<?php echo urlencode($brand); ?>&model=<?php echo urlencode($model); ?>&color=<?php echo urlencode($color); ?>" class="btn btn-secondary" style="flex: 1; text-align: center; text-decoration: none;">Edit Details</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
