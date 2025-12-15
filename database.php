<?php
// Database configuration and PDO connection
class DatabaseConfig {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        // InfinityFree configuration
        $host = getenv('DB_HOST') ?: 'sqlXXX.epizy.com'; // Replace XXX with your actual number
        $dbname = getenv('DB_NAME') ?: 'epiz_XXXXXXX_carwash'; // Replace XXXXXXX with your actual number
        $username = getenv('DB_USER') ?: 'epiz_XXXXXXX'; // Replace XXXXXXX with your actual number
        $password = getenv('DB_PASS') ?: 'your_password_here'; // Set your actual password

        // Local development fallback (XAMPP)
        if ($_SERVER['HTTP_HOST'] == 'localhost' || $_SERVER['SERVER_NAME'] == 'localhost') {
            $host = 'localhost';
            $dbname = 'carwash_system';
            $username = 'root';
            $password = '';
        }

        try {
            $this->pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }

    // Prevent cloning
    private function __clone() {}

    // Prevent unserialization
    public function __wakeup() {}
}

// Function to get database connection
function getDB() {
    return DatabaseConfig::getInstance()->getConnection();
}
?>