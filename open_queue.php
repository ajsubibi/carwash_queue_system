<?php
// Script to open the queue for customer registration
require_once 'config/session_config.php';
require_once 'classes/Service.php';

requireRole('manager');

$service = new Service();

try {
    $service->openQueue();
    echo "Queue has been opened for customer registration.";
} catch (Exception $e) {
    echo "Error opening queue: " . $e->getMessage();
}
?>
