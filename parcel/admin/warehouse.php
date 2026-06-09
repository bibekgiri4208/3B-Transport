<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$success = '';
$error = '';

// Handle booking confirmation with rider assignment
if (isset($_POST['confirm_booking'])) {
    $booking_id = $_POST['booking_id'];
    $rider_id = $_POST['rider_id'];
    
    try {
        // Update warehouse booking with rider assignment and status
        $query = "UPDATE warehouse_bookings SET rider_id = ?, status = 'assigned', assigned_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$rider_id, $booking_id])) {
            // Add tracking history
            $tracking_query = "INSERT INTO warehouse_tracking (warehouse_booking_id, status, description) VALUES (?, 'assigned', 'Booking assigned to rider')";
            $tracking_stmt = $db->prepare($tracking_query);
            $tracking_stmt->execute([$booking_id]);
            
            $success = "Warehouse booking confirmed and assigned to rider successfully!";
        } else {
            $error = "Failed to confirm booking.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Handle booking reassignment
if (isset($_POST['reassign_booking'])) {
    $booking_id = $_POST['booking_id'];
    $rider_id = $_POST['rider_id'];
    
    try {
        $query = "UPDATE warehouse_bookings SET rider_id = ?, assigned_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$rider_id, $booking_id])) {
            // Add tracking history for reassignment
            $tracking_query = "INSERT INTO warehouse_tracking (warehouse_booking_id, status, description) VALUES (?, 'assigned', 'Booking reassigned to different rider')";
            $tracking_stmt = $db->prepare($tracking_query);
            $tracking_stmt->execute([$booking_id]);
            
            $success = "Warehouse booking reassigned successfully!";
        } else {
            $error = "Failed to reassign booking.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get all warehouse bookings with rider information
$query = "SELECT wb.*, u.first_name as rider_first_name, u.last_name as rider_last_name, r.vehicle_type 
          FROM warehouse_bookings wb 
          LEFT JOIN users u ON wb.rider_id = u.id 
          LEFT JOIN riders r ON u.id = r.user_id 
          ORDER BY wb.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Warehouse Bookings - Admin Panel</title>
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
            <a href="houseshifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-home mr-3"></i>
                House Shifting
            </a>
            <a href="warehouse.php" class="flex items-center px-6 py-3 text-gray-700 bg-red-100 border-r-4 border-red-500">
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
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Warehouse Bookings</h1>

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
                <h2 class="text-xl font-semibold text-gray-800">All Warehouse Bookings</h2>
            </div>
            <div class="p-6">
                <?php if (count($bookings) > 0): ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned Rider</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($bookings as $booking): ?>
                                    <tr>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            <span class="font-medium text-sm">WB<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></span>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            <div>
                                                <div class="font-medium text-gray-900 text-sm"><?php echo $booking['customer_name']; ?></div>
                                                <div class="text-xs text-gray-500"><?php echo $booking['email']; ?></div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900"><?php echo $booking['contact_number']; ?></div>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            <span class="text-sm text-gray-900"><?php echo $booking['storage_duration']; ?> <?php echo $booking['storage_unit']; ?></span>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            <?php
                                            $status_badge_class = '';
                                            switch ($booking['status']) {
                                                case 'pending': $status_badge_class = 'bg-yellow-100 text-yellow-800'; break;
                                                case 'assigned': $status_badge_class = 'bg-blue-100 text-blue-800'; break;
                                                case 'picked_up': $status_badge_class = 'bg-purple-100 text-purple-800'; break;
                                                case 'in_storage': $status_badge_class = 'bg-green-100 text-green-800'; break;
                                                case 'completed': $status_badge_class = 'bg-gray-100 text-gray-800'; break;
                                                default: $status_badge_class = 'bg-gray-100 text-gray-800';
                                            }
                                            ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_badge_class; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $booking['status'])); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            <?php if ($booking['rider_first_name']): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    <?php echo $booking['rider_first_name'] . ' ' . $booking['rider_last_name']; ?>
                                                </span>
                                                <p class="text-xs text-gray-500 mt-1"><?php echo ucfirst($booking['vehicle_type'] ?? 'No vehicle'); ?></p>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    Not Assigned
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                            <!-- View Details Button -->
                                            <button onclick="viewDetails(<?php echo $booking['id']; ?>)" 
                                                    class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700 mr-2">
                                                <i class="fas fa-eye mr-1"></i>View
                                            </button>
                                            
                                            <!-- Assign/Reassign Rider Button -->
                                            <?php if (!$booking['rider_id']): ?>
                                                <button onclick="openAssignModal(<?php echo $booking['id']; ?>)" 
                                                        class="bg-green-600 text-white px-3 py-1 rounded text-xs hover:bg-green-700">
                                                    <i class="fas fa-user-plus mr-1"></i>Assign
                                                </button>
                                            <?php else: ?>
                                                <button onclick="openReassignModal(<?php echo $booking['id']; ?>)" 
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
                        <i class="fas fa-warehouse text-4xl text-gray-400 mb-4"></i>
                        <p class="text-gray-600">No warehouse bookings found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

       <!-- View Details Modal -->
    <div id="detailsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-lg w-full mx-4 max-h-[70vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Booking Details</h3>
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
                <input type="hidden" name="booking_id" id="assignBookingId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Assign Rider</label>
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
                    <button type="submit" name="confirm_booking" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
                        Assign Rider
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reassign Rider Modal -->
    <div id="reassignModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Reassign Rider</h3>
                <button onclick="closeReassignModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" id="reassignForm">
                <input type="hidden" name="booking_id" id="reassignBookingId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reassign to Rider</label>
                    <select name="rider_id" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-orange-500 focus:border-orange-500">
                        <option value="">Choose a rider...</option>
                        <?php foreach ($riders as $rider): ?>
                            <option value="<?php echo $rider['id']; ?>">
                                <?php echo $rider['first_name'] . ' ' . $rider['last_name'] . ' - ' . ucfirst($rider['vehicle_type'] ?? 'No vehicle'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeReassignModal()" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400">
                        Cancel
                    </button>
                    <button type="submit" name="reassign_booking" class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">
                        Reassign Rider
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // View Details Modal Functions
        function viewDetails(bookingId) {
            fetch('get_warehouse_details.php?booking_id=' + bookingId)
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
        function openAssignModal(bookingId) {
            document.getElementById('assignBookingId').value = bookingId;
            document.getElementById('assignModal').classList.remove('hidden');
        }

        function closeAssignModal() {
            document.getElementById('assignModal').classList.add('hidden');
            document.getElementById('assignForm').reset();
        }

        // Reassign Rider Modal Functions
        function openReassignModal(bookingId) {
            document.getElementById('reassignBookingId').value = bookingId;
            document.getElementById('reassignModal').classList.remove('hidden');
        }

        function closeReassignModal() {
            document.getElementById('reassignModal').classList.add('hidden');
            document.getElementById('reassignForm').reset();
        }

        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            if (event.target.id === 'detailsModal') {
                closeDetailsModal();
            }
            if (event.target.id === 'assignModal') {
                closeAssignModal();
            }
            if (event.target.id === 'reassignModal') {
                closeReassignModal();
            }
        });
    </script>
</body>
</html>