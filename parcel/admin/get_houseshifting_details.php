<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    http_response_code(403);
    exit('Access Denied');
}
include '../includes/functions.php';

$request_id = $_GET['request_id'] ?? 0;

// Get detailed house shifting information
$query = "SELECT hs.*, 
                 u.first_name as rider_first_name, u.last_name as rider_last_name, u.phone as rider_phone,
                 r.vehicle_type
          FROM house_shifting hs 
          LEFT JOIN users u ON hs.rider_id = u.id 
          LEFT JOIN riders r ON u.id = r.user_id 
          WHERE hs.id = ?";

$stmt = $db->prepare($query);
$stmt->execute([$request_id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    echo '<div class="text-center py-8 text-red-600">';
    echo '<i class="fas fa-exclamation-triangle text-4xl mb-4"></i>';
    echo '<p>House shifting request not found.</p>';
    echo '</div>';
    exit;
}
?>

<div class="space-y-6">
    <!-- Header with Request ID -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border border-blue-200">
        <div class="flex justify-between items-center">
            <div>
                <h4 class="text-lg font-semibold text-blue-800">Request ID: HS<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></h4>
                <p class="text-blue-600">
                    <?php if ($request['assigned_at']): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            Assigned
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            Pending Assignment
                        </span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="text-right">
                <p class="text-sm text-blue-600">Created: <?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></p>
                <?php if ($request['assigned_at']): ?>
                <p class="text-sm text-blue-600">Assigned: <?php echo date('M j, Y g:i A', strtotime($request['assigned_at'])); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Customer Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-user text-blue-600 mr-2"></i>
                Customer Information
            </h4>
            <div class="space-y-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Name:</label>
                    <p class="text-gray-800"><?php echo htmlspecialchars($request['customer_name']); ?></p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-600">Contact Number:</label>
                    <p class="text-gray-800"><?php echo htmlspecialchars($request['contact_number']); ?></p>
                </div>
            </div>
        </div>

        <!-- Pickup Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-map-marker-alt text-red-600 mr-2"></i>
                Pickup Information
            </h4>
            <div class="space-y-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Address:</label>
                    <p class="text-gray-800"><?php echo nl2br(htmlspecialchars($request['pickup_address'])); ?></p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-600">Date:</label>
                    <p class="text-gray-800"><?php echo date('M j, Y', strtotime($request['pickup_date'])); ?></p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-600">Time:</label>
                    <p class="text-gray-800"><?php echo date('g:i A', strtotime($request['pickup_time'])); ?></p>
                </div>
            </div>
        </div>

        <!-- Delivery Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4 md:col-span-2">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-flag-checkered text-green-600 mr-2"></i>
                Delivery Information
            </h4>
            <div class="space-y-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Address:</label>
                    <p class="text-gray-800"><?php echo nl2br(htmlspecialchars($request['delivery_address'])); ?></p>
                </div>
            </div>
        </div>

        <!-- Rider Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-motorcycle text-orange-600 mr-2"></i>
                Rider Information
            </h4>
            <div class="space-y-2">
                <?php if ($request['rider_first_name']): ?>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Name:</label>
                        <p class="text-gray-800"><?php echo $request['rider_first_name'] . ' ' . $request['rider_last_name']; ?></p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Vehicle Type:</label>
                        <p class="text-gray-800"><?php echo ucfirst($request['vehicle_type'] ?? 'Not specified'); ?></p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Phone:</label>
                        <p class="text-gray-800"><?php echo $request['rider_phone'] ?? 'N/A'; ?></p>
                    </div>
                    <?php if ($request['assigned_at']): ?>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Assigned At:</label>
                        <p class="text-gray-800"><?php echo date('M j, Y g:i A', strtotime($request['assigned_at'])); ?></p>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-gray-500 italic">No rider assigned yet</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Status Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-info-circle text-yellow-600 mr-2"></i>
                Status Information
            </h4>
            <div class="space-y-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Current Status:</label>
                    <p class="text-gray-800">
                        <?php if ($request['assigned_at']): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                Assigned to Rider
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                Waiting for Assignment
                            </span>
                        <?php endif; ?>
                    </p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-600">Request Created:</label>
                    <p class="text-gray-800"><?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></p>
                </div>
                <?php if ($request['assigned_at']): ?>
                <div>
                    <label class="text-sm font-medium text-gray-600">Rider Assigned:</label>
                    <p class="text-gray-800"><?php echo date('M j, Y g:i A', strtotime($request['assigned_at'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>