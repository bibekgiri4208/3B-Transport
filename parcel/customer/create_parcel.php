<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'customer') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$success = '';
$error = '';

if ($_POST) {
    $tracking_number = $functions->generateTrackingNumber();
    $customer_id = $_SESSION['user_id'];
    $pickup_address = $_POST['pickup_address'];
    $delivery_address = $_POST['delivery_address'];
    $receiver_name = $_POST['receiver_name'];
    $receiver_phone = $_POST['receiver_phone'];
    $package_description = $_POST['package_description'];
    $package_weight = $_POST['package_weight'];
    $package_value = $_POST['package_value'] ?? 0;
    
    // Get coordinates from hidden fields
    $pickup_lat = $_POST['pickup_lat'] ?? null;
    $pickup_lng = $_POST['pickup_lng'] ?? null;
    $delivery_lat = $_POST['delivery_lat'] ?? null;
    $delivery_lng = $_POST['delivery_lng'] ?? null;

    // Calculate distance based on coordinates if available
    if ($pickup_lat && $pickup_lng && $delivery_lat && $delivery_lng) {
        $distance = $functions->calculateDistance($pickup_lat, $pickup_lng, $delivery_lat, $delivery_lng);
    } else {
        $distance = rand(5, 50); // Fallback to random distance
    }
    
    $amount = $functions->calculateDeliveryFee($distance, $package_weight);

    $query = "INSERT INTO parcels (tracking_number, customer_id, pickup_address, delivery_address, 
              receiver_name, receiver_phone, package_description, package_weight, package_value, 
              pickup_lat, pickup_lng, delivery_lat, delivery_lng, amount) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $db->prepare($query);
    if ($stmt->execute([
        $tracking_number,
        $customer_id,
        $pickup_address,
        $delivery_address,
        $receiver_name,
        $receiver_phone,
        $package_description,
        $package_weight,
        $package_value,
        $pickup_lat,
        $pickup_lng,
        $delivery_lat,
        $delivery_lng,
        $amount
    ])) {

        $parcel_id = $db->lastInsertId();
        $functions->addTrackingHistory($parcel_id, 'pending', 'Parcel created and awaiting assignment');
        $success = "Parcel created successfully! Tracking Number: <strong>$tracking_number</strong>";

        // Clear form after successful submission
        echo '<script>setTimeout(() => document.getElementById("parcelForm").reset(), 1000);</script>';
    } else {
        $error = "Failed to create parcel. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Parcel - Parcel Delivery System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Leaflet JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- Leaflet Geocoder -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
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
                <a href="create_parcel.php" class="flex items-center px-6 py-3 text-gray-700 bg-blue-100 border-r-4 border-blue-500">
                    <i class="fas fa-plus-circle mr-3"></i>
                    New Delivery
                </a>
                <a href="track.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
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
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Create New Delivery</h1>

            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-lg shadow p-6">
                <form method="POST" class="space-y-6" id="parcelForm">
                    <!-- Hidden fields for coordinates -->
                    <input type="hidden" name="pickup_lat" id="pickup_lat">
                    <input type="hidden" name="pickup_lng" id="pickup_lng">
                    <input type="hidden" name="delivery_lat" id="delivery_lat">
                    <input type="hidden" name="delivery_lng" id="delivery_lng">
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Left Column - Address Forms -->
                        <div class="space-y-6">
                            <!-- Map Section -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-map text-green-600 mr-2"></i>Select Locations on Map
                                </h3>
                                
                                <div class="bg-gray-50 border border-gray-300 rounded-lg p-4">
                                    <div class="mb-4 flex space-x-4">
                                        <button type="button" id="setPickupBtn" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors flex items-center">
                                            <i class="fas fa-map-marker-alt mr-2"></i>Set Pickup Location
                                        </button>
                                        <button type="button" id="setDeliveryBtn" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 transition-colors flex items-center">
                                            <i class="fas fa-flag-checkered mr-2"></i>Set Delivery Location
                                        </button>
                                        <button type="button" id="clearMarkersBtn" class="bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700 transition-colors flex items-center">
                                            <i class="fas fa-trash-alt mr-2"></i>Clear Markers
                                        </button>
                                    </div>
                                    
                                    <div id="map" class="h-96 w-full rounded-lg border border-gray-300"></div>
                                    
                                    <div class="mt-4 grid grid-cols-2 gap-4">
                                        <div class="bg-blue-50 border border-blue-200 rounded p-3">
                                            <h4 class="font-semibold text-blue-800 text-sm mb-1">Pickup Location</h4>
                                            <p id="pickupLocationInfo" class="text-xs text-blue-600">Not set</p>
                                        </div>
                                        <div class="bg-green-50 border border-green-200 rounded p-3">
                                            <h4 class="font-semibold text-green-800 text-sm mb-1">Delivery Location</h4>
                                            <p id="deliveryLocationInfo" class="text-xs text-green-600">Not set</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Pickup Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-map-marker-alt text-blue-600 mr-2"></i>Pickup Information
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Pickup Address *</label>
                                    <textarea name="pickup_address" id="pickup_address" rows="3" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Enter complete pickup address including street, city, and postal code"><?php echo $_POST['pickup_address'] ?? ''; ?></textarea>
                                    <p class="text-xs text-gray-500 mt-1">You can also set this by clicking "Set Pickup Location" on the map</p>
                                </div>
                            </div>

                            <!-- Delivery Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-flag-checkered text-green-600 mr-2"></i>Delivery Information
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Delivery Address *</label>
                                    <textarea name="delivery_address" id="delivery_address" rows="3" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Enter complete delivery address including street, city, and postal code"><?php echo $_POST['delivery_address'] ?? ''; ?></textarea>
                                    <p class="text-xs text-gray-500 mt-1">You can also set this by clicking "Set Delivery Location" on the map</p>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Receiver Name *</label>
                                        <input type="text" name="receiver_name" required
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                            placeholder="Enter receiver name"
                                            value="<?php echo $_POST['receiver_name'] ?? ''; ?>">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Receiver Phone *</label>
                                        <input type="tel" name="receiver_phone" required
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                            placeholder="Enter receiver phone"
                                            value="<?php echo $_POST['receiver_phone'] ?? ''; ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- Package Details -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-box text-purple-600 mr-2"></i>Package Details
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Package Description</label>
                                    <textarea name="package_description" rows="3"
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Describe the contents of your package (e.g., Documents, Electronics, Clothing, etc.)"><?php echo $_POST['package_description'] ?? ''; ?></textarea>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Weight (kg) *</label>
                                        <input type="number" name="package_weight" step="0.1" min="0.1" required
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                            placeholder="0.0"
                                            value="<?php echo $_POST['package_weight'] ?? '1.0'; ?>">
                                        <p class="text-xs text-gray-500 mt-1">Minimum weight: 0.1 kg</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Declared Value (Rs)</label>
                                        <input type="number" name="package_value" step="0.01" min="0"
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                            placeholder="0.00"
                                            value="<?php echo $_POST['package_value'] ?? '0'; ?>">
                                        <p class="text-xs text-gray-500 mt-1">For insurance purposes</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column - Cost & Info -->
                        <div class="space-y-6">
                            <!-- Delivery Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>Delivery Guide
                                </h3>

                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                    <div class="space-y-3">
                                        <div class="flex items-start">
                                            <i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i>
                                            <div>
                                                <p class="font-medium text-blue-800">Complete Address Required</p>
                                                <p class="text-blue-600 text-sm">Please provide full addresses including street, city and postal code.</p>
                                            </div>
                                        </div>
                                        <div class="flex items-start">
                                            <i class="fas fa-clock text-orange-500 mt-1 mr-3"></i>
                                            <div>
                                                <p class="font-medium text-blue-800">Delivery Time</p>
                                                <p class="text-blue-600 text-sm">Standard delivery: 1-2 business days</p>
                                            </div>
                                        </div>
                                        <div class="flex items-start">
                                            <i class="fas fa-box text-purple-500 mt-1 mr-3"></i>
                                            <div>
                                                <p class="font-medium text-blue-800">Package Preparation</p>
                                                <p class="text-blue-600 text-sm">Ensure your package is properly sealed and labeled.</p>
                                            </div>
                                        </div>
                                        <div class="flex items-start">
                                            <i class="fas fa-map-marked-alt text-red-500 mt-1 mr-3"></i>
                                            <div>
                                                <p class="font-medium text-blue-800">Map Selection</p>
                                                <p class="text-blue-600 text-sm">Use the map to precisely select pickup and delivery locations.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Cost Estimation -->
                            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg p-4">
                                <h4 class="font-semibold text-blue-800 mb-3 flex items-center">
                                    <i class="fas fa-calculator mr-2"></i>Estimated Delivery Cost
                                </h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Base fee:</span>
                                        <span>Rs 20.00</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Distance charge:</span>
                                        <span id="distanceCharge">Rs 0.00</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Weight charge:</span>
                                        <span id="weightCharge">Rs 0.00</span>
                                    </div>
                                    <div class="border-t pt-2 mt-2">
                                        <div class="flex justify-between items-center">
                                            <span class="font-semibold text-gray-800">Total Estimate:</span>
                                            <span class="text-lg font-bold text-blue-800" id="totalEstimate">Rs 0.00</span>
                                        </div>
                                    </div>
                                </div>
                                <p class="text-xs text-blue-600 mt-2" id="distanceInfo">Set both locations to calculate distance</p>
                            </div>

                            <!-- Quick Tips -->
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <h4 class="font-semibold text-blue-800 mb-2 flex items-center">
                                    <i class="fas fa-lightbulb mr-2"></i>Quick Tips
                                </h4>
                                <ul class="text-sm text-blue-700 space-y-1">
                                    <li>• Use the map to precisely select locations</li>
                                    <li>• Use complete and accurate addresses</li>
                                    <li>• Provide receiver's current phone number</li>
                                    <li>• Accurately describe package contents</li>
                                    <li>• Measure package weight correctly</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-4 pt-6 border-t">
                        <a href="dashboard.php" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-400 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>Cancel
                        </a>
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 transition-colors">
                            <i class="fas fa-shipping-fast mr-2"></i>Create Delivery
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
    // Map variables
    let map;
    let pickupMarker = null;
    let deliveryMarker = null;
    let currentMode = null;
    let routeLine = null;

    document.addEventListener('DOMContentLoaded', function() {
        initializeMap();
        
        document.getElementById('setPickupBtn').addEventListener('click', function() {
            currentMode = 'pickup';
            document.getElementById('pickupLocationInfo').textContent = 'Click on the map to set pickup location';
        });

        document.getElementById('setDeliveryBtn').addEventListener('click', function() {
            currentMode = 'delivery';
            document.getElementById('deliveryLocationInfo').textContent = 'Click on the map to set delivery location';
        });

        document.getElementById('clearMarkersBtn').addEventListener('click', clearMarkers);

        const form = document.getElementById('parcelForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                if (!validateForm()) {
                    e.preventDefault();
                }
            });
        }

        const weightInput = document.querySelector('input[name="package_weight"]');
        if (weightInput) {
            weightInput.addEventListener('input', updateCostEstimation);
        }

        document.querySelector('input[name="receiver_phone"]').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                value = value.match(new RegExp('.{1,4}', 'g')).join('-');
            }
            e.target.value = value;
        });

        updateCostEstimation();
    });

    function initializeMap() {
        const defaultCenter = [28.2096, 83.9856];
        map = L.map('map').setView(defaultCenter, 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // Improved geocoder with better error handling
        const geocoder = L.Control.geocoder({
            defaultMarkGeocode: false,
            placeholder: 'Search for locations in Pokhara...',
            errorMessage: 'Location not found. Try another search.',
            geocoder: L.Control.Geocoder.nominatim({
                geocodingQueryParams: {
                    'countrycodes': 'np', // Limit to Nepal
                    'viewbox': '83.9,28.1,84.1,28.3', // Pokhara area
                    'bounded': 1
                }
            })
        })
        .on('markgeocode', function(e) {
            const center = e.geocode.center;
            const address = e.geocode.name;
            map.setView(center, 16);
            
            if (currentMode === 'pickup') {
                setPickupLocation(center.lat, center.lng, address);
            } else if (currentMode === 'delivery') {
                setDeliveryLocation(center.lat, center.lng, address);
            }
        })
        .addTo(map);

        // Click event for map
        map.on('click', function(e) {
            if (currentMode) {
                const { lat, lng } = e.latlng;
                
                if (currentMode === 'pickup') {
                    document.getElementById('pickupLocationInfo').textContent = 'Getting address...';
                } else {
                    document.getElementById('deliveryLocationInfo').textContent = 'Getting address...';
                }
                
                // Use a simpler approach - get address from click
                getAddressFromCoordinates(lat, lng)
                    .then(address => {
                        if (currentMode === 'pickup') {
                            setPickupLocation(lat, lng, address);
                        } else if (currentMode === 'delivery') {
                            setDeliveryLocation(lat, lng, address);
                        }
                    })
                    .catch(error => {
                        console.log('Using manual address entry');
                        // If geocoding fails, let user enter address manually
                        const manualAddress = prompt(
                            'Please enter the full address for this location:',
                            `Location near ${lat.toFixed(4)}, ${lng.toFixed(4)}`
                        );
                        
                        if (manualAddress) {
                            if (currentMode === 'pickup') {
                                setPickupLocation(lat, lng, manualAddress);
                            } else if (currentMode === 'delivery') {
                                setDeliveryLocation(lat, lng, manualAddress);
                            }
                        } else {
                            // User cancelled, reset mode
                            currentMode = null;
                            if (currentMode === 'pickup') {
                                document.getElementById('pickupLocationInfo').textContent = 'Not set';
                            } else {
                                document.getElementById('deliveryLocationInfo').textContent = 'Not set';
                            }
                        }
                    });
            }
        });
    }

    function getAddressFromCoordinates(lat, lng) {
        return new Promise((resolve, reject) => {
            // Use a more reliable endpoint
            const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=16&addressdetails=1`;
            
            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'User-Agent': 'ParcelDeliverySystem/1.0'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data && data.display_name) {
                    console.log('Address found:', data.display_name);
                    resolve(data.display_name);
                } else {
                    reject('No address found');
                }
            })
            .catch(error => {
                console.error('Geocoding failed:', error);
                reject(error);
            });
        });
    }

    function setPickupLocation(lat, lng, address) {
        if (pickupMarker) {
            map.removeLayer(pickupMarker);
        }

        pickupMarker = L.marker([lat, lng], {
            icon: L.divIcon({
                className: 'pickup-marker',
                html: '<div class="bg-blue-600 text-white p-2 rounded-full shadow-lg border-2 border-white"><i class="fas fa-map-marker-alt"></i></div>',
                iconSize: [30, 30],
                iconAnchor: [15, 30]
            })
        }).addTo(map).bindPopup('<strong>Pickup Location</strong><br>' + address);

        document.getElementById('pickup_address').value = address;
        document.getElementById('pickup_lat').value = lat;
        document.getElementById('pickup_lng').value = lng;
        document.getElementById('pickupLocationInfo').textContent = address.length > 50 ? address.substring(0, 50) + '...' : address;

        currentMode = null;
        updateRouteAndCost();
    }

    function setDeliveryLocation(lat, lng, address) {
        if (deliveryMarker) {
            map.removeLayer(deliveryMarker);
        }

        deliveryMarker = L.marker([lat, lng], {
            icon: L.divIcon({
                className: 'delivery-marker',
                html: '<div class="bg-green-600 text-white p-2 rounded-full shadow-lg border-2 border-white"><i class="fas fa-flag-checkered"></i></div>',
                iconSize: [30, 30],
                iconAnchor: [15, 30]
            })
        }).addTo(map).bindPopup('<strong>Delivery Location</strong><br>' + address);

        document.getElementById('delivery_address').value = address;
        document.getElementById('delivery_lat').value = lat;
        document.getElementById('delivery_lng').value = lng;
        document.getElementById('deliveryLocationInfo').textContent = address.length > 50 ? address.substring(0, 50) + '...' : address;

        currentMode = null;
        updateRouteAndCost();
    }

    function clearMarkers() {
        if (pickupMarker) {
            map.removeLayer(pickupMarker);
            pickupMarker = null;
        }
        if (deliveryMarker) {
            map.removeLayer(deliveryMarker);
            deliveryMarker = null;
        }
        if (routeLine) {
            map.removeLayer(routeLine);
            routeLine = null;
        }

        document.getElementById('pickup_address').value = '';
        document.getElementById('pickup_lat').value = '';
        document.getElementById('pickup_lng').value = '';
        document.getElementById('delivery_address').value = '';
        document.getElementById('delivery_lat').value = '';
        document.getElementById('delivery_lng').value = '';

        document.getElementById('pickupLocationInfo').textContent = 'Not set';
        document.getElementById('deliveryLocationInfo').textContent = 'Not set';

        updateCostEstimation();
    }

    function updateRouteAndCost() {
        if (pickupMarker && deliveryMarker) {
            const pickupLatLng = pickupMarker.getLatLng();
            const deliveryLatLng = deliveryMarker.getLatLng();

            if (routeLine) {
                map.removeLayer(routeLine);
            }

            routeLine = L.polyline([pickupLatLng, deliveryLatLng], {
                color: 'blue',
                weight: 4,
                opacity: 0.7,
                dashArray: '10, 10'
            }).addTo(map);

            const group = new L.featureGroup([pickupMarker, deliveryMarker]);
            map.fitBounds(group.getBounds().pad(0.1));

            updateCostEstimation();
        }
    }

    function updateCostEstimation() {
        const weight = parseFloat(document.querySelector('input[name="package_weight"]').value) || 1;
        const baseFee = 20.00;
        const pricePerKg = 10.00;
        
        let distanceCharge = 0;
        let distance = 0;
        let distanceInfo = 'Set both locations to calculate distance';

        if (pickupMarker && deliveryMarker) {
            const pickupLatLng = pickupMarker.getLatLng();
            const deliveryLatLng = deliveryMarker.getLatLng();
            
            distance = calculateDistance(
                pickupLatLng.lat, pickupLatLng.lng,
                deliveryLatLng.lat, deliveryLatLng.lng
            );
            
            const pricePerKm = 10.00;
            distanceCharge = distance * pricePerKm;
            distanceInfo = `Distance: ${distance.toFixed(2)} km`;
        }

        const weightCharge = weight * pricePerKg;
        const totalEstimate = baseFee + distanceCharge + weightCharge;

        document.getElementById('distanceCharge').textContent = `Rs ${distanceCharge.toFixed(2)}`;
        document.getElementById('weightCharge').textContent = `Rs ${weightCharge.toFixed(2)}`;
        document.getElementById('totalEstimate').textContent = `Rs ${totalEstimate.toFixed(2)}`;
        document.getElementById('distanceInfo').textContent = distanceInfo;
    }

    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = 
            Math.sin(dLat/2) * Math.sin(dLat/2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
            Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return R * c;
    }

    function validateForm() {
        const pickupAddress = document.querySelector('textarea[name="pickup_address"]').value.trim();
        const deliveryAddress = document.querySelector('textarea[name="delivery_address"]').value.trim();
        const receiverName = document.querySelector('input[name="receiver_name"]').value.trim();
        const receiverPhone = document.querySelector('input[name="receiver_phone"]').value.trim();
        const packageWeight = document.querySelector('input[name="package_weight"]').value;

        if (!pickupAddress || !deliveryAddress || !receiverName || !receiverPhone || !packageWeight) {
            alert('Please fill in all required fields marked with *.');
            return false;
        }

        if (pickupAddress.toLowerCase() === deliveryAddress.toLowerCase()) {
            alert('Pickup and delivery addresses cannot be the same. Please provide different addresses.');
            return false;
        }

        if (pickupAddress.length < 10) {
            alert('Please provide a more complete pickup address (minimum 10 characters).');
            return false;
        }

        if (deliveryAddress.length < 10) {
            alert('Please provide a more complete delivery address (minimum 10 characters).');
            return false;
        }

        const cleanPhone = receiverPhone.replace(/[\s\-\(\)]/g, '');
        if (cleanPhone.length < 10) {
            alert('Please enter a valid phone number with at least 10 digits.');
            return false;
        }

        const weight = parseFloat(packageWeight);
        if (weight < 0.1) {
            alert('Package weight must be at least 0.1 kg.');
            return false;
        }

        if (weight > 50) {
            alert('Package weight cannot exceed 50 kg. Please contact support for heavy packages.');
            return false;
        }

        return true;
    }
</script>

    <style>
        .pickup-marker, .delivery-marker {
            background: transparent !important;
            border: none !important;
        }
        
        .leaflet-control-geocoder {
            border: 2px solid rgba(0,0,0,0.2);
            border-radius: 4px;
        }
        
        .leaflet-control-geocoder-form input {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
    </style>
</body>

</html>