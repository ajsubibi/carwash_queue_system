<?php  
// Main Admin reports page
require_once '../config/session_config.php';
require_once '../classes/User.php';
require_once '../classes/Service.php';
require_once '../classes/KPI.php';

use \TCPDF;
use \PhpOffice\PhpWord\PhpWord;
use \PhpOffice\PhpWord\IOFactory;

requireRole('admin');

// Check if this is first login (default password)
$user = new User();
$currentUser = $user->getUserByIdWithPassword($_SESSION['user_id']);
if ($currentUser && password_verify('password', $currentUser['password'])) {
    header('Location: setup.php');
    exit;
}

$service = new Service();
$kpi = new KPI();
$message = '';
$reportData = [];
$error = '';

// Validate input dates (sanitization)
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

// Get report parameters with validation and fallback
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

    // Handle export requests after data generation below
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

            case 'customer_stats':
                // Customer statistics
                $stmt = $pdo->prepare("SELECT COUNT(DISTINCT sh.customer_id) as total_customers, COUNT(*) as total_services, AVG(st.price) as avg_service_price FROM service_history sh JOIN service_types st ON sh.service_type_id = st.id WHERE DATE(sh.end_time) BETWEEN ? AND ?");
                $stmt->execute([$startDate, $endDate]);
                $reportData = $stmt->fetchAll();
                break;

            case 'sales_report':
                $reportData = $service->getSalesReport($startDate, $endDate);
                break;

            case 'top_customers':
                $reportData = $service->getTopCustomers($startDate, $endDate);
                break;

            case 'service_details':
                $stmt = $pdo->prepare("SELECT sh.id, DATE(sh.start_time) as service_date, TIME(sh.start_time) as start_time, TIME(sh.end_time) as end_time, st.name as service_type, st.price, u.first_name as staff_first_name, u.last_name as staff_last_name, c.first_name as customer_first_name, c.last_name as customer_last_name, v.plate_number, vt.name as vehicle_type FROM service_history sh JOIN service_types st ON sh.service_type_id = st.id JOIN users u ON sh.staff_id = u.id JOIN customers c ON sh.customer_id = c.id JOIN vehicles v ON sh.vehicle_id = v.id JOIN vehicle_types vt ON v.vehicle_type_id = vt.id WHERE DATE(sh.end_time) BETWEEN ? AND ? ORDER BY sh.end_time DESC");
                $stmt->execute([$startDate, $endDate]);
                $reportData = $stmt->fetchAll();
                break;

            default:
                $error = 'Invalid report type selected.';
                $reportData = [];
        }
    }

    // Handle export requests after data is generated
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
        if (isset($_POST['export_csv']) && !empty($reportData)) {
            exportToCSV($reportData, $reportType, $startDate, $endDate);
            exit;
        }

        if (isset($_POST['export_pdf']) && !empty($reportData)) {
            exportToPDF($reportData, $reportType, $startDate, $endDate);
            exit;
        }

        if (isset($_POST['export_docx']) && !empty($reportData)) {
            exportToDOCX($reportData, $reportType, $startDate, $endDate);
            exit;
        }
    }
} catch (Exception $e) {
    $error = 'Error generating report: ' . $e->getMessage();
}

// Helper function to format currency for export
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

// Helper function to get CSV headers for report types
function getCSVHeaders($type) {
    switch ($type) {
        case 'daily':
            return ['Date', 'Services Completed', 'Total Revenue'];
        case 'service_type':
            return ['Service Type', 'Services Completed', 'Total Revenue'];
        case 'staff_performance':
            return ['Staff Member', 'Services Completed', 'Avg Service Time (min)'];
        case 'sales_report':
            return ['Service Name', 'Services Count', 'Total Revenue', 'Avg Price'];
        case 'top_customers':
            return ['First Name', 'Last Name', 'Phone', 'Total Services', 'Total Spent'];
        case 'service_details':
            return ['Service Date', 'Staff Member', 'Customer', 'Plate Number', 'Vehicle Type', 'Service Type', 'Price'];
        case 'customer_stats':
            return ['Total Customers', 'Total Services', 'Avg Service Price'];
        default:
            return [];
    }
}

// Helper function to get row data for CSV export
function getCSVRow($row, $type) {
    switch ($type) {
        case 'daily':
            return [
                date('M j, Y', strtotime($row['date'])),
                $row['services_completed'],
                formatCurrency($row['total_revenue'])
            ];
        case 'service_type':
            return [
                $row['name'],
                $row['service_count'],
                formatCurrency($row['total_revenue'])
            ];
        case 'staff_performance':
            return [
                $row['first_name'] . ' ' . $row['last_name'],
                $row['services_completed'],
                $row['avg_service_time'] ? round($row['avg_service_time'], 1) : 'N/A'
            ];
        case 'sales_report':
            return [
                $row['service_name'],
                $row['services_count'],
                formatCurrency($row['total_revenue']),
                formatCurrency($row['avg_price'])
            ];
        case 'top_customers':
            return [
                $row['first_name'],
                $row['last_name'],
                $row['phone'],
                $row['total_services'],
                formatCurrency($row['total_spent'])
            ];
        case 'service_details':
            return [
                date('M j, Y', strtotime($row['service_date'])),
                $row['staff_first_name'] . ' ' . $row['staff_last_name'],
                $row['customer_first_name'] . ' ' . $row['customer_last_name'],
                $row['plate_number'],
                $row['vehicle_type'],
                $row['service_type'],
                formatCurrency($row['price'])
            ];
        case 'customer_stats':
            return [
                $row['total_customers'],
                $row['total_services'],
                formatCurrency($row['avg_service_price'])
            ];
        default:
            return [];
    }
}

// Export to CSV function
function exportToCSV($data, $type, $startDate, $endDate) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $type . '_report_' . $startDate . '_to_' . $endDate . '.csv"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // Add BOM for UTF-8 to ensure proper Excel display
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Write headers
    fputcsv($output, getCSVHeaders($type));

    // Write data rows
    foreach ($data as $row) {
        fputcsv($output, getCSVRow($row, $type));
    }

    fclose($output);
}

// Export to PDF function using TCPDF
function exportToPDF($data, $type, $startDate, $endDate) {
    $pdf = new TCPDF();
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Car Wash Pro');
    $pdf->SetTitle($type . ' Report: ' . $startDate . ' to ' . $endDate);
    $pdf->AddPage();

    $html = '<h1>' . ucfirst($type) . ' Report</h1>';
    $html .= '<table border="1" cellpadding="4"><thead><tr>';

    // Headers
    $headers = getCSVHeaders($type);
    foreach ($headers as $header) {
        $html .= '<th>' . htmlspecialchars($header) . '</th>';
    }

    $html .= '</tr></thead><tbody>';

    // Rows
    foreach ($data as $row) {
        $html .= '<tr>';
        $cells = getCSVRow($row, $type);
        foreach ($cells as $cell) {
            $html .= '<td>' . htmlspecialchars($cell) . '</td>';
        }
        $html .= '</tr>';
    }

    $html .= '</tbody></table>';

    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output($type . '_report_' . $startDate . '_to_' . $endDate . '.pdf', 'D');
}

// Export to DOCX function using PHPWord
function exportToDOCX($data, $type, $startDate, $endDate) {
    $phpWord = new PhpWord();
    $section = $phpWord->addSection();

    $section->addTitle(ucfirst($type) . ' Report', 1);

    $table = $section->addTable(['borderSize' => 6, 'borderColor' => '999999']);

    $headers = getCSVHeaders($type);

    $table->addRow();
    foreach ($headers as $header) {
        $table->addCell(1750)->addText(htmlspecialchars($header), ['bold' => true]);
    }

    foreach ($data as $row) {
        $table->addRow();
        $cells = getCSVRow($row, $type);
        foreach ($cells as $cell) {
            $table->addCell(1750)->addText(htmlspecialchars($cell));
        }
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $type . '_report_' . $startDate . '_to_' . $endDate . '.docx"');
    header('Cache-Control: max-age=0');

    $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
    $objWriter->save('php://output');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Car Wash Pro Main Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

function printReport() {
    // Get the filter form container and report results container
    var formContainer = document.querySelector('.form-container');
    var reportResults = document.querySelector('.report-results');

    if (!reportResults) {
        alert('No report generated to print.');
        return;
    }

    // Clone the form and report results to preserve original page
    var contentToPrint = document.createElement('div');
    contentToPrint.appendChild(formContainer.cloneNode(true));
    contentToPrint.appendChild(reportResults.cloneNode(true));

    // Open a new window for printing
    var printWindow = window.open('', '', 'width=900,height=600');

    // Write the content and minimal styles for printing
    printWindow.document.write(`
        <html>
        <head>
            <title>Print Report</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    padding: 20px;
                    color: #000;
                }
                h3 {
                    margin-top: 0;
                }
                label {
                    font-weight: bold;
                    display: inline-block;
                    margin-right: 10px;
                    font-size: 14pt;
                }
                select, input {
                    border: 1px solid #000;
                    padding: 4px 8px;
                    font-size: 14pt;
                    margin-bottom: 10px;
                    background: none;
                    color: #000;
                }
                .form-group {
                    margin-bottom: 10px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 12pt;
                    margin-top: 20px;
                }
                table, th, td {
                    border: 1px solid #000;
                }
                th, td {
                    padding: 6px 10px;
                    text-align: left;
                }
                .stats-summary {
                    margin-top: 20px;
                }
                .stat-card {
                    border: 1px solid #000;
                    padding: 10px;
                    margin-bottom: 10px;
                }
                .stat-card h4 {
                    margin: 0 0 5px 0;
                }
                .stat-number {
                    font-size: 18pt;
                    font-weight: bold;
                }
            </style>
        </head>
        <body>
            <h2>Filtered Report</h2>
            ${contentToPrint.innerHTML}
        </body>
        </html>
    `);

    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    // Optionally close after printing
    printWindow.close();
}

// Function to initialize charts
function initializeCharts() {
    // Destroy existing charts if they exist
    if (window.revenueChart) window.revenueChart.destroy();

    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    window.revenueChart = new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Revenue (₱)',
                data: [],
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Initialize revenue chart with default data (today)
    updateRevenueChart('day', '2025-12-14');
}

// Function to update revenue chart via AJAX
function updateRevenueChart(filterType, dateValue) {
    fetch('get_revenue_data.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            filter_type: filterType,
            date_value: dateValue
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.error) {
            console.error('Error:', data.error);
            return;
        }

        // Update chart data
        window.revenueChart.data.labels = data.labels;
        window.revenueChart.data.datasets[0].data = data.data;
        window.revenueChart.update();
    })
    .catch(error => {
        console.error('Error fetching revenue data:', error);
    });
}

// Event listeners for revenue filter
document.getElementById('revenueEnterBtn').addEventListener('click', function() {
    const filterType = document.getElementById('revenueFilterType').value;
    const dateValue = document.getElementById('revenueDateInput').value;
    updateRevenueChart(filterType, dateValue);
});

// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
});
</script>
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>

        <!-- TOP HEADER BAR -->
        <header class="admin-header">
            <h1 class="header-title">Reports & Analytics</h1>
            <div class="header-actions">
                <div class="search-container">
                    <input type="text" class="search-input" placeholder="Search...">
                    <svg class="search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                <button class="notification-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM15 17H9a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V15a2 2 0 01-2 2z"></path>
                    </svg>
                </button>
                <div class="profile-dropdown">
                    <img src="../assets/images/default-avatar.png" alt="User" class="user-avatar" onclick="toggleProfileDropdown()" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNFNUU3RUIiLz4KPHBhdGggZD0iTTIwIDIwQzIyLjc2MTQgMjAgMjUgMTcuNzYxNCAyNSAxNUMyNSAxMi4yMzg2IDIyLjc2MTQgMTAgMjAgMTBDMTcuMjM4NiAxMCAxNSAxMi4yMzg2IDE1IDE1QzE1IDE3Ljc2MTQgMTcgMjAgMjAiIHN0cm9rZT0iIjlDQTNBRiIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiLz4KPHBhdGggZD0iTTMwIDI4QzMwIDI0LjY4NjMgMjYuNDI3MSAyMiAyMiAyMkgyNEMxMy41NzI5IDIyIDEwIDI0LjY4NjMgMTAgMjhWMzBIMzBWMjhaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPgo='">
                    <div class="profile-dropdown-content" id="profileDropdown">
                        <a href="profile.php" class="profile-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            Profile
                        </a>
                        <a href="settings.php" class="profile-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            Settings
                        </a>
                        <a href="../login/logout.php" class="profile-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- MAIN CONTENT AREA -->
        <main class="admin-main">
            <div class="container">
                <div class="admin-dashboard">
                <?php if ($message): ?>
                    <div class="info-message"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <!-- Report Filters -->
                <div class="form-container">
                    <h3>Generate Report</h3>
                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="report_type">Report Type</label>
                                <select id="report_type" name="report_type">
                                    <option value="daily" <?php echo $reportType === 'daily' ? 'selected' : ''; ?>>Daily Services</option>
                                    <option value="service_type" <?php echo $reportType === 'service_type' ? 'selected' : ''; ?>>Service Types</option>
                                    <option value="staff_performance" <?php echo $reportType === 'staff_performance' ? 'selected' : ''; ?>>Staff Performance</option>
                                    <option value="customer_stats" <?php echo $reportType === 'customer_stats' ? 'selected' : ''; ?>>Customer Statistics</option>
                                    <option value="sales_report" <?php echo $reportType === 'sales_report' ? 'selected' : ''; ?>>Sales Report</option>
                                    <option value="top_customers" <?php echo $reportType === 'top_customers' ? 'selected' : ''; ?>>Top Customers</option>
                                    <option value="service_details" <?php echo $reportType === 'service_details' ? 'selected' : ''; ?>>Service Details</option>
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
                        <button type="submit" class="btn btn-primary" style="margin-right: 1rem;">Generate Report</button>
                        <button type="button" onclick="printReport()" id="print-button" class="btn btn-secondary">Print</button>
                        <?php if (!empty($reportData)): ?>
                    <button type="submit" name="export_csv" value="1" class="btn btn-secondary" style="margin-left: 1rem;">Export to CSV</button>
                    <?php if (!empty($reportData)): ?>
                        <button type="submit" name="export_pdf" value="1" class="btn btn-secondary" style="margin-left: 1rem;">Export to PDF</button>
                        <button type="submit" name="export_docx" value="1" class="btn btn-secondary" style="margin-left: 1rem;">Export to DOC</button>
                    <?php endif; ?>
                <?php endif; ?>
            </form>
        </div>

                <!-- Revenue Analytics Section -->
                <div class="revenue-analytics-container">
                    <div class="analytics-header">
                        <h3 class="analytics-title">Revenue Analytics</h3>
                        <div class="analytics-filters">
                            <select id="revenueFilterType" class="filter-select">
                                <option value="day">Day</option>
                                <option value="month">Month</option>
                                <option value="year">Year</option>
                            </select>
                            <input type="text" id="revenueDateInput" class="date-input" placeholder="YYYY-MM-DD" value="2025-12-14">
                            <button id="revenueEnterBtn" class="enter-btn">Enter</button>
                        </div>
                    </div>
                    <div class="analytics-chart">
                        <canvas id="revenueChart" width="400" height="200"></canvas>
                    </div>
                </div>

                <!-- Report Results -->
                <?php if (!empty($reportData)): ?>
                    <div class="report-results">
                        <h3>Report Results</h3>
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

                            <?php elseif ($reportType === 'customer_stats'): ?>
                                <div class="stats-summary">
                                    <?php $stats = $reportData[0]; ?>
                                    <div class="stat-card">
                                        <h4>Total Customers</h4>
                                        <span class="stat-number"><?php echo $stats['total_customers']; ?></span>
                                    </div>
                                    <div class="stat-card">
                                        <h4>Total Services</h4>
                                        <span class="stat-number"><?php echo $stats['total_services']; ?></span>
                                    </div>
                                    <div class="stat-card">
                                        <h4>Average Service Price</h4>
                                        <span class="stat-number">₱<?php echo number_format($stats['avg_service_price'], 2); ?></span>
                                    </div>
                                </div>

                            <?php elseif ($reportType === 'sales_report'): ?>
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Service Name</th>
                                            <th>Services Count</th>
                                            <th>Total Revenue</th>
                                            <th>Avg Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData as $row): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                                                <td><?php echo $row['services_count']; ?></td>
                                                <td>₱<?php echo number_format($row['total_revenue'], 2); ?></td>
                                                <td>₱<?php echo number_format($row['avg_price'], 2); ?></td>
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
                                                <td><?php echo $row['total_services']; ?></td>
                                                <td>₱<?php echo number_format($row['total_spent'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                            <?php elseif ($reportType === 'service_details'): ?>
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Service Date</th>
                                            <th>Staff Member</th>
                                            <th>Customer</th>
                                            <th>Plate Number</th>
                                            <th>Vehicle Type</th>
                                            <th>Service Type</th>
                                            <th>Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData as $row): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($row['service_date'])); ?></td>
                                                <td><?php echo htmlspecialchars($row['staff_first_name'] . ' ' . $row['staff_last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['customer_first_name'] . ' ' . $row['customer_last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['plate_number']); ?></td>
                                                <td><?php echo htmlspecialchars($row['vehicle_type']); ?></td>
                                                <td><?php echo htmlspecialchars($row['service_type']); ?></td>
                                                <td>₱<?php echo number_format($row['price'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>




</body>
</html>
