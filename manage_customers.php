<?php
// Admin manage customers page
require_once '../config/session_config.php';
require_once '../classes/Customer.php';
require_once '../classes/Vehicle.php';
require_once '../classes/Service.php';
require_once '../classes/DeletionRequest.php';

requireRole('manager');

$customerClass = new Customer();
$vehicleClass = new Vehicle();
$serviceClass = new Service();
$deletionRequest = new DeletionRequest();

$message = '';
$error = '';
$customers = $customerClass->getAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_customer') {
        try {
            $customerClass->create([
                'first_name' => trim($_POST['first_name']),
                'last_name' => trim($_POST['last_name']),
                'email' => trim($_POST['email']),
                'phone' => trim($_POST['phone']),
                'address' => trim($_POST['address'] ?? '')
            ]);
            $message = 'Customer added successfully.';
            $customers = $customerClass->getAll(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to add customer: ' . $e->getMessage();
        }
    } elseif ($action === 'delete_customer') {
        $customerId = (int)$_POST['customer_id'];

        try {
            $customerClass->delete($customerId);
            $message = 'Customer deleted successfully.';
            $customers = $customerClass->getAll(); // Refresh list
        } catch (Exception $e) {
            $error = 'Failed to delete customer: ' . $e->getMessage();
        }
    } elseif ($action === 'request_vehicle_deletion') {
        $vehicleId = (int)$_POST['vehicle_id'];
        $reason = trim($_POST['reason'] ?? '');

        try {
            // Get current user ID (assuming manager is logged in)
            $userId = $_SESSION['user_id'] ?? 1; // Fallback to 1 if not set

            $deletionRequest->create([
                'record_type' => 'vehicle',
                'record_id' => $vehicleId,
                'reason' => $reason,
                'requested_by' => $userId
            ]);
            $message = 'Vehicle deletion request submitted successfully. It will be reviewed by an administrator.';
        } catch (Exception $e) {
            $error = 'Failed to submit vehicle deletion request: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers - Car Wash Pro</title>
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
            <?php $pageTitle = 'Customer Management'; include 'header.php'; ?>

        <!-- MAIN CONTENT AREA -->
        <main class="admin-main">
            <div class="container">
                <!-- Content Grid -->
                <div class="content-grid">
                    <!-- Main Content -->
                    <div class="content-main">
                        <!-- Search Filter -->
                        <div class="search-section">
                            <input type="text" id="customerSearch" placeholder="Search customers by name, phone, or email..." class="search-input">
                        </div>

                        <?php if ($message): ?>
                            <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
                        <?php endif; ?>

                        <?php if ($error): ?>
                            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <!-- Customers List -->
                        <div class="customers-section">
                            <div class="section-header">
                                <h2>Customers</h2>
                                <p>Manage existing customer accounts</p>
                            </div>
                            <?php if (empty($customers)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <h3>No Customers</h3>
                                    <p>There are no customers registered in the system yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="customers-table-container">
                                    <table class="admin-table">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Phone</th>
                                                <th>Email</th>
                                                <th>Vehicles</th>
                                                <th>Total Services</th>
                                                <th>Registered</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($customers as $customer): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                                                    <td><?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?></td>
                                                    <td>
                                                        <?php
                                                        $vehicles = $vehicleClass->getByCustomerId($customer['id']);
                                                        echo count($vehicles);
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $history = $serviceClass->getCustomerServiceHistory($customer['id']);
                                                        echo count($history);
                                                        ?>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($customer['created_at'])); ?></td>
                                                    <td>
                                                        <button type="button" class="btn btn-secondary btn-small"
                                                                onclick="viewCustomerDetails(<?php echo $customer['id']; ?>, '<?php echo addslashes($customer['first_name']); ?>', '<?php echo addslashes($customer['last_name']); ?>', '<?php echo addslashes($customer['phone']); ?>', '<?php echo addslashes($customer['email'] ?? ''); ?>')">View Details</button>
                                                        <button type="button" class="btn btn-danger btn-small"
                                                                onclick="deleteCustomer(<?php echo $customer['id']; ?>, '<?php echo addslashes($customer['first_name'] . ' ' . $customer['last_name']); ?>')">Delete</button>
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

    <!-- Customer Details Modal -->
    <div id="customerDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Customer Details</h3>
                <button type="button" class="modal-close" onclick="closeModal('customerDetailsModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="customerDetailsContent">
                    <!-- Content will be populated by JavaScript -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('customerDetailsModal')">Close</button>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteCustomerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Delete Customer</h3>
                <button type="button" class="modal-close" onclick="closeModal('deleteCustomerModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="delete-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Are you sure you want to delete the customer "<strong id="deleteCustomerName"></strong>"? This action cannot be undone.</p>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="delete_customer">
                    <input type="hidden" id="delete_customer_id" name="customer_id">
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('deleteCustomerModal')">Cancel</button>
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this customer?')">Delete Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Customer Modal -->
    <div id="addCustomerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Customer</h3>
                <button type="button" class="modal-close" onclick="closeModal('addCustomerModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>Create a new customer account for the car wash system</p>
                <form method="POST" action="" class="customer-form">
                    <input type="hidden" name="action" value="add_customer">
                    <div class="form-group">
                        <label for="modal_first_name">First Name *</label>
                        <input type="text" id="modal_first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="modal_last_name">Last Name *</label>
                        <input type="text" id="modal_last_name" name="last_name" required>
                    </div>
                    <div class="form-group">
                        <label for="modal_email">Email *</label>
                        <input type="email" id="modal_email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="modal_phone">Phone *</label>
                        <input type="tel" id="modal_phone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label for="modal_address">Address</label>
                        <textarea id="modal_address" name="address" rows="3"></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('addCustomerModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            Add Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Vehicle Deletion Request Modal -->
    <div id="vehicleDeletionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Request Vehicle Deletion</h3>
                <button type="button" class="modal-close" onclick="closeModal('vehicleDeletionModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="delete-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Are you sure you want to request deletion of vehicle "<strong id="deleteVehiclePlate"></strong>"?</p>
                    <p>This will create a deletion request that needs to be approved by an administrator.</p>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="request_vehicle_deletion">
                    <input type="hidden" id="delete_vehicle_id" name="vehicle_id">
                    <div class="form-group">
                        <label for="deletion_reason">Reason for deletion (optional)</label>
                        <textarea id="deletion_reason" name="reason" rows="3" placeholder="Please provide a reason for the deletion request..."></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('vehicleDeletionModal')">Cancel</button>
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to submit this deletion request?')">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function viewCustomerDetails(customerId, firstName, lastName, phone, email) {
            // Fetch detailed customer info via AJAX
            fetch(`../classes/get_customer_details.php?customer_id=${customerId}`)
                .then(response => response.json())
                .then(data => {
                    let content = `
                        <div class="customer-detail-info">
                            <p><strong>Name:</strong> ${firstName} ${lastName}</p>
                            <p><strong>Phone:</strong> ${phone}</p>
                            <p><strong>Email:</strong> ${email || 'N/A'}</p>
                            <p><strong>Manage Vehicles:</strong></p>
                            <div class="vehicles-list">
                    `;

                    if (data.vehicles && data.vehicles.length > 0) {
                        data.vehicles.forEach(vehicle => {
                            content += `
                                <div class="vehicle-item">
                                    <div class="vehicle-info">
                                        <p><strong>Plate Number:</strong> ${vehicle.plate_number}</p>
                                        <p><strong>Make/Model:</strong> ${vehicle.make} ${vehicle.model}</p>
                                        <p><strong>Year:</strong> ${vehicle.year}</p>
                                        <p><strong>Color:</strong> ${vehicle.color}</p>
                                    </div>
                                    <div class="vehicle-actions">
                                        <button type="button" class="btn btn-danger btn-small" onclick="requestVehicleDeletion(${vehicle.id}, '${vehicle.plate_number}')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            `;
                        });
                    } else {
                        content += `<p>No vehicles registered.</p>`;
                    }

                    content += `
                            </div>
                            <p><strong>Service History:</strong></p>
                            <div class="services-list">
                    `;

                    if (data.services && data.services.length > 0) {
                        data.services.forEach(service => {
                            content += `
                                <div class="service-item">
                                    <p><strong>Service:</strong> ${service.service_name}</p>
                                    <p><strong>Date:</strong> ${new Date(service.created_at).toLocaleDateString()}</p>
                                    <p><strong>Status:</strong> ${service.status}</p>
                                    <p><strong>Price:</strong> ₱${parseFloat(service.price).toFixed(2)}</p>
                                </div>
                            `;
                        });
                    } else {
                        content += `<p>No service history.</p>`;
                    }

                    content += `
                            </div>
                        </div>
                    `;

                    document.getElementById('customerDetailsContent').innerHTML = content;
                    document.getElementById('customerDetailsModal').classList.add('show');
                })
                .catch(error => {
                    console.error('Error fetching customer details:', error);
                    const content = `
                        <div class="customer-detail-info">
                            <p><strong>Name:</strong> ${firstName} ${lastName}</p>
                            <p><strong>Phone:</strong> ${phone}</p>
                            <p><strong>Email:</strong> ${email || 'N/A'}</p>
                            <p><em>Error loading detailed information.</em></p>
                        </div>
                    `;
                    document.getElementById('customerDetailsContent').innerHTML = content;
                    document.getElementById('customerDetailsModal').classList.add('show');
                });
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

        function deleteCustomer(id, customerName) {
            document.getElementById('delete_customer_id').value = id;
            document.getElementById('deleteCustomerName').textContent = customerName;
            document.getElementById('deleteCustomerModal').classList.add('show');
        }

        function requestVehicleDeletion(vehicleId, plateNumber) {
            document.getElementById('delete_vehicle_id').value = vehicleId;
            document.getElementById('deleteVehiclePlate').textContent = plateNumber;
            document.getElementById('vehicleDeletionModal').classList.add('show');
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        });

        // Search functionality
        document.getElementById('customerSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('.admin-table tbody tr');

            tableRows.forEach(row => {
                const name = row.cells[0].textContent.toLowerCase();
                const phone = row.cells[1].textContent.toLowerCase();
                const email = row.cells[2].textContent.toLowerCase();

                const matches = name.includes(searchTerm) ||
                               phone.includes(searchTerm) ||
                               email.includes(searchTerm);

                row.style.display = matches ? '' : 'none';
            });
        });
    </script>

    <style>
        .btn-icon {
            background: none;
            border: none;
            color: #2196f3;
            cursor: pointer;
            padding: 0.25rem;
            margin-left: 0.5rem;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .btn-icon:hover {
            background: rgba(33, 150, 243, 0.1);
            transform: scale(1.1);
        }

        .btn-icon i {
            font-size: 1rem;
        }

        .section-header {
            position: relative;
        }

        .section-header p {
            margin: 0;
        }

        .btn-icon {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
        }

        /* Modal responsiveness */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            margin: 20px;
        }

        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            color: #333;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
            padding: 0.25rem;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            background: #f5f5f5;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #e0e0e0;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }

        /* Form responsiveness */
        .customer-form .form-group {
            margin-bottom: 1rem;
        }

        .customer-form label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #333;
        }

        .customer-form input,
        .customer-form textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.2s ease;
            box-sizing: border-box;
        }

        .customer-form input:focus,
        .customer-form textarea:focus {
            outline: none;
            border-color: #2196f3;
            box-shadow: 0 0 0 2px rgba(33, 150, 243, 0.1);
        }

        .customer-form textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-actions {
            display: flex;
            gap: 0.75rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: #2196f3;
            color: white;
        }

        .btn-primary:hover {
            background: #1976d2;
        }

        .btn-secondary {
            background: #f5f5f5;
            color: #666;
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        .btn-danger {
            background: #f44336;
            color: white;
        }

        .btn-danger:hover {
            background: #d32f2f;
        }

        /* Vehicle management styles */
        .vehicle-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 1rem;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 0.75rem;
            background: #f9f9f9;
        }

        .vehicle-info {
            flex: 1;
        }

        .vehicle-info p {
            margin: 0.25rem 0;
            font-size: 0.9rem;
        }

        .vehicle-actions {
            margin-left: 1rem;
        }

        .vehicle-actions .btn {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }

        /* Mobile responsiveness */
        @media (max-width: 768px) {
            .modal-content {
                width: 95%;
                margin: 10px;
                max-height: 95vh;
            }

            .modal-header,
            .modal-body,
            .modal-footer {
                padding: 1rem;
            }

            .modal-header h3 {
                font-size: 1.1rem;
            }

            .customer-form input,
            .customer-form textarea {
                padding: 0.625rem;
                font-size: 0.9rem;
            }

            .btn {
                padding: 0.625rem 1.25rem;
                font-size: 0.85rem;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions .btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .modal-content {
                width: 98%;
                margin: 5px;
            }

            .modal-header,
            .modal-body,
            .modal-footer {
                padding: 0.75rem;
            }

            .modal-header h3 {
                font-size: 1rem;
            }

            .customer-form input,
            .customer-form textarea {
                padding: 0.5rem;
                font-size: 0.85rem;
            }

            .btn {
                padding: 0.5rem 1rem;
                font-size: 0.8rem;
            }
        }
    </style>


</body>
</html>
