<?php
// Email settings page for admin
require_once '../config/session_config.php';
require_once '../classes/User.php';

requireRole('admin');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_email_settings') {
        $settings = [
            'smtp_host' => trim($_POST['smtp_host'] ?? ''),
            'smtp_port' => (int)($_POST['smtp_port'] ?? 587),
            'smtp_username' => trim($_POST['smtp_username'] ?? ''),
            'smtp_password' => trim($_POST['smtp_password'] ?? ''),
            'smtp_encryption' => trim($_POST['smtp_encryption'] ?? 'tls'),
            'from_email' => trim($_POST['from_email'] ?? ''),
            'from_name' => trim($_POST['from_name'] ?? ''),
            'reply_to_email' => trim($_POST['reply_to_email'] ?? ''),
            'reply_to_name' => trim($_POST['reply_to_name'] ?? ''),
            'email_notifications_enabled' => isset($_POST['email_notifications_enabled']) ? 'true' : 'false',
            'registration_emails_enabled' => isset($_POST['registration_emails_enabled']) ? 'true' : 'false',
            'service_completion_emails_enabled' => isset($_POST['service_completion_emails_enabled']) ? 'true' : 'false',
            'queue_update_emails_enabled' => isset($_POST['queue_update_emails_enabled']) ? 'true' : 'false',
            'staff_assignment_emails_enabled' => isset($_POST['staff_assignment_emails_enabled']) ? 'true' : 'false',
            'admin_alert_emails_enabled' => isset($_POST['admin_alert_emails_enabled']) ? 'true' : 'false'
        ];

        try {
            $db = new Database();
            foreach ($settings as $key => $value) {
                $db->execute(
                    "INSERT INTO settings (setting_key, setting_value, description) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?",
                    [$key, $value, "Email setting: $key", $value]
                );
            }
            $message = 'Email settings updated successfully.';
        } catch (Exception $e) {
            $error = 'Failed to update email settings: ' . $e->getMessage();
        }
    } elseif ($action === 'test_email') {
        $testEmail = trim($_POST['test_email'] ?? '');
        if (empty($testEmail)) {
            $error = 'Please enter a test email address.';
        } else {
            $error = 'Email functionality has been removed.';
        }
    }
}

// Get current settings
$db = new Database();
$settings = [];
$settingRows = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'smtp_%' OR setting_key LIKE '%email%'");
foreach ($settingRows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Helper function to get setting value
function getEmailSetting($key, $default = '') {
    global $settings;
    return $settings[$key] ?? $default;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Settings - Car Wash Pro Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="background-blur" style="background-image: url('../assets/images/Mercedes.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat; background-attachment: fixed; filter: blur(0px); position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;"></div>
    <div class="overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.1); z-index: -1;"></div>

    <div class="staff-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="container">
                <div class="admin-dashboard">
                    <h2>Email Settings</h2>

                    <?php if ($message): ?>
                        <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <!-- SMTP Configuration -->
                    <div class="form-container">
                        <h3>SMTP Configuration</h3>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_email_settings">

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="smtp_host">SMTP Host *</label>
                                    <input type="text" id="smtp_host" name="smtp_host"
                                           value="<?php echo htmlspecialchars(getEmailSetting('smtp_host', 'smtp.gmail.com')); ?>" required>
                                    <small>e.g., smtp.gmail.com, smtp.mailtrap.io</small>
                                </div>
                                <div class="form-group">
                                    <label for="smtp_port">SMTP Port *</label>
                                    <input type="number" id="smtp_port" name="smtp_port"
                                           value="<?php echo htmlspecialchars(getEmailSetting('smtp_port', '587')); ?>" required>
                                    <small>587 for TLS, 465 for SSL, 25 for non-secure</small>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="smtp_username">SMTP Username *</label>
                                    <input type="text" id="smtp_username" name="smtp_username"
                                           value="<?php echo htmlspecialchars(getEmailSetting('smtp_username', '')); ?>" required>
                                    <small>Your email address or SMTP username</small>
                                </div>
                                <div class="form-group">
                                    <label for="smtp_password">SMTP Password *</label>
                                    <input type="password" id="smtp_password" name="smtp_password"
                                           value="<?php echo htmlspecialchars(getEmailSetting('smtp_password', '')); ?>" required>
                                    <small>Your email password or SMTP app password</small>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="smtp_encryption">Encryption</label>
                                <select id="smtp_encryption" name="smtp_encryption">
                                    <option value="tls" <?php echo getEmailSetting('smtp_encryption', 'tls') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                    <option value="ssl" <?php echo getEmailSetting('smtp_encryption', 'tls') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                    <option value="none" <?php echo getEmailSetting('smtp_encryption', 'tls') === 'none' ? 'selected' : ''; ?>>None</option>
                                </select>
                            </div>
                        </div>

                        <!-- Sender Configuration -->
                        <div class="form-container">
                            <h3>Sender Configuration</h3>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="from_email">From Email Address *</label>
                                    <input type="email" id="from_email" name="from_email"
                                           value="<?php echo htmlspecialchars(getEmailSetting('from_email', 'noreply@carwashpro.com')); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="from_name">From Name *</label>
                                    <input type="text" id="from_name" name="from_name"
                                           value="<?php echo htmlspecialchars(getEmailSetting('from_name', 'Car Wash Pro')); ?>" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="reply_to_email">Reply-To Email</label>
                                    <input type="email" id="reply_to_email" name="reply_to_email"
                                           value="<?php echo htmlspecialchars(getEmailSetting('reply_to_email', '')); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="reply_to_name">Reply-To Name</label>
                                    <input type="text" id="reply_to_name" name="reply_to_name"
                                           value="<?php echo htmlspecialchars(getEmailSetting('reply_to_name', '')); ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Email Notifications -->
                        <div class="form-container">
                            <h3>Email Notifications</h3>

                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="email_notifications_enabled"
                                           value="1" <?php echo getEmailSetting('email_notifications_enabled', 'false') === 'true' ? 'checked' : ''; ?>>
                                    Enable Email Notifications System
                                </label>
                                <small>Master switch for all email notifications</small>
                            </div>

                            <h4>Notification Types</h4>
                            <div class="checkbox-grid">
                                <label>
                                    <input type="checkbox" name="registration_emails_enabled"
                                           value="1" <?php echo getEmailSetting('registration_emails_enabled', 'true') === 'true' ? 'checked' : ''; ?>>
                                    Registration Confirmations
                                </label>

                                <label>
                                    <input type="checkbox" name="service_completion_emails_enabled"
                                           value="1" <?php echo getEmailSetting('service_completion_emails_enabled', 'true') === 'true' ? 'checked' : ''; ?>>
                                    Service Completion Notifications
                                </label>

                                <label>
                                    <input type="checkbox" name="queue_update_emails_enabled"
                                           value="1" <?php echo getEmailSetting('queue_update_emails_enabled', 'false') === 'true' ? 'checked' : ''; ?>>
                                    Queue Position Updates
                                </label>

                                <label>
                                    <input type="checkbox" name="staff_assignment_emails_enabled"
                                           value="1" <?php echo getEmailSetting('staff_assignment_emails_enabled', 'true') === 'true' ? 'checked' : ''; ?>>
                                    Staff Assignment Notifications
                                </label>

                                <label>
                                    <input type="checkbox" name="admin_alert_emails_enabled"
                                           value="1" <?php echo getEmailSetting('admin_alert_emails_enabled', 'true') === 'true' ? 'checked' : ''; ?>>
                                    Admin System Alerts
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Update Email Settings</button>
                    </form>

                    <!-- Test Email -->
                    <div class="form-container">
                        <h3>Test Email Configuration</h3>
                        <p>Email functionality has been removed from the system.</p>
                    </div>

                    <!-- Email Logs -->
                    <div class="form-container">
                        <h3>Recent Email Logs</h3>
                        <p>Email functionality has been removed from the system.</p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
        .checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .checkbox-grid label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 6px;
            cursor: pointer;
        }

        .checkbox-grid input[type="checkbox"] {
            margin: 0;
        }

        .status-success { color: #4caf50; font-weight: 500; }
        .status-error { color: #f44336; font-weight: 500; }
        .status-warning { color: #ff9800; font-weight: 500; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .data-table th, .data-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        .data-table th {
            background: #f8f9fa;
            font-weight: 600;
        }

        .table-responsive {
            overflow-x: auto;
        }
    </style>
</body>
</html>
