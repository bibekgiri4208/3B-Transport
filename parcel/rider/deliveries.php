<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

// Get all deliveries for the rider
$query = "SELECT p.*, u.first_name as customer_first_name, u.last_name as customer_last_name, u.phone as customer_phone
          FROM parcels p 
          JOIN users u ON p.customer_id = u.id 
          WHERE p.rider_id = ? 
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Deliveries - Parcel Delivery System</title>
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
            <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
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
            <a href="profile.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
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

            <h1 class="text-2xl lg:text-3xl font-bold text-gray-800 mb-6 lg:mb-8">Parcel Deliveries</h1>

            <div class="bg-white rounded-lg shadow">
                <div class="px-4 lg:px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg lg:text-xl font-semibold text-gray-800">Assigned Deliveries</h2>
                </div>
                <div class="p-4 lg:p-6">
                    <?php if (count($deliveries) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm lg:text-base">
                                <thead>
                                    <tr>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tracking #</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="hidden md:table-cell px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Receiver</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="hidden sm:table-cell px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                        <th class="hidden lg:table-cell px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                        <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($deliveries as $delivery): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 lg:px-6 py-4 whitespace-nowrap font-medium">
                                                <div class="text-xs lg:text-sm"><?php echo $delivery['tracking_number']; ?></div>
                                            </td>
                                            <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                                <div class="text-xs lg:text-sm">
                                                    <?php echo $delivery['customer_first_name'] . ' ' . $delivery['customer_last_name']; ?>
                                                </div>
                                                <div class="text-xs text-gray-500 md:hidden">
                                                    <?php echo $delivery['receiver_name']; ?>
                                                </div>
                                                <div class="text-xs text-gray-500 sm:hidden">
                                                    Rs: <?php echo number_format($delivery['amount'], 2); ?>
                                                </div>
                                                <div class="text-xs text-gray-500 lg:hidden">
                                                    <?php echo date('M j, Y', strtotime($delivery['created_at'])); ?>
                                                </div>
                                            </td>
                                            <td class="hidden md:table-cell px-3 lg:px-6 py-4 whitespace-nowrap text-xs lg:text-sm">
                                                <?php echo $delivery['receiver_name']; ?>
                                            </td>
                                            <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                                <?php echo $functions->getParcelStatusBadge($delivery['status']); ?>
                                            </td>
                                            <td class="hidden sm:table-cell px-3 lg:px-6 py-4 whitespace-nowrap text-xs lg:text-sm">
                                                Rs: <?php echo number_format($delivery['amount'], 2); ?>
                                            </td>
                                            <td class="hidden lg:table-cell px-3 lg:px-6 py-4 whitespace-nowrap text-xs lg:text-sm">
                                                <?php echo date('M j, Y', strtotime($delivery['created_at'])); ?>
                                            </td>
                                            <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                                <div class="flex flex-col sm:flex-row gap-1 sm:gap-2">
                                                    <a href="update_delivery.php?id=<?php echo $delivery['id']; ?>"
                                                        class="bg-blue-600 text-white px-2 lg:px-3 py-1 rounded text-xs lg:text-sm hover:bg-blue-700 text-center">
                                                        Update
                                                    </a>
                                                    <a href="view_delivery.php?id=<?php echo $delivery['id']; ?>"
                                                        class="bg-gray-600 text-white px-2 lg:px-3 py-1 rounded text-xs lg:text-sm hover:bg-gray-700 text-center">
                                                        View
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <i class="fas fa-box-open text-4xl text-gray-400 mb-4"></i>
                            <p class="text-gray-600">No deliveries assigned yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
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
                <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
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
                <a href="profile.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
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
    </script>
</body>
</html>