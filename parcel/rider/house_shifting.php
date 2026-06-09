<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

// Get assigned house shifting requests for the rider
$query = "SELECT hs.* 
          FROM house_shifting hs 
          WHERE hs.rider_id = ? 
          ORDER BY hs.pickup_date ASC, hs.pickup_time ASC";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$assigned_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Update house shifting status
if (isset($_POST['update_status'])) {
    $request_id = $_POST['request_id'];
    $status = $_POST['status'];
    
    try {
        $update_query = "UPDATE house_shifting SET status = ?, updated_at = CURRENT_TIMESTAMP";
        
        // Set timestamps based on status
        if ($status == 'picked_up') {
            $update_query .= ", picked_up_at = CURRENT_TIMESTAMP";
        } elseif ($status == 'delivered') {
            $update_query .= ", delivered_at = CURRENT_TIMESTAMP";
        }
        
        $update_query .= " WHERE id = ? AND rider_id = ?";
        
        $update_stmt = $db->prepare($update_query);
        if ($update_stmt->execute([$status, $request_id, $_SESSION['user_id']])) {
            // Add tracking history
            $tracking_query = "INSERT INTO house_shifting_tracking (house_shifting_id, status, description, created_at) 
                              VALUES (?, ?, ?, CURRENT_TIMESTAMP)";
            $tracking_stmt = $db->prepare($tracking_query);
            $tracking_stmt->execute([$request_id, $status, "Status updated by rider"]);
            
            $success = "Status updated successfully!";
            
            // Refresh the requests list
            $stmt->execute([$_SESSION['user_id']]);
            $assigned_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to update status.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>House Shifting - Parcel Delivery System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-motorcycle text-2xl text-green-600 mr-2"></i>
                    <span class="text-xl font-bold text-gray-800">3B Transport Rider</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo $_SESSION['first_name']; ?>!</span>
                    <a href="../logout.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="flex">
    <!-- Sidebar - Hidden on mobile, show with button -->
    <div class="w-64 bg-white shadow-lg min-h-screen hidden lg:block">
        <nav class="mt-6">
            <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-tachometer-alt mr-3"></i>
                Dashboard
            </a>
            <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-list-alt mr-3"></i>
                Parcel Deliveries
            </a>
            <a href="house_shifting.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
                <i class="fas fa-home mr-3"></i>
                House Shifting
            </a>
            <a href="warehouse.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-warehouse mr-3"></i>
                Warehouse
            </a>
            <a href="earnings.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-money-bill-wave mr-3"></i>
                Earnings
            </a>
            <a href="profile.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-user mr-3"></i>
                Profile
            </a>
        </nav>
    </div>

        <!-- Main Content -->
        <div class="flex-1 p-4 lg:p-8">
            <!-- Mobile Menu Button -->
            <button id="mobileMenuButton" class="lg:hidden bg-green-600 text-white p-2 rounded mb-4">
                <i class="fas fa-bars"></i>
            </button>

            <h1 class="text-2xl lg:text-3xl font-bold text-gray-800 mb-6 lg:mb-8">House Shifting Assignments</h1>

            <?php if (isset($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-lg shadow">
                <div class="px-4 lg:px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg lg:text-xl font-semibold text-gray-800">Assigned House Shifting Requests</h2>
                </div>
                <div class="p-4 lg:p-6">
                    <?php if (count($assigned_requests) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm lg:text-base">
                                <thead>
                                    <tr>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="hidden md:table-cell px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                        <th class="hidden sm:table-cell px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pickup Date/Time</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($assigned_requests as $request): ?>
                                        <tr>
                                            <td class="px-3 lg:px-6 py-4 whitespace-nowrap font-medium">
                                                <div class="text-xs lg:text-sm">HS<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></div>
                                            </td>
                                            <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                                <div class="text-xs lg:text-sm"><?php echo htmlspecialchars($request['customer_name']); ?></div>
                                                <div class="text-xs text-gray-500 md:hidden"><?php echo $request['contact_number']; ?></div>
                                                <div class="text-xs text-gray-500 sm:hidden">
                                                    <?php echo date('M j, Y', strtotime($request['pickup_date'])); ?> at <?php echo date('g:i A', strtotime($request['pickup_time'])); ?>
                                                </div>
                                            </td>
                                            <td class="hidden md:table-cell px-3 lg:px-6 py-4 whitespace-nowrap text-xs lg:text-sm">
                                                <?php echo $request['contact_number']; ?>
                                            </td>
                                            <td class="hidden sm:table-cell px-3 lg:px-6 py-4 whitespace-nowrap">
                                                <div class="text-xs lg:text-sm text-gray-900">
                                                    <?php echo date('M j, Y', strtotime($request['pickup_date'])); ?>
                                                </div>
                                                <div class="text-xs lg:text-sm text-gray-500">
                                                    <?php echo date('g:i A', strtotime($request['pickup_time'])); ?>
                                                </div>
                                            </td>
                                            <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                                <?php
                                                $status_badge_class = '';
                                                $status_text = '';
                                                switch ($request['status']) {
                                                    case 'pending':
                                                        $status_badge_class = 'bg-yellow-100 text-yellow-800';
                                                        $status_text = 'Pending';
                                                        break;
                                                    case 'assigned':
                                                        $status_badge_class = 'bg-blue-100 text-blue-800';
                                                        $status_text = 'Assigned';
                                                        break;
                                                    case 'picked_up':
                                                        $status_badge_class = 'bg-purple-100 text-purple-800';
                                                        $status_text = 'Picked Up';
                                                        break;
                                                    case 'in_transit':
                                                        $status_badge_class = 'bg-orange-100 text-orange-800';
                                                        $status_text = 'In Transit';
                                                        break;
                                                    case 'delivered':
                                                        $status_badge_class = 'bg-green-100 text-green-800';
                                                        $status_text = 'Delivered';
                                                        break;
                                                    case 'cancelled':
                                                        $status_badge_class = 'bg-red-100 text-red-800';
                                                        $status_text = 'Cancelled';
                                                        break;
                                                    default:
                                                        $status_badge_class = 'bg-gray-100 text-gray-800';
                                                        $status_text = 'Unknown';
                                                }
                                                ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_badge_class; ?>">
                                                    <?php echo $status_text; ?>
                                                </span>
                                            </td>
                                            <td class="px-3 lg:px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex flex-col sm:flex-row gap-1 sm:gap-2">
                                                    <!-- View Details Button -->
                                                    <button onclick="viewDetails(<?php echo $request['id']; ?>)" 
                                                            class="bg-blue-600 text-white px-2 lg:px-3 py-1 rounded text-xs hover:bg-blue-700 text-center">
                                                        <i class="fas fa-eye mr-1"></i>View
                                                    </button>
                                                    
                                                    <!-- Update Status Button -->
                                                    <button onclick="openStatusModal(<?php echo $request['id']; ?>, '<?php echo $request['status']; ?>')" 
                                                            class="bg-green-600 text-white px-2 lg:px-3 py-1 rounded text-xs hover:bg-green-700 text-center">
                                                        <i class="fas fa-edit mr-1"></i>Status
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <i class="fas fa-home text-4xl text-gray-400 mb-4"></i>
                            <p class="text-gray-600">No house shifting assignments found.</p>
                            <p class="text-sm text-gray-500 mt-2">House shifting requests assigned to you will appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Sidebar Modal -->
    <div id="mobileSidebar" class="fixed inset-0 bg-black bg-opacity-50 z-50 lg:hidden hidden">
        <div class="fixed inset-y-0 left-0 w-64 bg-white shadow-lg">
            <div class="p-4 flex justify-between items-center border-b">
                <span class="text-lg font-semibold">Menu</span>
                <button id="closeMobileSidebar" class="text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <nav class="mt-6">
                <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-list-alt mr-3"></i>
                    My Deliveries
                </a>
                <a href="house_shifting.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
                    <i class="fas fa-home mr-3"></i>
                    House Shifting
                </a>
                <a href="earnings.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-money-bill-wave mr-3"></i>
                    Earnings
                </a>
                <a href="profile.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-user mr-3"></i>
                    Profile
                </a>
            </nav>
        </div>
    </div>

    <!-- View Details Modal -->
    <div id="detailsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50 p-4">
        <div class="bg-white rounded-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-4 lg:p-6 border-b border-gray-200">
                <h3 class="text-lg lg:text-xl font-semibold text-gray-800">Request Details</h3>
                <button onclick="closeDetailsModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="modalContent" class="p-4 lg:p-6">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div id="statusModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50 p-4">
        <div class="bg-white rounded-lg w-full max-w-md">
            <div class="flex justify-between items-center p-4 lg:p-6 border-b border-gray-200">
                <h3 class="text-lg lg:text-xl font-semibold text-gray-800">Update Status</h3>
                <button onclick="closeStatusModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" id="statusForm" class="p-4 lg:p-6">
                <input type="hidden" name="request_id" id="statusRequestId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Status</label>
                    <select name="status" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500">
                        <option value="assigned">Assigned</option>
                        <option value="picked_up">Picked Up</option>
                        <option value="in_transit">In Transit</option>
                        <option value="delivered">Delivered</option>
                    </select>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeStatusModal()" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400">
                        Cancel
                    </button>
                    <button type="submit" name="update_status" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
                        Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Mobile menu functionality
        const mobileMenuButton = document.getElementById('mobileMenuButton');
        const closeMobileSidebar = document.getElementById('closeMobileSidebar');
        const mobileSidebar = document.getElementById('mobileSidebar');

        mobileMenuButton.addEventListener('click', () => {
            mobileSidebar.classList.remove('hidden');
        });

        closeMobileSidebar.addEventListener('click', () => {
            mobileSidebar.classList.add('hidden');
        });

        mobileSidebar.addEventListener('click', (e) => {
            if (e.target === mobileSidebar) {
                mobileSidebar.classList.add('hidden');
            }
        });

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
            
            // Fetch details via AJAX - using the rider-specific file
            fetch('view_houseshifting.php?request_id=' + requestId)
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

        // Update Status Modal Functions
        function openStatusModal(requestId, currentStatus) {
            document.getElementById('statusRequestId').value = requestId;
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
            if (event.target.id === 'statusModal') {
                closeStatusModal();
            }
        });
    </script>
</body>
</html>