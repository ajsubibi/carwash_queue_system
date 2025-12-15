<?php
// Manager Service Management - Modal Content Only
require_once '../config/session_config.php';
require_once '../classes/Service.php';
require_once '../classes/DeletionRequest.php';

requireRole('manager');

$service = new Service();
$services = $service->getAllServiceTypes();
$vehicleTypes = $service->getAllVehicleTypes();
$deletionRequest = new DeletionRequest();

$message = $_SESSION['flash_message'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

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
            $_SESSION['flash_message'] = 'Service type added successfully.';
            $services = $service->getAllServiceTypes(); // Refresh list
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to add service type: ' . $e->getMessage();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    } elseif ($action === 'update_service') {
        try {
            $service->updateServiceType((int)$_POST['service_id'], [
                'name' => trim($_POST['name']),
                'description' => trim($_POST['description']),
                'duration_minutes' => (int)$_POST['duration_minutes'],
                'price' => (float)$_POST['price']
            ]);
            $_SESSION['flash_message'] = 'Service type updated successfully.';
            $services = $service->getAllServiceTypes(); // Refresh list
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to update service type: ' . $e->getMessage();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    } elseif ($action === 'add_vehicle_type') {
        try {
            $service->createVehicleType([
                'name' => trim($_POST['name']),
                'description' => trim($_POST['description'])
            ]);
            $_SESSION['flash_message'] = 'Vehicle type added successfully.';
            $vehicleTypes = $service->getAllVehicleTypes(); // Refresh list
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } catch (Exception $e) {
            $error = 'Failed to add vehicle type: ' . $e->getMessage();
        }
    } elseif ($action === 'update_vehicle_type') {
        try {
            $service->updateVehicleType((int)$_POST['vehicle_type_id'], [
                'name' => trim($_POST['name']),
                'description' => trim($_POST['description'])
            ]);
            $_SESSION['flash_message'] = 'Vehicle type updated successfully.';
            $vehicleTypes = $service->getAllVehicleTypes(); // Refresh list
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to update vehicle type: ' . $e->getMessage();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    } elseif ($action === 'toggle_service_status') {
        try {
            $service->toggleServiceTypeStatus((int)$_POST['service_id']);
            $_SESSION['flash_message'] = 'Service type status updated successfully.';
            $services = $service->getAllServiceTypes(); // Refresh list
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } catch (Exception $e) {
            $error = 'Failed to update service type status: ' . $e->getMessage();
        }
    } elseif ($action === 'toggle_vehicle_status') {
        try {
            $service->toggleVehicleTypeStatus((int)$_POST['vehicle_type_id']);
            $_SESSION['flash_message'] = 'Vehicle type status updated successfully.';
            $vehicleTypes = $service->getAllVehicleTypes(); // Refresh list
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to update vehicle type status: ' . $e->getMessage();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    } elseif ($action === 'request_delete_service') {
        try {
            $deletionRequest->create([
                'record_type' => 'service',
                'record_id' => (int)$_POST['service_id'],
                'requested_by' => $_SESSION['user_id'],
                'reason' => trim($_POST['deletion_reason'])
            ]);
            $_SESSION['flash_message'] = 'Deletion request for service type submitted successfully. An admin will review your request.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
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
            $_SESSION['flash_message'] = 'Deletion request for vehicle type submitted successfully. An admin will review your request.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to submit deletion request: ' . $e->getMessage();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    }
}
?>
