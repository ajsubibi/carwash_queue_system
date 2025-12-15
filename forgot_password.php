<?php
require_once '../config/session_config.php';
require_once '../classes/User.php';
require_once '../classes/EmailService.php'; // Change this line

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');

    if (empty($identifier)) {
        $error = 'Please enter your username or email address.';
    } else {
        $user = new User();
        $userData = $user->getUserByEmailOrUsername($identifier);

        if ($userData) {
            // Generate reset token
            $resetToken = $user->generatePasswordResetToken($userData['id']);

            if ($resetToken) {
                // Use new email service
                $emailService = new EmailService();
                $emailSent = $emailService->sendPasswordReset(
                    $userData['email'] ?? $userData['username'] . '@carwashpro.local',
                    $resetToken,
                    $userData['first_name'] . ' ' . $userData['last_name']
                );

                if ($emailSent) {
                    header('Location: enter_code.php');
                    exit;
                } else {
                    $error = 'Failed to send reset email. Please check email configuration.';
                }
            } else {
                $error = 'Failed to generate reset token.';
            }
        } else {
            $error = 'No account found with that username or email address.';
        }
    }
}
?>