<?php
// Home page for public customers
require_once 'classes/Service.php';

$service = new Service();
$services = $service->getAllServiceTypes();

// Create a map of service names to their data for easy lookup
$serviceMap = [];
foreach ($services as $svc) {
    $serviceMap[$svc['name']] = $svc;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Wash Pro - Professional Car Washing Services</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>


    <main>
        <section class="hero" style="background-image: url('assets/images/Mercedes.jpg');">
            <div class="container">
                <div class="hero-overlay">
                    <h2>Welcome to Car Wash Pro</h2>
                    <p>Professional car washing services with modern technology and expert care.</p>
                    <div class="hero-buttons">
                        <a href="register.php" class="btn btn-primary">Register Now</a>
                        <a href="queue.php" class="btn btn-secondary">View Queue</a>
                        <a href="classes/search_customer.php" class="btn btn-secondary">My Record</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <h3 style="font-size: 2.2rem; position: relative; text-align: center; margin-bottom: 2rem;">
                    Why Choose Us?
                    <div style="width: 100px; height: 3px; background-color: #FFD700; margin: 0.5rem auto 0;"></div>
                </h3>
                <div class="features-grid">
                    <div class="feature-card" style="background-image: url('assets/images/car1.jpg');">
                        <div class="feature-overlay">
                            <h4>Expert Service</h4>
                            <p>Professional technicians using premium products and equipment.</p>
                        </div>
                    </div>
                    <div class="feature-card" style="background-image: url('assets/images/car2.jpg');">
                        <div class="feature-overlay">
                            <h4>Quick & Efficient</h4>
                            <p>Fast service without compromising on quality.</p>
                        </div>
                    </div>
                    <div class="feature-card" style="background-image: url('assets/images/car 3.jpg');">
                        <div class="feature-overlay">
                            <h4>Affordable Prices</h4>
                            <p>Competitive pricing for all our services.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="services">
            <div class="container">
                <h3 style="font-size: 2.2rem; position: relative; text-align: center; margin-bottom: 2rem;">
                    Our Services
                    <div style="width: 100px; height: 3px; background-color: #FFD700; margin: 0.5rem auto 0;"></div>
                </h3>
                <div class="services-grid">
                    <?php
                    $displayServices = [
                        ['name' => 'Quick Wash', 'description' => 'Fast exterior wash', 'duration' => 15],
                        ['name' => 'Basic Wash', 'description' => 'Exterior wash and dry', 'duration' => 30],
                        ['name' => 'Full Service Wash', 'description' => 'Interior and exterior cleaning', 'duration' => 60],
                        ['name' => 'Deluxe Detailing', 'description' => 'Complete detailing service', 'duration' => 120]
                    ];

                    foreach ($displayServices as $displayService):
                        $dbService = $serviceMap[$displayService['name']] ?? null;
                        $price = $dbService ? number_format($dbService['price'], 2) : '0.00';
                        $duration = $dbService ? $dbService['duration_minutes'] : $displayService['duration'];
                    ?>
                    <div class="service-card">
                        <h4><?php echo htmlspecialchars($displayService['name']); ?></h4>
                        <p><?php echo htmlspecialchars($displayService['description']); ?></p>
                        <div class="service-details">
                            <span class="duration"><?php echo $duration; ?> min</span>
                            <span class="price">₱<?php echo $price; ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 Car Wash Pro. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>