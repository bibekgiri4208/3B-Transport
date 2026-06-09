<?php 
include '../includes/auth.php';
if(!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

// Handle settings update
if(isset($_POST['update_settings'])) {
    foreach($_POST['settings'] as $key => $value) {
        $query = "UPDATE system_settings SET setting_value = ? WHERE setting_key = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$value, $key]);
    }
    $success = "Settings updated successfully!";
}

// Get current settings
$query = "SELECT * FROM system_settings";
$stmt = $db->prepare($query);
$stmt->execute();
$settings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Convert to key-value pairs
$settings_array = [];
foreach($settings as $setting) {
    $settings_array[$setting['setting_key']] = $setting['setting_value'];
}

// Get system statistics with direct database queries
function getSystemCount($db, $query, $params = []) {
    try {
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    } catch (Exception $e) {
        error_log("Error getting count: " . $e->getMessage());
        return 0;
    }
}

$total_users = getSystemCount($db, "SELECT COUNT(*) FROM users");
$total_parcels = getSystemCount($db, "SELECT COUNT(*) FROM parcels");
$total_riders = getSystemCount($db, "SELECT COUNT(*) FROM users WHERE role='rider'");
$total_customers = getSystemCount($db, "SELECT COUNT(*) FROM users WHERE role='customer'");
$pending_parcels = getSystemCount($db, "SELECT COUNT(*) FROM parcels WHERE status='pending'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Parcel Delivery System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-cog text-2xl text-red-600 mr-2"></i>
                    <span class="text-xl font-bold text-gray-800">3B Transport Admin</span>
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
            <a href="users.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-users mr-3"></i>
                Manage Users
            </a>
            <a href="parcels.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-boxes mr-3"></i>
                Parcel Deliveries
            </a>
            <a href="houseshifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-home mr-3"></i>
                House Shifting
            </a>
            <a href="warehouse.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                <i class="fas fa-warehouse mr-3"></i>
                Warehouse Bookings
            </a>
            <a href="settings.php" class="flex items-center px-6 py-3 text-gray-700 bg-red-100 border-r-4 border-red-500">
                <i class="fas fa-cogs mr-3"></i>
                Settings
            </a>
        </nav>
    </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">System Settings</h1>

            <?php if(isset($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Pricing Settings</h2>
                </div>
                <div class="p-6">
                    <form method="POST">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Base Delivery Fee (Rs)</label>
                                <input type="number" name="settings[base_delivery_fee]" step="0.01" 
                                       value="<?php echo $settings_array['base_delivery_fee'] ?? '20.00'; ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-red-500 focus:border-red-500">
                                <p class="text-xs text-gray-500 mt-1">Basic fee for all deliveries</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Price per Kilometer (Rs)</label>
                                <input type="number" name="settings[price_per_km]" step="0.01" 
                                       value="<?php echo $settings_array['price_per_km'] ?? '1.00'; ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-red-500 focus:border-red-500">
                                <p class="text-xs text-gray-500 mt-1">Charged per kilometer of distance</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Price per Kilogram (Rs)</label>
                                <input type="number" name="settings[price_per_kg]" step="0.01" 
                                       value="<?php echo $settings_array['price_per_kg'] ?? '10.00'; ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-red-500 focus:border-red-500">
                                <p class="text-xs text-gray-500 mt-1">Charged per kilogram of package weight</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Currency</label>
                                <select name="settings[currency]" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-red-500 focus:border-red-500">
                                    <option value="USD" <?php echo ($settings_array['currency'] ?? 'USD') == 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                                    <option value="NPR" <?php echo ($settings_array['currency'] ?? 'USD') == 'NPR' ? 'selected' : ''; ?>>NPR (₨)</option>
                                    <option value="INR" <?php echo ($settings_array['currency'] ?? 'USD') == 'INR' ? 'selected' : ''; ?>>INR (₹)</option>

                                </select>
                            </div>
                        </div>

                        <div class="mt-8">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Company Information</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Company Name</label>
                                    <input type="text" name="settings[company_name]" 
                                           value="<?php echo $settings_array['company_name'] ?? 'Parcel Delivery System'; ?>" 
                                           class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-red-500 focus:border-red-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Company Email</label>
                                    <input type="email" name="settings[company_email]" 
                                           value="<?php echo $settings_array['company_email'] ?? 'info@parcel.com'; ?>" 
                                           class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-red-500 focus:border-red-500">
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 flex justify-end">
                            <button type="submit" name="update_settings" class="bg-red-600 text-white px-6 py-2 rounded-md hover:bg-red-700">
                                Save Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- System Information -->
            <div class="bg-white rounded-lg shadow mt-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">System Overview</h2>
                </div>
                <div class="p-6">
                    <!-- Statistics Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <div class="flex items-center">
                                <div class="p-2 bg-blue-100 rounded-lg mr-3">
                                    <i class="fas fa-users text-blue-600"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-medium text-blue-800">Total Users</h3>
                                    <p class="text-2xl font-bold text-blue-900"><?php echo $total_users; ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                            <div class="flex items-center">
                                <div class="p-2 bg-green-100 rounded-lg mr-3">
                                    <i class="fas fa-box text-green-600"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-medium text-green-800">Total Parcels</h3>
                                    <p class="text-2xl font-bold text-green-900"><?php echo $total_parcels; ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                            <div class="flex items-center">
                                <div class="p-2 bg-purple-100 rounded-lg mr-3">
                                    <i class="fas fa-motorcycle text-purple-600"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-medium text-purple-800">Total Riders</h3>
                                    <p class="text-2xl font-bold text-purple-900"><?php echo $total_riders; ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                            <div class="flex items-center">
                                <div class="p-2 bg-orange-100 rounded-lg mr-3">
                                    <i class="fas fa-user-tie text-orange-600"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-medium text-orange-800">Total Customers</h3>
                                    <p class="text-2xl font-bold text-orange-900"><?php echo $total_customers; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-gray-800">System Information</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">PHP Version:</span>
                                    <span class="font-medium"><?php echo phpversion(); ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Database:</span>
                                    <span class="font-medium">MySQL</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Server Time:</span>
                                    <span class="font-medium"><?php echo date('Y-m-d H:i:s'); ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Pending Parcels:</span>
                                    <span class="font-medium text-orange-600"><?php echo $pending_parcels; ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-gray-800">User Distribution</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Administrators:</span>
                                    <span class="font-medium">1</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Riders:</span>
                                    <span class="font-medium"><?php echo $total_riders; ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Customers:</span>
                                    <span class="font-medium"><?php echo $total_customers; ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Active Users:</span>
                                    <span class="font-medium text-green-600"><?php echo $total_users; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow mt-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Quick Actions</h2>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <a href="users.php" class="bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition-colors text-center">
                            <i class="fas fa-users mr-2"></i>
                            Manage Users
                        </a>
                        <a href="parcels.php" class="bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition-colors text-center">
                            <i class="fas fa-boxes mr-2"></i>
                            View Parcels
                        </a>
                        <button class="bg-purple-600 text-white px-4 py-3 rounded-lg hover:bg-purple-700 transition-colors">
                            <i class="fas fa-database mr-2"></i>
                            System Backup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add confirmation for settings update
        document.addEventListener('DOMContentLoaded', function() {
            const settingsForm = document.querySelector('form[method="POST"]');
            if (settingsForm) {
                settingsForm.addEventListener('submit', function(e) {
                    if (!confirm('Are you sure you want to update the system settings? This will affect all pricing calculations.')) {
                        e.preventDefault();
                    }
                });
            }
        });
    </script>
</body>
</html>