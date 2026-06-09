<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'customer') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

$success = '';
$error = '';

// Get customer profile data
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Get customer statistics
$stats_query = "SELECT 
    COUNT(*) as total_parcels,
    SUM(amount) as total_spent,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_parcels
FROM parcels 
WHERE customer_id = ?";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute([$_SESSION['user_id']]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Calculate loyalty points and rank
$total_spent = $stats['total_spent'] ?? 0;
$loyalty_points = intval($total_spent); // 1 point per rupee spent

// Define loyalty ranks and thresholds
$loyalty_ranks = [
    'bronze' => [
        'min_points' => 0,
        'max_points' => 999,
        'next_rank' => 'silver',
        'points_needed' => 1000
    ],
    'silver' => [
        'min_points' => 1000,
        'max_points' => 2499,
        'next_rank' => 'gold',
        'points_needed' => 2500
    ],
    'gold' => [
        'min_points' => 2500,
        'max_points' => 999999,
        'next_rank' => null,
        'points_needed' => 0
    ]
];

// Determine current rank
$current_rank = 'bronze';
$points_to_next_rank = 0;
$next_rank = '';

foreach ($loyalty_ranks as $rank => $details) {
    if ($loyalty_points >= $details['min_points'] && $loyalty_points <= $details['max_points']) {
        $current_rank = $rank;
        if ($details['next_rank']) {
            $next_rank = $details['next_rank'];
            $points_to_next_rank = $details['points_needed'] - $loyalty_points;
        }
        break;
    }
}

// Handle free delivery reward claim
if (isset($_POST['claim_free_delivery']) && $current_rank == 'gold') {
    // Check if user already has an active free delivery
    $check_free_delivery = "SELECT free_delivery_available FROM users WHERE id = ?";
    $check_stmt = $db->prepare($check_free_delivery);
    $check_stmt->execute([$_SESSION['user_id']]);
    $user_data = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user_data['free_delivery_available'] == 0) {
        // Grant free delivery
        $update_free_delivery = "UPDATE users SET free_delivery_available = 1 WHERE id = ?";
        $update_stmt = $db->prepare($update_free_delivery);
        if ($update_stmt->execute([$_SESSION['user_id']])) {
            $success = "🎉 Congratulations! Your next delivery will be free!";
        } else {
            $error = "Failed to claim free delivery. Please try again.";
        }
    } else {
        $error = "You already have a free delivery available!";
    }
}

// Get free delivery status
$free_delivery_query = "SELECT free_delivery_available FROM users WHERE id = ?";
$free_delivery_stmt = $db->prepare($free_delivery_query);
$free_delivery_stmt->execute([$_SESSION['user_id']]);
$free_delivery_status = $free_delivery_stmt->fetch(PDO::FETCH_ASSOC);
$has_free_delivery = $free_delivery_status['free_delivery_available'] == 1;

// Handle profile update
if (isset($_POST['update_profile'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];

    try {
        $update_query = "UPDATE users SET first_name = ?, last_name = ?, phone = ?, address = ? WHERE id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$first_name, $last_name, $phone, $address, $_SESSION['user_id']]);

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
                <a href="create_parcel.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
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
                <a href="profile.php" class="flex items-center px-6 py-3 text-gray-700 bg-blue-100 border-r-4 border-blue-500">
                    <i class="fas fa-user mr-3"></i>
                    Profile
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">My Profile</h1>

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

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Left Column -->
                <div class="space-y-6">
                    <!-- Personal Information -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Personal Information</h2>
                        <form method="POST">
                            <div class="grid grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">First Name *</label>
                                    <input type="text" name="first_name" required
                                        value="<?php echo htmlspecialchars($profile['first_name']); ?>"
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Last Name *</label>
                                    <input type="text" name="last_name" required
                                        value="<?php echo htmlspecialchars($profile['last_name']); ?>"
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700">Email</label>
                                <input type="email" value="<?php echo htmlspecialchars($profile['email']); ?>"
                                    class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100"
                                    disabled>
                                <p class="text-xs text-gray-500 mt-1">Email cannot be changed</p>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700">Phone *</label>
                                <input type="tel" name="phone" required
                                    value="<?php echo htmlspecialchars($profile['phone']); ?>"
                                    class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700">Address</label>
                                <textarea name="address" rows="3"
                                    class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($profile['address'] ?? ''); ?></textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" name="update_profile"
                                    class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">
                                    Update Profile
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Change Password -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Change Password</h2>
                        <form method="POST">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Current Password *</label>
                                    <input type="password" name="current_password" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">New Password *</label>
                                    <input type="password" name="new_password" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                    <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Confirm New Password *</label>
                                    <input type="password" name="confirm_password" required
                                        class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" name="change_password"
                                        class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">
                                        Change Password
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Account Statistics -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Account Statistics</h2>
                        <div class="space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Member Since:</span>
                                <span class="font-medium"><?php echo date('F j, Y', strtotime($profile['created_at'])); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Total Parcels Sent:</span>
                                <span class="font-medium"><?php echo $stats['total_parcels'] ?? 0; ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Delivered Parcels:</span>
                                <span class="font-medium"><?php echo $stats['delivered_parcels'] ?? 0; ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Total Spent:</span>
                                <span class="font-medium text-green-600">Rs <?php echo number_format($stats['total_spent'] ?? 0, 2); ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Loyalty Points:</span>
                                <span class="font-medium text-purple-600"><?php echo number_format($loyalty_points); ?> points</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Account Type:</span>
                                <span class="font-medium">Customer</span>
                            </div>
                        </div>
                    </div>

                    <!-- Loyalty Program -->
                    <div class="bg-gradient-to-r from-blue-500 to-purple-500 rounded-lg shadow p-6 text-white">
                        <h2 class="text-xl font-semibold mb-2">Loyalty Program</h2>
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-sm opacity-90">Current Points</p>
                                <p class="text-2xl font-bold"><?php echo number_format($loyalty_points); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm opacity-90">Level</p>
                                <p class="text-lg font-semibold capitalize"><?php echo $current_rank; ?> Member</p>
                            </div>
                        </div>
                        
                        <!-- Progress Bar -->
                        <div class="w-full bg-white bg-opacity-30 rounded-full h-2 mb-2">
                            <?php if ($current_rank == 'bronze'): ?>
                                <div class="bg-white h-2 rounded-full" style="width: <?php echo min(100, ($loyalty_points / 1000) * 100); ?>%"></div>
                            <?php elseif ($current_rank == 'silver'): ?>
                                <div class="bg-white h-2 rounded-full" style="width: <?php echo min(100, (($loyalty_points - 1000) / 1500) * 100); ?>%"></div>
                            <?php else: ?>
                                <div class="bg-white h-2 rounded-full" style="width: 100%"></div>
                            <?php endif; ?>
                        </div>
                        
                        <p class="text-sm opacity-90 mb-4">
                            <?php if ($current_rank != 'gold'): ?>
                                <?php echo number_format($points_to_next_rank); ?> points to <?php echo ucfirst($next_rank); ?> Level
                            <?php else: ?>
                                🎉 You've reached the highest level!
                            <?php endif; ?>
                        </p>

                        <!-- Rank Benefits -->
                        <div class="bg-white bg-opacity-20 rounded-lg p-3 mb-4">
                            <p class="text-sm font-semibold mb-1">Current Benefits:</p>
                            <ul class="text-xs opacity-90 space-y-1">
                                <?php if ($current_rank == 'bronze'): ?>
                                    <li>• 1 point per Rs 1 spent</li>
                                    <li>• Priority customer support</li>
                                <?php elseif ($current_rank == 'silver'): ?>
                                    <li>• 1 point per Rs 1 spent</li>
                                    <li>• Priority customer support</li>
                                    <li>• Faster delivery processing</li>
                                <?php else: ?>
                                    <li>• 1 point per Rs 1 spent</li>
                                    <li>• Priority customer support</li>
                                    <li>• Faster delivery processing</li>
                                    <li>• <strong>FREE DELIVERY REWARD!</strong></li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <?php if ($current_rank == 'gold'): ?>
                            <form method="POST">
                                <button type="submit" name="claim_free_delivery" 
                                    class="w-full bg-white text-purple-600 py-2 px-4 rounded-md font-semibold hover:bg-opacity-90 transition-colors <?php echo $has_free_delivery ? 'opacity-50 cursor-not-allowed' : ''; ?>"
                                    <?php echo $has_free_delivery ? 'disabled' : ''; ?>>
                                    <?php if ($has_free_delivery): ?>
                                        ✅ Free Delivery Available!
                                    <?php else: ?>
                                        🎁 Claim Free Delivery Reward
                                    <?php endif; ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <button onclick="showRewards()" class="w-full bg-white text-purple-600 py-2 px-4 rounded-md font-semibold hover:bg-opacity-90 transition-colors">
                                View Rewards
                            </button>
                        <?php endif; ?>
                    </div>

                    <!-- Rank Information -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Loyalty Tiers</h2>
                        <div class="space-y-4">
                            <!-- Bronze Tier -->
                            <div class="border-l-4 border-yellow-600 pl-4 <?php echo $current_rank == 'bronze' ? 'bg-yellow-50' : ''; ?> p-2 rounded">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h3 class="font-semibold text-yellow-800">Bronze Tier</h3>
                                        <p class="text-sm text-gray-600">0 - 999 points</p>
                                    </div>
                                    <?php if ($current_rank == 'bronze'): ?>
                                        <span class="bg-yellow-600 text-white px-2 py-1 rounded-full text-xs">Current</span>
                                    <?php endif; ?>
                                </div>
                                <ul class="text-xs text-gray-600 mt-1 space-y-1">
                                    <li>• 1 point per Rs 1 spent</li>
                                    <li>• Priority customer support</li>
                                </ul>
                            </div>

                            <!-- Silver Tier -->
                            <div class="border-l-4 border-gray-400 pl-4 <?php echo $current_rank == 'silver' ? 'bg-gray-50' : ''; ?> p-2 rounded">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h3 class="font-semibold text-gray-800">Silver Tier</h3>
                                        <p class="text-sm text-gray-600">1,000 - 2,499 points</p>
                                    </div>
                                    <?php if ($current_rank == 'silver'): ?>
                                        <span class="bg-gray-600 text-white px-2 py-1 rounded-full text-xs">Current</span>
                                    <?php endif; ?>
                                </div>
                                <ul class="text-xs text-gray-600 mt-1 space-y-1">
                                    <li>• All Bronze benefits</li>
                                    <li>• Faster delivery processing</li>
                                    <li>• Exclusive promotions</li>
                                </ul>
                            </div>

                            <!-- Gold Tier -->
                            <div class="border-l-4 border-yellow-400 pl-4 <?php echo $current_rank == 'gold' ? 'bg-yellow-50' : ''; ?> p-2 rounded">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h3 class="font-semibold text-yellow-800">Gold Tier</h3>
                                        <p class="text-sm text-gray-600">2,500+ points</p>
                                    </div>
                                    <?php if ($current_rank == 'gold'): ?>
                                        <span class="bg-yellow-600 text-white px-2 py-1 rounded-full text-xs">Current</span>
                                    <?php endif; ?>
                                </div>
                                <ul class="text-xs text-gray-600 mt-1 space-y-1">
                                    <li>• All Silver benefits</li>
                                    <li>• One FREE delivery reward</li>
                                    <li>• Birthday surprises</li>
                                    <li>• VIP treatment</li>
                                </ul>
                            </div>
                        </div>
                    </div>


    <!-- Rewards Modal -->
    <div id="rewardsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Available Rewards</h3>
                <button onclick="closeRewards()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="space-y-4">
                <?php if ($current_rank == 'bronze'): ?>
                    <div class="border border-yellow-200 rounded-lg p-4 bg-yellow-50">
                        <h4 class="font-semibold text-yellow-800 mb-2">Reach Silver Tier (1,000 points)</h4>
                        <ul class="text-sm text-yellow-700 space-y-1">
                            <li>• Faster delivery processing</li>
                            <li>• Exclusive promotions</li>
                            <li>• Enhanced customer support</li>
                        </ul>
                    </div>
                <?php elseif ($current_rank == 'silver'): ?>
                    <div class="border border-gray-300 rounded-lg p-4 bg-gray-50">
                        <h4 class="font-semibold text-gray-800 mb-2">Reach Gold Tier (2,500 points)</h4>
                        <ul class="text-sm text-gray-700 space-y-1">
                            <li>• <strong>ONE FREE DELIVERY</strong></li>
                            <li>• Birthday surprises</li>
                            <li>• VIP treatment</li>
                            <li>• Priority scheduling</li>
                        </ul>
                        <p class="text-xs text-gray-600 mt-2">You need <?php echo number_format($points_to_next_rank); ?> more points to reach Gold!</p>
                    </div>
                <?php endif; ?>
                
                <div class="border border-blue-200 rounded-lg p-4 bg-blue-50">
                    <h4 class="font-semibold text-blue-800 mb-2">How to Earn Points</h4>
                    <ul class="text-sm text-blue-700 space-y-1">
                        <li>• <strong>1 point for every Rs 1 spent</strong> on deliveries</li>
                        <li>• Complete deliveries successfully</li>
                        <li>• Refer friends to our service</li>
                        <li>• Leave reviews for your deliveries</li>
                    </ul>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end">
                <button onclick="closeRewards()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            // Profile form validation
            const profileForm = document.querySelector('form[method="POST"]');
            if (profileForm) {
                profileForm.addEventListener('submit', function(e) {
                    const requiredFields = this.querySelectorAll('[required]');
                    let valid = true;

                    requiredFields.forEach(field => {
                        if (!field.value.trim()) {
                            valid = false;
                            field.classList.add('border-red-500');
                        } else {
                            field.classList.remove('border-red-500');
                        }
                    });

                    // Phone number validation
                    const phoneField = this.querySelector('input[name="phone"]');
                    if (phoneField && phoneField.value.trim()) {
                        const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
                        const cleanPhone = phoneField.value.replace(/[\s\-\(\)]/g, '');
                        if (!phoneRegex.test(cleanPhone)) {
                            valid = false;
                            phoneField.classList.add('border-red-500');
                            alert('Please enter a valid phone number.');
                        }
                    }

                    if (!valid) {
                        e.preventDefault();
                        alert('Please fill in all required fields correctly.');
                    }
                });
            }

            // Password strength indicator
            const newPasswordField = document.querySelector('input[name="new_password"]');
            if (newPasswordField) {
                newPasswordField.addEventListener('input', function() {
                    const password = this.value;
                    const strengthIndicator = document.getElementById('password-strength');

                    if (!strengthIndicator) {
                        // Create strength indicator if it doesn't exist
                        const indicator = document.createElement('div');
                        indicator.id = 'password-strength';
                        indicator.className = 'text-xs mt-1';
                        this.parentNode.appendChild(indicator);
                    }

                    const indicator = document.getElementById('password-strength');
                    let strength = 0;
                    let message = '';
                    let color = 'red';

                    if (password.length >= 6) strength++;
                    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
                    if (password.match(/\d/)) strength++;
                    if (password.match(/[^a-zA-Z\d]/)) strength++;

                    switch (strength) {
                        case 0:
                        case 1:
                            message = 'Weak password';
                            color = 'red';
                            break;
                        case 2:
                            message = 'Medium password';
                            color = 'yellow';
                            break;
                        case 3:
                            message = 'Strong password';
                            color = 'green';
                            break;
                        case 4:
                            message = 'Very strong password';
                            color = 'green';
                            break;
                    }

                    indicator.innerHTML = `<span class="text-${color}-600">${message}</span>`;
                });
            }

            // Confirm password validation
            const confirmPasswordField = document.querySelector('input[name="confirm_password"]');
            if (confirmPasswordField && newPasswordField) {
                confirmPasswordField.addEventListener('input', function() {
                    if (this.value !== newPasswordField.value) {
                        this.classList.add('border-red-500');
                    } else {
                        this.classList.remove('border-red-500');
                    }
                });
            }

            // Auto-format phone number
            const phoneInput = document.querySelector('input[name="phone"]');
            if (phoneInput) {
                phoneInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    if (value.length > 0) {
                        if (value.length <= 3) {
                            value = value;
                        } else if (value.length <= 6) {
                            value = value.slice(0, 3) + '-' + value.slice(3);
                        } else {
                            value = value.slice(0, 3) + '-' + value.slice(3, 6) + '-' + value.slice(6, 10);
                        }
                    }
                    e.target.value = value;
                });
            }
        });

        // Rewards Modal Functions
        function showRewards() {
            document.getElementById('rewardsModal').classList.remove('hidden');
        }

        function closeRewards() {
            document.getElementById('rewardsModal').classList.add('hidden');
        }

        // Save preferences functionality
        function savePreferences() {
            const emailNotifications = document.querySelector('input[type="checkbox"]').checked;
            const smsNotifications = document.querySelectorAll('input[type="checkbox"]')[1].checked;
            const saveAddress = document.querySelectorAll('input[type="checkbox"]')[2].checked;

            // In a real application, you would send this to the server
            console.log('Saving preferences:', {
                emailNotifications,
                smsNotifications,
                saveAddress
            });

            alert('Preferences saved successfully!');
        }

        // Download delivery history
        function downloadHistory() {
            // In a real application, this would generate and download a PDF
            alert('Your delivery history is being prepared for download...');
        }

        // Rate service
        function rateService() {
            const rating = prompt('How would you rate our service? (1-5 stars)');
            if (rating && rating >= 1 && rating <= 5) {
                alert(`Thank you for your ${rating} star rating!`);
            }
        }

        // Refer a friend
        function referFriend() {
            const referralCode = 'PARCEL' + Math.random().toString(36).substr(2, 6).toUpperCase();
            alert(`Share this code with your friends: ${referralCode}\nThey'll get 10% off their first delivery!`);
        }

        // Contact support
        function contactSupport() {
            window.location.href = 'mailto:support@parcelexpress.com?subject=Customer Support Request';
        }
    </script>
</body>

</html>