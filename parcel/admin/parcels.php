<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$success = '';
$error = '';

// Handle parcel actions
if (isset($_POST['assign_rider'])) {
    $parcel_id = $_POST['parcel_id'];
    $rider_id = $_POST['rider_id'];
    
    try {
        $query = "UPDATE parcels SET rider_id = ?, assigned_at = NOW(), status = 'assigned' WHERE id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$rider_id, $parcel_id])) {
            $success = "Rider assigned successfully!";
        } else {
            $error = "Failed to assign rider.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Handle status update
if (isset($_POST['update_status'])) {
    $parcel_id = $_POST['parcel_id'];
    $status = $_POST['status'];
    
    try {
        $query = "UPDATE parcels SET status = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$status, $parcel_id])) {
            $success = "Status updated successfully!";
        } else {
            $error = "Failed to update status.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get all parcels with filters
$status_filter = $_GET['status'] ?? '';
$rider_filter = $_GET['rider'] ?? '';

$query = "SELECT p.*, 
                 u1.first_name as customer_first_name, u1.last_name as customer_last_name,
                 u2.first_name as rider_first_name, u2.last_name as rider_last_name, r.vehicle_type
          FROM parcels p 
          LEFT JOIN users u1 ON p.customer_id = u1.id 
          LEFT JOIN users u2 ON p.rider_id = u2.id 
          LEFT JOIN riders r ON u2.id = r.user_id 
          WHERE 1=1";

$params = [];

if ($status_filter) {
    $query .= " AND p.status = ?";
    $params[] = $status_filter;
}

if ($rider_filter) {
    $query .= " AND p.rider_id = ?";
    $params[] = $rider_filter;
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$parcels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available riders
$riders_query = "SELECT u.id, u.first_name, u.last_name, r.vehicle_type 
                 FROM users u 
                 JOIN riders r ON u.id = r.user_id 
                 WHERE u.role = 'rider' AND u.is_active = 1";
$riders_stmt = $db->prepare($riders_query);
$riders_stmt->execute();
$riders = $riders_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Parcels - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-cog text-2xl text-red-600 mr-2"></i>
                    <span class="text-xl font-bold text-gray-800">3B Transport Admin</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo $_SESSION['first_name']; ?>!</span>
                    <a href="../logout.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="flex">
    <!-- Sidebar -->
    <div class="w-64 bg-white shadow-lg min-h-screen">
        <nav class="mt-6">
            <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-tachometer-alt mr-3"></i>
                Dashboard
            </a>
            <a href="users.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-users mr-3"></i>
                Manage Users
            </a>
            <a href="parcels.php" class="flex items-center px-6 py-3 text-gray-700 bg-red-100 border-r-4 border-red-500">
                <i class="fas fa-boxes mr-3"></i>
                Parcel Deliveries
            </a>
            <a href="houseshifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-home mr-3"></i>
                House Shifting
            </a>
            <a href="warehouse.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-warehouse mr-3"></i>
                Warehouse Bookings
            </a>
            <a href="settings.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-cogs mr-3"></i>
                Settings
            </a>
        </nav>
    </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Parcel Bookings</h1>

            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="bg-white rounded-lg shadow p-6 mb-8">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Filters</h2>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-red-500 focus:border-red-500">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="assigned" <?php echo $status_filter == 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                            <option value="picked_up" <?php echo $status_filter == 'picked_up' ? 'selected' : ''; ?>>Picked Up</option>
                            <option value="in_transit" <?php echo $status_filter == 'in_transit' ? 'selected' : ''; ?>>In Transit</option>
                            <option value="delivered" <?php echo $status_filter == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Rider</label>
                        <select name="rider" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-red-500 focus:border-red-500">
                            <option value="">All Riders</option>
                            <?php foreach ($riders as $rider): ?>
                                <option value="<?php echo $rider['id']; ?>" <?php echo $rider_filter == $rider['id'] ? 'selected' : ''; ?>>
                                    <?php echo $rider['first_name'] . ' ' . $rider['last_name'] . ' - ' . ucfirst($rider['vehicle_type'] ?? 'No vehicle'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex items-end space-x-4">
                        <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded-md hover:bg-red-700">
                            Apply Filters
                        </button>
                        <a href="parcels.php" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-400">
                            Clear
                        </a>
                    </div>
                </form>
            </div>

            <!-- Parcels Table -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">All Parcels (<?php echo count($parcels); ?>)</h2>
                </div>
                <div class="p-6">
                    <?php if (count($parcels) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tracking No</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Package Details</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned Rider</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($parcels as $parcel): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="font-medium text-gray-900"><?php echo $parcel['tracking_number']; ?></span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">
                                                    <?php echo $parcel['customer_first_name'] . ' ' . $parcel['customer_last_name']; ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    To: <?php echo htmlspecialchars($parcel['receiver_name']); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-900">
                                                    <?php echo htmlspecialchars($parcel['package_description'] ?: 'No description'); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    Weight: <?php echo $parcel['package_weight']; ?> kg
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="text-sm font-medium text-gray-900">
                                                    Rs <?php echo number_format($parcel['amount'], 2); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($parcel['rider_first_name']): ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        <?php echo $parcel['rider_first_name'] . ' ' . $parcel['rider_last_name']; ?>
                                                    </span>
                                                    <p class="text-xs text-gray-500 mt-1"><?php echo ucfirst($parcel['vehicle_type'] ?? 'No vehicle'); ?></p>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                        Not Assigned
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php echo $functions->getParcelStatusBadge($parcel['status']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('M j, Y', strtotime($parcel['created_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                                <!-- View Details Button -->
                                                <button onclick="viewDetails(<?php echo $parcel['id']; ?>)" 
                                                        class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700">
                                                    <i class="fas fa-eye mr-1"></i>View
                                                </button>
                                                
                                                <!-- Assign Rider Button -->
                                                <?php if (!$parcel['rider_id']): ?>
                                                    <button onclick="openAssignModal(<?php echo $parcel['id']; ?>)" 
                                                            class="bg-green-600 text-white px-3 py-1 rounded text-xs hover:bg-green-700">
                                                        <i class="fas fa-user-plus mr-1"></i>Assign
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="openAssignModal(<?php echo $parcel['id']; ?>)" 
                                                            class="bg-orange-600 text-white px-3 py-1 rounded text-xs hover:bg-orange-700">
                                                        <i class="fas fa-sync-alt mr-1"></i>Reassign
                                                    </button>
                                                <?php endif; ?>

                                                <!-- Update Status Button -->
                                                <button onclick="openStatusModal(<?php echo $parcel['id']; ?>, '<?php echo $parcel['status']; ?>')" 
                                                        class="bg-purple-600 text-white px-3 py-1 rounded text-xs hover:bg-purple-700">
                                                    <i class="fas fa-edit mr-1"></i>Status
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <i class="fas fa-box text-4xl text-gray-400 mb-4"></i>
                            <p class="text-gray-600">No parcels found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

        <!-- View Details Modal -->
    <div id="detailsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-4xl w-full mx-4 max-h-[70vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Parcel Details</h3>
                <button onclick="closeDetailsModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="modalContent" class="space-y-3">
                <!-- Content will be loaded via AJAX -->
            </div>
            <div class="mt-4 flex justify-end">
                <button onclick="closeDetailsModal()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 text-sm">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Assign Rider Modal -->
    <div id="assignModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Assign Rider</h3>
                <button onclick="closeAssignModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" id="assignForm">
                <input type="hidden" name="parcel_id" id="assignParcelId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Rider</label>
                    <select name="rider_id" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Choose a rider...</option>
                        <?php foreach ($riders as $rider): ?>
                            <option value="<?php echo $rider['id']; ?>">
                                <?php echo $rider['first_name'] . ' ' . $rider['last_name'] . ' - ' . ucfirst($rider['vehicle_type'] ?? 'No vehicle'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeAssignModal()" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400">
                        Cancel
                    </button>
                    <button type="submit" name="assign_rider" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
                        Assign Rider
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div id="statusModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Update Status</h3>
                <button onclick="closeStatusModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" id="statusForm">
                <input type="hidden" name="parcel_id" id="statusParcelId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Status</label>
                    <select name="status" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="pending">Pending</option>
                        <option value="assigned">Assigned</option>
                        <option value="picked_up">Picked Up</option>
                        <option value="in_transit">In Transit</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeStatusModal()" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400">
                        Cancel
                    </button>
                    <button type="submit" name="update_status" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700">
                        Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // View Details Modal Functions
        function viewDetails(parcelId) {
            fetch('get_parcel_details.php?parcel_id=' + parcelId)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('modalContent').innerHTML = data;
                    document.getElementById('detailsModal').classList.remove('hidden');
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('modalContent').innerHTML = '<p class="text-red-600">Error loading details.</p>';
                });
        }

        function closeDetailsModal() {
            document.getElementById('detailsModal').classList.add('hidden');
        }

        // Assign Rider Modal Functions
        function openAssignModal(parcelId) {
            document.getElementById('assignParcelId').value = parcelId;
            document.getElementById('assignModal').classList.remove('hidden');
        }

        function closeAssignModal() {
            document.getElementById('assignModal').classList.add('hidden');
            document.getElementById('assignForm').reset();
        }

        // Update Status Modal Functions
        function openStatusModal(parcelId, currentStatus) {
            document.getElementById('statusParcelId').value = parcelId;
            document.getElementById('statusForm').querySelector('select[name="status"]').value = currentStatus;
            document.getElementById('statusModal').classList.remove('hidden');
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
            document.getElementById('statusForm').reset();
        }

        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            if (event.target.id === 'detailsModal') {
                closeDetailsModal();
            }
            if (event.target.id === 'assignModal') {
                closeAssignModal();
            }
            if (event.target.id === 'statusModal') {
                closeStatusModal();
            }
        });
    </script>
</body>
</html>