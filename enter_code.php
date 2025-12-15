<?php
require_once '../config/session_config.php';
require_once '../classes/User.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resetCode = strtoupper(trim($_POST['reset_code'] ?? ''));

    if (empty($resetCode)) {
        $error = 'Please enter the reset code.';
    } else {
        $user = new User();
        $tokenData = $user->verifyPasswordResetToken($resetCode);

        // DEBUG: log token and verification result
        error_log("Entered reset code: " . $resetCode);
        error_log("Token verification result: " . print_r($tokenData, true));

        if ($tokenData) {
            // Store token and user ID in session for next step
            $_SESSION['reset_token'] = $resetCode;
            $_SESSION['reset_user_id'] = $tokenData['user_id'];

            // Redirect to reset password page
            header('Location: reset_password.php');
            exit;
        } else {
            $error = 'Invalid or expired reset code.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Reset Code - Car Wash Pro</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="login_styles.css">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>Car Wash Pro</h1>
            <p>Enter Reset Code</p>
        </div>

        <?php if ($message): ?>
            <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="login-form">
            <div class="form-group">
                <label for="reset_code">Reset Code:</label>
                <input type="text" id="reset_code" name="reset_code" required
                       value="<?php echo htmlspecialchars($_POST['reset_code'] ?? ''); ?>">
                <small>Enter the reset code from your email.</small>
            </div>

            <button type="submit" class="btn btn-primary">Continue</button>
        </form>

        <div class="login-footer">
            <a href="login.php">← Back to Login</a>
        </div>
    </div>
</body>
</html>
