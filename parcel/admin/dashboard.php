<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$stats = $functions->getDashboardStats($_SESSION['user_id'], 'admin');

// Get recent parcels
$query = "SELECT p.*, u1.first_name as customer_first_name, u1.last_name as customer_last_name,
                 u2.first_name as rider_first_name, u2.last_name as rider_last_name
          FROM parcels p 
          LEFT JOIN users u1 ON p.customer_id = u1.id 
          LEFT JOIN users u2 ON p.rider_id = u2.id 
          ORDER BY p.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_parcels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent house shifting requests
$query = "SELECT hs.*, u.first_name as rider_first_name, u.last_name as rider_last_name
          FROM house_shifting hs 
          LEFT JOIN users u ON hs.rider_id = u.id 
          ORDER BY hs.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_houseshifting = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent warehouse bookings (SIMPLIFIED QUERY - removed problematic JOIN)
$query = "SELECT wb.* FROM warehouse_bookings wb ORDER BY wb.created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_warehouse = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get warehouse statistics
$warehouse_stats_query = "SELECT 
    COUNT(*) as total_bookings,
    SUM(CASE WHEN assigned_at IS NOT NULL THEN 1 ELSE 0 END) as confirmed_bookings,
    SUM(CASE WHEN assigned_at IS NULL THEN 1 ELSE 0 END) as pending_bookings
FROM warehouse_bookings";
$warehouse_stats_stmt = $db->prepare($warehouse_stats_query);
$warehouse_stats_stmt->execute();
$warehouse_stats = $warehouse_stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get online riders
$query = "SELECT u.first_name, u.last_name, r.vehicle_type, r.total_deliveries
          FROM riders r 
          JOIN users u ON r.user_id = u.id 
          WHERE r.is_online = 1";
$stmt = $db->prepare($query);
$stmt->execute();
$online_riders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Parcel Delivery System</title>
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
                <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-700 bg-red-100 border-r-4 border-red-500">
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
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Admin Dashboard</h1>

            <!-- Quick Action Buttons -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <a href="parcels.php" class="bg-blue-600 text-white p-4 rounded-lg shadow hover:bg-blue-700 transition-colors text-center">
                    <i class="fas fa-boxes text-2xl mb-2"></i>
                    <div class="font-semibold">Manage Parcels</div>
                </a>
                <a href="houseshifting.php" class="bg-green-600 text-white p-4 rounded-lg shadow hover:bg-green-700 transition-colors text-center">
                    <i class="fas fa-home text-2xl mb-2"></i>
                    <div class="font-semibold">House Shifting</div>
                </a>
                <a href="warehouse.php" class="bg-purple-600 text-white p-4 rounded-lg shadow hover:bg-purple-700 transition-colors text-center">
                    <i class="fas fa-warehouse text-2xl mb-2"></i>
                    <div class="font-semibold">Warehouse</div>
                </a>
                <a href="users.php" class="bg-red-600 text-white p-4 rounded-lg shadow hover:bg-red-700 transition-colors text-center">
                    <i class="fas fa-users text-2xl mb-2"></i>
                    <div class="font-semibold">Manage Users</div>
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <!-- Parcel Stats -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-blue-100 rounded-lg">
                            <i class="fas fa-box text-blue-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-600">Total Parcels</h3>
                            <p class="text-2xl font-semibold text-gray-800"><?php echo $stats['total_parcels']; ?></p>
                        </div>
                    </div>
                </div>

                <!-- House Shifting Stats -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-green-100 rounded-lg">
                            <i class="fas fa-home text-green-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-600">House Shifting</h3>
                            <p class="text-2xl font-semibold text-gray-800"><?php echo $stats['total_houseshifting'] ?? 0; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Warehouse Stats -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-purple-100 rounded-lg">
                            <i class="fas fa-warehouse text-purple-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-600">Warehouse Bookings</h3>
                            <p class="text-2xl font-semibold text-gray-800"><?php echo $warehouse_stats['total_bookings'] ?? 0; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Pending Stats -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-yellow-100 rounded-lg">
                            <i class="fas fa-clock text-yellow-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-600">Pending Requests</h3>
                            <p class="text-2xl font-semibold text-gray-800">
                                <?php echo ($stats['pending_parcels'] ?? 0) + ($stats['pending_houseshifting'] ?? 0) + ($warehouse_stats['pending_bookings'] ?? 0); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Recent Parcels -->
                <div class="bg-white rounded-lg shadow lg:col-span-1">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800">Recent Parcels</h2>
                    </div>
                    <div class="p-6">
                        <?php if (count($recent_parcels) > 0): ?>
                            <div class="space-y-4">
                                <?php foreach ($recent_parcels as $parcel): ?>
                                    <div class="flex items-center justify-between p-4 border rounded-lg">
                                        <div>
                                            <h3 class="font-semibold text-sm"><?php echo $parcel['tracking_number']; ?></h3>
                                            <p class="text-sm text-gray-600">
                                                <?php echo $parcel['customer_first_name'] . ' ' . $parcel['customer_last_name']; ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <?php echo $functions->getParcelStatusBadge($parcel['status']); ?>
                                            <p class="text-xs text-gray-500 mt-1"><?php echo date('M j, g:i A', strtotime($parcel['created_at'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-600 text-center py-4">No parcels found.</p>
                        <?php endif; ?>
                        <div class="mt-4 text-center">
                            <a href="parcels.php" class="text-red-600 hover:text-red-700 text-sm font-medium">
                                View All Parcels →
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Recent House Shifting -->
                <div class="bg-white rounded-lg shadow lg:col-span-1">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800">Recent House Shifting</h2>
                    </div>
                    <div class="p-6">
                        <?php if (count($recent_houseshifting) > 0): ?>
                            <div class="space-y-4">
                                <?php foreach ($recent_houseshifting as $request): ?>
                                    <div class="flex items-center justify-between p-4 border rounded-lg">
                                        <div>
                                            <h3 class="font-semibold text-sm">HS<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></h3>
                                            <p class="text-sm text-gray-600">
                                                <?php echo $request['customer_name']; ?>
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                <?php echo date('M j, Y', strtotime($request['pickup_date'])); ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <?php if ($request['assigned_at']): ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    Assigned
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    Pending
                                                </span>
                                            <?php endif; ?>
                                            <p class="text-xs text-gray-500 mt-1"><?php echo date('M j, g:i A', strtotime($request['created_at'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-600 text-center py-4">No house shifting requests found.</p>
                        <?php endif; ?>
                        <div class="mt-4 text-center">
                            <a href="houseshifting.php" class="text-red-600 hover:text-red-700 text-sm font-medium">
                                View All Requests →
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Recent Warehouse Bookings -->
                <div class="bg-white rounded-lg shadow lg:col-span-1">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800">Recent Warehouse Bookings</h2>
                    </div>
                    <div class="p-6">
                        <?php if (count($recent_warehouse) > 0): ?>
                            <div class="space-y-4">
                                <?php foreach ($recent_warehouse as $booking): ?>
                                    <div class="flex items-center justify-between p-4 border rounded-lg">
                                        <div>
                                            <h3 class="font-semibold text-sm">WB<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></h3>
                                            <p class="text-sm text-gray-600">
                                                <?php echo $booking['customer_name']; ?>
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                <?php echo ucfirst(str_replace('_', ' ', $booking['storage_type'])); ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <?php if ($booking['assigned_at']): ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    Confirmed
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    Pending
                                                </span>
                                            <?php endif; ?>
                                            <p class="text-xs text-gray-500 mt-1"><?php echo date('M j, g:i A', strtotime($booking['created_at'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-600 text-center py-4">No warehouse bookings found.</p>
                        <?php endif; ?>
                        <div class="mt-4 text-center">
                            <a href="warehouse.php" class="text-red-600 hover:text-red-700 text-sm font-medium">
                                View All Bookings →
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Online Riders Section -->
            <div class="bg-white rounded-lg shadow mt-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Online Riders</h2>
                </div>
                <div class="p-6">
                    <?php if (count($online_riders) > 0): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <?php foreach ($online_riders as $rider): ?>
                                <div class="flex items-center justify-between p-4 border rounded-lg">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center mr-3">
                                            <i class="fas fa-motorcycle text-green-600"></i>
                                        </div>
                                        <div>
                                            <h3 class="font-semibold text-sm"><?php echo $rider['first_name'] . ' ' . $rider['last_name']; ?></h3>
                                            <p class="text-sm text-gray-600"><?php echo $rider['vehicle_type'] ?? 'No vehicle'; ?></p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            <span class="w-2 h-2 bg-green-400 rounded-full mr-1"></span>
                                            Online
                                        </span>
                                        <p class="text-xs text-gray-500 mt-1"><?php echo $rider['total_deliveries']; ?> deliveries</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-600 text-center py-4">No riders online.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>

</html>