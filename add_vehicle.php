<?php
require_once '../config/session_config.php';
require_once __DIR__ . '/Customer.php';

$customer = null;
$message = '';

if (isset($_GET['customer_id'])) {
    $customer_id = intval($_GET['customer_id']);
    $customerClass = new Customer();
    $customer = $customerClass->getById($customer_id);
    if (!$customer) $message = 'Customer not found.';
} else {
    $message = 'Invalid access. Please search for a customer first.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Vehicle - Car Wash Pro</title>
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
        </div>
    </header>

    <main>
        <div class="container">
            <div class="form-container" style="max-width: 800px; margin: 2rem auto;">
                <h2 style="color: #333; text-align: center; margin-bottom: 1rem;">Add Vehicle</h2>
                <?php if ($customer): ?>
                    <p style="color: #666; text-align: center; margin-bottom: 2rem;">Add a new vehicle for <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>.</p>
                <?php endif; ?>

                <?php if ($message): ?>
                    <div class="info-message" style="padding: 1rem; border-radius: 8px; margin-bottom: 1rem; background-color: #e3f2fd; color: #1976d2; border: 1px solid #2196f3;"><?php echo htmlspecialchars($message); ?></div>
                <?php elseif ($customer): ?>
                    <!-- Add Vehicle Form -->
                    <form method="POST" action="review_vehicle.php">
                        <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                        <input type="hidden" name="customer_name" value="<?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>">

                        <div class="form-group">
                            <label for="customer_name">Customer Name</label>
                            <input type="text" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>" readonly class="readonly-field">
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($customer['phone']); ?>" readonly class="readonly-field">
                        </div>

                        <div class="form-group">
                            <label for="plate_number">Plate Number *</label>
                            <input type="text" id="plate_number" name="plate_number" required
                                   placeholder="ABC 123" style="text-transform: uppercase;">
                        </div>

                        <div class="form-group">
                            <label for="brand">Brand</label>
                            <input type="text" id="brand" name="brand" placeholder="e.g., Toyota">
                        </div>

                        <div class="form-group">
                            <label for="model">Model</label>
                            <input type="text" id="model" name="model" placeholder="e.g., Camry">
                        </div>

                        <div class="form-group">
                            <label for="color">Color</label>
                            <input type="text" id="color" name="color" placeholder="e.g., White">
                        </div>

                        <div class="form-actions" style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
                            <button type="submit" class="btn btn-primary" style="flex: 1;">Review Vehicle</button>
                            <a href="search_customer.php?phone=<?php echo urlencode($customer['phone']); ?>" class="btn btn-secondary" style="flex: 1; text-align: center; text-decoration: none;">Back to Search</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
