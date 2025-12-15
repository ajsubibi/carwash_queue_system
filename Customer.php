<?php
// Customer management class
require_once __DIR__ . '/Database.php';

class Customer {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    // Create new customer
    public function create($data) {
        $this->db->execute(
            "INSERT INTO customers (first_name, last_name, phone, email) VALUES (?, ?, ?, ?)",
            [
                $data['first_name'],
                $data['last_name'],
                $data['phone'],
                $data['email'] ?? null
            ]
        );
        return $this->db->lastInsertId();
    }

    // Get customer by ID
    public function getById($id) {
        return $this->db->fetch("SELECT * FROM customers WHERE id = ?", [$id]);
    }

    // Get customer by phone
    public function getByPhone($phone) {
        return $this->db->fetch("SELECT * FROM customers WHERE phone = ?", [$phone]);
    }

    // Update customer
    public function update($id, $data) {
        return $this->db->execute(
            "UPDATE customers SET first_name = ?, last_name = ?, phone = ?, email = ? WHERE id = ?",
            [
                $data['first_name'],
                $data['last_name'],
                $data['phone'],
                $data['email'] ?? null,
                $id
            ]
        );
    }

    // Search customers
    public function search($query) {
        $sql = "SELECT * FROM customers WHERE (first_name LIKE ? OR last_name LIKE ? OR phone LIKE ?) AND deleted_at IS NULL ORDER BY first_name";
        $param = "%$query%";
        return $this->db->fetchAll($sql, [$param, $param, $param]);
    }

    // Get all customers
    public function getAll() {
        return $this->db->fetchAll("SELECT *, created_at FROM customers WHERE deleted_at IS NULL ORDER BY first_name");
    }

    // Get customer with vehicles
    public function getWithVehicles($customerId) {
        $customer = $this->getById($customerId);
        if (!$customer) return null;

        $vehicles = $this->db->fetchAll(
            "SELECT v.*, vt.name as vehicle_type_name FROM vehicles v JOIN vehicle_types vt ON v.vehicle_type_id = vt.id WHERE v.customer_id = ?",
            [$customerId]
        );

        $customer['vehicles'] = $vehicles;
        return $customer;
    }

    // Soft delete customer
    public function delete($id) {
        return $this->db->execute("UPDATE customers SET deleted_at = NOW() WHERE id = ?", [$id]);
    }

    public function add($customer_id, $plate_number, $brand, $model, $color) {
    $sql = "INSERT INTO vehicles (customer_id, plate_number, brand, model, color) VALUES (?, ?, ?, ?, ?)";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$customer_id, $plate_number, $brand, $model, $color]);
}

    // Get recent customers with their service history
    public function getRecentCustomers($limit = 10) {
        $limit = (int)$limit; // Ensure limit is an integer
        $sql = "SELECT c.*,
                       COUNT(q.id) as total_services,
                       MAX(q.created_at) as last_service_date
                FROM customers c
                LEFT JOIN queue q ON c.id = q.customer_id
                WHERE c.deleted_at IS NULL
                GROUP BY c.id
                ORDER BY COALESCE(MAX(q.created_at), c.created_at) DESC
                LIMIT $limit";
        return $this->db->fetchAll($sql);
    }

    // Get total registered customers count
    public function getTotalRegisteredCustomers() {
        $result = $this->db->fetch("SELECT COUNT(*) as total FROM customers WHERE deleted_at IS NULL");
        return $result ? $result['total'] : 0;
    }

    // Get customers with their vehicles and recent service history
    public function getCustomersWithDetails($limit = 20) {
        $limit = (int)$limit;
        $sql = "SELECT c.*,
                       COUNT(DISTINCT v.id) as total_vehicles,
                       COUNT(DISTINCT q.id) as total_services,
                       MAX(q.created_at) as last_service_date,
                       GROUP_CONCAT(DISTINCT v.plate_number SEPARATOR ', ') as vehicle_plates
                FROM customers c
                LEFT JOIN vehicles v ON c.id = v.customer_id
                LEFT JOIN queue q ON c.id = q.customer_id
                WHERE c.deleted_at IS NULL
                GROUP BY c.id
                ORDER BY COALESCE(MAX(q.created_at), c.created_at) DESC
                LIMIT $limit";
        return $this->db->fetchAll($sql);
    }

    // Get customer service history
    public function getCustomerServiceHistory($customerId, $limit = 10) {
        $limit = (int)$limit; // Ensure limit is an integer
        $sql = "SELECT q.*, st.name as service_name, st.price,
                       q.created_at as service_date,
                       CASE
                           WHEN q.status = 'claimed' THEN 'Completed'
                           WHEN q.status = 'to_be_claimed' THEN 'Ready to Claim'
                           WHEN q.status = 'in_progress' THEN 'In Progress'
                           WHEN q.status = 'waiting' THEN 'Waiting'
                           ELSE q.status
                       END as status_display
                FROM queue q
                JOIN service_types st ON q.service_type_id = st.id
                WHERE q.customer_id = ?
                ORDER BY q.created_at DESC
                LIMIT $limit";
        return $this->db->fetchAll($sql, [$customerId]);
    }

}
?>
