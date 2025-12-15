<?php
// Public queue display
require_once 'config/session_config.php';
require_once 'classes/Queue.php';

// Prevent all caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$queue = new Queue();

// Handle POST request for adding service to queue
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['service_only']) && $_POST['service_only'] == '1') {
        $customer_id = intval($_POST['customer_id'] ?? 0);
        $vehicle_id = intval($_POST['vehicle_id'] ?? 0);
        $service_type_id = intval($_POST['service_type_id'] ?? 0);

        if ($customer_id > 0 && $vehicle_id > 0 && $service_type_id > 0) {
            try {
                // Check if vehicle can be submitted (not in active queue)
                if (!$queue->canSubmitVehicle($vehicle_id)) {
                    header('Location: queue.php?error=vehicle_in_queue');
                    exit();
                }

                $queueId = $queue->addToQueue($customer_id, $vehicle_id, $service_type_id);
                // Get the position for success message
                $position = $queue->getPositionById($queueId);
                header('Location: queue.php?success=service_booking&queue=' . $position);
                exit();
            } catch (Exception $e) {
                // Handle error, perhaps redirect with error
                header('Location: queue.php?error=1');
                exit();
            }
        } else {
            header('Location: queue.php?error=1');
            exit();
        }
    }
}

$currentQueue = $queue->getCurrentQueue();
$joined = isset($_GET['joined']) && $_GET['joined'] == '1';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Current Queue - Car Wash Pro</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&display=swap" rel="stylesheet">
    <meta http-equiv="refresh" content="30">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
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

        .form-container {
            max-width: 1000px;
            margin: 2rem auto;
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }

        .form-container h2 {
            font-size: 2rem;
            color: #333;
            margin-bottom: 0.5rem;
            text-align: center;
        }

        .form-container > p {
            text-align: center;
            color: #666;
            margin-bottom: 2rem;
        }

        .success-message {
            background-color: #e8f5e9;
            color: #2e7d32;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #4caf50;
        }

        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #c62828;
        }

        /* Empty Queue State */
        .empty-queue {
            text-align: center;
            padding: 3rem 2rem;
        }

        .empty-queue h3 {
            font-size: 1.5rem;
            color: #333;
            margin: 1rem 0;
        }

        .empty-queue p {
            color: #666;
            margin-bottom: 2rem;
        }

        /* Queue Table */
        .queue-table-container {
            overflow-x: auto;
            margin-bottom: 2rem;
        }

        .queue-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .queue-table thead {
            background: #f8f9fa;
        }

        .queue-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }

        .queue-table td {
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
            color: #555;
        }

        .queue-table tr:hover {
            background: #f8f9fa;
        }

        .queue-table .position {
            font-weight: 700;
            font-size: 1.2rem;
            color: #2196f3;
        }

        .queue-table small {
            color: #888;
            font-size: 0.85rem;
        }

        /* Status badges */
        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
        }

        .status-waiting {
            background: #fff3cd;
            color: #856404;
        }

        .status-in_progress {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-to_be_claimed {
            background: #cce5ff;
            color: #004085;
        }

        /* Buttons */
        .form-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.8rem 2rem;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
        }

        .btn-primary {
            background: #2196f3;
            color: white;
        }

        .btn-primary:hover {
            background: #1976d2;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(33, 150, 243, 0.4);
        }

        .btn-secondary {
            background: #757575;
            color: white;
        }

        .btn-secondary:hover {
            background: #616161;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(117, 117, 117, 0.3);
        }

        /* In Progress Section */
        .in-progress-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .in-progress-section h3 {
            margin-bottom: 1rem;
            font-size: 1.4rem;
        }

        .in-progress-cars {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
        }

        .in-progress-card {
            background: rgba(255, 255, 255, 0.15);
            padding: 1.2rem;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .in-progress-card .car-info {
            margin-bottom: 1rem;
        }

        .in-progress-card .car-info > div:first-child {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .finish-time {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 0.5rem;
        }

        .finish-time > div:last-child {
            font-size: 1.2rem;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-container {
                margin: 1rem;
                padding: 2rem 1.5rem;
            }

            .form-container h2 {
                font-size: 1.5rem;
            }

            .queue-table {
                font-size: 0.9rem;
            }

            .queue-table th,
            .queue-table td {
                padding: 0.7rem 0.5rem;
            }

            .form-buttons {
                flex-direction: column;
            }

            .form-buttons .btn {
                width: 100%;
            }

            .in-progress-cars {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="nav">
                <a href="index.php" class="btn btn-secondary">← Home</a>
                <a href="register.php" class="btn btn-primary">Register Now</a>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="form-container">
                <h2>Current Queue Status</h2>
                <p>Real-time queue updates every 30 seconds</p>

                <?php if ($joined): ?>
                    <div class="success-message">
                        ✅ Successfully joined the queue! Your position will be updated shortly.
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['success'])): ?>
                    <div class="success-message">
                        <?php if ($_GET['success'] === 'registration'): ?>
                            Service registered successfully! Your queue number is: <strong><?php echo htmlspecialchars($_GET['queue'] ?? ''); ?></strong>
                        <?php elseif ($_GET['success'] === 'replacement'): ?>
                            Vehicle replaced successfully! Your queue number is: <strong><?php echo htmlspecialchars($_GET['queue'] ?? ''); ?></strong>
                        <?php elseif ($_GET['success'] === 'service_booking'): ?>
                            Service booked successfully! Your queue number is: <strong><?php echo htmlspecialchars($_GET['queue'] ?? ''); ?></strong>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="error-message">
                        <?php if ($_GET['error'] === 'vehicle_in_queue'): ?>
                            This vehicle is already in the queue. Please wait for the current service to complete or contact staff.
                        <?php else: ?>
                            An error occurred while processing your request. Please try again.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php
                // Filter in-progress cars
                $inProgressCars = array_filter($currentQueue, function($item) {
                    return $item['status'] === 'in_progress';
                });
                ?>

                <?php if (!empty($inProgressCars)): ?>
                    <!-- In Progress Section -->
                    <div class="in-progress-section">
                        <h3>🚗 Currently Being Washed</h3>
                        <div class="in-progress-cars">
                            <?php foreach ($inProgressCars as $car): ?>
                                <div class="in-progress-card">
                                    <div class="car-info">
                                        <div><?php echo htmlspecialchars($car['first_name'] . ' ' . $car['last_name']); ?></div>
                                        <div><?php echo htmlspecialchars($car['plate_number']); ?></div>
                                        <div style="font-size: 0.9rem; opacity: 0.9;"><?php echo htmlspecialchars($car['service_name']); ?></div>
                                    </div>
                                    <div class="finish-time">
                                        <span>Est. Time to Finish:</span>
                                        <div><?php echo $car['estimated_wait_to_finish']; ?> min</div>
                                    </div>
                                    <?php if ($car['staff_first_name']): ?>
                                        <div style="margin-top: 0.5rem; opacity: 0.8; font-size: 0.9rem;">
                                            Serviced by: <?php echo htmlspecialchars(($car['staff_first_name'] ?? '') . ' ' . ($car['staff_last_name'] ?? '')); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($currentQueue)): ?>
                    <!-- Empty Queue State -->
                    <div class="empty-queue">
                        <div style="font-size: 4rem; margin-bottom: 1rem;">🚗</div>
                        <h3>No vehicles in queue</h3>
                        <p>The queue is currently empty. Be the first to book your service!</p>
                        <a href="register.php" class="btn btn-primary">Join the Queue</a>
                    </div>
                <?php else: ?>
                    <!-- Queue Table -->
                    <div class="queue-table-container">
                        <table class="queue-table">
                            <thead>
                                <tr>
                                    <th>Position</th>
                                    <th>Customer</th>
                                    <th>Vehicle</th>
                                    <th>Service</th>
                                    <th>Status</th>
                                    <th>Staff</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($currentQueue as $item): ?>
                                    <tr>
                                        <td class="position"><?php echo $item['position']; ?></td>
                                        <td class="customer">
                                            <?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?>
                                        </td>
                                        <td class="vehicle">
                                            <?php echo htmlspecialchars($item['plate_number']); ?><br>
                                            <small><?php echo htmlspecialchars($item['vehicle_type']); ?></small>
                                        </td>
                                        <td class="service">
                                            <?php echo htmlspecialchars($item['service_name']); ?><br>
                                            <small>₱<?php echo number_format($item['price'], 2); ?></small>
                                        </td>
                                        <td class="status">
                                            <span class="status-badge status-<?php echo $item['status']; ?>">
                                                <?php
                                                switch ($item['status']) {
                                                    case 'waiting':
                                                        echo 'WAITING';
                                                        break;
                                                    case 'in_progress':
                                                        echo 'IN PROGRESS';
                                                        break;
                                                    case 'completed':
                                                        echo 'COMPLETED';
                                                        break;
                                                    case 'to_be_claimed':
                                                        echo 'READY FOR PICKUP';
                                                        break;
                                                }
                                                ?>
                                            </span>
                                        </td>
                                        <td class="staff">
                                            <?php if ($item['staff_first_name']): ?>
                                                <?php echo htmlspecialchars(($item['staff_first_name'] ?? '') . ' ' . ($item['staff_last_name'] ?? '')); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="form-buttons">
                        <button type="button" onclick="location.reload()" class="btn btn-secondary">Refresh</button>
                        <a href="register.php" class="btn btn-primary">Join the Queue</a>
                        <a href="classes/search_customer.php" class="btn btn-secondary">My Record</a>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['registration_data']) && isset($_SESSION['in_review_process'])): ?>
                    <div class="form-buttons" style="margin-top: 1rem;">
                        <a href="review.php" class="btn btn-secondary">← Back to Review</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>