<?php
// Get revenue data for AJAX requests
require_once '../config/session_config.php';
require_once '../classes/KPI.php';

requireRole('admin');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['filter_type']) || !isset($input['date_value'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

$filterType = $input['filter_type'];
$dateValue = $input['date_value'];

try {
    $kpi = new KPI();
    $data = $kpi->getRevenueData($filterType, $dateValue);

    echo json_encode($data);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
?>
