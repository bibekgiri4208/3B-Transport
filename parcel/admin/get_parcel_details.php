<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    http_response_code(403);
    exit('Access Denied');
}
include '../includes/functions.php';

$parcel_id = $_GET['parcel_id'] ?? 0;

// Get detailed parcel information
$query = "SELECT p.*, 
                 u1.first_name as customer_first_name, u1.last_name as customer_last_name, u1.phone as customer_phone,
                 u2.first_name as rider_first_name, u2.last_name as rider_last_name, u2.phone as rider_phone,
                 r.vehicle_type
          FROM parcels p 
          LEFT JOIN users u1 ON p.customer_id = u1.id 
          LEFT JOIN users u2 ON p.rider_id = u2.id 
          LEFT JOIN riders r ON u2.id = r.user_id 
          WHERE p.id = ?";

$stmt = $db->prepare($query);
$stmt->execute([$parcel_id]);
$parcel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$parcel) {
    echo '<div class="text-center py-8 text-red-600">';
    echo '<i class="fas fa-exclamation-triangle text-4xl mb-4"></i>';
    echo '<p>Parcel not found.</p>';
    echo '</div>';
    exit;
}
?>

<div class="space-y-6">
    <!-- Header with Tracking Number -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border border-blue-200">
        <div class="flex justify-between items-center">
            <div>
                <h4 class="text-lg font-semibold text-blue-800">Tracking Number: <?php echo $parcel['tracking_number']; ?></h4>
                <p class="text-blue-600"><?php echo $functions->getParcelStatusBadge($parcel['status']); ?></p>
            </div>
            <div class="text-right">
                <p class="text-sm text-blue-600">Created: <?php echo date('M j, Y g:i A', strtotime($parcel['created_at'])); ?></p>
                <p class="text-sm text-blue-600">Amount: <strong>Rs <?php echo number_format($parcel['amount'], 2); ?></strong></p>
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
                    <p class="text-gray-800"><?php echo $parcel['customer_first_name'] . ' ' . $parcel['customer_last_name']; ?></p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-600">Phone:</label>
                    <p class="text-gray-800"><?php echo $parcel['customer_phone'] ?? 'N/A'; ?></p>
                </div>
            </div>
        </div>

        <!-- Receiver Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-user-check text-green-600 mr-2"></i>
                Receiver Information
            </h4>
            <div class="space-y-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Name:</label>
                    <p class="text-gray-800"><?php echo htmlspecialchars($parcel['receiver_name']); ?></p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-600">Phone:</label>
                    <p class="text-gray-800"><?php echo htmlspecialchars($parcel['receiver_phone']); ?></p>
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
                    <p class="text-gray-800"><?php echo nl2br(htmlspecialchars($parcel['pickup_address'])); ?></p>
                </div>
                <?php if ($parcel['pickup_lat'] && $parcel['pickup_lng']): ?>
                <div>
                    <label class="text-sm font-medium text-gray-600">Coordinates:</label>
                    <p class="text-gray-800 text-sm"><?php echo $parcel['pickup_lat']; ?>, <?php echo $parcel['pickup_lng']; ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Delivery Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-flag-checkered text-green-600 mr-2"></i>
                Delivery Information
            </h4>
            <div class="space-y-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Address:</label>
                    <p class="text-gray-800"><?php echo nl2br(htmlspecialchars($parcel['delivery_address'])); ?></p>
                </div>
                <?php if ($parcel['delivery_lat'] && $parcel['delivery_lng']): ?>
                <div>
                    <label class="text-sm font-medium text-gray-600">Coordinates:</label>
                    <p class="text-gray-800 text-sm"><?php echo $parcel['delivery_lat']; ?>, <?php echo $parcel['delivery_lng']; ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Package Details -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-box text-purple-600 mr-2"></i>
                Package Details
            </h4>
            <div class="space-y-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Description:</label>
                    <p class="text-gray-800"><?php echo htmlspecialchars($parcel['package_description'] ?: 'No description provided'); ?></p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-600">Weight:</label>
                        <p class="text-gray-800"><?php echo $parcel['package_weight']; ?> kg</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Value:</label>
                        <p class="text-gray-800">Rs <?php echo number_format($parcel['package_value'], 2); ?></p>
                    </div>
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
                <?php if ($parcel['rider_first_name']): ?>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Name:</label>
                        <p class="text-gray-800"><?php echo $parcel['rider_first_name'] . ' ' . $parcel['rider_last_name']; ?></p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Vehicle Type:</label>
                        <p class="text-gray-800"><?php echo ucfirst($parcel['vehicle_type'] ?? 'Not specified'); ?></p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Phone:</label>
                        <p class="text-gray-800"><?php echo $parcel['rider_phone'] ?? 'N/A'; ?></p>
                    </div>
                    <?php if ($parcel['assigned_at']): ?>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Assigned At:</label>
                        <p class="text-gray-800"><?php echo date('M j, Y g:i A', strtotime($parcel['assigned_at'])); ?></p>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-gray-500 italic">No rider assigned yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>