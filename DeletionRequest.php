<?php

require_once 'Database.php';
require_once 'Notification.php';

class DeletionRequest {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function create($data) {
        // Build the INSERT query dynamically
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO deletion_requests ($columns) VALUES ($placeholders)";

        $result = $this->db->execute($sql, array_values($data));

        if ($result) {
            $requestId = $this->db->lastInsertId();

            // Send notification to admins about new deletion request
            $this->notifyAdmins($requestId, $data);

            return $requestId;
        }

        return false;
    }

    public function getById($id) {
        return $this->db->fetch("SELECT * FROM deletion_requests WHERE id = ?", [$id]);
    }

    public function getAll($status = null) {
        $sql = "SELECT * FROM deletion_requests";
        $params = [];

        if ($status) {
            $sql .= " WHERE status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY created_at DESC";
        return $this->db->fetchAll($sql, $params);
    }

    public function getPending() {
        $sql = "SELECT dr.*, u.first_name, u.last_name
                FROM deletion_requests dr
                LEFT JOIN users u ON dr.requested_by = u.id
                WHERE dr.status = 'pending'
                ORDER BY dr.created_at DESC";
        return $this->db->fetchAll($sql);
    }

    public function getApproved() {
        return $this->getAll('approved');
    }

    public function getRejected() {
        return $this->getAll('rejected');
    }

    public function getRejectedForManager($managerId) {
        $sql = "SELECT dr.*, u.first_name as admin_name, u.last_name as admin_last_name
                FROM deletion_requests dr
                LEFT JOIN users u ON dr.reviewed_by = u.id
                WHERE dr.status = 'rejected' AND dr.requested_by = ?
                ORDER BY dr.reviewed_at DESC";
        return $this->db->fetchAll($sql, [$managerId]);
    }

    public function getByRequesterId($requesterId) {
        $sql = "SELECT * FROM deletion_requests WHERE requested_by = ? ORDER BY created_at DESC";
        return $this->db->fetchAll($sql, [$requesterId]);
    }

    // Approve a deletion request
    public function approve($id, $adminId, $action = 'delete') {
        // Get the request details
        $request = $this->getById($id);
        if (!$request || $request['status'] !== 'pending') {
            return false;
        }

        // Update request status
        $this->db->execute(
            "UPDATE deletion_requests SET status = 'approved', reviewed_by = ?, reviewed_at = NOW(), action_taken = ? WHERE id = ?",
            [$adminId, $action, $id]
        );

        // Perform the actual action based on record type and action
        $this->performAction($request['record_type'], $request['record_id'], $action);

        return true;
    }

    public function reject($id, $adminId, $reason = '') {
        $request = $this->getById($id);
        if (!$request || $request['status'] !== 'pending') {
            return false;
        }

        $this->db->execute(
            "UPDATE deletion_requests SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), rejection_reason = ? WHERE id = ?",
            [$adminId, $reason, $id]
        );

        return true;
    }

    private function performAction($recordType, $recordId, $action) {
        switch ($recordType) {
            case 'user':
                if ($action === 'delete') {
                    $this->deleteUser($recordId);
                } elseif ($action === 'deactivate') {
                    $this->deactivateUser($recordId);
                }
                break;
            case 'customer':
                if ($action === 'delete') {
                    $this->deleteCustomer($recordId);
                }
                break;
            case 'service':
                if ($action === 'delete') {
                    $this->deleteService($recordId);
                }
                break;
            case 'vehicle':
                if ($action === 'delete') {
                    $this->deleteVehicle($recordId);
                }
                break;
        }
    }

    private function deleteUser($userId) {
        // Soft delete by setting active = 0
        $this->db->execute("UPDATE users SET active = 0 WHERE id = ?", [$userId]);
    }

    private function deactivateUser($userId) {
        $this->db->execute("UPDATE users SET active = 0 WHERE id = ?", [$userId]);
    }

    private function deleteCustomer($customerId) {
        $this->db->execute("DELETE FROM customers WHERE id = ?", [$customerId]);
    }

    private function deleteService($serviceId) {
        $this->db->execute("DELETE FROM services WHERE id = ?", [$serviceId]);
    }

    private function deleteVehicle($vehicleId) {
        $this->db->execute("DELETE FROM vehicles WHERE id = ?", [$vehicleId]);
    }

    public function getPendingCount() {
        return count($this->getPending());
    }

    public function getStats() {
        $stats = [];

        $stats['pending'] = count($this->getPending());
        $stats['approved'] = count($this->getApproved());
        $stats['rejected'] = count($this->getRejected());

        return $stats;
    }

    private function notifyAdmins($requestId, $requestData) {
        // Get all admin users
        $admins = $this->db->fetchAll("SELECT id, first_name, last_name FROM users WHERE role = 'admin' AND active = 1");

        if (empty($admins)) {
            return;
        }

        // Get requester's name
        $requester = $this->db->fetch("SELECT first_name, last_name FROM users WHERE id = ?", [$requestData['requested_by']]);
        $requesterName = $requester ? $requester['first_name'] . ' ' . $requester['last_name'] : 'Unknown User';

        $notification = new Notification();

        // Create notification for each admin
        foreach ($admins as $admin) {
            $title = "New Deletion Request";
            $message = "A new deletion request has been submitted by " . $requesterName . " for " . ucfirst($requestData['record_type']) . " (ID: " . $requestData['record_id'] . ")";

            $notification->create([
                'user_id' => $admin['id'],
                'type' => 'deletion_request',
                'title' => $title,
                'message' => $message,
                'related_id' => $requestId,
                'related_type' => 'deletion'
            ]);
        }
    }
}
