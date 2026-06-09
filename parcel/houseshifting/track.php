<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'customer') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$request_id = $_GET['id'] ?? '';
$request = null;

// Clean the request ID - remove "HS" prefix if present and get just the number
if ($request_id) {
    $clean_id = preg_replace('/[^0-9]/', '', $request_id);
    
    if ($clean_id) {
        // Get house shifting request details
        $query = "SELECT * FROM house_shifting WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$clean_id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Request - 3B Transport</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-shipping-fast text-2xl text-green-600 mr-2"></i>
                    <span class="text-xl font-bold text-gray-800">3B Transport - House Shifting</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo $_SESSION['first_name']; ?>!</span>
                    <a href="../index.php" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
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
                <a href="create_houseshifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-plus-circle mr-3"></i>
                    New House Shifting
                </a>
                <a href="track.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
                    <i class="fas fa-map-marker-alt mr-3"></i>
                    Track Request
                </a>
                <a href="history.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-history mr-3"></i>
                    Shifting History
                </a>
                <a href="profile.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-user mr-3"></i>
                    Profile
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Track House Shifting Request</h1>
            
            <div class="bg-white rounded-lg shadow p-6">
                <form method="GET" class="flex space-x-4 mb-6">
                    <input type="text" name="id" value="<?php echo htmlspecialchars($request_id); ?>"
                        placeholder="Enter Request ID (e.g., 1, 2, 3 or HS0001, HS0002...)"
                        class="flex-1 border border-gray-300 rounded-md px-4 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700">
                        <i class="fas fa-search mr-2"></i>Track
                    </button>
                </form>
                
                <?php if ($request_id && !$request): ?>
                    <div class="mt-4 text-red-600 bg-red-50 p-4 rounded-lg border border-red-200">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-xl mr-3"></i>
                            <div>
                                <p class="font-medium">No house shifting request found with ID: <?php echo htmlspecialchars($request_id); ?></p>
                                <p class="text-sm mt-1">Please check your Request ID and try again. Request IDs start with HS followed by numbers (e.g., HS0001).</p>
                            </div>
                        </div>
                    </div>
                <?php elseif ($request): ?>
                    <!-- Request Details -->
                    <div class="bg-white rounded-lg shadow mb-8">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="text-xl font-semibold text-gray-800">Request Details</h2>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <h3 class="text-lg font-semibold mb-4">Customer Information</h3>
                                    <div class="space-y-3">
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Request ID:</span>
                                            <span class="font-medium">HS<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Customer Name:</span>
                                            <span class="font-medium"><?php echo $request['customer_name']; ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Contact Number:</span>
                                            <span><?php echo $request['contact_number']; ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Status:</span>
                                            <span>
                                                <?php if ($request['assigned_at']): ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        Assigned
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                        Pending
                                                    </span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold mb-4">Schedule Information</h3>
                                    <div class="space-y-3">
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Pickup Date:</span>
                                            <span class="font-medium"><?php echo date('F j, Y', strtotime($request['pickup_date'])); ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Pickup Time:</span>
                                            <span><?php echo date('g:i A', strtotime($request['pickup_time'])); ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Date Created:</span>
                                            <span><?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></span>
                                        </div>
                                        <?php if ($request['assigned_at']): ?>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Assigned At:</span>
                                                <span><?php echo date('M j, Y g:i A', strtotime($request['assigned_at'])); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Address Information -->
                            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <h3 class="text-lg font-semibold mb-2">Pickup Address</h3>
                                    <p class="text-gray-700 bg-gray-50 p-3 rounded"><?php echo $request['pickup_address']; ?></p>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold mb-2">Delivery Address</h3>
                                    <p class="text-gray-700 bg-gray-50 p-3 rounded"><?php echo $request['delivery_address']; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Status Timeline -->
                    <div class="bg-white rounded-lg shadow">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="text-xl font-semibold text-gray-800">Request Status Timeline</h2>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <div class="flex items-start space-x-4">
                                    <div class="flex-shrink-0">
                                        <div class="w-3 h-3 bg-green-600 rounded-full mt-2"></div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex justify-between items-start">
                                            <h3 class="font-semibold text-gray-800">Request Created</h3>
                                            <span class="text-sm text-gray-500"><?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></span>
                                        </div>
                                        <p class="text-gray-600 mt-1">Your house shifting request has been received and is being processed.</p>
                                    </div>
                                </div>

                                <?php if ($request['assigned_at']): ?>
                                    <div class="flex items-start space-x-4">
                                        <div class="flex-shrink-0">
                                            <div class="w-3 h-3 bg-blue-600 rounded-full mt-2"></div>
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex justify-between items-start">
                                                <h3 class="font-semibold text-gray-800">Request Assigned</h3>
                                                <span class="text-sm text-gray-500"><?php echo date('M j, Y g:i A', strtotime($request['assigned_at'])); ?></span>
                                            </div>
                                            <p class="text-gray-600 mt-1">A moving team has been assigned to your request.</p>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="flex items-start space-x-4">
                                        <div class="flex-shrink-0">
                                            <div class="w-3 h-3 bg-gray-300 rounded-full mt-2"></div>
                                        </div>
                                        <div class="flex-1">
                                            <h3 class="font-semibold text-gray-800">Awaiting Assignment</h3>
                                            <p class="text-gray-600 mt-1">Your request is in queue and will be assigned to a moving team soon.</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Default State - No search performed -->
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-search text-4xl mb-4"></i>
                        <h3 class="text-lg font-semibold mb-2">Track Your House Shifting Request</h3>
                        <p>Enter your Request ID above to check the status of your house shifting request.</p>
                        <p class="text-sm mt-2">Your Request ID was provided when you created the shifting request (e.g., HS0001).</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>