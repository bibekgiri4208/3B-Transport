<?php
include '../includes/auth.php';
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'rider') {
    header("Location: ../login.php");
    exit;
}
include '../includes/functions.php';

// Get date filters
$month = $_GET['month'] ?? date('Y-m');
$year = $_GET['year'] ?? date('Y');

// Calculate earnings statistics
$query = "SELECT 
    COUNT(*) as total_deliveries,
    SUM(amount) as total_earnings,
    AVG(amount) as avg_earning_per_delivery,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed_deliveries,
    SUM(CASE WHEN status = 'delivered' THEN amount ELSE 0 END) as completed_earnings
FROM parcels 
WHERE rider_id = ? 
AND YEAR(created_at) = ?
AND MONTH(created_at) = ?";

$stmt = $db->prepare($query);
// Validate and parse month
$filter_month = !empty($month) ? $month : date('Y-m');
$year_part = date('Y', strtotime($filter_month));
$month_part = date('m', strtotime($filter_month));

$stmt->execute([$_SESSION['user_id'], $year_part, $month_part]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get monthly earnings for chart
$monthly_query = "SELECT 
    DATE_FORMAT(created_at, '%Y-%m') as month,
    COUNT(*) as deliveries,
    SUM(amount) as earnings
FROM parcels 
WHERE rider_id = ? 
AND status = 'delivered'
AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
GROUP BY DATE_FORMAT(created_at, '%Y-%m')
ORDER BY month DESC
LIMIT 6";

$monthly_stmt = $db->prepare($monthly_query);
$monthly_stmt->execute([$_SESSION['user_id']]);
$monthly_earnings = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent completed deliveries with earnings
$recent_query = "SELECT 
    p.tracking_number,
    p.amount,
    p.delivered_at,
    p.delivery_address,
    u.first_name as customer_first_name,
    u.last_name as customer_last_name
FROM parcels p
JOIN users u ON p.customer_id = u.id
WHERE p.rider_id = ? 
AND p.status = 'delivered'
ORDER BY p.delivered_at DESC
LIMIT 10";

$recent_stmt = $db->prepare($recent_query);
$recent_stmt->execute([$_SESSION['user_id']]);
$recent_deliveries = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings - Parcel Delivery System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            <a href="earnings.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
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

            <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center mb-6 lg:mb-8 gap-4">
                <h1 class="text-2xl lg:text-3xl font-bold text-gray-800">My Earnings</h1>

                <!-- Month Filter -->
                <form method="GET" class="flex flex-col sm:flex-row items-start sm:items-center space-y-2 sm:space-y-0 sm:space-x-4">
                    <label class="text-sm font-medium text-gray-700">Filter by Month:</label>
                    <div class="flex space-x-2">
                        <input type="month" name="month" value="<?php echo $month; ?>"
                            class="border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-green-500 focus:border-green-500 text-sm">
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 text-sm">
                            Apply
                        </button>
                    </div>
                </form>
            </div>

            <!-- Earnings Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 mb-6 lg:mb-8">
                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <div class="flex items-center">
                        <div class="p-2 lg:p-3 bg-blue-100 rounded-lg">
                            <i class="fas fa-wallet text-blue-600 text-lg lg:text-xl"></i>
                        </div>
                        <div class="ml-3 lg:ml-4">
                            <h3 class="text-xs lg:text-sm font-medium text-gray-600">Total Earnings</h3>
                            <p class="text-xl lg:text-2xl font-semibold text-gray-800">
                                Rs:<?php echo number_format($stats['total_earnings'] ?? 0, 2); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <div class="flex items-center">
                        <div class="p-2 lg:p-3 bg-green-100 rounded-lg">
                            <i class="fas fa-check-circle text-green-600 text-lg lg:text-xl"></i>
                        </div>
                        <div class="ml-3 lg:ml-4">
                            <h3 class="text-xs lg:text-sm font-medium text-gray-600">Completed</h3>
                            <p class="text-xl lg:text-2xl font-semibold text-gray-800">
                                <?php echo $stats['completed_deliveries'] ?? 0; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <div class="flex items-center">
                        <div class="p-2 lg:p-3 bg-purple-100 rounded-lg">
                            <i class="fas fa-chart-line text-purple-600 text-lg lg:text-xl"></i>
                        </div>
                        <div class="ml-3 lg:ml-4">
                            <h3 class="text-xs lg:text-sm font-medium text-gray-600">Avg per Delivery</h3>
                            <p class="text-xl lg:text-2xl font-semibold text-gray-800">
                                Rs:<?php echo number_format($stats['avg_earning_per_delivery'] ?? 0, 2); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <div class="flex items-center">
                        <div class="p-2 lg:p-3 bg-yellow-100 rounded-lg">
                            <i class="fas fa-calendar text-yellow-600 text-lg lg:text-xl"></i>
                        </div>
                        <div class="ml-3 lg:ml-4">
                            <h3 class="text-xs lg:text-sm font-medium text-gray-600">This Month</h3>
                            <p class="text-xl lg:text-2xl font-semibold text-gray-800">
                                Rs:<?php echo number_format($stats['completed_earnings'] ?? 0, 2); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
                <!-- Earnings Chart -->
                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <h2 class="text-lg lg:text-xl font-semibold text-gray-800 mb-4">Earnings Trend (Last 6 Months)</h2>
                    <div class="h-64">
                        <canvas id="earningsChart"></canvas>
                    </div>
                </div>

                <!-- Recent Earnings -->
                <div class="bg-white rounded-lg shadow p-4 lg:p-6">
                    <h2 class="text-lg lg:text-xl font-semibold text-gray-800 mb-4">Recent Completed Deliveries</h2>
                    <div class="space-y-3">
                        <?php if (count($recent_deliveries) > 0): ?>
                            <?php foreach ($recent_deliveries as $delivery): ?>
                                <div class="flex items-center justify-between p-3 border rounded-lg">
                                    <div class="flex-1 min-w-0">
                                        <h3 class="font-semibold text-gray-800 text-sm truncate"><?php echo $delivery['tracking_number']; ?></h3>
                                        <p class="text-xs text-gray-600 truncate">
                                            <?php echo $delivery['customer_first_name'] . ' ' . $delivery['customer_last_name']; ?>
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            <?php
                                            if (!empty($delivery['delivered_at'])) {
                                                echo date('M j, Y', strtotime($delivery['delivered_at']));
                                            } else {
                                                echo 'Not delivered yet';
                                            }
                                            ?>
                                        </p>
                                    </div>
                                    <div class="text-right ml-2">
                                        <p class="text-sm lg:text-lg font-bold text-green-600">Rs: <?php echo number_format($delivery['amount'], 2); ?></p>
                                        <p class="text-xs text-gray-500">Completed</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-6">
                                <i class="fas fa-money-bill-wave text-3xl text-gray-400 mb-3"></i>
                                <p class="text-gray-600 text-sm">No completed deliveries yet.</p>
                                <p class="text-xs text-gray-500 mt-1">Complete deliveries to see earnings here.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Payment Information -->
            <div class="bg-white rounded-lg shadow mt-6 lg:mt-8">
                <div class="px-4 lg:px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg lg:text-xl font-semibold text-gray-800">Payment Information</h2>
                </div>
                <div class="p-4 lg:p-6">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-base lg:text-lg font-semibold text-gray-800 mb-3 lg:mb-4">Payment Schedule</h3>
                            <div class="space-y-2 lg:space-y-3 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Payment Cycle:</span>
                                    <span class="font-medium">Weekly</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Next Payout:</span>
                                    <span class="font-medium">Every Monday</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Minimum Payout:</span>
                                    <span class="font-medium">Rs:500.00</span>
                                </div>
                            </div>
                        </div>
                        <div>
                            <h3 class="text-base lg:text-lg font-semibold text-gray-800 mb-3 lg:mb-4">Current Balance</h3>
                            <div class="bg-green-50 border border-green-200 rounded-lg p-3 lg:p-4">
                                <div class="flex justify-between items-center">
                                    <span class="text-green-800 font-semibold text-sm">Available for Payout:</span>
                                    <span class="text-xl lg:text-2xl font-bold text-green-800">
                                        Rs:<?php echo number_format($stats['completed_earnings'] ?? 0, 2); ?>
                                    </span>
                                </div>
                                <p class="text-xs lg:text-sm text-green-600 mt-2">
                                    <?php
                                    $nextMonday = date('F j, Y', strtotime('next monday'));
                                    echo "Next payout: " . $nextMonday;
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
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
                <a href="deliveries.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-list-alt mr-3"></i>
                    My Deliveries
                </a>
                <a href="house_shifting.php" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100">
                    <i class="fas fa-home mr-3"></i>
                    House Shifting
                </a>
                <a href="earnings.php" class="flex items-center px-6 py-3 text-gray-700 bg-green-100 border-r-4 border-green-500">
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

        // Earnings Chart
        const earningsCtx = document.getElementById('earningsChart').getContext('2d');
        const earningsChart = new Chart(earningsCtx, {
            type: 'line',
            data: {
                labels: [
                    <?php
                    foreach (array_reverse($monthly_earnings) as $earning) {
                        if (!empty($earning['month'])) {
                            echo "'" . date('M Y', strtotime($earning['month'] . '-01')) . "',";
                        }
                    }
                    ?>
                ],
                datasets: [{
                    label: 'Monthly Earnings (Rs)',
                    data: [
                        <?php
                        foreach (array_reverse($monthly_earnings) as $earning) {
                            if (!empty($earning['month'])) {
                                echo ($earning['earnings'] ?? 0) . ',';
                            }
                        }
                        ?>
                    ],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>
</html>