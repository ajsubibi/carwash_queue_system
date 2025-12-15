<?php
// AJAX endpoint for claiming services
require_once '../config/session_config.php';
require_once '../classes/Queue.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$queueId = intval($_POST['queue_id'] ?? 0);

if ($queueId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid queue ID']);
    exit();
}

try {
    $queue = new Queue();
    $success = $queue->claimService($queueId);

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Service claimed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to claim service or service not found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
