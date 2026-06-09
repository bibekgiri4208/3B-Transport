<?php 
include '../includes/auth.php';
if(!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$parcel_id = $_GET['id'] ?? 0;
$success = '';
$error = '';

// Get parcel details
$query = "SELECT p.*, u.first_name as customer_first_name, u.last_name as customer_last_name, u.phone as customer_phone
          FROM parcels p 
          JOIN users u ON p.customer_id = u.id 
          WHERE p.id = ? AND p.rider_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$parcel_id, $_SESSION['user_id']]);
$parcel = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$parcel) {
    header("Location: deliveries.php");
    exit;
}

// Update delivery status
if($_POST) {
    $status = $_POST['status'];
    $description = $_POST['description'] ?? '';
    
    // Update parcel status
    $query = "UPDATE parcels SET status = ?, updated_at = CURRENT_TIMESTAMP";
    
    // Set timestamps based on status
    if($status == 'picked_up') {
        $query .= ", picked_up_at = CURRENT_TIMESTAMP";
    } elseif($status == 'delivered') {
        $query .= ", delivered_at = CURRENT_TIMESTAMP";
    }
    
    $query .= " WHERE id = ?";
    
    $stmt = $db->prepare($query);
    if($stmt->execute([$status, $parcel_id])) {
        // Add tracking history
        $functions->addTrackingHistory($parcel_id, $status, $description);
        
        // Update rider's total deliveries counter when status changes to 'delivered'
        if($status == 'delivered') {
            $update_rider_query = "UPDATE riders SET total_deliveries = total_deliveries + 1 WHERE user_id = ?";
            $update_rider_stmt = $db->prepare($update_rider_query);
            $update_rider_stmt->execute([$_SESSION['user_id']]);
        }
        
        $success = "Delivery status updated successfully!";
        
        // Update parcel in database
        $parcel['status'] = $status;
    } else {
        $error = "Failed to update delivery status.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Delivery - Parcel Delivery System</title>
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
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-list-alt mr-3"></i>
                    My Deliveries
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
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Update Delivery Status</h1>
            
            <?php if($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Parcel Information -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Parcel Information</h2>
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Tracking Number:</span>
                            <span class="font-medium"><?php echo $parcel['tracking_number']; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Customer:</span>
                            <span><?php echo $parcel['customer_first_name'] . ' ' . $parcel['customer_last_name']; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Customer Phone:</span>
                            <span><?php echo $parcel['customer_phone']; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Receiver:</span>
                            <span class="font-medium"><?php echo $parcel['receiver_name']; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Receiver Phone:</span>
                            <span><?php echo $parcel['receiver_phone']; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Current Status:</span>
                            <span><?php echo $functions->getParcelStatusBadge($parcel['status']); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Delivery Address:</span>
                            <span class="text-right"><?php echo $parcel['delivery_address']; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Update Status Form -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Update Status</h2>
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" required 
                                    class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500">
                                <option value="assigned" <?php echo $parcel['status'] == 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                                <option value="picked_up" <?php echo $parcel['status'] == 'picked_up' ? 'selected' : ''; ?>>Picked Up</option>
                                <option value="in_transit" <?php echo $parcel['status'] == 'in_transit' ? 'selected' : ''; ?>>In Transit</option>
                                <option value="delivered" <?php echo $parcel['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Description (Optional)</label>
                            <textarea name="description" rows="3" 
                                      class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500"
                                      placeholder="Add any additional information..."></textarea>
                        </div>
                        
                        <div class="flex justify-end space-x-4">
                            <a href="deliveries.php" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-400">
                                Cancel
                            </a>
                            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700">
                                Update Status
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Status Guide -->
            <div class="bg-white rounded-lg shadow p-6 mt-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Status Guide</h2>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="text-center p-4 border rounded-lg">
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-user-check text-blue-600"></i>
                        </div>
                        <h3 class="font-semibold">Assigned</h3>
                        <p class="text-sm text-gray-600">Parcel assigned to you</p>
                    </div>
                    <div class="text-center p-4 border rounded-lg">
                        <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-box-open text-purple-600"></i>
                        </div>
                        <h3 class="font-semibold">Picked Up</h3>
                        <p class="text-sm text-gray-600">Parcel collected from customer</p>
                    </div>
                    <div class="text-center p-4 border rounded-lg">
                        <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-truck text-orange-600"></i>
                        </div>
                        <h3 class="font-semibold">In Transit</h3>
                        <p class="text-sm text-gray-600">On the way to destination</p>
                    </div>
                    <div class="text-center p-4 border rounded-lg">
                        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-check text-green-600"></i>
                        </div>
                        <h3 class="font-semibold">Delivered</h3>
                        <p class="text-sm text-gray-600">Successfully delivered</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>