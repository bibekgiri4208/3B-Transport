<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$success = '';
$error = '';

// Get rider profile data
$query = "SELECT u.*, r.vehicle_type, r.vehicle_number, r.license_number, r.is_online,
          (SELECT COUNT(*) FROM parcels WHERE rider_id = u.id AND status = 'delivered') as total_deliveries
          FROM users u 
          LEFT JOIN riders r ON u.id = r.user_id 
          WHERE u.id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if (isset($_POST['update_profile'])) {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $vehicle_type = $_POST['vehicle_type'] ?? '';
    $vehicle_number = $_POST['vehicle_number'] ?? '';
    $license_number = $_POST['license_number'] ?? '';

    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($phone) || empty($vehicle_type) || empty($vehicle_number) || empty($license_number)) {
        $error = "All required fields must be filled!";
    } else {
        try {
            // Update users table
            $user_query = "UPDATE users SET first_name = ?, last_name = ?, phone = ?, address = ? WHERE id = ?";
            $user_stmt = $db->prepare($user_query);
            $user_stmt->execute([$first_name, $last_name, $phone, $address, $_SESSION['user_id']]);

            // Update riders table
            $rider_query = "UPDATE riders SET vehicle_type = ?, vehicle_number = ?, license_number = ? WHERE user_id = ?";
            $rider_stmt = $db->prepare($rider_query);
            $rider_stmt->execute([$vehicle_type, $vehicle_number, $license_number, $_SESSION['user_id']]);

            // Update session data
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;

            $success = "Profile updated successfully!";

            // Refresh profile data
            $stmt->execute([$_SESSION['user_id']]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = "Failed to update profile: " . $e->getMessage();
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Verify current password
    $check_query = "SELECT password FROM users WHERE id = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$_SESSION['user_id']]);
    $user = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_query = "UPDATE users SET password = ? WHERE id = ?";
                $update_stmt = $db->prepare($update_query);

                if ($update_stmt->execute([$hashed_password, $_SESSION['user_id']])) {
                    $success = "Password changed successfully!";
                } else {
                    $error = "Failed to update password.";
                }
            } else {
                $error = "New password must be at least 6 characters long.";
            }
        } else {
            $error = "New passwords do not match.";
        }
    } else {
        $error = "Current password is incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Parcel Delivery System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
    <!-- Sidebar - Hidden on mobile, show with button -->
    <div class="w-64 bg-white shadow-lg min-h-screen hidden lg:block">
        <nav class="mt-6">
            <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-tachometer-alt mr-3"></i>
                Dashboard
            </a>
            <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-list-alt mr-3"></i>
                Parcel Deliveries
            </a>
            <a href="house_shifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-home mr-3"></i>
                House Shifting
            </a>
            <a href="warehouse.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-warehouse mr-3"></i>
                Warehouse
            </a>
            <a href="earnings.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-money-bill-wave mr-3"></i>
                Earnings
            </a>
            <a href="profile.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
                <i class="fas fa-user mr-3"></i>
                Profile
            </a>
        </nav>
    </div>

        <!-- Main Content -->
        <div class="flex-1 p-4 lg:p-8">
            <!-- Mobile Menu Button -->
            <button id="mobileMenuButton" class="lg:hidden bg-green-600 text-white p-2 rounded mb-4">
                <i class="fas fa-bars"></i>
            </button>

            <h1 class="text-2xl lg:text-3xl font-bold text-gray-800 mb-6 lg:mb-8">My Profile</h1>

            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 lg:mb-6 text-sm">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 lg:mb-6 text-sm">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
                <!-- Combined Profile Information Form -->
                <div class="space-y-6">
                    <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                        <h2 class="text-lg lg:text-xl font-semibold text-gray-800 mb-4">Profile Information</h2>
                        <form method="POST">
                            <!-- Personal Information Section -->
                            <div class="mb-6">
                                <h3 class="text-md font-semibold text-gray-700 mb-3 border-b pb-2">Personal Information</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">First Name *</label>
                                        <input type="text" name="first_name" required
                                            value="<?php echo htmlspecialchars($profile['first_name']); ?>"
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Last Name *</label>
                                        <input type="text" name="last_name" required
                                            value="<?php echo htmlspecialchars($profile['last_name']); ?>"
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Email</label>
                                    <input type="email" value="<?php echo htmlspecialchars($profile['email']); ?>"
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 text-sm"
                                        disabled>
                                    <p class="text-xs text-gray-500 mt-1">Email cannot be changed</p>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Phone *</label>
                                    <input type="tel" name="phone" required
                                        value="<?php echo htmlspecialchars($profile['phone']); ?>"
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm">
                                </div>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Address</label>
                                    <textarea name="address" rows="3"
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm"><?php echo htmlspecialchars($profile['address'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <!-- Vehicle Information Section -->
                            <div class="mb-6">
                                <h3 class="text-md font-semibold text-gray-700 mb-3 border-b pb-2">Vehicle Information</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Vehicle Type *</label>
                                        <select name="vehicle_type" required
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm">
                                            <option value="">Select Vehicle Type</option>
                                            <option value="bike" <?php echo ($profile['vehicle_type'] == 'bike') ? 'selected' : ''; ?>>Bike</option>
                                            <option value="scooter" <?php echo ($profile['vehicle_type'] == 'scooter') ? 'selected' : ''; ?>>Scooter</option>
                                            <option value="van" <?php echo ($profile['vehicle_type'] == 'van') ? 'selected' : ''; ?>>Van</option>
                                            <option value="truck" <?php echo ($profile['vehicle_type'] == 'truck') ? 'selected' : ''; ?>>Truck</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Vehicle Number *</label>
                                        <input type="text" name="vehicle_number" required
                                            value="<?php echo htmlspecialchars($profile['vehicle_number'] ?? ''); ?>"
                                            class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm"
                                            placeholder="e.g., ABC123">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">License Number *</label>
                                    <input type="text" name="license_number" required
                                        value="<?php echo htmlspecialchars($profile['license_number'] ?? ''); ?>"
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm"
                                        placeholder="Driver's license number">
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" name="update_profile"
                                    class="bg-green-600 text-white px-4 lg:px-6 py-2 rounded-md hover:bg-green-700 text-sm">
                                    Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Account Statistics -->
                    <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                        <h2 class="text-lg lg:text-xl font-semibold text-gray-800 mb-4">Account Statistics</h2>
                        <div class="space-y-3 lg:space-y-4 text-sm">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Member Since:</span>
                                <span class="font-medium"><?php echo date('F j, Y', strtotime($profile['created_at'])); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Total Deliveries:</span>
                                <span class="font-medium"><?php echo $profile['total_deliveries'] ?? 0; ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Current Status:</span>
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo $profile['is_online'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                    <?php echo $profile['is_online'] ? 'Online' : 'Offline'; ?>
                                </span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Account Type:</span>
                                <span class="font-medium">Rider</span>
                            </div>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                        <h2 class="text-lg lg:text-xl font-semibold text-gray-800 mb-4">Change Password</h2>
                        <form method="POST">
                            <div class="space-y-3 lg:space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Current Password *</label>
                                    <input type="password" name="current_password" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">New Password *</label>
                                    <input type="password" name="new_password" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm">
                                    <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Confirm New Password *</label>
                                    <input type="password" name="confirm_password" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm">
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" name="change_password"
                                        class="bg-blue-600 text-white px-4 lg:px-6 py-2 rounded-md hover:bg-blue-700 text-sm">
                                        Change Password
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>


    <!-- Mobile Sidebar Modal -->
    <div id="mobileSidebar" class="fixed inset-0 bg-black bg-opacity-50 z-50 lg:hidden hidden">
        <div class="fixed inset-y-0 left-0 w-64 bg-white shadow-lg">
            <div class="p-4 flex justify-between items-center border-b">
                <span class="text-lg font-semibold">Menu</span>
                <button id="closeMobileSidebar" class="text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <nav class="mt-6">
                <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-list-alt mr-3"></i>
                    My Deliveries
                </a>
                <a href="house_shifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-home mr-3"></i>
                    House Shifting
                </a>
                <a href="earnings.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-money-bill-wave mr-3"></i>
                    Earnings
                </a>
                <a href="profile.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
                    <i class="fas fa-user mr-3"></i>
                    Profile
                </a>
            </nav>
        </div>
    </div>

    <script>
        // Mobile menu functionality
        const mobileMenuButton = document.getElementById('mobileMenuButton');
        const closeMobileSidebar = document.getElementById('closeMobileSidebar');
        const mobileSidebar = document.getElementById('mobileSidebar');

        mobileMenuButton.addEventListener('click', () => {
            mobileSidebar.classList.remove('hidden');
        });

        closeMobileSidebar.addEventListener('click', () => {
            mobileSidebar.classList.add('hidden');
        });

        mobileSidebar.addEventListener('click', (e) => {
            if (e.target === mobileSidebar) {
                mobileSidebar.classList.add('hidden');
            }
        });

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const requiredFields = form.querySelectorAll('[required]');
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
                        e.preventDefault();
                        alert('Please fill in all required fields.');
                    }
                });
            });
        });
    </script>
</body>
</html>