<?php
// Service management class
require_once __DIR__ . '/Database.php';

class Service {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    // Check if queue is open for registration
    public function isQueueOpen() {
        $setting = $this->db->fetch("SELECT setting_value FROM settings WHERE setting_key = 'queue_open'");
        return $setting && $setting['setting_value'] === 'true';
    }

    // Open queue for customer registration
    public function openQueue() {
        return $this->db->execute(
            "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?",
            ['queue_open', 'true', 'true']
        );
    }

    // Close queue for customer registration
    public function closeQueue() {
        return $this->db->execute(
            "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?",
            ['queue_open', 'false', 'false']
        );
    }

    // Get all service types (only active ones for customer registration)
    public function getAllServiceTypes() {
        return $this->db->fetchAll("SELECT * FROM service_types WHERE deleted_at IS NULL AND active = 1 ORDER BY name");
    }

    // Get all service types (including inactive ones for admin/staff management)
    public function getAllServiceTypesIncludingInactive() {
        return $this->db->fetchAll("SELECT * FROM service_types WHERE deleted_at IS NULL ORDER BY name");
    }

    // Get service type by ID
    public function getServiceTypeById($id) {
        return $this->db->fetch("SELECT * FROM service_types WHERE id = ?", [$id]);
    }

    // Create new service type
    public function createServiceType($data) {
        $this->db->execute(
            "INSERT INTO service_types (name, description, duration_minutes, price) VALUES (?, ?, ?, ?)",
            [
                $data['name'],
                $data['description'],
                $data['duration_minutes'],
                $data['price']
            ]
        );
        return $this->db->lastInsertId();
    }

    // Update service type
    public function updateServiceType($id, $data) {
        return $this->db->execute(
            "UPDATE service_types SET name = ?, description = ?, duration_minutes = ?, price = ? WHERE id = ?",
            [
                $data['name'],
                $data['description'],
                $data['duration_minutes'],
                $data['price'],
                $id
            ]
        );
    }

    // Toggle active status of service type
    public function toggleServiceTypeStatus($id) {
        $current = $this->db->fetch("SELECT active FROM service_types WHERE id = ?", [$id]);
        $newStatus = $current['active'] ? 0 : 1;
        return $this->db->execute("UPDATE service_types SET active = ? WHERE id = ?", [$newStatus, $id]);
    }

    // Set service type as unavailable
    public function setServiceUnavailable($id) {
        return $this->db->execute("UPDATE service_types SET active = 0 WHERE id = ?", [$id]);
    }

    // Soft delete service type
    public function deleteServiceType($id) {
        // Check if service type is in use in queue
        $inUse = $this->db->fetch("SELECT COUNT(*) as count FROM queue WHERE service_type_id = ? AND deleted_at IS NULL", [$id]);
        if ($inUse['count'] > 0) {
            throw new Exception("Cannot delete service type: it is currently in use in the queue.");
        }

        return $this->db->execute("UPDATE service_types SET deleted_at = NOW() WHERE id = ?", [$id]);
    }

    // Get all vehicle types (including inactive ones for admin/staff management)
    public function getAllVehicleTypes() {
        return $this->db->fetchAll("SELECT * FROM vehicle_types WHERE deleted_at IS NULL ORDER BY name");
    }

    // Get vehicle type by ID
    public function getVehicleTypeById($id) {
        return $this->db->fetch("SELECT * FROM vehicle_types WHERE id = ?", [$id]);
    }

    // Get service by ID
    public function getById($id) {
        return $this->db->fetch("SELECT * FROM service_types WHERE id = ?", [$id]);
    }

    // Create new vehicle type
    public function createVehicleType($data) {
        $this->db->execute(
            "INSERT INTO vehicle_types (name, description) VALUES (?, ?)",
            [$data['name'], $data['description']]
        );
        return $this->db->lastInsertId();
    }

    // Update vehicle type
    public function updateVehicleType($id, $data) {
        return $this->db->execute(
            "UPDATE vehicle_types SET name = ?, description = ? WHERE id = ?",
            [$data['name'], $data['description'], $id]
        );
    }

    // Toggle active status of vehicle type
    public function toggleVehicleTypeStatus($id) {
        $current = $this->db->fetch("SELECT active FROM vehicle_types WHERE id = ?", [$id]);
        $newStatus = $current['active'] ? 0 : 1;
        return $this->db->execute("UPDATE vehicle_types SET active = ? WHERE id = ?", [$newStatus, $id]);
    }

    // Set vehicle type as unavailable
    public function setVehicleUnavailable($id) {
        return $this->db->execute("UPDATE vehicle_types SET active = 0 WHERE id = ?", [$id]);
    }

    // Soft delete vehicle type
    public function deleteVehicleType($id) {
        // Check if vehicle type is in use in vehicles table
        $inUse = $this->db->fetch("SELECT COUNT(*) as count FROM vehicles WHERE vehicle_type_id = ?", [$id]);
        if ($inUse['count'] > 0) {
            throw new Exception("Cannot delete vehicle type: it is currently in use by vehicles.");
        }

        return $this->db->execute("UPDATE vehicle_types SET deleted_at = NOW() WHERE id = ?", [$id]);
    }

    // Get service history for a customer
    public function getCustomerServiceHistory($customerId) {
        return $this->db->fetchAll(
            "SELECT sh.*, st.name as service_name, st.price, v.plate_number,
                    u.first_name as staff_first_name, u.last_name as staff_last_name
             FROM service_history sh
             JOIN service_types st ON sh.service_type_id = st.id
             JOIN vehicles v ON sh.vehicle_id = v.id
             JOIN users u ON sh.staff_id = u.id
             WHERE sh.customer_id = ?
             ORDER BY sh.end_time DESC",
            [$customerId]
        );
    }

    // Get service statistics
    public function getServiceStats() {
        return $this->db->fetchAll(
            "SELECT st.name, COUNT(sh.id) as total_services,
                    AVG(TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time)) as avg_duration,
                    SUM(st.price) as total_revenue
             FROM service_types st
             LEFT JOIN service_history sh ON st.id = sh.service_type_id
             WHERE DATE(sh.end_time) = CURDATE()
             GROUP BY st.id, st.name
             ORDER BY total_services DESC"
        );
    }

    // Get sales report data
    public function getSalesReport($startDate, $endDate) {
        return $this->db->fetchAll(
            "SELECT st.name as service_name,
                    COUNT(sh.id) as services_count,
                    SUM(st.price) as total_revenue,
                    AVG(st.price) as avg_price
             FROM service_history sh
             JOIN service_types st ON sh.service_type_id = st.id
             WHERE DATE(sh.end_time) BETWEEN ? AND ?
             GROUP BY st.id, st.name
             ORDER BY total_revenue DESC",
            [$startDate, $endDate]
        );
    }

    // Get top customers by revenue
    public function getTopCustomers($startDate, $endDate, $limit = 10) {
        $limit = (int)$limit; // Ensure limit is an integer
        return $this->db->fetchAll(
            "SELECT c.first_name, c.last_name, c.phone,
                    COUNT(sh.id) as total_services,
                    SUM(st.price) as total_spent,
                    (SELECT v.plate_number FROM vehicles v
                     JOIN service_history sh2 ON v.id = sh2.vehicle_id
                     WHERE sh2.customer_id = c.id
                     ORDER BY sh2.end_time DESC LIMIT 1) as plate_number
             FROM customers c
             JOIN service_history sh ON c.id = sh.customer_id
             JOIN service_types st ON sh.service_type_id = st.id
             WHERE DATE(sh.end_time) BETWEEN ? AND ?
             GROUP BY c.id, c.first_name, c.last_name, c.phone
             ORDER BY total_spent DESC
             LIMIT $limit",
            [$startDate, $endDate]
        );
    }

    // Get monthly revenue comparison
    public function getMonthlyRevenueComparison() {
        return $this->db->fetchAll(
            "SELECT DATE_FORMAT(sh.end_time, '%Y-%m') as month,
                    SUM(st.price) as revenue,
                    COUNT(sh.id) as services
             FROM service_history sh
             JOIN service_types st ON sh.service_type_id = st.id
             WHERE sh.end_time >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY DATE_FORMAT(sh.end_time, '%Y-%m')
             ORDER BY month DESC"
        );
    }
}
?>
