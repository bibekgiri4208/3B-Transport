<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    http_response_code(403);
    exit('Access Denied');
}
include '../includes/functions.php';

$booking_id = $_GET['booking_id'] ?? 0;

// Get detailed warehouse booking information - only for assigned rider
$query = "SELECT wb.*, 
                 u.first_name as rider_first_name, u.last_name as rider_last_name, u.phone as rider_phone,
                 r.vehicle_type
          FROM warehouse_bookings wb 
          LEFT JOIN users u ON wb.rider_id = u.id 
          LEFT JOIN riders r ON u.id = r.user_id 
          WHERE wb.id = ? AND wb.rider_id = ?";

$stmt = $db->prepare($query);
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    echo '<div class="text-center py-8 text-red-600">';
    echo '<i class="fas fa-exclamation-triangle text-4xl mb-4"></i>';
    echo '<p>Warehouse booking not found or you are not assigned to this booking.</p>';
    echo '</div>';
    exit;
}
?>

<div class="space-y-6">
    <!-- Header with Booking ID -->
    <div class="bg-gradient-to-r from-purple-50 to-indigo-50 p-4 rounded-lg border border-purple-200">
        <div class="flex justify-between items-center">
            <div>
                <h4 class="text-lg font-semibold text-purple-800">Booking ID: WB<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></h4>
                <p class="text-purple-600">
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
                </p>
            </div>
            <div class="text-right">
                <p class="text-sm text-purple-600">Created: <?php echo date('M j, Y g:i A', strtotime($booking['created_at'])); ?></p>
                <?php if ($booking['assigned_at']): ?>
                <p class="text-sm text-purple-600">Assigned: <?php echo date('M j, Y g:i A', strtotime($booking['assigned_at'])); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Customer Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-user text-blue-600 mr-2"></i>Customer Information
            </h4>
            <div class="space-y-2">
                <div><label class="text-sm font-medium text-gray-600">Name:</label><p class="text-gray-800"><?php echo htmlspecialchars($booking['customer_name']); ?></p></div>
                <div><label class="text-sm font-medium text-gray-600">Contact:</label><p class="text-gray-800"><?php echo htmlspecialchars($booking['contact_number']); ?></p></div>
                <div><label class="text-sm font-medium text-gray-600">Email:</label><p class="text-gray-800"><?php echo htmlspecialchars($booking['email']); ?></p></div>
            </div>
        </div>

        <!-- Storage Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-warehouse text-purple-600 mr-2"></i>Storage Information
            </h4>
            <div class="space-y-2">
                <div><label class="text-sm font-medium text-gray-600">Type:</label><p class="text-gray-800"><?php echo ucfirst(str_replace('_', ' ', $booking['storage_type'])); ?></p></div>
                <div><label class="text-sm font-medium text-gray-600">Volume:</label><p class="text-gray-800"><?php echo ucfirst($booking['estimated_volume']); ?></p></div>
                <div><label class="text-sm font-medium text-gray-600">Start Date:</label><p class="text-gray-800"><?php echo date('F j, Y', strtotime($booking['start_date'])); ?></p></div>
                <div><label class="text-sm font-medium text-gray-600">Duration:</label><p class="text-gray-800"><?php echo $booking['storage_duration']; ?> <?php echo $booking['storage_unit']; ?></p></div>
            </div>
        </div>

        <!-- Pickup Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4 md:col-span-2">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-map-marker-alt text-red-600 mr-2"></i>Pickup Information
            </h4>
            <div class="space-y-2">
                <div><label class="text-sm font-medium text-gray-600">Address:</label><p class="text-gray-800"><?php echo nl2br(htmlspecialchars($booking['pickup_address'])); ?></p></div>
            </div>
        </div>

        <!-- Items Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4 md:col-span-2">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-boxes text-green-600 mr-2"></i>Items Description
            </h4>
            <div class="space-y-2">
                <p class="text-gray-800"><?php echo nl2br(htmlspecialchars($booking['items_description'])); ?></p>
            </div>
        </div>

        <?php if ($booking['special_requirements']): ?>
        <div class="bg-white border border-gray-200 rounded-lg p-4 md:col-span-2">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-exclamation-circle text-yellow-600 mr-2"></i>Special Requirements
            </h4>
            <div class="space-y-2">
                <p class="text-gray-800"><?php echo nl2br(htmlspecialchars($booking['special_requirements'])); ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Action Buttons -->
    <div class="flex justify-end space-x-4 pt-6 border-t">
        <button onclick="closeDetailsModal()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-400">Close</button>
        <button onclick="openStatusModal(<?php echo $booking['id']; ?>, '<?php echo $booking['status']; ?>')" class="bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700">Update Status</button>
    </div>
</div>