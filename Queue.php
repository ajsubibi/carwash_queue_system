TIE<?php
require_once __DIR__ . '/Database.php';

class Queue {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    // Add customer to queue
    public function addToQueue($customerId, $vehicleId, $serviceTypeId) {
        $this->db->beginTransaction();

        try {
            // Insert into queue
            $this->db->execute(
                "INSERT INTO queue (customer_id, vehicle_id, service_type_id, status, position) VALUES (?, ?, ?, 'waiting', ?)",
                [$customerId, $vehicleId, $serviceTypeId, $this->getNextPosition()]
            );

            $queueId = $this->db->lastInsertId();

            $this->db->commit();
            return $queueId;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    // Get next position in queue
    private function getNextPosition() {
        $result = $this->db->fetch("SELECT MAX(position) as max_pos FROM queue WHERE status IN ('waiting', 'in_progress')");
        return ($result['max_pos'] ?? 0) + 1;
    }



    // Start service for a queue item (with staff ownership)
    public function startService($queueId, $staffId) {
        // First, check if the queue item is still available (status = 'waiting' and not assigned)
        $queueItem = $this->db->fetch("SELECT status, staff_id, assigned_staff_id FROM queue WHERE id = ?", [$queueId]);

        if (!$queueItem) {
            return false; // Queue item doesn't exist
        }

        if ($queueItem['status'] !== 'waiting' || $queueItem['assigned_staff_id'] !== null) {
            return false; // Already taken by another staff member
        }

        // Attempt to start the service and assign staff ownership
        $affectedRows = $this->db->execute(
            "UPDATE queue SET status = 'in_progress', started_at = NOW(), staff_id = ?, assigned_staff_id = ? WHERE id = ? AND status = 'waiting' AND assigned_staff_id IS NULL",
            [$staffId, $staffId, $queueId]
        );

        // Return true if the update was successful (affected rows > 0)
        return $affectedRows > 0;
    }

    // Complete service for a queue item (move to 'to_be_claimed' status)
    public function completeService($queueId, $status = 'to_be_claimed') {
        $this->db->beginTransaction();

        try {
            // Get queue item details
            $queueItem = $this->db->fetch(
                "SELECT q.customer_id, q.vehicle_id, q.service_type_id, q.staff_id, q.started_at,
                        c.first_name, c.last_name, st.name as service_name
                 FROM queue q
                 JOIN customers c ON q.customer_id = c.id
                 JOIN service_types st ON q.service_type_id = st.id
                 WHERE q.id = ?",
                [$queueId]
            );

            if (!$queueItem) {
                throw new Exception("Queue item not found");
            }

            // Update queue status to 'to_be_claimed' (ready to claim)
            $this->db->execute(
                "UPDATE queue SET status = ?, completed_at = NOW(), payment_status = 'pending' WHERE id = ?",
                [$status, $queueId]
            );

            // Update positions for remaining items
            $this->db->execute(
                "UPDATE queue SET position = position - 1 WHERE status = 'waiting' AND position > (SELECT position FROM (SELECT position FROM queue WHERE id = ?) as temp) ",
                [$queueId]
            );

            $this->db->commit();

            // Send notification after successful completion
            $customerName = $queueItem['first_name'] . ' ' . $queueItem['last_name'];
            $this->notifyAdmins($status, $queueId, $customerName, $queueItem['service_name']);

            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    // Mark service as claimed and paid
    public function markAsPaid($queueId) {
        $this->db->beginTransaction();

        try {
            // Get queue item details
            $queueItem = $this->db->fetch(
                "SELECT customer_id, vehicle_id, service_type_id, staff_id, started_at FROM queue WHERE id = ?",
                [$queueId]
            );

            if (!$queueItem) {
                throw new Exception("Queue item not found or not ready to claim");
            }

            // Update the queue status to claimed and payment status to paid
            $this->db->execute(
                "UPDATE queue SET status = 'claimed', payment_status = 'paid', claimed_at = NOW() WHERE id = ?",
                [$queueId]
            );

            // Optionally, move it to service history if needed
            $this->db->execute(
                "INSERT INTO service_history (queue_id, customer_id, vehicle_id, service_type_id, staff_id, start_time, end_time) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())",
                [
                    $queueId,
                    $queueItem['customer_id'],
                    $queueItem['vehicle_id'],
                    $queueItem['service_type_id'],
                    $queueItem['staff_id'],
                    $queueItem['started_at']
                ]
            );

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    // Get current queue data with calculated estimated wait times
    public function getCurrentQueue() {
        $queueItems = $this->db->fetchAll(
            "SELECT q.id, q.position, q.status, q.created_at, q.started_at,
                    c.first_name, c.last_name, c.phone,
                    v.plate_number, vt.name as vehicle_type,
                    st.name as service_name, st.duration_minutes, st.price,
                    u.first_name as staff_first_name, u.last_name as staff_last_name
             FROM queue q
             JOIN customers c ON q.customer_id = c.id
             JOIN vehicles v ON q.vehicle_id = v.id
             LEFT JOIN vehicle_types vt ON v.vehicle_type_id = vt.id
             JOIN service_types st ON q.service_type_id = st.id
             LEFT JOIN users u ON q.staff_id = u.id
             WHERE q.status IN ('waiting', 'in_progress', 'completed', 'to_be_claimed') ORDER BY q.position"
        );

        // Calculate estimated wait times (service duration only, since multiple staff work simultaneously)
        foreach ($queueItems as &$item) {
            if ($item['status'] === 'waiting') {
                // Show the service duration for waiting customers
                $item['estimated_wait_to_finish'] = $item['duration_minutes'];
            } elseif ($item['status'] === 'in_progress') {
                // Show the service duration for in-progress customers
                $item['estimated_wait_to_finish'] = $item['duration_minutes'];
            } else {
                // Completed or ready to claim
                $item['estimated_wait_to_finish'] = 0;
            }
        }

        return $queueItems;
    }

    // Get the next customer in the queue
    public function getNextWaitingCustomer() {
        return $this->db->fetch(
            "SELECT q.*, c.first_name, c.last_name, c.phone, v.plate_number, st.name as service_name
             FROM queue q
             JOIN customers c ON q.customer_id = c.id
             JOIN vehicles v ON q.vehicle_id = v.id
             JOIN service_types st ON q.service_type_id = st.id
             WHERE q.status = 'waiting'
             ORDER BY q.position ASC
             LIMIT 1"
        );
    }

    // Get staff current services
    public function getStaffCurrentServices($staffId) {
        return $this->db->fetchAll(
            "SELECT q.*, c.first_name, c.last_name, c.phone, v.plate_number, st.name as service_name, st.price
             FROM queue q
             JOIN customers c ON q.customer_id = c.id
             JOIN vehicles v ON q.vehicle_id = v.id
             JOIN service_types st ON q.service_type_id = st.id
             WHERE q.staff_id = ? AND q.status = 'in_progress'
             ORDER BY q.started_at ASC",
            [$staffId]
        );
    }

    // Get all queue items for staff view (with assigned staff names)
    public function getAllQueueItemsForStaff() {
        $queueItems = $this->db->fetchAll(
            "SELECT q.id, q.position, q.status, q.created_at, q.started_at, q.assigned_staff_id,
                    c.first_name, c.last_name, c.phone,
                    v.plate_number, vt.name as vehicle_type,
                    st.name as service_name, st.duration_minutes, st.price,
                    u.first_name as staff_first_name, u.last_name as staff_last_name,
                    au.first_name as assigned_first_name, au.last_name as assigned_last_name
             FROM queue q
             JOIN customers c ON q.customer_id = c.id
             JOIN vehicles v ON q.vehicle_id = v.id
             LEFT JOIN vehicle_types vt ON v.vehicle_type_id = vt.id
             JOIN service_types st ON q.service_type_id = st.id
             LEFT JOIN users u ON q.staff_id = u.id
             LEFT JOIN users au ON q.assigned_staff_id = au.id
             WHERE q.status IN ('waiting', 'in_progress', 'completed', 'to_be_claimed', 'claimed')
             ORDER BY q.position"
        );

        // Calculate estimated wait times and assigned staff display
        foreach ($queueItems as &$item) {
            if ($item['status'] === 'waiting') {
                $item['estimated_wait_to_finish'] = $item['duration_minutes'];
            } elseif ($item['status'] === 'in_progress') {
                $item['estimated_wait_to_finish'] = $item['duration_minutes'];
            } else {
                $item['estimated_wait_to_finish'] = 0;
            }

            // Set assigned staff display name
            if ($item['assigned_staff_id']) {
                $item['assigned_staff_name'] = $item['assigned_first_name'] . ' ' . $item['assigned_last_name'];
            } else {
                $item['assigned_staff_name'] = 'Not yet assigned';
            }
        }

        return $queueItems;
    }

    // Get all queue items (for admin overview)
    public function getAllQueueItems() {
        return $this->db->fetchAll(
            "SELECT q.*, c.first_name, c.last_name, c.phone, v.plate_number, st.name as service_name,
                    u.first_name as staff_first_name, u.last_name as staff_last_name
             FROM queue q
             JOIN customers c ON q.customer_id = c.id
             JOIN vehicles v ON q.vehicle_id = v.id
             JOIN service_types st ON q.service_type_id = st.id
             LEFT JOIN users u ON q.staff_id = u.id
             WHERE q.status IN ('waiting', 'in_progress', 'completed', 'to_be_claimed', 'claimed')
             ORDER BY q.created_at DESC"
        );
    }

    // Get position by queue ID
    public function getPositionById($queueId) {
        $result = $this->db->fetch("SELECT position FROM queue WHERE id = ?", [$queueId]);
        return $result ? $result['position'] : null;
    }

    // Check if vehicle is already in queue (only active services)
    public function isVehicleInQueue($vehicleId) {
        $result = $this->db->fetch(
            "SELECT id FROM queue WHERE vehicle_id = ? AND status IN ('waiting', 'in_progress', 'to_be_claimed')",
            [$vehicleId]
        );
        return $result !== null;
    }

    // Check if vehicle can be submitted (not in active queue)
    public function canSubmitVehicle($vehicleId) {
        // Get the latest queue entry for this vehicle
        $latestQueue = $this->getLatestQueueForVehicle($vehicleId);

        // Allow booking if there's no queue entry at all, or if the latest entry is completed/claimed
        if (!$latestQueue) {
            return true; // No queue entries at all
        }

        // Allow booking if the latest status is 'claimed' or 'to_be_claimed'
        return in_array($latestQueue['status'], ['claimed', 'to_be_claimed']);
    }

    // Get queue statistics
    public function getStats() {
        $stats = [];

        // Count waiting customers
        $waiting = $this->db->fetch(
            "SELECT COUNT(*) as count FROM queue WHERE status = 'waiting'"
        );
        $stats['waiting'] = $waiting['count'] ?? 0;

        // Count in progress services
        $inProgress = $this->db->fetch(
            "SELECT COUNT(*) as count FROM queue WHERE status = 'in_progress'"
        );
        $stats['in_progress'] = $inProgress['count'] ?? 0;

        // Count completed today (services that have been completed, regardless of payment status)
        $completedToday = $this->db->fetch(
            "SELECT COUNT(*) as count FROM queue WHERE status IN ('to_be_claimed', 'claimed') AND DATE(completed_at) = CURDATE()"
        );
        $stats['completed_today'] = $completedToday['count'] ?? 0;

        // Average wait time for completed services today
        $avgWaitTime = $this->db->fetch(
            "SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, started_at)) as avg_wait FROM queue WHERE status IN ('completed', 'claimed') AND DATE(completed_at) = CURDATE() AND started_at IS NOT NULL"
        );
        $stats['avg_wait_time'] = $avgWaitTime['avg_wait'] ?? 0;

        return $stats;
    }

    // Get customers with unclaimed vehicles (status = 'to_be_claimed')
    public function getUnclaimedCustomers() {
        return $this->db->fetchAll(
            "SELECT q.id, q.completed_at, q.status,
                    c.first_name, c.last_name, c.phone,
                    v.plate_number,
                    st.name as service_name
             FROM queue q
             JOIN customers c ON q.customer_id = c.id
             JOIN vehicles v ON q.vehicle_id = v.id
             JOIN service_types st ON q.service_type_id = st.id
             WHERE q.status = 'to_be_claimed'
             ORDER BY q.completed_at DESC"
        );
    }

    // Get queue items for a specific staff member
    public function getStaffQueueItems($staffId) {
        $queueItems = $this->db->fetchAll(
            "SELECT q.id, q.position, q.status, q.created_at, q.started_at, q.assigned_staff_id,
                    c.first_name, c.last_name, c.phone,
                    v.plate_number, vt.name as vehicle_type,
                    st.name as service_name, st.duration_minutes, st.price,
                    u.first_name as staff_first_name, u.last_name as staff_last_name,
                    au.first_name as assigned_first_name, au.last_name as assigned_last_name
             FROM queue q
             JOIN customers c ON q.customer_id = c.id
             JOIN vehicles v ON q.vehicle_id = v.id
             LEFT JOIN vehicle_types vt ON v.vehicle_type_id = vt.id
             JOIN service_types st ON q.service_type_id = st.id
             LEFT JOIN users u ON q.staff_id = u.id
             LEFT JOIN users au ON q.assigned_staff_id = au.id
             WHERE (q.assigned_staff_id = ? OR q.staff_id = ?) AND q.status IN ('waiting', 'in_progress', 'completed', 'to_be_claimed')
             ORDER BY q.position",
            [$staffId, $staffId]
        );

        // Calculate estimated wait times and assigned staff display
        foreach ($queueItems as &$item) {
            if ($item['status'] === 'waiting') {
                $item['estimated_wait_to_finish'] = $item['duration_minutes'];
            } elseif ($item['status'] === 'in_progress') {
                $item['estimated_wait_to_finish'] = $item['duration_minutes'];
            } else {
                $item['estimated_wait_to_finish'] = 0;
            }

            // Set assigned staff display name
            if ($item['assigned_staff_id']) {
                $item['assigned_staff_name'] = $item['assigned_first_name'] . ' ' . $item['assigned_last_name'];
            } else {
                $item['assigned_staff_name'] = 'Not yet assigned';
            }
        }

        return $queueItems;
    }

    // Get the latest queue entry for a specific vehicle
    public function getLatestQueueForVehicle($vehicleId) {
        return $this->db->fetch(
            "SELECT * FROM queue WHERE vehicle_id = ? ORDER BY created_at DESC LIMIT 1",
            [$vehicleId]
        );
    }

    // Helper method to notify admins of queue status changes
    private function notifyAdmins($status, $queueId, $customerName, $serviceName) {
        require_once __DIR__ . '/Notification.php';
        require_once __DIR__ . '/User.php';

        // Get all admin users
        $user = new User();
        $admins = $user->getByRole('admin');

        foreach ($admins as $admin) {
            if ($status === 'to_be_claimed') {
                // Service completed notification
                Notification::createServiceComplete($admin['id'], $queueId, $serviceName, $customerName);
            } else {
                // General queue update notification
                Notification::createQueueUpdate($admin['id'], $queueId, $status, $customerName);
            }
        }
    }
}
