<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    http_response_code(403);
    exit('Access Denied');
}
include '../includes/functions.php';

$request_id = $_GET['request_id'] ?? 0;

// Get detailed house shifting information - only for requests assigned to this rider
$query = "SELECT hs.*, 
                 u.first_name as rider_first_name, u.last_name as rider_last_name, u.phone as rider_phone,
                 r.vehicle_type
          FROM house_shifting hs 
          LEFT JOIN users u ON hs.rider_id = u.id 
          LEFT JOIN riders r ON u.id = r.user_id 
          WHERE hs.id = ? AND hs.rider_id = ?";

$stmt = $db->prepare($query);
$stmt->execute([$request_id, $_SESSION['user_id']]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    echo '<div class="text-center py-8 text-red-600">';
    echo '<i class="fas fa-exclamation-triangle text-4xl mb-4"></i>';
    echo '<p>House shifting request not found or you are not assigned to this request.</p>';
    echo '</div>';
    exit;
}
?>

<div class="space-y-6">
    <!-- Header with Request ID -->
    <div class="bg-gradient-to-r from-green-50 to-blue-50 p-4 rounded-lg border border-green-200">
        <div class="flex justify-between items-center">
            <div>
                <h4 class="text-lg font-semibold text-green-800">Request ID: HS<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></h4>
                <p class="text-green-600">
                    <?php
                    $status_badge_class = '';
                    $status_text = '';
                    switch ($request['status']) {
                        case 'pending':
                            $status_badge_class = 'bg-yellow-100 text-yellow-800';
                            $status_text = 'Pending';
                            break;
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
                        case 'delivered':
                            $status_badge_class = 'bg-green-100 text-green-800';
                            $status_text = 'Delivered';
                            break;
                        case 'cancelled':
                            $status_badge_class = 'bg-red-100 text-red-800';
                            $status_text = 'Cancelled';
                            break;
                        default:
                            $status_badge_class = 'bg-gray-100 text-gray-800';
                            $status_text = 'Unknown';
                    }
                    ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_badge_class; ?>">
                        <?php echo $status_text; ?>
                    </span>
                </p>
            </div>
            <div class="text-right">
                <p class="text-sm text-green-600">Created: <?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></p>
                <?php if ($request['assigned_at']): ?>
                <p class="text-sm text-green-600">Assigned: <?php echo date('M j, Y g:i A', strtotime($request['assigned_at'])); ?></p>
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

        <!-- Additional Information -->
        <div class="bg-white border border-gray-200 rounded-lg p-4 md:col-span-2">
            <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                <i class="fas fa-info-circle text-purple-600 mr-2"></i>
                Additional Information
            </h4>
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-600">Current Status:</label>
                        <p class="text-gray-800">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_badge_class; ?>">
                                <?php echo $status_text; ?>
                            </span>
                        </p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Assigned Date:</label>
                        <p class="text-gray-800"><?php echo $request['assigned_at'] ? date('M j, Y g:i A', strtotime($request['assigned_at'])) : 'Not assigned yet'; ?></p>
                    </div>
                </div>
                <?php if ($request['picked_up_at']): ?>
                <div>
                    <label class="text-sm font-medium text-gray-600">Picked Up At:</label>
                    <p class="text-gray-800"><?php echo date('M j, Y g:i A', strtotime($request['picked_up_at'])); ?></p>
                </div>
                <?php endif; ?>
                <?php if ($request['delivered_at']): ?>
                <div>
                    <label class="text-sm font-medium text-gray-600">Delivered At:</label>
                    <p class="text-gray-800"><?php echo date('M j, Y g:i A', strtotime($request['delivered_at'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="flex justify-end space-x-4 pt-6 border-t">
        <button onclick="closeDetailsModal()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-400">
            Close
        </button>
        <button onclick="openStatusModal(<?php echo $request['id']; ?>, '<?php echo $request['status']; ?>')" 
                class="bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700">
            Update Status
        </button>
    </div>
</div>