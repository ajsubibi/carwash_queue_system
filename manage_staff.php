<?php
// Manager - Manage Staff
require_once '../config/session_config.php';
require_once '../classes/User.php';
require_once '../classes/DeletionRequest.php';

requireRole('manager');

$pageTitle = 'Manage Staff';

$user = new User();
$deletionRequest = new DeletionRequest();
$staff = $user->getByRole('staff');
$admins = $user->getByRole('admin');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $role = $_POST['role'];
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        // Validation
        if (empty($username) || empty($password) || empty($firstName) || empty($lastName)) {
            $error = 'Please fill in all required fields.';
        } elseif ($user->usernameExists($username)) {
            $error = 'Username already exists.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } else {
            try {
                $user->create([
                    'username' => $username,
                    'password' => $password,
                    'role' => $role,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone
                ]);
                $message = ucfirst($role) . ' added successfully.';
                // Refresh lists
                $staff = $user->getByRole('staff');
                $admins = $user->getByRole('admin');
            } catch (Exception $e) {
                $error = 'Failed to add user: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'update_user') {
        $userId = (int)$_POST['user_id'];
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($firstName) || empty($lastName)) {
            $error = 'First name and last name are required.';
        } else {
            try {
                $updateData = [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone
                ];

                if (!empty($password)) {
                    if (strlen($password) < 6) {
                        $error = 'Password must be at least 6 characters long.';
                    } else {
                        $updateData['password'] = $password;
                    }
                }

                if (!$error) {
                    $user->update($userId, $updateData);
                    $message = 'User updated successfully.';
                    // Refresh lists
                    $staff = $user->getByRole('staff');
                    $admins = $user->getByRole('admin');
                }
            } catch (Exception $e) {
                $error = 'Failed to update user: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'request_delete_user') {
        $userId = (int)$_POST['user_id'];
        $reason = trim($_POST['deletion_reason'] ?? '');

        // Prevent deleting yourself
        if ($userId == $_SESSION['user_id']) {
            $error = 'You cannot delete your own account.';
        } elseif (empty($reason)) {
            $error = 'Please provide a reason for the deletion request.';
        } else {
            try {
                $deletionRequest->create([
                    'requested_by' => $_SESSION['user_id'],
                    'record_type' => 'user',
                    'record_id' => $userId,
                    'reason' => $reason
                ]);
                $message = 'Deletion request submitted successfully. It will be reviewed by an admin.';
            } catch (Exception $e) {
                $error = 'Failed to submit deletion request: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'toggle_staff_status') {
        $userId = (int)$_POST['user_id'];

        // Prevent deactivating yourself
        if ($userId == $_SESSION['user_id']) {
            $error = 'You cannot deactivate your own account.';
        } else {
            try {
                if ($user->isActive($userId)) {
                    $user->deactivate($userId);
                    $message = 'Staff member deactivated successfully.';
                } else {
                    $user->activate($userId);
                    $message = 'Staff member reactivated successfully.';
                }
                // Refresh lists
                $staff = $user->getByRole('staff');
                $admins = $user->getByRole('admin');
            } catch (Exception $e) {
                $error = 'Failed to update staff status: ' . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff - Car Wash Pro</title>
    <link rel="stylesheet" href="../assets/css/manager.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .section-header {
            position: relative;
        }

        .section-header .btn-icon {
            position: absolute;
            right: 0;
            top: 10px;
        }

        .modal-content-right {
            position: fixed;
            top: 0;
            right: 0;
            width: 400px;
            height: 100vh;
            background: white;
            box-shadow: -2px 0 10px rgba(0,0,0,0.1);
            transform: translateX(100%);
            transition: transform 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }

        .modal-content-right.show {
            transform: translateX(0);
        }

        .modal-overlay-right {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }

        .modal-overlay-right.show {
            display: block;
        }

        /* Redesigned Add Staff Modal Styles */
        .modal-content-right .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 1.5rem 1.5rem;
            border-radius: 0;
            position: relative;
        }

        .modal-header-content {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .modal-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .modal-title h3 {
            margin: 0 0 0.25rem 0;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .modal-title p {
            margin: 0;
            opacity: 0.9;
            font-size: 0.9rem;
        }

        .close-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .close-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: scale(1.1);
        }

        .modal-body {
            padding: 2rem 1.5rem;
        }

        .form-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-title i {
            color: #667eea;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group label i {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group input::placeholder {
            color: #9ca3af;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
            flex: 1;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #d1d5db;
        }

        .btn-secondary:hover {
            background: #e5e7eb;
        }

        /* Responsive adjustments */
        @media (max-width: 480px) {
            .modal-content-right {
                width: 100%;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .modal-header-content {
                flex-direction: column;
                text-align: center;
                gap: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="manager-layout">
        <!-- Sidebar -->
        <aside class="manager-sidebar">
            <?php include 'sidebar.php'; ?>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <?php include 'header.php'; ?>

            <!-- Staff Management Content -->
            <main class="admin-main">
                <div class="container">
                    <!-- Messages -->
                    <?php if (isset($message) && $message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error) && $error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Content Grid -->
                    <div class="content-grid">
                        <!-- Main Content -->
                        <div class="content-main">
                            <!-- Staff Members List -->
                            <div class="staff-section">
                                <div class="section-header">
                                    <h2>Staff Members</h2>
                                    <p>Manage existing staff accounts and permissions</p>
                                    <button type="button" class="btn-icon" onclick="openAddStaffModal()" title="Add New Staff"><i class="fas fa-user-plus"></i></button>
                                </div>
                                <?php if (empty($staff)): ?>
                                    <div class="empty-state">
                                        <i class="fas fa-users"></i>
                                        <h3>No Staff Members</h3>
                                        <p>There are no staff members registered in the system yet.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="staff-table-container">
                                        <table class="data-table">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Username</th>
                                                    <th>Email</th>
                                                    <th>Phone</th>
                                                    <th>Status</th>
                                                    <th>Created</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($staff as $member): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($member['username']); ?></td>
                                                        <td><?php echo htmlspecialchars($member['email'] ?? 'N/A'); ?></td>
                                                        <td><?php echo htmlspecialchars($member['phone'] ?? 'N/A'); ?></td>
                                                        <td>
                                                            <span class="status-badge <?php echo $member['active'] ? 'status-active' : 'status-inactive'; ?>">
                                                                <?php echo $member['active'] ? 'Active' : 'Inactive'; ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo date('M j, Y', strtotime($member['created_at'])); ?></td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <form method="POST" action="" style="display: inline;">
                                                                    <input type="hidden" name="action" value="toggle_staff_status">
                                                                    <input type="hidden" name="user_id" value="<?php echo $member['id']; ?>">
                                                                    <button type="submit" class="btn <?php echo $member['active'] ? 'btn-warning' : 'btn-success'; ?> btn-small"
                                                                            onclick="return confirm('Are you sure you want to <?php echo $member['active'] ? 'deactivate' : 'reactivate'; ?> this staff member?')">
                                                                        <i class="fas fa-<?php echo $member['active'] ? 'ban' : 'check'; ?>"></i>
                                                                        <?php echo $member['active'] ? 'Deactivate' : 'Reactivate'; ?>
                                                                    </button>
                                                                </form>
                                                                <button type="button" class="btn btn-secondary btn-small"
                                                                        onclick="editUser(<?php echo $member['id']; ?>, '<?php echo addslashes($member['first_name']); ?>', '<?php echo addslashes($member['last_name']); ?>', '<?php echo addslashes($member['email'] ?? ''); ?>', '<?php echo addslashes($member['phone'] ?? ''); ?>')">
                                                                    <i class="fas fa-edit"></i>
                                                                    Edit
                                                                </button>
                                                                <button type="button" class="btn btn-danger btn-small"
                                                                        onclick="requestDeleteUser(<?php echo $member['id']; ?>, '<?php echo addslashes($member['first_name'] . ' ' . $member['last_name']); ?>')">
                                                                    <i class="fas fa-trash"></i>
                                                                    request delete
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>


                        </div>


                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Staff Member</h3>
                <button type="button" class="modal-close" onclick="closeModal('editUserModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" id="edit_user_id" name="user_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_first_name">First Name *</label>
                        <input type="text" id="edit_first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_last_name">Last Name *</label>
                        <input type="text" id="edit_last_name" name="last_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email">
                    </div>
                    <div class="form-group">
                        <label for="edit_phone">Phone</label>
                        <input type="tel" id="edit_phone" name="phone">
                    </div>
                    <div class="form-group full-width">
                        <label for="edit_password">New Password (leave blank to keep current)</label>
                        <input type="password" id="edit_password" name="password" minlength="6">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editUserModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Staff Member</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Request Modal -->
    <div id="deleteRequestModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Request Staff Deletion</h3>
                <button type="button" class="modal-close" onclick="closeModal('deleteRequestModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="delete-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Please provide a reason for requesting the deletion of <strong id="deleteUserName"></strong>. This request will be sent to an administrator for approval.</p>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="request_delete_user">
                    <input type="hidden" id="delete_user_id" name="user_id">
                    <div class="form-group">
                        <label for="deletion_reason">Reason for Deletion *</label>
                        <textarea id="deletion_reason" name="deletion_reason" rows="4" required placeholder="Please explain why this staff member should be deleted..."></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('deleteRequestModal')">Cancel</button>
                        <button type="submit" class="btn btn-danger">Submit Deletion Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Staff Modal (Right Side) -->
    <div class="modal-overlay-right" id="addStaffModalOverlay"></div>
    <div class="modal-content-right" id="addStaffModal">
        <div class="modal-header">
            <h3>Add New Staff Member</h3>
            <button type="button" class="close-btn" onclick="closeAddStaffModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Create a new staff account for the car wash system</p>
            <form method="POST" action="" class="staff-form">
                <input type="hidden" name="action" value="add_user">
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="role">Role *</label>
                    <select id="role" name="role" required>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email">
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddStaffModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Add Staff Member
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editUser(id, firstName, lastName, email, phone) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_first_name').value = firstName;
            document.getElementById('edit_last_name').value = lastName;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_phone').value = phone;
            document.getElementById('editUserModal').classList.add('show');
        }

        function requestDeleteUser(id, userName) {
            document.getElementById('delete_user_id').value = id;
            document.getElementById('deleteUserName').textContent = userName;
            document.getElementById('deleteRequestModal').classList.add('show');
        }

        function openAddStaffModal() {
            document.getElementById('addStaffModalOverlay').classList.add('show');
            document.getElementById('addStaffModal').classList.add('show');
        }

        function closeAddStaffModal() {
            document.getElementById('addStaffModalOverlay').classList.remove('show');
            document.getElementById('addStaffModal').classList.remove('show');
        }

        function confirmAddStaff() {
            // This function is no longer needed since the form submits directly
            // Keeping it for backward compatibility if needed
        }

        function toggleAddStaffForm() {
            const sidebar = document.getElementById('addStaffSidebar');
            sidebar.style.display = sidebar.style.display === 'none' ? 'block' : 'none';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
            if (event.target.id === 'addStaffModalOverlay') {
                closeAddStaffModal();
            }
        });
    </script>


</body>
</html>
