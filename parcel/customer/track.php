<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'customer') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$tracking_number = $_GET['tracking'] ?? '';
$parcel = null;
$tracking_history = [];

if ($tracking_number) {
    // Get parcel details
    $query = "SELECT p.*, u.first_name as rider_first_name, u.last_name as rider_last_name, u.phone as rider_phone
              FROM parcels p 
              LEFT JOIN users u ON p.rider_id = u.id 
              WHERE p.tracking_number = ? AND p.customer_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$tracking_number, $_SESSION['user_id']]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($parcel) {
        // Get tracking history
        $query = "SELECT * FROM delivery_tracking WHERE parcel_id = ? ORDER BY created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute([$parcel['id']]);
        $tracking_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Parcel - Parcel Delivery System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-shipping-fast text-2xl text-blue-600 mr-2"></i>
                    <span class="text-xl font-bold text-gray-800">3B Transport - Parcel Booking</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo $_SESSION['first_name']; ?>!</span>
                    <a href="../index.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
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
                <a href="create_parcel.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-plus-circle mr-3"></i>
                    New Delivery
                </a>
                <a href="track.php" class="flex items-center px-6 py-3 text-gray-700 bg-blue-100 border-r-4 border-blue-500">
                    <i class="fas fa-map-marker-alt mr-3"></i>
                    Track Parcel
                </a>
                <a href="history.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-history mr-3"></i>
                    Delivery History
                </a>
                <a href="profile.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-user mr-3"></i>
                    Profile
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Track Parcel</h1>
            
            <div class="bg-white rounded-lg shadow p-6">
                <form method="GET" class="flex space-x-4 mb-6">
                    <input type="text" name="tracking" value="<?php echo htmlspecialchars($tracking_number); ?>"
                        placeholder="Enter Tracking Number (e.g., 1, 2, 3 or PD0001, PD0002...)"
                        class="flex-1 border border-gray-300 rounded-md px-4 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i>Track
                    </button>
                </form>
                
                <?php if ($tracking_number && !$parcel): ?>
                    <div class="mt-4 text-red-600 bg-red-50 p-4 rounded-lg border border-red-200">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-xl mr-3"></i>
                            <div>
                                <p class="font-medium">No parcel found with tracking number: <?php echo htmlspecialchars($tracking_number); ?></p>
                                <p class="text-sm mt-1">Please check your Tracking Number and try again. Tracking Numbers start with PD followed by numbers (e.g., PD0001).</p>
                            </div>
                        </div>
                    </div>
                <?php elseif ($parcel): ?>
                    <!-- Parcel Details -->
                    <div class="bg-white rounded-lg shadow mb-8">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="text-xl font-semibold text-gray-800">Parcel Details</h2>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <h3 class="text-lg font-semibold mb-4">Delivery Information</h3>
                                    <div class="space-y-3">
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Tracking Number:</span>
                                            <span class="font-medium"><?php echo $parcel['tracking_number']; ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Status:</span>
                                            <span><?php echo $functions->getParcelStatusBadge($parcel['status']); ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Receiver:</span>
                                            <span class="font-medium"><?php echo $parcel['receiver_name']; ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Receiver Phone:</span>
                                            <span><?php echo $parcel['receiver_phone']; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold mb-4">Delivery Address</h3>
                                    <p class="text-gray-700"><?php echo $parcel['delivery_address']; ?></p>

                                    <?php if ($parcel['rider_first_name']): ?>
                                        <h3 class="text-lg font-semibold mt-4 mb-2">Assigned Rider</h3>
                                        <p class="text-gray-700">
                                            <?php echo $parcel['rider_first_name'] . ' ' . $parcel['rider_last_name']; ?>
                                            <?php if ($parcel['rider_phone']): ?>
                                                <br><small class="text-gray-600">Phone: <?php echo $parcel['rider_phone']; ?></small>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tracking Timeline -->
                    <div class="bg-white rounded-lg shadow">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="text-xl font-semibold text-gray-800">Tracking History</h2>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <?php if (count($tracking_history) > 0): ?>
                                    <?php foreach ($tracking_history as $history): ?>
                                        <div class="flex items-start space-x-4">
                                            <div class="flex-shrink-0">
                                                <div class="w-3 h-3 bg-blue-600 rounded-full mt-2"></div>
                                            </div>
                                            <div class="flex-1">
                                                <div class="flex justify-between items-start">
                                                    <h3 class="font-semibold text-gray-800"><?php echo ucwords(str_replace('_', ' ', $history['status'])); ?></h3>
                                                    <span class="text-sm text-gray-500"><?php echo date('M j, Y g:i A', strtotime($history['created_at'])); ?></span>
                                                </div>
                                                <?php if ($history['description']): ?>
                                                    <p class="text-gray-600 mt-1"><?php echo $history['description']; ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-gray-600 text-center py-4">No tracking history available.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Default State - No search performed -->
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-search text-4xl mb-4"></i>
                        <h3 class="text-lg font-semibold mb-2">Track Your Parcel</h3>
                        <p>Enter your Tracking Number above to check the status of your parcel delivery.</p>
                        <p class="text-sm mt-2">Your Tracking Number was provided when you created the delivery request (e.g., PD0001).</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>