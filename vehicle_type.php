<?php
// Manager manage vehicle types
require_once '../config/session_config.php';
require_once '../classes/Service.php';
require_once '../classes/DeletionRequest.php';

requireRole('manager');

$service = new Service();
$vehicleTypes = $service->getAllVehicleTypes();
$deletionRequest = new DeletionRequest();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_vehicle_type') {
        try {
            $service->createVehicleType([
                'name' => trim($_POST['name']),
                'description' => trim($_POST['description'])
            ]);
            $message = 'Vehicle type added successfully.';
            $vehicleTypes = $service->getAllVehicleTypes(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to add vehicle type: ' . $e->getMessage();
        }
    } elseif ($action === 'update_vehicle_type') {
        try {
            $service->updateVehicleType((int)$_POST['vehicle_type_id'], [
                'name' => trim($_POST['name']),
                'description' => trim($_POST['description'])
            ]);
            $message = 'Vehicle type updated successfully.';
            $vehicleTypes = $service->getAllVehicleTypes(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to update vehicle type: ' . $e->getMessage();
        }
    } elseif ($action === 'request_delete_vehicle_type') {
        try {
            $deletionRequest->create([
                'record_type' => 'vehicle',
                'record_id' => (int)$_POST['vehicle_type_id'],
                'requested_by' => $_SESSION['user_id'],
                'reason' => trim($_POST['deletion_reason'])
            ]);
            $message = 'Deletion request for vehicle type submitted successfully. An admin will review your request.';
        } catch (Exception $e) {
            $error = 'Failed to submit deletion request: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Vehicle Types - Car Wash Pro Manager</title>
    <link rel="stylesheet" href="../assets/css/manager.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

            <!-- Vehicle Types Management Content -->
            <main class="admin-main">
                <div class="container">
                    <!-- Messages -->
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

                    <div class="management-section">
                        <h3>Manage Vehicle Types</h3>

                        <!-- Add Vehicle Type Form -->
                        <div class="form-container">
                            <h4>Add New Vehicle Type</h4>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="add_vehicle_type">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="vehicle_name">Name *</label>
                                        <input type="text" id="vehicle_name" name="name" required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="vehicle_description">Description</label>
                                    <textarea id="vehicle_description" name="description" rows="3"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Add Vehicle Type</button>
                            </form>
                        </div>

                        <!-- Vehicle Types List -->
                        <div class="items-list">
                            <h4>Existing Vehicle Types</h4>
                            <?php if (empty($vehicleTypes)): ?>
                                <p>No vehicle types found.</p>
                            <?php else: ?>
                                <div class="table-container">
                                    <table class="admin-table">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Description</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($vehicleTypes as $vt): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($vt['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($vt['description'] ?? 'N/A'); ?></td>
                                                    <td>
                                                        <button type="button" class="btn btn-secondary btn-small"
                                                                onclick="editVehicleType(<?php echo $vt['id']; ?>, '<?php echo addslashes($vt['name']); ?>', '<?php echo addslashes($vt['description'] ?? ''); ?>')">Edit</button>
                                                        <button type="button" class="btn btn-danger btn-small"
                                                                onclick="requestDeleteVehicleType(<?php echo $vt['id']; ?>, '<?php echo addslashes($vt['name']); ?>')">Request Delete</button>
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
            </main>
        </div>
    </div>

    <!-- Edit Modal (Hidden by default) -->
    <div id="editVehicleModal" class="modal">
        <div class="modal-content">
            <h4>Edit Vehicle Type</h4>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_vehicle_type">
                <input type="hidden" id="edit_vehicle_type_id" name="vehicle_type_id">
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_vehicle_name">Name *</label>
                        <input type="text" id="edit_vehicle_name" name="name" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_vehicle_description">Description</label>
                    <textarea id="edit_vehicle_description" name="description" rows="3"></textarea>
                </div>
                <div class="form-buttons">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editVehicleModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Vehicle Type</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Request Delete Modal -->
    <div id="requestDeleteVehicleModal" class="modal">
        <div class="modal-content">
            <h4>Request Deletion of Vehicle Type</h4>
            <p>Are you sure you want to request deletion of the vehicle type "<span id="delete_vehicle_name"></span>"? This action will submit a request to an admin for approval.</p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="request_delete_vehicle_type">
                <input type="hidden" id="delete_vehicle_type_id" name="vehicle_type_id">
                <div class="form-group">
                    <label for="deletion_reason_vehicle">Reason for Deletion *</label>
                    <textarea id="deletion_reason_vehicle" name="deletion_reason" rows="4" required placeholder="Please provide a detailed reason for the deletion request."></textarea>
                </div>
                <div class="form-buttons">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('requestDeleteVehicleModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editVehicleType(id, name, description) {
            document.getElementById('edit_vehicle_type_id').value = id;
            document.getElementById('edit_vehicle_name').value = name;
            document.getElementById('edit_vehicle_description').value = description;
            document.getElementById('editVehicleModal').classList.add('show');
        }

        function requestDeleteVehicleType(id, name) {
            document.getElementById('delete_vehicle_type_id').value = id;
            document.getElementById('delete_vehicle_name').textContent = name;
            document.getElementById('requestDeleteVehicleModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
    </script>

</body>
</html>
