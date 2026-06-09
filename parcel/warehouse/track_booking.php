<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'customer') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$booking_id = $_GET['id'] ?? '';
$booking = null;

if ($booking_id) {
    $clean_id = preg_replace('/[^0-9]/', '', $booking_id);
    
    if ($clean_id) {
        // Get warehouse booking with tracking history
        $query = "SELECT wb.*, 
                         u.first_name as rider_first_name, u.last_name as rider_last_name,
                         r.vehicle_type
                  FROM warehouse_bookings wb 
                  LEFT JOIN users u ON wb.rider_id = u.id 
                  LEFT JOIN riders r ON u.id = r.user_id 
                  WHERE wb.id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$clean_id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        // Get tracking history if booking exists
        if ($booking) {
            $tracking_query = "SELECT * FROM warehouse_tracking WHERE warehouse_booking_id = ? ORDER BY created_at ASC";
            $tracking_stmt = $db->prepare($tracking_query);
            $tracking_stmt->execute([$booking['id']]);
            $tracking_history = $tracking_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Booking - 3B Transport</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-warehouse text-2xl text-purple-600 mr-2"></i>
                    <span class="text-xl font-bold text-gray-800">3B Transport - Warehouse Booking</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo $_SESSION['first_name']; ?>!</span>
                    <a href="../index.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
                        <i class="fas fa-home mr-2"></i>Home
                    </a>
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
                <a href="create_booking.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-plus-circle mr-3"></i>
                    New Booking
                </a>
                <a href="track_booking.php" class="flex items-center px-6 py-3 text-gray-700 bg-purple-100 border-r-4 border-purple-500">
                    <i class="fas fa-map-marker-alt mr-3"></i>
                    Track Booking
                </a>
                <a href="history.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-history mr-3"></i>
                    Booking History
                </a>
                <a href="profile.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-user mr-3"></i>
                    Profile
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Track Warehouse Booking</h1>
            
            <div class="bg-white rounded-lg shadow p-6">
                <form method="GET" class="flex space-x-4 mb-6">
                    <input type="text" name="id" value="<?php echo htmlspecialchars($booking_id); ?>"
                        placeholder="Enter Request ID (e.g., 1, 2, 3 or WB0001, WB0002...)" 
                        class="flex-1 border border-gray-300 rounded-md px-4 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500">
                    <button type="submit" class="bg-purple-600 text-white px-6 py-2 rounded-md hover:bg-purple-700">
                        <i class="fas fa-search mr-2"></i>Track
                    </button>
                </form>
                
                <?php if ($booking): ?>
                    <div class="mt-6 bg-white rounded-lg shadow p-6 border border-green-200">
                        <h3 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-warehouse text-green-600 mr-2"></i>
                            Booking Found: WB<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?>
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <h4 class="font-semibold text-gray-700 mb-3">Booking Information</h4>
                                <div class="space-y-3">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Customer:</span>
                                        <span class="font-medium"><?php echo $booking['customer_name']; ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Storage Type:</span>
                                        <span class="bg-purple-100 text-purple-800 px-2 py-1 rounded text-sm">
                                            <?php echo ucfirst(str_replace('_', ' ', $booking['storage_type'])); ?>
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Volume:</span>
                                        <span><?php echo ucfirst($booking['estimated_volume']); ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Start Date:</span>
                                        <span><?php echo date('M j, Y', strtotime($booking['start_date'])); ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Duration:</span>
                                        <span><?php echo $booking['storage_duration']; ?> <?php echo $booking['storage_unit']; ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <h4 class="font-semibold text-gray-700 mb-3">Current Status</h4>
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-lg font-semibold 
                                            <?php 
                                            switch($booking['status']) {
                                                case 'completed': echo 'text-green-600'; break;
                                                case 'in_storage': echo 'text-blue-600'; break;
                                                case 'picked_up': echo 'text-purple-600'; break;
                                                case 'assigned': echo 'text-yellow-600'; break;
                                                case 'pending': echo 'text-gray-600'; break;
                                                default: echo 'text-gray-600';
                                            }
                                            ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $booking['status'])); ?>
                                        </span>
                                        <?php if ($booking['rider_id']): ?>
                                            <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded">Assigned to Rider</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($booking['assigned_at']): ?>
                                        <div class="text-sm text-gray-600">
                                            <i class="fas fa-user-check mr-1"></i>
                                            Assigned on: <?php echo date('M j, Y g:i A', strtotime($booking['assigned_at'])); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($booking['picked_up_at']): ?>
                                        <div class="text-sm text-gray-600">
                                            <i class="fas fa-box-open mr-1"></i>
                                            Picked up on: <?php echo date('M j, Y g:i A', strtotime($booking['picked_up_at'])); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($booking['rider_first_name']): ?>
                                        <div class="text-sm text-gray-600">
                                            <i class="fas fa-motorcycle mr-1"></i>
                                            Assigned Rider: <?php echo $booking['rider_first_name'] . ' ' . $booking['rider_last_name']; ?>
                                            <?php if ($booking['vehicle_type']): ?>
                                                (<?php echo ucfirst($booking['vehicle_type']); ?>)
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Status Timeline -->
                        <div class="mt-6 pt-6 border-t">
                            <h4 class="font-semibold text-gray-700 mb-4 flex items-center">
                                <i class="fas fa-history mr-2"></i>Status Timeline
                            </h4>
                            <div class="space-y-4">
                                <?php
                                if ($tracking_history && count($tracking_history) > 0):
                                    foreach ($tracking_history as $track):
                                        $status_color = 'gray';
                                        switch($track['status']) {
                                            case 'pending': $status_color = 'yellow'; break;
                                            case 'assigned': $status_color = 'blue'; break;
                                            case 'picked_up': $status_color = 'purple'; break;
                                            case 'in_storage': $status_color = 'green'; break;
                                            case 'completed': $status_color = 'gray'; break;
                                        }
                                ?>
                                    <div class="flex items-start space-x-4">
                                        <div class="flex-shrink-0">
                                            <div class="w-3 h-3 bg-<?php echo $status_color; ?>-500 rounded-full mt-2"></div>
                                        </div>
                                        <div class="flex-1 bg-<?php echo $status_color; ?>-50 rounded-lg p-3">
                                            <div class="flex justify-between items-start">
                                                <p class="font-medium text-<?php echo $status_color; ?>-800">
                                                    <?php echo ucfirst(str_replace('_', ' ', $track['status'])); ?>
                                                </p>
                                                <p class="text-xs text-<?php echo $status_color; ?>-600">
                                                    <?php echo date('M j, Y g:i A', strtotime($track['created_at'])); ?>
                                                </p>
                                            </div>
                                            <?php if ($track['description']): ?>
                                                <p class="text-sm text-<?php echo $status_color; ?>-700 mt-1"><?php echo $track['description']; ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php 
                                    endforeach;
                                else:
                                ?>
                                    <div class="text-center py-4 text-gray-500">
                                        <i class="fas fa-info-circle text-2xl mb-2"></i>
                                        <p>No tracking history available yet.</p>
                                        <p class="text-sm">Status updates will appear here once your booking is processed.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Contact Information -->
                <?php elseif ($booking_id): ?>
                    <div class="mt-4 text-red-600 bg-red-50 p-4 rounded-lg border border-red-200">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-xl mr-3"></i>
                            <div>
                                <p class="font-medium">No booking found with ID: <?php echo htmlspecialchars($booking_id); ?></p>
                                <p class="text-sm mt-1">Please check your Booking ID and try again. Booking IDs start with WB followed by numbers (e.g., WB0001).</p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-search text-4xl mb-4"></i>
                        <h3 class="text-lg font-semibold mb-2">Track Your Warehouse Booking</h3>
                        <p>Enter your Booking ID above to check the status of your warehouse storage booking.</p>
                        <p class="text-sm mt-2">Your Booking ID was provided when you created the booking (e.g., WB0001).</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>