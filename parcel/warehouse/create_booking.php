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
    $customer_name = $_POST['customer_name'];
    $contact_number = $_POST['contact_number'];
    $email = $_POST['email'];
    $pickup_address = $_POST['pickup_address'];
    $storage_type = $_POST['storage_type'];
    $items_description = $_POST['items_description'];
    $estimated_volume = $_POST['estimated_volume'];
    $storage_duration = $_POST['storage_duration'];
    $storage_unit = $_POST['storage_unit'];
    $start_date = $_POST['start_date'];
    $special_requirements = $_POST['special_requirements'] ?? '';

    $query = "INSERT INTO warehouse_bookings (customer_name, contact_number, email, pickup_address, storage_type, items_description, estimated_volume, storage_duration, storage_unit, start_date, special_requirements) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $db->prepare($query);
    if ($stmt->execute([
        $customer_name,
        $contact_number,
        $email,
        $pickup_address,
        $storage_type,
        $items_description,
        $estimated_volume,
        $storage_duration,
        $storage_unit,
        $start_date,
        $special_requirements
    ])) {
        $booking_id = $db->lastInsertId();
        $formatted_id = "WB" . str_pad($booking_id, 4, '0', STR_PAD_LEFT);
        $success = "Warehouse booking created successfully!<br>Your Booking ID: <strong class='text-lg'>$formatted_id</strong><br>Use this ID to track your booking.";
    } else {
        $error = "Failed to create warehouse booking. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Warehouse Booking - 3B Transport</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-warehouse text-2xl text-purple-600 mr-2"></i>
                    <span class="text-xl font-bold text-gray-800">3B Transport - Warehouse Booking</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo $_SESSION['first_name']; ?>!</span>
                    <a href="../index.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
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
                <a href="create_booking.php" class="flex items-center px-6 py-3 text-gray-700 bg-purple-100 border-r-4 border-purple-500">
                    <i class="fas fa-plus-circle mr-3"></i>
                    New Booking
                </a>
                <a href="track_booking.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-map-marker-alt mr-3"></i>
                    Track Booking
                </a>
                <a href="history.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-history mr-3"></i>
                    Booking History
                </a>
                <a href="profile.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-user mr-3"></i>
                    Profile
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">New Warehouse Booking</h1>

            <?php if ($success): ?>
                <div class="bg-purple-100 border border-purple-400 text-purple-700 px-4 py-3 rounded mb-6">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-lg shadow p-6">
                <form method="POST" class="space-y-6" id="bookingForm">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Left Column -->
                        <div class="space-y-6">
                            <!-- Customer Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-user text-purple-600 mr-2"></i>Customer Information
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Customer Name *</label>
                                    <input type="text" name="customer_name" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                        placeholder="Enter customer name"
                                        value="<?php echo $_POST['customer_name'] ?? ''; ?>">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Contact Number *</label>
                                    <input type="tel" name="contact_number" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                        placeholder="Enter contact number"
                                        value="<?php echo $_POST['contact_number'] ?? ''; ?>">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                                    <input type="email" name="email" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                        placeholder="Enter email address"
                                        value="<?php echo $_POST['email'] ?? ''; ?>">
                                </div>
                            </div>

                            <!-- Pickup Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-map-marker-alt text-purple-600 mr-2"></i>Pickup Information
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Pickup Address *</label>
                                    <textarea name="pickup_address" rows="3" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                        placeholder="Enter complete pickup address"><?php echo $_POST['pickup_address'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="space-y-6">
                            <!-- Storage Details -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-boxes text-purple-600 mr-2"></i>Storage Details
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Storage Type *</label>
                                    <select name="storage_type" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                                        <option value="">Select storage type</option>
                                        <option value="short_term" <?php echo ($_POST['storage_type'] ?? '') == 'short_term' ? 'selected' : ''; ?>>Short Term Storage</option>
                                        <option value="long_term" <?php echo ($_POST['storage_type'] ?? '') == 'long_term' ? 'selected' : ''; ?>>Long Term Storage</option>
                                        <option value="seasonal" <?php echo ($_POST['storage_type'] ?? '') == 'seasonal' ? 'selected' : ''; ?>>Seasonal Storage</option>
                                        <option value="business" <?php echo ($_POST['storage_type'] ?? '') == 'business' ? 'selected' : ''; ?>>Business Inventory</option>
                                        <option value="document" <?php echo ($_POST['storage_type'] ?? '') == 'document' ? 'selected' : ''; ?>>Document Storage</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Estimated Volume *</label>
                                    <select name="estimated_volume" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                                        <option value="">Select volume</option>
                                        <option value="small" <?php echo ($_POST['estimated_volume'] ?? '') == 'small' ? 'selected' : ''; ?>>Small (1-10 boxes)</option>
                                        <option value="medium" <?php echo ($_POST['estimated_volume'] ?? '') == 'medium' ? 'selected' : ''; ?>>Medium (11-30 boxes)</option>
                                        <option value="large" <?php echo ($_POST['estimated_volume'] ?? '') == 'large' ? 'selected' : ''; ?>>Large (31-50 boxes)</option>
                                        <option value="xlarge" <?php echo ($_POST['estimated_volume'] ?? '') == 'xlarge' ? 'selected' : ''; ?>>Extra Large (50+ boxes)</option>
                                        <option value="room" <?php echo ($_POST['estimated_volume'] ?? '') == 'room' ? 'selected' : ''; ?>>Room-sized (furniture & appliances)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Duration Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-calendar-alt text-purple-600 mr-2"></i>Storage Duration
                                </h3>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Start Date *</label>
                                        <input type="date" name="start_date" required
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                            value="<?php echo $_POST['start_date'] ?? ''; ?>">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Storage Duration *</label>
                                        <div class="flex space-x-2">
                                            <input type="number" name="storage_duration" required min="1" max="365"
                                                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                                placeholder="Duration"
                                                value="<?php echo $_POST['storage_duration'] ?? ''; ?>">
                                            <select name="storage_unit" required
                                                class="mt-1 block w-32 border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                                                <option value="days" <?php echo ($_POST['storage_unit'] ?? '') == 'days' ? 'selected' : ''; ?>>Days</option>
                                                <option value="months" <?php echo ($_POST['storage_unit'] ?? '') == 'months' ? 'selected' : ''; ?>>Months</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Items Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-list-alt text-purple-600 mr-2"></i>Items Information
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Items Description *</label>
                                    <textarea name="items_description" rows="4" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                        placeholder="Describe the items you want to store (e.g., furniture, documents, electronics, clothing, etc.)"><?php echo $_POST['items_description'] ?? ''; ?></textarea>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Special Requirements</label>
                                    <textarea name="special_requirements" rows="3"
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                        placeholder="Any special handling requirements, temperature control, fragile items, etc."><?php echo $_POST['special_requirements'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Tips -->
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                        <h4 class="font-semibold text-purple-800 mb-2 flex items-center">
                            <i class="fas fa-lightbulb mr-2"></i>Storage Tips & Notes
                        </h4>
                        <ul class="text-sm text-purple-700 space-y-1">
                            <li>• Label all boxes clearly with contents and room destination</li>
                            <li>• Pack fragile items with bubble wrap or packing paper</li>
                            <li>• Use waterproof containers for important documents and electronics</li>
                            <li>• Create an inventory list of all stored items</li>
                            <li>• Keep essential items easily accessible</li>
                            <li>• Our team will contact you within 24 hours to confirm pickup details</li>
                            <li>• Climate-controlled storage available for sensitive items</li>
                            <li>• Insurance options available for valuable items</li>
                        </ul>
                    </div>

                    <div class="flex justify-end space-x-4 pt-6 border-t">
                        <a href="dashboard.php" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-400 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>Cancel
                        </a>
                        <button type="submit" class="bg-purple-600 text-white px-6 py-2 rounded-md hover:bg-purple-700 transition-colors">
                            <i class="fas fa-warehouse mr-2"></i>Book Storage
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Phone number formatting
            const phoneInput = document.querySelector('input[name="contact_number"]');
            if (phoneInput) {
                phoneInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    if (value.length > 0) {
                        value = value.match(new RegExp('.{1,4}', 'g')).join('-');
                    }
                    e.target.value = value;
                });
            }

            // Set minimum date to today
            const dateInput = document.querySelector('input[name="start_date"]');
            if (dateInput) {
                const today = new Date().toISOString().split('T')[0];
                dateInput.min = today;
            }

            // Duration validation based on unit
            const durationInput = document.querySelector('input[name="storage_duration"]');
            const unitSelect = document.querySelector('select[name="storage_unit"]');
            
            if (durationInput && unitSelect) {
                unitSelect.addEventListener('change', function() {
                    if (this.value === 'days') {
                        durationInput.max = 365;
                        durationInput.placeholder = '1-365 days';
                    } else {
                        durationInput.max = 36;
                        durationInput.placeholder = '1-36 months';
                    }
                });
            }

            // Form validation
            const form = document.getElementById('bookingForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (!validateForm()) {
                        e.preventDefault();
                    }
                });
            }
        });

        function validateForm() {
            const requiredFields = document.querySelectorAll('[required]');
            let valid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.classList.add('border-red-500');
                } else {
                    field.classList.remove('border-red-500');
                }
            });

            if (!valid) {
                alert('Please fill in all required fields marked with *.');
                return false;
            }

            const email = document.querySelector('input[name="email"]').value;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Please enter a valid email address.');
                return false;
            }

            const duration = document.querySelector('input[name="storage_duration"]').value;
            const unit = document.querySelector('select[name="storage_unit"]').value;
            
            if (unit === 'days' && (duration < 1 || duration > 365)) {
                alert('Please enter a duration between 1 and 365 days.');
                return false;
            }
            
            if (unit === 'months' && (duration < 1 || duration > 36)) {
                alert('Please enter a duration between 1 and 36 months.');
                return false;
            }

            return true;
        }
    </script>
</body>
</html>