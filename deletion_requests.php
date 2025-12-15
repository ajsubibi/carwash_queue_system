<?php
// Manager deletion requests page
require_once '../config/session_config.php';
require_once '../classes/DeletionRequest.php';

requireRole('manager');

$deletionRequest = new DeletionRequest();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['action'] ?? '');

    if ($action === 'delete') {
        $requestId = (int)($_POST['request_id'] ?? 0);

        try {
            $deleted = $deletionRequest->delete($requestId);

            if ($deleted) {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?success=3');
                exit;
            } else {
                $error = 'Failed to delete request.';
            }
        } catch (Exception $e) {
            $error = 'Error deleting request: ' . $e->getMessage();
        }
    } else {
        // Default create action
        $recordType = trim($_POST['record_type'] ?? '');
        $recordId = (int)($_POST['record_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');

        if (empty($recordType) || empty($recordId) || empty($reason)) {
            $error = 'Please fill in all required fields.';
        } else {
            try {
                $requestId = $deletionRequest->create([
                    'record_type' => $recordType,
                    'record_id' => $recordId,
                    'reason' => $reason,
                    'requested_by' => $_SESSION['user_id']
                ]);

                if ($requestId) {
                    // Redirect to prevent form resubmission on refresh
                    header('Location: ' . $_SERVER['PHP_SELF'] . '?success=1');
                    exit;
                } else {
                    $error = 'Failed to submit deletion request.';
                }
            } catch (Exception $e) {
                $error = 'Error submitting request: ' . $e->getMessage();
            }
        }
    }
}

// Check for success message from redirect
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case '1':
            $message = 'Deletion request submitted successfully.';
            break;
        case '2':
            $message = 'Request updated successfully.';
            break;
        case '3':
            $message = 'Request deleted successfully.';
            break;
    }
}

$myRequests = $deletionRequest->getByRequesterId($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Requests - Car Wash Pro Manager</title>
    <link rel="stylesheet" href="../assets/css/manager.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        .requests-form {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .form-header {
            margin-bottom: 1.5rem;
        }

        .form-header h3 {
            color: #333;
            margin: 0 0 0.5rem 0;
        }

        .form-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            flex: 1;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #555;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .btn-submit {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
        }

        .btn-submit:hover {
            background-color: #0056b3;
        }

        .requests-table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .requests-table th,
        .requests-table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        .requests-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .requests-table tr:hover {
            background-color: #f8f9fa;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }

        .reason-text {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .reason-text:hover {
            white-space: normal;
            word-wrap: break-word;
        }

        .reply-text {
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .reply-text:hover {
            white-space: normal;
            word-wrap: break-word;
        }

        .success-message, .error-message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            width: 100%;
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 3rem;
            color: #6c757d;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #e9ecef;
            margin: 2rem auto;
            max-width: 600px;
            width: 90%;
        }

        .empty-state-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 25px rgba(0,123,255,0.3);
        }

        .empty-state-icon svg {
            width: 40px;
            height: 40px;
            color: white;
            stroke-width: 2;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            font-size: 1rem;
            color: #6c757d;
            margin-bottom: 2rem;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>
    <div class="manager-layout">
        <?php include 'sidebar.php'; ?>

        <!-- TOP HEADER BAR -->
        <header class="admin-header">
            <h1 class="header-title">Your Requests</h1>
            <div class="header-actions">
                <button class="notification-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM15 17H9a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V15a2 2 0 01-2 2z"></path>
                    </svg>
                </button>
                <div class="profile-dropdown">
                    <img src="../assets/images/default-avatar.png" alt="User" class="user-avatar" onclick="toggleProfileDropdown()" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNFNUU3RUIiLz4KPHBhdGggZD0iTTIwIDIwQzIyLjc2MTQgMjAgMjUgMTcuNzYxNCAyNSAxNUMyNSAxMi4yMzg2IDIyLjc2MTQgMTAgMjAgMTBDMTcuMjM4NiAxMCAxNSAxMi4yMzg2IDE1IDE1QzE1IDE3Ljc2MTQgMTcgMjAgMjAiIHN0cm9rZT0iIjlDQTNBRiIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiLz4KPHBhdGggZD0iTTMwIDI4QzMwIDI0LjY4NjMgMjYuNDI3MSAyMiAyMiAyMkgyNEMxMy41NzI5IDIyIDEwIDI0LjY4NjMgMTAgMjhWMzBIMzBWMjhaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPgo='">
                    <div class="profile-dropdown-content" id="profileDropdown">
                        <a href="profile.php" class="profile-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            Profile
                        </a>
                        <a href="settings.php" class="profile-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            Settings
                        </a>
                        <a href="../login/logout.php" class="profile-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- MAIN CONTENT AREA -->
        <main class="admin-main">
            <div class="container">
                <div class="admin-dashboard">
                    <?php if ($message): ?>
                        <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <!-- New Request Form -->
                    <!-- Requests History -->
                    <?php if (empty($myRequests)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <h3>No Requests Yet</h3>
                            <p>You haven't submitted any deletion requests. Use the form above to submit your first request.</p>
                        </div>
                    <?php else: ?>
                        <div class="requests-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Record ID</th>
                                        <th>Your Message</th>
                                        <th>Status</th>
                                        <th>Admin Reply</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($myRequests as $request): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(ucfirst($request['record_type'])); ?></td>
                                            <td><?php echo htmlspecialchars($request['record_id']); ?></td>
                                            <td>
                                                <div class="reason-text" title="<?php echo htmlspecialchars($request['reason']); ?>">
                                                    <?php echo htmlspecialchars(substr($request['reason'], 0, 50)); ?>
                                                    <?php if (strlen($request['reason']) > 50): ?>...<?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $request['status']; ?>">
                                                    <?php echo ucfirst($request['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($request['status'] === 'rejected'): ?>
                                                    <div class="reply-text" title="<?php echo htmlspecialchars($request['rejection_reason']); ?>">
                                                        <?php echo htmlspecialchars(substr($request['rejection_reason'], 0, 50)); ?>
                                                        <?php if (strlen($request['rejection_reason']) > 50): ?>...<?php endif; ?>
                                                    </div>
                                                <?php elseif ($request['status'] === 'approved'): ?>
                                                    Request approved and processed.
                                                <?php else: ?>
                                                    Pending review by admin.
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($request['created_at'])); ?></td>
                                            <td>
                                                <?php if ($request['status'] === 'pending'): ?>
                                                    <button type="button" onclick="deleteRequest(<?php echo $request['id']; ?>)" style="background-color: #dc3545; color: #fff; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer;">Delete</button>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Hidden form for delete action -->
    <form id="deleteForm" method="POST" action="" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="request_id" id="deleteRequestId">
    </form>

    <script>
        // Profile dropdown toggle function
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        // Close profile dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('profileDropdown');
            const avatar = event.target.closest('.user-avatar');
            if (!avatar && dropdown && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
            }
        });

        // Delete request function
        function deleteRequest(id) {
            if (confirm('Are you sure you want to delete this request? This action cannot be undone.')) {
                document.getElementById('deleteRequestId').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>
</html>
