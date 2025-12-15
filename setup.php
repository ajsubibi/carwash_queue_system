<?php
// Main Admin Setup Page - for first login setup
require_once '../config/session_config.php';
require_once '../classes/User.php';

requireRole('admin');

$user = new User();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    // Validation
    if (empty($username) || empty($password) || empty($confirmPassword)) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($user->usernameExists($username) && $username !== $_SESSION['username']) {
        $error = 'Username already exists.';
    } else {
        try {
            $user->update($_SESSION['user_id'], [
                'username' => $username,
                'password' => $password
            ]);
            $_SESSION['username'] = $username;
            $message = 'Setup completed successfully. You can now use your new credentials.';
        } catch (Exception $e) {
            $error = 'Failed to complete setup: ' . $e->getMessage();
        }
    }
}

// Get current user info
$currentUser = $user->getById($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Main Admin Setup - Car Wash Pro</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <script src="../assets/js/script.js"></script>
</head>
<body>
    <div class="background-blur" style="background-image: url('../assets/images/Mercedes.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat; background-attachment: fixed; filter: blur(0px); position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;"></div>
    <div class="overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.1); z-index: -1;"></div>

    <div class="staff-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="container">
                <div class="admin-dashboard">
                <h2>Main Admin Setup</h2>
                <p class="setup-description">This is your first login. Please set up your username and password to secure your account.</p>

                <?php if ($message): ?>
                    <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="form-container">
                    <h3>Account Setup</h3>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="username">Username *</label>
                            <input type="text" id="username" name="username"
                                   value="<?php echo htmlspecialchars($currentUser['username']); ?>" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">New Password *</label>
                                <input type="password" id="password" name="password" required minlength="6">
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Confirm Password *</label>
                                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Complete Setup</button>
                    </form>
                </div>

                <div class="setup-info">
                    <h3>What you can do as Main Admin:</h3>
                    <ul>
                        <li>Manage all staff and admin users</li>
                        <li>Add new admin users</li>
                        <li>Access all admin features</li>
                        <li>View and generate reports</li>
                        <li>Configure system settings</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>

    <style>
        .setup-description {
            text-align: center;
            margin-bottom: 2rem;
            color: #666;
            font-size: 1.1rem;
        }

        .setup-info {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-top: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .setup-info h3 {
            margin-top: 0;
            color: #2196f3;
        }

        .setup-info ul {
            list-style-type: disc;
            padding-left: 1.5rem;
        }

        .setup-info li {
            margin-bottom: 0.5rem;
            color: #555;
        }

        .form-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .form-container h3 {
            margin-top: 0;
            color: #2196f3;
        }
    </style>
</body>
</html>
