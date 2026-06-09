<?php
// view_delivery.php - View Parcel Details for Rider
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

// Check if parcel ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: deliveries.php");
    exit;
}

$parcel_id = $_GET['id'];

// Get detailed parcel information for the specific rider
$query = "SELECT p.*, 
                 u1.first_name as customer_first_name, u1.last_name as customer_last_name, 
                 u1.phone as customer_phone, u1.email as customer_email,
                 u2.first_name as rider_first_name, u2.last_name as rider_last_name, 
                 u2.phone as rider_phone
          FROM parcels p 
          LEFT JOIN users u1 ON p.customer_id = u1.id 
          LEFT JOIN users u2 ON p.rider_id = u2.id 
          WHERE p.id = ? AND p.rider_id = ?";

$stmt = $db->prepare($query);
$stmt->execute([$parcel_id, $_SESSION['user_id']]);
$parcel = $stmt->fetch(PDO::FETCH_ASSOC);

// If parcel not found or doesn't belong to this rider, redirect
if (!$parcel) {
    header("Location: deliveries.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Delivery - Parcel Delivery System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        #map {
            height: 400px;
            width: 100%;
            border-radius: 8px;
        }
        .loading-spinner {
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3498db;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            display: inline-block;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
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
            <div class="flex items-center justify-between mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Parcel Details</h1>
                <a href="deliveries.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Deliveries
                </a>
            </div>

            <div class="space-y-6">
                <!-- Header with Tracking Number -->
                <div class="bg-gradient-to-r from-green-50 to-blue-50 p-4 rounded-lg border border-green-200">
                    <div class="flex justify-between items-center">
                        <div>
                            <h4 class="text-lg font-semibold text-green-800">Tracking Number: <?php echo $parcel['tracking_number']; ?></h4>
                            <p class="text-green-600"><?php echo $functions->getParcelStatusBadge($parcel['status']); ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-green-600">Created: <?php echo date('M j, Y g:i A', strtotime($parcel['created_at'])); ?></p>
                            <p class="text-sm text-green-600">Amount: <strong>Rs <?php echo number_format($parcel['amount'], 2); ?></strong></p>
                        </div>
                    </div>
                </div>

                <!-- Map Section -->
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-map-marked-alt text-red-600 mr-2"></i>
                        Delivery Route Map
                    </h4>
                    <div id="map">
                        <div class="flex items-center justify-center h-full">
                            <div class="text-center">
                                <div class="loading-spinner"></div>
                                <p class="text-gray-600 mt-2">Loading map...</p>
                            </div>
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
                            <div>
                                <label class="text-sm font-medium text-gray-600">Email:</label>
                                <p class="text-gray-800"><?php echo $parcel['customer_email'] ?? 'N/A'; ?></p>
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
                            <?php if (!empty($parcel['pickup_lat']) && !empty($parcel['pickup_lng'])): ?>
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
                            <?php if (!empty($parcel['delivery_lat']) && !empty($parcel['delivery_lng'])): ?>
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
                </div>

                <!-- Additional Notes -->
                <?php if (!empty($parcel['notes'])): ?>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <h4 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-sticky-note text-yellow-600 mr-2"></i>
                        Additional Notes
                    </h4>
                    <p class="text-gray-800"><?php echo nl2br(htmlspecialchars($parcel['notes'])); ?></p>
                </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="flex justify-end space-x-4 pt-6">
                    <a href="update_delivery.php?id=<?php echo $parcel['id']; ?>" 
                       class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fas fa-edit mr-2"></i>Update Delivery Status
                    </a>
                    <a href="deliveries.php" 
                       class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700">
                        <i class="fas fa-list mr-2"></i>Back to Deliveries
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize the map when the page loads
        document.addEventListener('DOMContentLoaded', function() {
            initializeMap();
        });

        function initializeMap() {
            // Check if we have coordinates for both pickup and delivery
            const pickupLat = <?php echo !empty($parcel['pickup_lat']) ? $parcel['pickup_lat'] : 'null'; ?>;
            const pickupLng = <?php echo !empty($parcel['pickup_lng']) ? $parcel['pickup_lng'] : 'null'; ?>;
            const deliveryLat = <?php echo !empty($parcel['delivery_lat']) ? $parcel['delivery_lat'] : 'null'; ?>;
            const deliveryLng = <?php echo !empty($parcel['delivery_lng']) ? $parcel['delivery_lng'] : 'null'; ?>;

            // Default center (Pokhara coordinates)
            const defaultLat = 28.2096;
            const defaultLng = 83.9856;
            const defaultZoom = 12;

            // Initialize the map
            const map = L.map('map').setView([defaultLat, defaultLng], defaultZoom);

            // Add OpenStreetMap tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Add markers if coordinates are available
            if (pickupLat && pickupLng) {
                const pickupMarker = L.marker([pickupLat, pickupLng]).addTo(map);
                pickupMarker.bindPopup(`
                    <div class="font-semibold text-red-600">
                        <i class="fas fa-map-marker-alt mr-1"></i>Pickup Location
                    </div>
                    <div class="text-sm mt-1">${<?php echo json_encode($parcel['pickup_address']); ?>}</div>
                `).openPopup();
            }

            if (deliveryLat && deliveryLng) {
                const deliveryMarker = L.marker([deliveryLat, deliveryLng]).addTo(map);
                deliveryMarker.bindPopup(`
                    <div class="font-semibold text-green-600">
                        <i class="fas fa-flag-checkered mr-1"></i>Delivery Location
                    </div>
                    <div class="text-sm mt-1">${<?php echo json_encode($parcel['delivery_address']); ?>}</div>
                `);
            }

            // If we have both locations, draw a line between them and adjust bounds
            if (pickupLat && pickupLng && deliveryLat && deliveryLng) {
                // Draw a line between pickup and delivery
                const polyline = L.polyline([
                    [pickupLat, pickupLng],
                    [deliveryLat, deliveryLng]
                ], {
                    color: 'blue',
                    weight: 4,
                    opacity: 0.7,
                    dashArray: '10, 10'
                }).addTo(map);

                // Fit map to show both markers
                const group = new L.featureGroup([
                    ...(pickupLat && pickupLng ? [L.marker([pickupLat, pickupLng])] : []),
                    ...(deliveryLat && deliveryLng ? [L.marker([deliveryLat, deliveryLng])] : [])
                ]);
                map.fitBounds(group.getBounds().pad(0.1));
            } else if (pickupLat && pickupLng) {
                // Only pickup location available
                map.setView([pickupLat, pickupLng], 14);
            } else if (deliveryLat && deliveryLng) {
                // Only delivery location available
                map.setView([deliveryLat, deliveryLng], 14);
            }

            // Add legend
            const legend = L.control({ position: 'bottomright' });
            legend.onAdd = function(map) {
                const div = L.DomUtil.create('div', 'legend bg-white p-3 rounded shadow-lg');
                div.innerHTML = `
                    <div class="font-semibold mb-2">Legend</div>
                    <div class="flex items-center mb-1">
                        <div class="w-4 h-4 bg-red-600 rounded-full mr-2"></div>
                        <span class="text-sm">Pickup Location</span>
                    </div>
                    <div class="flex items-center">
                        <div class="w-4 h-4 bg-green-600 rounded-full mr-2"></div>
                        <span class="text-sm">Delivery Location</span>
                    </div>
                `;
                return div;
            };
            legend.addTo(map);
        }
    </script>
</body>

</html>