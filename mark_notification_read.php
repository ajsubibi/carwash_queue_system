<?php
require_once '../config/session_config.php';
require_once '../classes/Notification.php';

requireRole('admin');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notification_id'])) {
    $notificationId = (int)$_POST['notification_id'];
    $userId = $_SESSION['user_id'];

    $notification = new Notification();

    // Verify the notification belongs to the current user
    $notif = $notification->getById($notificationId);
    if ($notif && $notif['user_id'] == $userId) {
        $result = $notification->markAsRead($notificationId);
        if ($result) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to mark notification as read']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Notification not found or access denied']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
