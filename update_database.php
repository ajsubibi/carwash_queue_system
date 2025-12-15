<?php
// Database update script to add missing columns
require_once 'database.php';

try {
    $pdo = getDB();

    // Add claimed_at column to queue table if it doesn't exist
    $pdo->exec("ALTER TABLE queue ADD COLUMN IF NOT EXISTS claimed_at TIMESTAMP NULL");

    echo "Database update completed successfully. The 'claimed_at' column has been added to the queue table.";

} catch (Exception $e) {
    echo "Database update failed: " . $e->getMessage();
}
?>
