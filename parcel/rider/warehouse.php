<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

// Get assigned warehouse bookings for the rider
$query = "SELECT wb.* 
          FROM warehouse_bookings wb 
          WHERE wb.rider_id = ? 
          ORDER BY wb.start_date ASC, wb.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$warehouse_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Update warehouse booking status
if (isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $status = $_POST['status'];
    $description = $_POST['description'] ?? '';
    
    try {
        $update_query = "UPDATE warehouse_bookings SET status = ?, updated_at = CURRENT_TIMESTAMP";
        
        // Set timestamps based on status
        if ($status == 'picked_up') {
            $update_query .= ", picked_up_at = CURRENT_TIMESTAMP";
        } elseif ($status == 'completed') {
            $update_query .= ", completed_at = CURRENT_TIMESTAMP";
        }
        
        $update_query .= " WHERE id = ? AND rider_id = ?";
        
        $update_stmt = $db->prepare($update_query);
        if ($update_stmt->execute([$status, $booking_id, $_SESSION['user_id']])) {
            // Add tracking history
            $tracking_query = "INSERT INTO warehouse_tracking (warehouse_booking_id, status, description, created_at) 
                              VALUES (?, ?, ?, CURRENT_TIMESTAMP)";
            $tracking_stmt = $db->prepare($tracking_query);
            $tracking_stmt->execute([$booking_id, $status, $description]);
            
            $success = "Status updated successfully!";
            
            // Refresh the bookings list
            $stmt->execute([$_SESSION['user_id']]);
            $warehouse_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Warehouse Bookings - Parcel Delivery System</title>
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
    <!-- Sidebar -->
    <div class="w-64 bg-white shadow-lg min-h-screen">
        <nav class="mt-6">
            <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-tachometer-alt mr-3"></i>Dashboard
            </a>
            <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-list-alt mr-3"></i>Parcel Deliveries
            </a>
            <a href="house_shifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-home mr-3"></i>House Shifting
            </a>
            <a href="warehouse.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
                <i class="fas fa-warehouse mr-3"></i>Warehouse
            </a>
            <a href="earnings.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-money-bill-wave mr-3"></i>Earnings
            </a>
            <a href="profile.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-user mr-3"></i>Profile
            </a>
        </nav>
    </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Warehouse Bookings</h1>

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
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Assigned Warehouse Bookings</h2>
                </div>
                <div class="p-6">
                    <?php if (count($warehouse_bookings) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Storage Type</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Start Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($warehouse_bookings as $booking): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="font-medium">WB<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo $booking['customer_name']; ?></div>
                                                <div class="text-sm text-gray-500"><?php echo $booking['email']; ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo $booking['contact_number']; ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                    <?php echo ucfirst(str_replace('_', ' ', $booking['storage_type'])); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo date('M j, Y', strtotime($booking['start_date'])); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php
                                                $status_badge_class = '';
                                                switch ($booking['status']) {
                                                    case 'pending':
                                                        $status_badge_class = 'bg-yellow-100 text-yellow-800';
                                                        break;
                                                    case 'assigned':
                                                        $status_badge_class = 'bg-blue-100 text-blue-800';
                                                        break;
                                                    case 'picked_up':
                                                        $status_badge_class = 'bg-purple-100 text-purple-800';
                                                        break;
                                                    case 'in_storage':
                                                        $status_badge_class = 'bg-green-100 text-green-800';
                                                        break;
                                                    case 'completed':
                                                        $status_badge_class = 'bg-gray-100 text-gray-800';
                                                        break;
                                                    default:
                                                        $status_badge_class = 'bg-gray-100 text-gray-800';
                                                }
                                                ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_badge_class; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $booking['status'])); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <button onclick="viewDetails(<?php echo $booking['id']; ?>)" 
                                                        class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700 mr-2">
                                                    <i class="fas fa-eye mr-1"></i>View
                                                </button>
                                                <button onclick="openStatusModal(<?php echo $booking['id']; ?>, '<?php echo $booking['status']; ?>')" 
                                                        class="bg-green-600 text-white px-3 py-1 rounded text-xs hover:bg-green-700">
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
                            <i class="fas fa-warehouse text-4xl text-gray-400 mb-4"></i>
                            <p class="text-gray-600">No warehouse bookings assigned to you.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- View Details Modal -->
    <div id="detailsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-2xl w-full mx-4 max-h-90vh overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Booking Details</h3>
                <button onclick="closeDetailsModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="modalContent">
                <!-- Content loaded via AJAX -->
            </div>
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
                <input type="hidden" name="booking_id" id="statusBookingId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Status</label>
                    <select name="status" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500">
                        <option value="assigned">Assigned</option>
                        <option value="picked_up">Picked Up</option>
                        <option value="in_storage">In Storage</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description (Optional)</label>
                    <textarea name="description" rows="3" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500" placeholder="Add any notes..."></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeStatusModal()" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400">Cancel</button>
                    <button type="submit" name="update_status" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">Update Status</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function viewDetails(bookingId) {
            fetch('view_warehouse.php?booking_id=' + bookingId)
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

        function openStatusModal(bookingId, currentStatus) {
            document.getElementById('statusBookingId').value = bookingId;
            document.getElementById('statusForm').querySelector('select[name="status"]').value = currentStatus;
            document.getElementById('statusModal').classList.remove('hidden');
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
        }

        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            if (event.target.id === 'detailsModal') closeDetailsModal();
            if (event.target.id === 'statusModal') closeStatusModal();
        });
    </script>
</body>
</html>