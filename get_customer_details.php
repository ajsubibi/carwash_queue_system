<?php
require_once '../config/database.php';
require_once 'Vehicle.php';
require_once 'Service.php';

header('Content-Type: application/json');

if (!isset($_GET['customer_id']) || !is_numeric($_GET['customer_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid customer ID']);
    exit;
}

$customerId = (int)$_GET['customer_id'];

try {
    $vehicleClass = new Vehicle();
    $serviceClass = new Service();

    // Get customer's vehicles
    $vehicles = $vehicleClass->getByCustomerId($customerId);

    // Get customer's service history
    $services = $serviceClass->getCustomerServiceHistory($customerId);

    echo json_encode([
        'vehicles' => $vehicles,
        'services' => $services
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch customer details: ' . $e->getMessage()]);
}
?>
