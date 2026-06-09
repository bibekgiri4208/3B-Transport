<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$success = '';
$error = '';

// Handle rider assignment
if (isset($_POST['assign_rider'])) {
    $request_id = $_POST['request_id'];
    $rider_id = $_POST['rider_id'];
    
    try {
        $query = "UPDATE house_shifting SET rider_id = ?, assigned_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$rider_id, $request_id])) {
            $success = "Rider assigned successfully!";
        } else {
            $error = "Failed to assign rider.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get all house shifting requests
$query = "SELECT hs.*, u.first_name as rider_first_name, u.last_name as rider_last_name, r.vehicle_type 
          FROM house_shifting hs 
          LEFT JOIN users u ON hs.rider_id = u.id 
          LEFT JOIN riders r ON u.id = r.user_id 
          ORDER BY hs.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>House Shifting - Admin Panel</title>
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
            <a href="parcels.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-boxes mr-3"></i>
                Parcel Deliveries
            </a>
            <a href="houseshifting.php" class="flex items-center px-6 py-3 text-gray-700 bg-red-100 border-r-4 border-red-500">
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
            <h1 class="text-3xl font-bold text-gray-800 mb-8">House Shifting Bookings</h1>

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

            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">All House Shifting Requests</h2>
                </div>
                <div class="p-6">
                    <?php if (count($requests) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pickup Date/Time</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned Rider</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($requests as $request): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="font-medium">HS<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div>
                                                    <div class="font-medium text-gray-900"><?php echo $request['customer_name']; ?></div>
                                                    <div class="text-sm text-gray-500">From: <?php echo substr($request['pickup_address'], 0, 30) . '...'; ?></div>
                                                    <div class="text-sm text-gray-500">To: <?php echo substr($request['delivery_address'], 0, 30) . '...'; ?></div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo $request['contact_number']; ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900">
                                                    <?php echo date('M j, Y', strtotime($request['pickup_date'])); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    <?php echo date('g:i A', strtotime($request['pickup_time'])); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($request['rider_first_name']): ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        <?php echo $request['rider_first_name'] . ' ' . $request['rider_last_name']; ?>
                                                    </span>
                                                    <p class="text-xs text-gray-500 mt-1"><?php echo ucfirst($request['vehicle_type'] ?? 'No vehicle'); ?></p>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                        Not Assigned
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($request['assigned_at']): ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        Assigned
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                        Pending
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <!-- View Details Button -->
                                                <button onclick="viewDetails(<?php echo $request['id']; ?>)" 
                                                        class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700 mr-2">
                                                    <i class="fas fa-eye mr-1"></i>View
                                                </button>
                                                
                                                <!-- Assign Rider Button -->
                                                <?php if (!$request['assigned_at']): ?>
                                                    <button onclick="openAssignModal(<?php echo $request['id']; ?>)" 
                                                            class="bg-green-600 text-white px-3 py-1 rounded text-xs hover:bg-green-700">
                                                        <i class="fas fa-user-plus mr-1"></i>Assign
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="openAssignModal(<?php echo $request['id']; ?>)" 
                                                            class="bg-orange-600 text-white px-3 py-1 rounded text-xs hover:bg-orange-700">
                                                        <i class="fas fa-sync-alt mr-1"></i>Reassign
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <i class="fas fa-home text-4xl text-gray-400 mb-4"></i>
                            <p class="text-gray-600">No house shifting requests found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

        <!-- View Details Modal -->
    <div id="detailsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-2xl w-full mx-4 max-h-[70vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Request Details</h3>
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
                <input type="hidden" name="request_id" id="assignRequestId">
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

    <script>
        // View Details Modal Functions
        function viewDetails(requestId) {
            // Show loading state
            document.getElementById('modalContent').innerHTML = `
                <div class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-2xl text-blue-600 mb-4"></i>
                    <p class="text-gray-600">Loading details...</p>
                </div>
            `;
            
            document.getElementById('detailsModal').classList.remove('hidden');
            
            // Fetch details via AJAX
            fetch('get_houseshifting_details.php?request_id=' + requestId)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text();
                })
                .then(data => {
                    document.getElementById('modalContent').innerHTML = data;
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('modalContent').innerHTML = `
                        <div class="text-center py-8 text-red-600">
                            <i class="fas fa-exclamation-triangle text-2xl mb-4"></i>
                            <p>Error loading details. Please try again.</p>
                            <button onclick="closeDetailsModal()" class="mt-4 bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700">
                                Close
                            </button>
                        </div>
                    `;
                });
        }

        function closeDetailsModal() {
            document.getElementById('detailsModal').classList.add('hidden');
        }

        // Assign Rider Modal Functions
        function openAssignModal(requestId) {
            document.getElementById('assignRequestId').value = requestId;
            document.getElementById('assignModal').classList.remove('hidden');
        }

        function closeAssignModal() {
            document.getElementById('assignModal').classList.add('hidden');
            document.getElementById('assignForm').reset();
        }

        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            if (event.target.id === 'detailsModal') {
                closeDetailsModal();
            }
            if (event.target.id === 'assignModal') {
                closeAssignModal();
            }
        });
    </script>
</body>
</html>