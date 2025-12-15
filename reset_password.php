<?php
require_once '../config/session_config.php';
require_once '../classes/User.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = trim($_POST['new_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if (empty($newPassword) || empty($confirmPassword)) {
        $error = 'Please enter and confirm your new password.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        // Get token from session
        $resetToken = $_SESSION['reset_token'] ?? '';
        $userId = $_SESSION['reset_user_id'] ?? '';

        if (empty($resetToken) || empty($userId)) {
            $error = 'Session expired. Please start the password reset process again.';
        } else {
            $user = new User();
            // Verify token again
            $tokenData = $user->verifyPasswordResetToken(strtoupper(trim($resetToken)));

            if ($tokenData && $tokenData['user_id'] == $userId) {
                // Update password
                if ($user->updatePassword($userId, $newPassword)) {
                    // Mark token as used
                    $user->usePasswordResetToken(strtoupper(trim($resetToken)));
                    // Clear session
                    unset($_SESSION['reset_token']);
                    unset($_SESSION['reset_user_id']);
                    $message = 'Password has been reset successfully. You can now log in with your new password.';
                } else {
                    $error = 'Failed to update password. Please try again.';
                }
            } else {
                $error = 'Invalid or expired reset code.';
            }
        }
    }
} else {
    // Check if session has token
    if (!isset($_SESSION['reset_token']) || !isset($_SESSION['reset_user_id'])) {
        $error = 'Please enter your reset code first.';
    }
}
?>