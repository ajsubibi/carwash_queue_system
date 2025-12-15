<?php
// Manager Reports Page
require_once '../config/session_config.php';
require_once '../classes/Service.php';
require_once '../classes/User.php';

requireRole('manager');

$pageTitle = 'Reports';

$service = new Service();
$user = new User();
$message = '';
$reportData = [];
$error = '';

// Validate input dates
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

// Get report parameters
$reportType = $_GET['type'] ?? 'daily';
$startDateRaw = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDateRaw = $_GET['end_date'] ?? date('Y-m-d');

if (!validateDate($startDateRaw) || !validateDate($endDateRaw)) {
    $error = 'Invalid start or end date.';
    $startDate = date('Y-m-d', strtotime('-30 days'));
    $endDate = date('Y-m-d');
} else {
    $startDate = $startDateRaw;
    $endDate = $endDateRaw;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportType = $_POST['report_type'] ?? $reportType;
    $startDatePost = $_POST['start_date'] ?? $startDate;
    $endDatePost = $_POST['end_date'] ?? $endDate;

    if (!validateDate($startDatePost) || !validateDate($endDatePost)) {
        $error = 'Invalid start or end date.';
    } else {
        $startDate = $startDatePost;
        $endDate = $endDatePost;
    }
}

try {
    $pdo = getDB();

    if (!$error) {
        switch ($reportType) {
            case 'daily':
                // Daily service report
                $stmt = $pdo->prepare("SELECT DATE(sh.end_time) as date, COUNT(*) as services_completed, SUM(st.price) as total_revenue FROM service_history sh JOIN service_types st ON sh.service_type_id = st.id WHERE DATE(sh.end_time) BETWEEN ? AND ? GROUP BY DATE(sh.end_time) ORDER BY date DESC");
                $stmt->execute([$startDate, $endDate]);
                $reportData = $stmt->fetchAll();
                break;

            case 'service_type':
                // Service type popularity
                $stmt = $pdo->prepare("SELECT st.name, COUNT(sh.id) as service_count, SUM(st.price) as total_revenue FROM service_history sh JOIN service_types st ON sh.service_type_id = st.id WHERE DATE(sh.end_time) BETWEEN ? AND ? GROUP BY st.id, st.name ORDER BY service_count DESC");
                $stmt->execute([$startDate, $endDate]);
                $reportData = $stmt->fetchAll();
                break;

            case 'staff_performance':
                // Staff performance
                $stmt = $pdo->prepare("SELECT u.first_name, u.last_name, COUNT(sh.id) as services_completed, AVG(TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time)) as avg_service_time FROM service_history sh JOIN users u ON sh.staff_id = u.id WHERE DATE(sh.end_time) BETWEEN ? AND ? GROUP BY u.id, u.first_name, u.last_name ORDER BY services_completed DESC");
                $stmt->execute([$startDate, $endDate]);
                $reportData = $stmt->fetchAll();
                break;

            case 'top_customers':
                $reportData = $service->getTopCustomers($startDate, $endDate);
                break;

            default:
                $error = 'Invalid report type selected.';
                $reportData = [];
        }
    }
} catch (Exception $e) {
    $error = 'Error generating report: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Car Wash Pro Manager</title>
    <link rel="stylesheet" href="../assets/css/manager.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="manager-layout">
        <!-- Sidebar -->
        <aside class="manager-sidebar">
            <?php include 'sidebar.php'; ?>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <?php include 'header.php'; ?>

            <!-- Reports Content -->
            <main class="admin-main">
                <div class="container">
                    <div class="page-header">
                        <h1>Reports</h1>
                        <p>Generate and view reports for your car wash operations</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="error-message">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Report Form -->
                    <div class="form-container">
                        <h3>Generate Report</h3>
                        <form method="POST" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="report_type">Report Type</label>
                                    <select id="report_type" name="report_type" required>
                                        <option value="daily" <?php echo $reportType === 'daily' ? 'selected' : ''; ?>>Daily Services</option>
                                        <option value="service_type" <?php echo $reportType === 'service_type' ? 'selected' : ''; ?>>Service Types</option>
                                        <option value="staff_performance" <?php echo $reportType === 'staff_performance' ? 'selected' : ''; ?>>Staff Performance</option>
                                        <option value="top_customers" <?php echo $reportType === 'top_customers' ? 'selected' : ''; ?>>Top Customers</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="start_date">Start Date</label>
                                    <input type="date" id="start_date" name="start_date" value="<?php echo $startDate; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="end_date">End Date</label>
                                    <input type="date" id="end_date" name="end_date" value="<?php echo $endDate; ?>" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Generate Report</button>
                        </form>
                    </div>

                    <!-- Report Results -->
                    <?php if (!empty($reportData)): ?>
                        <div class="report-results">
                            <div class="report-header">
                                <h3>Report Results</h3>
                                <button type="button" class="btn btn-secondary" onclick="window.print()" id="print-btn">
                                    <i class="fas fa-print"></i> Print Report
                                </button>
                            </div>
                            <div class="table-container">
                                <?php if ($reportType === 'daily'): ?>
                                    <table class="admin-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Services Completed</th>
                                                <th>Total Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData as $row): ?>
                                                <tr>
                                                    <td><?php echo date('M j, Y', strtotime($row['date'])); ?></td>
                                                    <td><?php echo $row['services_completed']; ?></td>
                                                    <td>₱<?php echo number_format($row['total_revenue'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>

                                <?php elseif ($reportType === 'service_type'): ?>
                                    <table class="admin-table">
                                        <thead>
                                            <tr>
                                                <th>Service Type</th>
                                                <th>Services Completed</th>
                                                <th>Total Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData as $row): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                                    <td><?php echo $row['service_count']; ?></td>
                                                    <td>₱<?php echo number_format($row['total_revenue'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>

                                <?php elseif ($reportType === 'staff_performance'): ?>
                                    <table class="admin-table">
                                        <thead>
                                            <tr>
                                                <th>Staff Member</th>
                                                <th>Services Completed</th>
                                                <th>Avg Service Time (min)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData as $row): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                                    <td><?php echo $row['services_completed']; ?></td>
                                                    <td><?php echo $row['avg_service_time'] ? round($row['avg_service_time'], 1) : 'N/A'; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>

                                <?php elseif ($reportType === 'top_customers'): ?>
                                    <table class="admin-table">
                                        <thead>
                                            <tr>
                                                <th>First Name</th>
                                                <th>Last Name</th>
                                                <th>Phone</th>
                                                <th>Plate Number</th>
                                                <th>Total Services</th>
                                                <th>Total Spent</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData as $row): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['first_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['last_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['plate_number'] ?? 'N/A'); ?></td>
                                                    <td><?php echo $row['total_services']; ?></td>
                                                    <td>₱<?php echo number_format($row['total_spent'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
