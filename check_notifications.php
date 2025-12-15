<?php
// Check notifications endpoint for AJAX polling
require_once '../config/session_config.php';
require_once '../classes/Notification.php';

requireRole('admin');

// Get unread notification count for current user
$notification = new Notification();
$unreadCount = $notification->getUnreadCount($_SESSION['user_id']);

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'unread_count' => $unreadCount
]);
?>
