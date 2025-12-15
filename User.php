<?php
// User class for authentication and user management
date_default_timezone_set('UTC');
require_once __DIR__ . '/Database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    // Authenticate user
    public function authenticate($username, $password) {
        $user = $this->db->fetch(
            "SELECT id, username, password, role, first_name, last_name FROM users WHERE username = ?",
            [$username]
        );

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }

    // Get user by ID
    public function getById($id) {
        return $this->db->fetch(
            "SELECT id, username, role, first_name, last_name, email, phone, password, created_at, updated_at FROM users WHERE id = ?",
            [$id]
        );
    }

    // Get all users
    public function getAll() {
        return $this->db->fetchAll("SELECT id, username, role, first_name, last_name, email, phone, created_at FROM users ORDER BY created_at DESC");
    }

    // Get users by role
    public function getByRole($role) {
        return $this->db->fetchAll(
            "SELECT id, username, role, first_name, last_name, email, phone, created_at, active FROM users WHERE role = ? AND deleted_at IS NULL ORDER BY first_name",
            [$role]
        );
    }

    // Create new user
    public function create($data) {
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

        $this->db->execute(
            "INSERT INTO users (username, password, role, first_name, last_name, email, phone, active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)",
            [
                $data['username'],
                $hashedPassword,
                $data['role'],
                $data['first_name'],
                $data['last_name'],
                $data['email'] ?? null,
                $data['phone'] ?? null
            ]
        );

        return $this->db->lastInsertId();
    }

    // Update user
    public function update($id, $data) {
        $fields = [];
        $params = [];

        if (isset($data['username'])) {
            // Check if username is already taken by another user
            if ($this->usernameExists($data['username'], $id)) {
                throw new Exception('Username already exists');
            }
            $fields[] = "username = ?";
            $params[] = $data['username'];
        }
        if (isset($data['first_name'])) {
            $fields[] = "first_name = ?";
            $params[] = $data['first_name'];
        }
        if (isset($data['last_name'])) {
            $fields[] = "last_name = ?";
            $params[] = $data['last_name'];
        }
        if (isset($data['email'])) {
            $fields[] = "email = ?";
            $params[] = $data['email'];
        }
        if (isset($data['phone'])) {
            $fields[] = "phone = ?";
            $params[] = $data['phone'];
        }
        if (isset($data['profile_picture'])) {
            $fields[] = "profile_picture = ?";
            $params[] = $data['profile_picture'];
        }
        if (isset($data['active'])) {
            $fields[] = "active = ?";
            $params[] = $data['active'];
        }
        if (isset($data['password']) && !empty($data['password'])) {
            $fields[] = "password = ?";
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (empty($fields)) {
            return false;
        }

        $params[] = $id;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";

        return $this->db->execute($sql, $params);
    }

    // Delete user (soft delete)
    public function delete($id) {
        return $this->db->execute("UPDATE users SET deleted_at = NOW() WHERE id = ?", [$id]);
    }

    // Check if username exists
    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM users WHERE username = ?";
        $params = [$username];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return $result['count'] > 0;
    }

    // Verify password for a user
    public function verifyPassword($userId, $password) {
        $user = $this->db->fetch(
            "SELECT password FROM users WHERE id = ?",
            [$userId]
        );

        if ($user && password_verify($password, $user['password'])) {
            return true;
        }
        return false;
    }

    // Get user by ID including password (for setup checks)
    public function getUserByIdWithPassword($id) {
        return $this->db->fetch(
            "SELECT id, username, role, first_name, last_name, email, phone, password, created_at, updated_at FROM users WHERE id = ?",
            [$id]
        );
    }

    // Get user by email or username
    public function getUserByEmailOrUsername($identifier) {
        return $this->db->fetch(
            "SELECT id, username, first_name, last_name, email FROM users WHERE email = ? OR username = ?",
            [$identifier, $identifier]
        );
    }

    // Generate password reset token
    public function generatePasswordResetToken($userId) {
        $token = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6)); // 6-character code
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        try {
            // Delete any old tokens for this user first
            $this->db->execute(
                "DELETE FROM password_reset_tokens WHERE user_id = ?",
                [$userId]
            );
            
            // Insert new token
            $this->db->execute(
                "INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)",
                [$userId, $token, $expiresAt]
            );
            
            return $token;
        } catch (Exception $e) {
            error_log("Failed to store password reset token: " . $e->getMessage());
            return false;
        }
    }

    // Verify password reset token (WITHOUT deleting it)
    public function verifyPasswordResetToken($token) {
        $token = strtoupper($token);
        $result = $this->db->fetch(
            "SELECT user_id FROM password_reset_tokens WHERE UPPER(token) = ? AND expires_at > NOW()",
            [$token]
        );

        return $result; // Return the result without deleting
    }

    // Mark token as used (delete it after password is successfully reset)
    public function usePasswordResetToken($token) {
        return $this->db->execute(
            "DELETE FROM password_reset_tokens WHERE token = ?",
            [$token]
        );
    }

    // Update password directly
    public function updatePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->db->execute(
            "UPDATE users SET password = ? WHERE id = ?",
            [$hashedPassword, $userId]
        );
    }

    // Reset password using token (alternative method - combines verify and update)
    public function resetPasswordWithToken($token, $newPassword) {
        $tokenData = $this->verifyPasswordResetToken($token);

        if ($tokenData) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $this->db->execute(
                "UPDATE users SET password = ? WHERE id = ?",
                [$hashedPassword, $tokenData['user_id']]
            );
            
            // Delete the token after successful password reset
            $this->usePasswordResetToken($token);
            
            return true;
        }
        return false;
    }

    // Deactivate user
    public function deactivate($id) {
        return $this->db->execute(
            "UPDATE users SET active = 0, updated_at = NOW() WHERE id = ?",
            [$id]
        );
    }

    // Activate user
    public function activate($id) {
        return $this->db->execute(
            "UPDATE users SET active = 1, updated_at = NOW() WHERE id = ?",
            [$id]
        );
    }

    // Check if user is active
    public function isActive($id) {
        $user = $this->db->fetch(
            "SELECT active FROM users WHERE id = ?",
            [$id]
        );
        return $user && $user['active'] == 1;
    }

    // Get active users by role
    public function getActiveByRole($role) {
        return $this->db->fetchAll(
            "SELECT id, username, first_name, last_name, email, phone, created_at FROM users WHERE role = ? AND active = 1 AND deleted_at IS NULL ORDER BY first_name",
            [$role]
        );
    }

    // Get inactive users by role
    public function getInactiveByRole($role) {
        return $this->db->fetchAll(
            "SELECT id, username, first_name, last_name, email, phone, created_at FROM users WHERE role = ? AND active = 0 AND deleted_at IS NULL ORDER BY first_name",
            [$role]
        );
    }
}
?>