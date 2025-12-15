<?php
// Profile page for staff
require_once '../config/session_config.php';
require_once '../classes/User.php';
require_once '../classes/Database.php';

requireRole('staff');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($firstName) || empty($lastName)) {
            $error = 'First name and last name are required.';
        } else {
            try {
                $user = new User();
                $user->update($_SESSION['user_id'], [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone
                ]);
                $_SESSION['first_name'] = $firstName;
                $_SESSION['last_name'] = $lastName;
                $message = 'Profile updated successfully.';
            } catch (Exception $e) {
                $error = 'Failed to update profile: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'upload_profile_picture') {
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_picture'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $maxSize = 5 * 1024 * 1024; // 5MB

            if (!in_array($file['type'], $allowedTypes)) {
                $error = 'Invalid file type. Only JPEG, PNG, and GIF are allowed.';
            } elseif ($file['size'] > $maxSize) {
                $error = 'File size too large. Maximum size is 5MB.';
            } else {
                $uploadDir = '../assets/images/profiles/';
                $fileName = $_SESSION['user_id'] . '_' . time() . '_' . basename($file['name']);
                $filePath = $uploadDir . $fileName;

                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    try {
                        $user = new User();
                        $user->update($_SESSION['user_id'], [
                            'profile_picture' => $fileName
                        ]);
                        $message = 'Profile picture updated successfully.';
                    } catch (Exception $e) {
                        $error = 'Failed to update profile picture in database.';
                        // Remove uploaded file if database update fails
                        unlink($filePath);
                    }
                } else {
                    $error = 'Failed to upload file.';
                }
            }
        } else {
            $error = 'No file uploaded or upload error occurred.';
        }
    }
}

// Get current user info
$user = new User();
$currentUser = $user->getById($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Car Wash Pro Staff</title>
    <link rel="stylesheet" href="../assets/css/manager.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <?php include 'sidebar.php'; ?>
        </aside>

        <!-- Header -->
        <header class="admin-header">
            <h1 class="header-title">Profile</h1>
            <div class="header-actions">
                <div class="profile-dropdown">
                    <img src="<?php echo !empty($currentUser['profile_picture']) ? '../assets/images/profiles/' . htmlspecialchars($currentUser['profile_picture']) : '../assets/images/default-avatar.png'; ?>" alt="User" class="user-avatar" onclick="toggleProfileDropdown()" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNFNUU3RUIiLz4KPHBhdGggZD0iTTIwIDIwQzIyLjc2MTQgMjAgMjUgMTcuNzYxNCAyNSAxNUMyNSAxMi4yMzg2IDIyLjc2MTQgMTAgMjAgMTBDMTcuMjM4NiAxMCAxNSAxMi4yMzg2IDE1IDE1QzE1IDE3Ljc2MTQgMTcgMjAgMjAiIHN0cm9rZT0iIjlDQTNBRiIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiLz4KPHBhdGggZD0iTTMwIDI4QzMwIDI0LjY4NjMgMjYuNDI3MSAyMiAyMiAyMkgyNEMxMy41NzI5IDIyIDEwIDI0LjY4NjMgMTAgMjhWMzBIMzBWMjhaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPgo='">
                    <div class="profile-dropdown-content" id="profileDropdown">
                        <a href="profile.php" class="profile-dropdown-item">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                        <a href="settings.php" class="profile-dropdown-item">
                            <i class="fas fa-cog"></i>
                            Settings
                        </a>
                        <a href="../login/logout.php" class="profile-dropdown-item">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="admin-main">
            <div class="container">
                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Profile Picture Section -->
                <div class="form-container">
                    <h3>Profile Picture</h3>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_profile_picture">
                        <div class="form-group">
                            <label for="profile_picture">Upload Profile Picture</label>
                            <input type="file" id="profile_picture" name="profile_picture" accept="image/*" required>
                            <small>Supported formats: JPEG, PNG, GIF. Maximum size: 5MB.</small>
                        </div>
                        <button type="submit" class="btn btn-primary">Upload Picture</button>
                    </form>
                    <?php if (!empty($currentUser['profile_picture'])): ?>
                        <div class="current-picture">
                            <h4>Current Profile Picture:</h4>
                            <img src="../assets/images/profiles/<?php echo htmlspecialchars($currentUser['profile_picture']); ?>" alt="Profile Picture" style="max-width: 150px; max-height: 150px; border-radius: 50%;">
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Profile Information Section -->
                <div class="form-container">
                    <h3>Profile Information</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">First Name *</label>
                                <input type="text" id="first_name" name="first_name"
                                       value="<?php echo htmlspecialchars($currentUser['first_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="last_name">Last Name *</label>
                                <input type="text" id="last_name" name="last_name"
                                       value="<?php echo htmlspecialchars($currentUser['last_name']); ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email"
                                       value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone</label>
                                <input type="tel" id="phone" name="phone"
                                       value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>

                <!-- Account Information -->
                <div class="info-section">
                    <h3>Account Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="label">Role:</span>
                            <span class="value"><?php echo ucfirst($currentUser['role']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">Account Created:</span>
                            <span class="value"><?php echo isset($currentUser['created_at']) ? date('M j, Y', strtotime($currentUser['created_at'])) : 'N/A'; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">Last Updated:</span>
                            <span class="value"><?php echo isset($currentUser['updated_at']) ? date('M j, Y', strtotime($currentUser['updated_at'])) : 'N/A'; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        window.onclick = function(event) {
            if (!event.target.matches('.user-avatar')) {
                const dropdowns = document.getElementsByClassName('profile-dropdown-content');
                for (let i = 0; i < dropdowns.length; i++) {
                    const openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }
    </script>
</body>
</html>
