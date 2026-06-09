<?php 
include '../includes/auth.php';
if(!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

// Update rider availability
if(isset($_POST['toggle_availability'])) {
    $is_online = $_POST['is_online'] ? 1 : 0;
    $query = "UPDATE riders SET is_online = ? WHERE user_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$is_online, $_SESSION['user_id']]);
}

// Get rider stats
$stats = $functions->getDashboardStats($_SESSION['user_id'], 'rider');

// Get current availability
$query = "SELECT is_online FROM riders WHERE user_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$rider_info = $stmt->fetch(PDO::FETCH_ASSOC);
$is_online = $rider_info['is_online'] ?? false;

// Get assigned deliveries
$query = "SELECT p.*, u.first_name as customer_first_name, u.last_name as customer_last_name 
          FROM parcels p 
          JOIN users u ON p.customer_id = u.id 
          WHERE p.rider_id = ? AND p.status IN ('assigned', 'picked_up', 'in_transit')
          ORDER BY p.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$assigned_deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get assigned house shifting requests
$hs_query = "SELECT hs.* 
             FROM house_shifting hs 
             WHERE hs.rider_id = ? AND hs.status IN ('assigned', 'picked_up', 'in_transit')
             ORDER BY hs.pickup_date ASC 
             LIMIT 5";
$hs_stmt = $db->prepare($hs_query);
$hs_stmt->execute([$_SESSION['user_id']]);
$house_shifting = $hs_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get house shifting stats
$hs_stats_query = "SELECT 
    COUNT(*) as total_assignments,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed_assignments
    FROM house_shifting 
    WHERE rider_id = ?";
$hs_stats_stmt = $db->prepare($hs_stats_query);
$hs_stats_stmt->execute([$_SESSION['user_id']]);
$hs_stats = $hs_stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get warehouse statistics for rider
$warehouse_stats_query = "SELECT 
    COUNT(*) as total_warehouse_bookings,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_warehouse
    FROM warehouse_bookings 
    WHERE rider_id = ?";
$warehouse_stats_stmt = $db->prepare($warehouse_stats_query);
$warehouse_stats_stmt->execute([$_SESSION['user_id']]);
$warehouse_stats = $warehouse_stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent warehouse bookings
$warehouse_query = "SELECT * FROM warehouse_bookings WHERE rider_id = ? ORDER BY created_at DESC LIMIT 3";
$warehouse_stmt = $db->prepare($warehouse_query);
$warehouse_stmt->execute([$_SESSION['user_id']]);
$recent_warehouse = $warehouse_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rider Dashboard - Parcel Delivery System</title>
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
                    <span class="text-gray-700">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</span>
                    <a href="../logout.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="flex">
        <!-- Sidebar - Hidden on mobile, show with button -->
        <div class="w-64 bg-white shadow-lg min-h-screen hidden lg:block">
            <nav class="mt-6">
                <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-list-alt mr-3"></i>
                    Parcel Deliveries
                </a>
                <a href="house_shifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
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

            <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center mb-6 lg:mb-8 gap-4">
                <h1 class="text-2xl lg:text-3xl font-bold text-gray-800">Rider Dashboard</h1>
                
                <!-- Availability Toggle -->
                <form method="POST" class="flex items-center space-x-4">
                    <span class="text-sm font-medium text-gray-700">Availability:</span>
                    <input type="hidden" name="is_online" value="<?php echo $is_online ? 0 : 1; ?>">
                    <button type="submit" name="toggle_availability" 
                            class="relative inline-flex items-center h-6 rounded-full w-11 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 
                                   <?php echo $is_online ? 'bg-green-600' : 'bg-gray-200'; ?>">
                        <span class="sr-only">Toggle availability</span>
                        <span class="inline-block w-4 h-4 transform bg-white rounded-full transition-transform 
                                    <?php echo $is_online ? 'translate-x-6' : 'translate-x-1'; ?>"></span>
                    </button>
                    <span class="text-sm font-medium <?php echo $is_online ? 'text-green-600' : 'text-gray-600'; ?>">
                        <?php echo $is_online ? 'Online' : 'Offline'; ?>
                    </span>
                </form>
            </div>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 lg:gap-6 mb-6 lg:mb-8">
                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <div class="flex items-center">
                        <div class="p-2 lg:p-3 bg-blue-100 rounded-lg">
                            <i class="fas fa-shipping-fast text-blue-600 text-lg lg:text-xl"></i>
                        </div>
                        <div class="ml-3 lg:ml-4">
                            <h3 class="text-xs lg:text-sm font-medium text-gray-600">Total Deliveries</h3>
                            <p class="text-xl lg:text-2xl font-semibold text-gray-800"><?php echo $stats['total_deliveries']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <div class="flex items-center">
                        <div class="p-2 lg:p-3 bg-yellow-100 rounded-lg">
                            <i class="fas fa-clock text-yellow-600 text-lg lg:text-xl"></i>
                        </div>
                        <div class="ml-3 lg:ml-4">
                            <h3 class="text-xs lg:text-sm font-medium text-gray-600">Pending Deliveries</h3>
                            <p class="text-xl lg:text-2xl font-semibold text-gray-800"><?php echo $stats['pending_deliveries']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <div class="flex items-center">
                        <div class="p-2 lg:p-3 bg-green-100 rounded-lg">
                            <i class="fas fa-check-circle text-green-600 text-lg lg:text-xl"></i>
                        </div>
                        <div class="ml-3 lg:ml-4">
                            <h3 class="text-xs lg:text-sm font-medium text-gray-600">Completed</h3>
                            <p class="text-xl lg:text-2xl font-semibold text-gray-800"><?php echo $stats['completed_deliveries']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <div class="flex items-center">
                        <div class="p-2 lg:p-3 bg-purple-100 rounded-lg">
                            <i class="fas fa-home text-purple-600 text-lg lg:text-xl"></i>
                        </div>
                        <div class="ml-3 lg:ml-4">
                            <h3 class="text-xs lg:text-sm font-medium text-gray-600">House Shifting</h3>
                            <p class="text-xl lg:text-2xl font-semibold text-gray-800"><?php echo $hs_stats['total_assignments'] ?? 0; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <div class="flex items-center">
                        <div class="p-2 lg:p-3 bg-indigo-100 rounded-lg">
                            <i class="fas fa-warehouse text-indigo-600 text-lg lg:text-xl"></i>
                        </div>
                        <div class="ml-3 lg:ml-4">
                            <h3 class="text-xs lg:text-sm font-medium text-gray-600">Warehouse</h3>
                            <p class="text-xl lg:text-2xl font-semibold text-gray-800"><?php echo $warehouse_stats['total_warehouse_bookings'] ?? 0; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8">
                <!-- Current Deliveries -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-4 lg:px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg lg:text-xl font-semibold text-gray-800">Current Deliveries</h2>
                    </div>
                    <div class="p-4 lg:p-6">
                        <?php if(count($assigned_deliveries) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm lg:text-base">
                                <thead>
                                    <tr>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tracking #</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="hidden sm:table-cell px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach($assigned_deliveries as $delivery): ?>
                                    <tr>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap font-medium">
                                            <div class="text-xs lg:text-sm"><?php echo htmlspecialchars($delivery['tracking_number']); ?></div>
                                        </td>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                            <div class="text-xs lg:text-sm"><?php echo htmlspecialchars($delivery['customer_first_name'] . ' ' . $delivery['customer_last_name']); ?></div>
                                            <div class="text-xs text-gray-500 sm:hidden"><?php echo $functions->getParcelStatusText($delivery['status']); ?></div>
                                        </td>
                                        <td class="hidden sm:table-cell px-3 lg:px-6 py-4 whitespace-nowrap">
                                            <?php echo $functions->getParcelStatusBadge($delivery['status']); ?>
                                        </td>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                            <a href="update_delivery.php?id=<?php echo $delivery['id']; ?>" 
                                               class="bg-blue-600 text-white px-2 lg:px-3 py-1 rounded text-xs lg:text-sm hover:bg-blue-700">
                                                Update
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                            <p class="text-gray-500 text-center py-4">No active deliveries assigned.</p>
                        <?php endif; ?>
                        <div class="mt-4 text-center">
                            <a href="deliveries.php" class="text-green-600 hover:text-green-700 text-sm font-medium">
                                View All Deliveries →
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Assigned House Shifting -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-4 lg:px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg lg:text-xl font-semibold text-gray-800">House Shifting Assignments</h2>
                    </div>
                    <div class="p-4 lg:p-6">
                        <?php if(count($house_shifting) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm lg:text-base">
                                <thead>
                                    <tr>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="hidden sm:table-cell px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pickup Date</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach($house_shifting as $request): ?>
                                    <tr>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap font-medium">
                                            <div class="text-xs lg:text-sm">HS<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></div>
                                        </td>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                            <div class="text-xs lg:text-sm"><?php echo htmlspecialchars($request['customer_name']); ?></div>
                                            <div class="text-xs text-gray-500 sm:hidden"><?php echo date('M j', strtotime($request['pickup_date'])); ?></div>
                                        </td>
                                        <td class="hidden sm:table-cell px-3 lg:px-6 py-4 whitespace-nowrap text-xs lg:text-sm">
                                            <?php echo date('M j, Y', strtotime($request['pickup_date'])); ?>
                                        </td>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                            <?php
                                            $status_badge_class = '';
                                            $status_text = '';
                                            switch ($request['status']) {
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
                                                default:
                                                    $status_badge_class = 'bg-gray-100 text-gray-800';
                                                    $status_text = 'Unknown';
                                            }
                                            ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_badge_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                            <a href="house_shifting.php" 
                                               class="bg-green-600 text-white px-2 lg:px-3 py-1 rounded text-xs lg:text-sm hover:bg-green-700">
                                                Manage
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                            <p class="text-gray-500 text-center py-4">No house shifting assignments.</p>
                        <?php endif; ?>
                        <div class="mt-4 text-center">
                            <a href="house_shifting.php" class="text-green-600 hover:text-green-700 text-sm font-medium">
                                View All House Shifting →
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Recent Warehouse Bookings -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-4 lg:px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg lg:text-xl font-semibold text-gray-800">Warehouse Bookings</h2>
                    </div>
                    <div class="p-4 lg:p-6">
                        <?php if(count($recent_warehouse) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm lg:text-base">
                                <thead>
                                    <tr>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="hidden sm:table-cell px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach($recent_warehouse as $booking): ?>
                                    <tr>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap font-medium">
                                            <div class="text-xs lg:text-sm">WB<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></div>
                                        </td>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                            <div class="text-xs lg:text-sm"><?php echo htmlspecialchars($booking['customer_name']); ?></div>
                                            <div class="text-xs text-gray-500 sm:hidden"><?php echo ucfirst(str_replace('_', ' ', $booking['storage_type'])); ?></div>
                                        </td>
                                        <td class="hidden sm:table-cell px-3 lg:px-6 py-4 whitespace-nowrap text-xs lg:text-sm">
                                            <?php echo ucfirst(str_replace('_', ' ', $booking['storage_type'])); ?>
                                        </td>
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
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
                                        <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                            <a href="warehouse.php" 
                                               class="bg-indigo-600 text-white px-2 lg:px-3 py-1 rounded text-xs lg:text-sm hover:bg-indigo-700">
                                                Manage
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                            <p class="text-gray-500 text-center py-4">No warehouse bookings assigned.</p>
                        <?php endif; ?>
                        <div class="mt-4 text-center">
                            <a href="warehouse.php" class="text-green-600 hover:text-green-700 text-sm font-medium">
                                View All Warehouse →
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow mt-6 lg:mt-8">
                <div class="px-4 lg:px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg lg:text-xl font-semibold text-gray-800">Quick Actions</h2>
                </div>
                <div class="p-4 lg:p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <a href="deliveries.php" class="bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition-colors text-center">
                            <i class="fas fa-list-alt text-xl mb-2"></i>
                            <p class="font-medium">My Deliveries</p>
                        </a>
                        <a href="house_shifting.php" class="bg-purple-600 text-white px-4 py-3 rounded-lg hover:bg-purple-700 transition-colors text-center">
                            <i class="fas fa-home text-xl mb-2"></i>
                            <p class="font-medium">House Shifting</p>
                        </a>
                        <a href="warehouse.php" class="bg-indigo-600 text-white px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors text-center">
                            <i class="fas fa-warehouse text-xl mb-2"></i>
                            <p class="font-medium">Warehouse</p>
                        </a>
                        <a href="earnings.php" class="bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition-colors text-center">
                            <i class="fas fa-money-bill-wave text-xl mb-2"></i>
                            <p class="font-medium">Earnings</p>
                        </a>
                        <a href="profile.php" class="bg-gray-600 text-white px-4 py-3 rounded-lg hover:bg-gray-700 transition-colors text-center">
                            <i class="fas fa-user text-xl mb-2"></i>
                            <p class="font-medium">Profile</p>
                        </a>
                    </div>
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
                <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-list-alt mr-3"></i>
                    My Deliveries
                </a>
                <a href="house_shifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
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
    </script>
</body>
</html>