<?php
// Notification class for managing user notifications
require_once __DIR__ . '/Database.php';

class Notification {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    // Get unread notification count for a user
    public function getUnreadCount($userId) {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0",
            [$userId]
        );
        return $result['count'];
    }

    // Get notifications by user ID with pagination
    public function getByUserId($userId, $limit = 10, $offset = 0) {
        // Convert to integers to prevent SQL injection
        $limit = (int)$limit;
        $offset = (int)$offset;

        return $this->db->fetchAll(
            "SELECT id, user_id, type, title, message, is_read, related_id, related_type, created_at
             FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC
             LIMIT $limit OFFSET $offset",
            [$userId]
        );
    }

    // Create a new notification
    public function create($data) {
        $this->db->execute(
            "INSERT INTO notifications (user_id, type, title, message, related_id, related_type) VALUES (?, ?, ?, ?, ?, ?)",
            [
                $data['user_id'],
                $data['type'],
                $data['title'],
                $data['message'],
                $data['related_id'] ?? null,
                $data['related_type'] ?? null
            ]
        );
        return $this->db->lastInsertId();
    }

    // Mark notification as read
    public function markAsRead($notificationId, $userId = null) {
        $sql = "UPDATE notifications SET is_read = 1 WHERE id = ?";
        $params = [$notificationId];

        if ($userId) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }

        return $this->db->execute($sql, $params);
    }

    // Get all notifications for a user
    public function getAllByUserId($userId) {
        return $this->db->fetchAll(
            "SELECT id, user_id, type, title, message, is_read, related_id, related_type, created_at
             FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC",
            [$userId]
        );
    }

    // Delete notification
    public function delete($notificationId, $userId = null) {
        $sql = "DELETE FROM notifications WHERE id = ?";
        $params = [$notificationId];

        if ($userId) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }

        return $this->db->execute($sql, $params);
    }

    // Static helper methods for easy notification creation

    // Create queue status update notification
    public static function createQueueUpdate($userId, $queueId, $status, $customerName = null) {
        $notification = new self();

        $messages = [
            'waiting' => 'New customer added to queue',
            'in_progress' => 'Service started for queue item',
            'completed' => 'Service completed successfully',
            'to_be_claimed' => 'Service ready for pickup',
            'claimed' => 'Vehicle claimed by customer',

        ];

        $message = $messages[$status] ?? 'Queue status updated';
        if ($customerName) {
            $message .= " - Customer: {$customerName}";
        }

        return $notification->create([
            'user_id' => $userId,
            'type' => 'queue',
            'title' => 'Queue Update',
            'message' => $message,
            'related_id' => $queueId,
            'related_type' => 'queue'
        ]);
    }

    // Create service completion notification
    public static function createServiceComplete($userId, $queueId, $serviceName, $customerName) {
        $notification = new self();

        return $notification->create([
            'user_id' => $userId,
            'type' => 'service',
            'title' => 'Service Completed',
            'message' => "Service '{$serviceName}' completed for {$customerName}",
            'related_id' => $queueId,
            'related_type' => 'queue'
        ]);
    }

    // Create system alert notification
    public static function createSystemAlert($userId, $title, $message, $relatedId = null) {
        $notification = new self();

        return $notification->create([
            'user_id' => $userId,
            'type' => 'system',
            'title' => $title,
            'message' => $message,
            'related_id' => $relatedId,
            'related_type' => null
        ]);
    }

    // Create deletion request notification for admins
    public static function createDeletionRequest($adminUserId, $requesterName, $recordType, $deletionRequestId) {
        $notification = new self();

        return $notification->create([
            'user_id' => $adminUserId,
            'type' => 'deletion_request',
            'title' => 'Deletion Request',
            'message' => "{$requesterName} requested deletion of a {$recordType} record",
            'related_id' => $deletionRequestId,
            'related_type' => 'deletion_request'
        ]);
    }

    // Get notification by ID (missing method used in mark_notification_read.php)
    public function getById($notificationId) {
        return $this->db->fetch(
            "SELECT * FROM notifications WHERE id = ?",
            [$notificationId]
        );
    }

    // Get filtered notifications with pagination
    public function getFilteredNotifications($whereClause, $params, $limit, $offset) {
        $sql = "SELECT id, user_id, type, title, message, is_read, related_id, related_type, created_at
                FROM notifications
                WHERE $whereClause
                ORDER BY created_at DESC
                LIMIT $limit OFFSET $offset";

        return $this->db->fetchAll($sql, $params);
    }

    // Get count of filtered notifications
    public function getFilteredCount($whereClause, $params) {
        $sql = "SELECT COUNT(*) as count FROM notifications WHERE $whereClause";
        $result = $this->db->fetch($sql, $params);
        return $result['count'];
    }

    // Get notification statistics for a user
    public function getStats($userId) {
        $stats = [];

        // Total notifications
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM notifications WHERE user_id = ?",
            [$userId]
        );
        $stats['total'] = $result['count'];

        // Unread notifications
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0",
            [$userId]
        );
        $stats['unread'] = $result['count'];

        // Notifications this week
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)",
            [$userId]
        );
        $stats['weekly'] = $result['count'];

        // Notifications today
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND DATE(created_at) = CURDATE()",
            [$userId]
        );
        $stats['daily'] = $result['count'];

        return $stats;
    }

    // Alias for backward compatibility
    public function getUserStats($userId) {
        return $this->getStats($userId);
    }

    // Clean up old notifications (older than 30 days)
    public function cleanupOldNotifications($days = 30) {
        return $this->db->execute(
            "DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)",
            [$days]
        );
    }

    // Get notifications by type for a user
    public function getByType($userId, $type, $limit = 10) {
        $limit = (int)$limit; // Ensure limit is an integer
        return $this->db->fetchAll(
            "SELECT id, user_id, type, title, message, is_read, related_id, related_type, created_at
             FROM notifications
             WHERE user_id = ? AND type = ?
             ORDER BY created_at DESC
             LIMIT $limit",
            [$userId, $type]
        );
    }

    // Mark all notifications as read for a user
    public function markAllAsRead($userId) {
        return $this->db->execute(
            "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0",
            [$userId]
        );
    }

    // Get total count of notifications for a user with optional filter
    public function getTotalCount($userId, $filter = 'all') {
        $whereClause = "user_id = ?";
        $params = [$userId];

        switch ($filter) {
            case 'unread':
                $whereClause .= " AND is_read = 0";
                break;
            case 'read':
                $whereClause .= " AND is_read = 1";
                break;
            case 'today':
                $whereClause .= " AND DATE(created_at) = CURDATE()";
                break;
            case 'week':
                $whereClause .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
            case 'all':
            default:
                // No additional filter
                break;
        }

        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM notifications WHERE $whereClause",
            $params
        );
        return $result['count'];
    }

    // Get filtered notifications by user ID with pagination
    public function getByUserIdFiltered($userId, $limit = 10, $offset = 0, $filter = 'all') {
        $whereClause = "user_id = ?";
        $params = [$userId];

        switch ($filter) {
            case 'unread':
                $whereClause .= " AND is_read = 0";
                break;
            case 'read':
                $whereClause .= " AND is_read = 1";
                break;
            case 'today':
                $whereClause .= " AND DATE(created_at) = CURDATE()";
                break;
            case 'week':
                $whereClause .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
            case 'all':
            default:
                // No additional filter
                break;
        }

        $sql = "SELECT id, user_id, type, title, message, is_read, related_id, related_type, created_at
                FROM notifications
                WHERE $whereClause
                ORDER BY created_at DESC
                LIMIT $limit OFFSET $offset";

        return $this->db->fetchAll($sql, $params);
    }
}
?>
