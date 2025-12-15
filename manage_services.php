    <?php
// Admin manage services
require_once '../config/session_config.php';
require_once '../classes/Service.php';
require_once '../classes/DeletionRequest.php';

requireRole('manager');

$service = new Service();
$services = $service->getAllServiceTypesIncludingInactive();
$vehicleTypes = $service->getAllVehicleTypes();
$deletionRequest = new DeletionRequest();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_service') {
        try {
            $service->createServiceType([
                'name' => trim($_POST['name']),
                'description' => trim($_POST['description']),
                'duration_minutes' => (int)$_POST['duration_minutes'],
                'price' => (float)$_POST['price']
            ]);
            $message = 'Service type added successfully.';
            $services = $service->getAllServiceTypesIncludingInactive(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to add service type: ' . $e->getMessage();
        }
    } elseif ($action === 'update_service') {
        try {
            $service->updateServiceType((int)$_POST['service_id'], [
                'name' => trim($_POST['name']),
                'description' => trim($_POST['description']),
                'duration_minutes' => (int)$_POST['duration_minutes'],
                'price' => (float)$_POST['price']
            ]);
            $message = 'Service type updated successfully.';
            $services = $service->getAllServiceTypesIncludingInactive(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to update service type: ' . $e->getMessage();
        }
    } elseif ($action === 'delete_service') {
        try {
            $service->deleteServiceType((int)$_POST['service_id']);
            $message = 'Service type deleted successfully.';
            $services = $service->getAllServiceTypes(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to delete service type: ' . $e->getMessage();
        }
    } elseif ($action === 'add_vehicle_type') {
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
    } elseif ($action === 'delete_vehicle_type') {
        try {
            $service->deleteVehicleType((int)$_POST['vehicle_type_id']);
            $message = 'Vehicle type deleted successfully.';
            $vehicleTypes = $service->getAllVehicleTypes(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to delete vehicle type: ' . $e->getMessage();
        }
    } elseif ($action === 'toggle_service_status') {
        try {
            $service->toggleServiceTypeStatus((int)$_POST['service_id']);
            $message = 'Service type status updated successfully.';
            $services = $service->getAllServiceTypesIncludingInactive(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to update service type status: ' . $e->getMessage();
        }
    } elseif ($action === 'make_service_unavailable') {
        try {
            $service->setServiceUnavailable((int)$_POST['service_id']);
            $message = 'Service type marked as unavailable successfully.';
            $services = $service->getAllServiceTypes(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to mark service type as unavailable: ' . $e->getMessage();
        }
    } elseif ($action === 'toggle_vehicle_status') {
        try {
            $service->toggleVehicleTypeStatus((int)$_POST['vehicle_type_id']);
            $message = 'Vehicle type status updated successfully.';
            $vehicleTypes = $service->getAllVehicleTypes(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to update vehicle type status: ' . $e->getMessage();
        }
    } elseif ($action === 'make_vehicle_unavailable') {
        try {
            $service->setVehicleUnavailable((int)$_POST['vehicle_type_id']);
            $message = 'Vehicle type marked as unavailable successfully.';
            $vehicleTypes = $service->getAllVehicleTypes(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to mark vehicle type as unavailable: ' . $e->getMessage();
        }
    } elseif ($action === 'request_delete_service') {
        try {
            $deletionRequest->create([
                'record_type' => 'service',
                'record_id' => (int)$_POST['service_id'],
                'requested_by' => $_SESSION['user_id'],
                'reason' => trim($_POST['deletion_reason'])
            ]);
            $message = 'Deletion request for service type submitted successfully. An admin will review your request.';
        } catch (Exception $e) {
            $error = 'Failed to submit deletion request: ' . $e->getMessage();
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
    <title>Manage Services - Car Wash Pro Admin</title>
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
            <?php $pageTitle = 'Service Management'; include 'header.php'; ?>

            <!-- Services Management Content -->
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

                    <div class="tabs">
                        <button class="tab-button active" onclick="showTab('services')">Service</button>
                        <button class="tab-button" onclick="showTab('vehicles')">Vehicle Type</button>
                    </div>

                    <!-- Service Types Tab -->
                    <div id="services" class="tab-content active">
                        <div class="management-section">
                            <h3>Manage Service Types</h3>

                            <!-- Add Service Type Form -->
                            <div class="form-container">
                                <h4>Add New Service Type</h4>
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="add_service">
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="service_name">Name *</label>
                                            <input type="text" id="service_name" name="name" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="service_duration">Duration (minutes) *</label>
                                            <input type="number" id="service_duration" name="duration_minutes" min="1" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="service_price">Price (₱) *</label>
                                            <input type="number" id="service_price" name="price" step="0.01" min="0" required>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="service_description">Description</label>
                                        <textarea id="service_description" name="description" rows="3"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Add Service Type</button>
                                </form>
                            </div>

                            <!-- Service Types List -->
                            <div class="items-list">
                                <h4>Existing Service Types</h4>
                                <?php if (empty($services)): ?>
                                    <p>No service types found.</p>
                                <?php else: ?>
                                    <div class="table-container">
                                        <table class="admin-table">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Description</th>
                                                    <th>Duration</th>
                                                    <th>Price</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($services as $svc): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($svc['name']); ?></td>
                                                        <td><?php echo htmlspecialchars($svc['description'] ?? 'N/A'); ?></td>
                                                        <td><?php echo $svc['duration_minutes']; ?> min</td>
                                                        <td>₱<?php echo number_format($svc['price'], 2); ?></td>
                                                        <td>
                                                            <button type="button" class="btn btn-secondary btn-small"
                                                                    onclick="editService(<?php echo $svc['id']; ?>, '<?php echo addslashes($svc['name']); ?>', '<?php echo addslashes($svc['description'] ?? ''); ?>', <?php echo $svc['duration_minutes']; ?>, <?php echo $svc['price']; ?>)">Edit</button>
                                                            <form method="POST" action="" style="display: inline;">
                                                                <input type="hidden" name="action" value="toggle_service_status">
                                                                <input type="hidden" name="service_id" value="<?php echo $svc['id']; ?>">
                                                                <button type="submit" class="btn btn-warning btn-small"
                                                                        onclick="return confirm('Are you sure you want to <?php echo $svc['active'] ? 'make this service unavailable' : 'make this service available'; ?>?')"><?php echo $svc['active'] ? 'Unavailable' : 'Available'; ?></button>
                                                            </form>
                                                            <button type="button" class="btn btn-danger btn-small"
                                                                    onclick="requestDeleteService(<?php echo $svc['id']; ?>, '<?php echo addslashes($svc['name']); ?>')">Request Delete</button>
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

                    <!-- Vehicle Types Tab -->
                    <div id="vehicles" class="tab-content">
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
                                                            <form method="POST" action="" style="display: inline;">
                                                                <input type="hidden" name="action" value="toggle_vehicle_status">
                                                                <input type="hidden" name="vehicle_type_id" value="<?php echo $vt['id']; ?>">
                                                                <button type="submit" class="btn btn-warning btn-small"
                                                                        onclick="return confirm('Are you sure you want to <?php echo $vt['active'] ? 'make this vehicle type unavailable' : 'make this vehicle type available'; ?>?')"><?php echo $vt['active'] ? 'Unavailable' : 'Available'; ?></button>
                                                            </form>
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
                </div>
            </main>
        </div>
    </div>

    <!-- Edit Modals (Hidden by default) -->
    <div id="editServiceModal" class="modal">
        <div class="modal-content">
            <h4>Edit Service Type</h4>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_service">
                <input type="hidden" id="edit_service_id" name="service_id">
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_service_name">Name *</label>
                        <input type="text" id="edit_service_name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_service_duration">Duration (minutes) *</label>
                        <input type="number" id="edit_service_duration" name="duration_minutes" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_service_price">Price (₱) *</label>
                        <input type="number" id="edit_service_price" name="price" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_service_description">Description</label>
                    <textarea id="edit_service_description" name="description" rows="3"></textarea>
                </div>
                <div class="form-buttons">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editServiceModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Service Type</button>
                </div>
            </form>
        </div>
    </div>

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

    <!-- Request Delete Modals -->
    <div id="requestDeleteServiceModal" class="modal">
        <div class="modal-content">
            <h4>Request Deletion of Service Type</h4>
            <p>Are you sure you want to request deletion of the service type "<span id="delete_service_name"></span>"? This action will submit a request to an admin for approval.</p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="request_delete_service">
                <input type="hidden" id="delete_service_id" name="service_id">
                <div class="form-group">
                    <label for="deletion_reason_service">Reason for Deletion *</label>
                    <textarea id="deletion_reason_service" name="deletion_reason" rows="4" required placeholder="Please provide a detailed reason for the deletion request."></textarea>
                </div>
                <div class="form-buttons">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('requestDeleteServiceModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Submit Request</button>
                </div>
            </form>
        </div>
    </div>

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
        function showTab(tabName) {
            // Hide all tab contents
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => content.classList.remove('active'));

            // Remove active class from all buttons
            const buttons = document.querySelectorAll('.tab-button');
            buttons.forEach(button => button.classList.remove('active'));

            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }

        function editService(id, name, description, duration, price) {
            document.getElementById('edit_service_id').value = id;
            document.getElementById('edit_service_name').value = name;
            document.getElementById('edit_service_description').value = description;
            document.getElementById('edit_service_duration').value = duration;
            document.getElementById('edit_service_price').value = price;
            document.getElementById('editServiceModal').style.display = 'block';
        }

        function editVehicleType(id, name, description) {
            document.getElementById('edit_vehicle_type_id').value = id;
            document.getElementById('edit_vehicle_name').value = name;
            document.getElementById('edit_vehicle_description').value = description;
            document.getElementById('editVehicleModal').style.display = 'block';
        }

        function requestDeleteService(id, name) {
            document.getElementById('delete_service_id').value = id;
            document.getElementById('delete_service_name').textContent = name;
            document.getElementById('requestDeleteServiceModal').style.display = 'block';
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
