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
    $pickup_address = $_POST['pickup_address'];
    $delivery_address = $_POST['delivery_address'];
    $pickup_date = $_POST['pickup_date'];
    $pickup_time = $_POST['pickup_time'];

    $query = "INSERT INTO house_shifting (customer_name, contact_number, pickup_address, delivery_address, pickup_date, pickup_time) 
              VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $db->prepare($query);
    if ($stmt->execute([
        $customer_name,
        $contact_number,
        $pickup_address,
        $delivery_address,
        $pickup_date,
        $pickup_time
    ])) {
        $request_id = $db->lastInsertId();
        $formatted_id = "HS" . str_pad($request_id, 4, '0', STR_PAD_LEFT);
        $success = "House shifting request created successfully!<br>Your Request ID: <strong class='text-lg'>$formatted_id</strong><br>Use this ID to track your request.";
    } else {
        $error = "Failed to create house shifting request. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>House Shifting - 3B Transport</title>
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
                <a href="create_houseshifting.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
                    <i class="fas fa-plus-circle mr-3"></i>
                    New House Shifting
                </a>
                <a href="track.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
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
            <h1 class="text-3xl font-bold text-gray-800 mb-8">New House Shifting Request</h1>

            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-rged-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-lg shadow p-6">
                <form method="POST" class="space-y-6" id="houseShiftingForm">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Left Column -->
                        <div class="space-y-6">
                            <!-- Customer Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-user text-green-600 mr-2"></i>Customer Information
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Customer Name *</label>
                                    <input type="text" name="customer_name" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500"
                                        placeholder="Enter customer name"
                                        value="<?php echo $_POST['customer_name'] ?? ''; ?>">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Contact Number *</label>
                                    <input type="tel" name="contact_number" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Enter contact number"
                                        value="<?php echo $_POST['contact_number'] ?? ''; ?>">
                                </div>
                            </div>

                            <!-- Pickup Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-map-marker-alt text-green-600 mr-2"></i>Pickup Information
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Pickup Address *</label>
                                    <textarea name="pickup_address" rows="3" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Enter complete pickup address"><?php echo $_POST['pickup_address'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="space-y-6">
                            <!-- Delivery Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-flag-checkered text-red-600 mr-2"></i>Delivery Information
                                </h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Delivery Address *</label>
                                    <textarea name="delivery_address" rows="3" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Enter complete delivery address"><?php echo $_POST['delivery_address'] ?? ''; ?></textarea>
                                </div>
                            </div>

                            <!-- Schedule Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                    <i class="fas fa-calendar-alt text-purple-600 mr-2"></i>Schedule Information
                                </h3>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Pickup Date *</label>
                                        <input type="date" name="pickup_date" required
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                            value="<?php echo $_POST['pickup_date'] ?? ''; ?>">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Pickup Time *</label>
                                        <input type="time" name="pickup_time" required
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                            value="<?php echo $_POST['pickup_time'] ?? ''; ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Tips -->
                            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                <h4 class="font-semibold text-green-800 mb-2 flex items-center">
                                    <i class="fas fa-lightbulb mr-2"></i>Notes
                                </h4>
                                <ul class="text-sm text-green-700 space-y-1">
                                    <li>• Pack fragile items carefully</li>
                                    <li>• Label boxes by room</li>
                                    <li>• Keep essential items separate</li>
                                    <li>• Inform neighbors about moving day</li>
                                    <li>• Confirm addresses with landmarks</li>
                                    <li>• After booking is received our service provider will call you for further details</li>
                                    <li>• Price will be determined after completing the delivery</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-4 pt-6 border-t">
                        <a href="dashboard.php" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md hover:bg-gray-400 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>Cancel
                        </a>
                        <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700 transition-colors">
                            <i class="fas fa-truck-moving mr-2"></i>Create Shifting Request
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
            const dateInput = document.querySelector('input[name="pickup_date"]');
            if (dateInput) {
                const today = new Date().toISOString().split('T')[0];
                dateInput.min = today;
            }

            // Form validation
            const form = document.getElementById('houseShiftingForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (!validateForm()) {
                        e.preventDefault();
                    }
                });
            }
        });

        function validateForm() {
            const customerName = document.querySelector('input[name="customer_name"]').value.trim();
            const contactNumber = document.querySelector('input[name="contact_number"]').value.trim();
            const pickupAddress = document.querySelector('textarea[name="pickup_address"]').value.trim();
            const deliveryAddress = document.querySelector('textarea[name="delivery_address"]').value.trim();
            const pickupDate = document.querySelector('input[name="pickup_date"]').value;
            const pickupTime = document.querySelector('input[name="pickup_time"]').value;

            if (!customerName || !contactNumber || !pickupAddress || !deliveryAddress || !pickupDate || !pickupTime) {
                alert('Please fill in all required fields marked with *.');
                return false;
            }

            if (pickupAddress.toLowerCase() === deliveryAddress.toLowerCase()) {
                alert('Pickup and delivery addresses cannot be the same. Please provide different addresses.');
                return false;
            }

            const cleanPhone = contactNumber.replace(/[\s\-\(\)]/g, '');
            if (cleanPhone.length < 10) {
                alert('Please enter a valid phone number with at least 10 digits.');
                return false;
            }

            return true;
        }
    </script>
</body>

</html>