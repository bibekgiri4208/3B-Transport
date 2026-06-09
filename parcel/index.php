<?php include 'includes/auth.php'; ?>
<?php 
// Only redirect non-customer roles to their dashboards
if($auth->isLoggedIn() && $_SESSION['role'] !== 'customer') { 
    $auth->redirectBasedOnRole(); 
} 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>3B Transport</title>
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
                    <span class="text-xl font-bold text-gray-800">3B Transport</span>
                </div>
                <div class="flex items-center space-x-4">
                    <?php if ($auth->isLoggedIn()): ?>
                        <span class="text-gray-700">Welcome, <?php echo $_SESSION['first_name']; ?>!</span>
                        <a href="logout.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
                            <i class="fas fa-sign-out-alt mr-2"></i>Logout
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="text-gray-600 hover:text-blue-600">Login</a>
                        <a href="register.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-blue-600 to-purple-700 text-white py-20">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-5xl font-bold mb-6">Fast & Reliable Parcel Delivery</h1>
            <p class="text-xl mb-8 max-w-3xl mx-auto">Your trusted partner for all delivery, moving, and storage needs. Experience seamless logistics with 3B Transport.</p>
            <div class="flex justify-center space-x-4">
                <?php if (!$auth->isLoggedIn()): ?>
                    <a href="register.php" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100">
                        Get Started
                    </a>
                    <a href="#features" class="border-2 border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-white hover:text-blue-600">
                        Learn More
                    </a>
                <?php else: ?>
                    <?php if ($_SESSION['role'] === 'customer'): ?>
                        <a href="customer/create_parcel.php" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100">
                            Create Delivery
                        </a>
                        <a href="customer/track.php" class="border-2 border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-white hover:text-blue-600">
                            Track Parcel
                        </a>
                    <?php else: ?>
                        <a href="<?php echo $_SESSION['role'] === 'rider' ? 'rider/dashboard.php' : 'admin/dashboard.php'; ?>" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100">
                            Go to Dashboard
                        </a>
                        <a href="#services" class="border-2 border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-white hover:text-blue-600">
                            Our Services
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Our Services Section -->
    <section id="services" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-4">Our Services</h2>
            <p class="text-gray-600 text-center mb-12 max-w-2xl mx-auto">
                Comprehensive logistics solutions tailored to meet all your delivery, shifting and storage needs. 
                
            </p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Parcel Delivery Service -->
                <div class="bg-gradient-to-br from-blue-50 to-indigo-100 rounded-xl p-8 shadow-lg hover:shadow-xl transition-all duration-300 border border-blue-200">
                    <div class="bg-blue-600 w-16 h-16 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-box text-white text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-800 mb-4">Parcel Delivery</h3>
                    <p class="text-gray-600 mb-6">
                        Fast and reliable parcel delivery service for all your packages. 
                        We ensure safe and timely delivery with professional handling.
                    </p>
                    <ul class="space-y-3 mb-6">
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-blue-500 mr-3"></i>
                            Fast delivery service
                        </li>
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-blue-500 mr-3"></i>
                            Package tracking
                        </li>
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-blue-500 mr-3"></i>
                            Secure handling & insurance
                        </li>
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-blue-500 mr-3"></i>
                            Multiple size & weight options
                        </li>
                    </ul>
                    <div class="bg-blue-600 text-white text-center py-3 px-6 rounded-lg font-semibold hover:bg-blue-700 transition-colors cursor-pointer" onclick="redirectToService('delivery')">
                        Book Delivery
                    </div>
                </div>

                <!-- House Shifting Service -->
                <div class="bg-gradient-to-br from-green-50 to-emerald-100 rounded-xl p-8 shadow-lg hover:shadow-xl transition-all duration-300 border border-green-200">
                    <div class="bg-green-600 w-16 h-16 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-home text-white text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-800 mb-4">House Shifting</h3>
                    <p class="text-gray-600 mb-6">
                        Stress-free house relocation services. We handle your belongings 
                        with care, ensuring a smooth transition to your new home.
                    </p>
                    <ul class="space-y-3 mb-6">
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-green-500 mr-3"></i>
                            Furniture packing & unpacking
                        </li>
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-green-500 mr-3"></i>
                            Professional moving team
                        </li>
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-green-500 mr-3"></i>
                            Vehicle transportation
                        </li>
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-green-500 mr-3"></i>
                            Insurance coverage for belongings
                        </li>
                    </ul>
                    <div class="bg-green-600 text-white text-center py-3 px-6 rounded-lg font-semibold hover:bg-green-700 transition-colors cursor-pointer" onclick="redirectToService('moving')">
                        Plan Your Move
                    </div>
                </div>

                <!-- Warehouse Storage Service -->
                <div class="bg-gradient-to-br from-purple-50 to-pink-100 rounded-xl p-8 shadow-lg hover:shadow-xl transition-all duration-300 border border-purple-200">
                    <div class="bg-purple-600 w-16 h-16 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-warehouse text-white text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-800 mb-4">Warehouse Storage</h3>
                    <p class="text-gray-600 mb-6">
                        Secure and affordable storage solutions for your belongings, 
                        inventory, or seasonal items. Climate-controlled facilities with 24/7 security.
                    </p>
                    <ul class="space-y-3 mb-6">
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-purple-500 mr-3"></i>
                            Climate-controlled units
                        </li>
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-purple-500 mr-3"></i>
                            24/7 security monitoring
                        </li>
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-purple-500 mr-3"></i>
                            Flexible rental periods
                        </li>
                        <li class="flex items-center text-gray-700">
                            <i class="fas fa-check-circle text-purple-500 mr-3"></i>
                            Easy access & retrieval
                        </li>
                    </ul>
                    <div class="bg-purple-600 text-white text-center py-3 px-6 rounded-lg font-semibold hover:bg-purple-700 transition-colors cursor-pointer" onclick="redirectToService('storage')">
                        Reserve Storage
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-12">Why Choose Our Delivery System?</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center p-6">
                    <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-map-marker-alt text-blue-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Tracking</h3>
                    <p class="text-gray-600">Track your parcels</p>
                </div>
                <div class="text-center p-6">
                    <div class="bg-green-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-bolt text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Fast Delivery</h3>
                    <p class="text-gray-600">Quick and efficient delivery services with trained riders</p>
                </div>
                <div class="text-center p-6">
                    <div class="bg-purple-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shield-alt text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Secure & Safe</h3>
                    <p class="text-gray-600">Your parcels are handled with care and security</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How it Works -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-12">How It Works</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="text-center">
                    <div class="bg-white rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-4 shadow-lg">
                        <span class="text-2xl font-bold text-blue-600">1</span>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Create Shipment</h3>
                    <p class="text-gray-600">Enter pickup and delivery details</p>
                </div>
                <div class="text-center">
                    <div class="bg-white rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-4 shadow-lg">
                        <span class="text-2xl font-bold text-blue-600">2</span>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Assign Rider</h3>
                    <p class="text-gray-600">System assigns the best available rider</p>
                </div>
                <div class="text-center">
                    <div class="bg-white rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-4 shadow-lg">
                        <span class="text-2xl font-bold text-blue-600">3</span>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Track parcel</h3>
                    <p class="text-gray-600">Monitor every updates about your parcel</p>
                </div>
                <div class="text-center">
                    <div class="bg-white rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-4 shadow-lg">
                        <span class="text-2xl font-bold text-blue-600">4</span>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Receive Delivery</h3>
                    <p class="text-gray-600">Get instant delivery confirmation</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Service Benefits -->
    <section class="py-20 bg-gradient-to-r from-blue-600 to-purple-700 text-white">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-12">Comprehensive Service Benefits</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="text-center p-6">
                    <i class="fas fa-truck text-4xl mb-4 text-yellow-300"></i>
                    <h3 class="text-xl font-semibold mb-3">Nationwide Coverage</h3>
                    <p class="text-blue-100">Service available across major cities and towns</p>
                </div>
                <div class="text-center p-6">
                    <i class="fas fa-clock text-4xl mb-4 text-yellow-300"></i>
                    <h3 class="text-xl font-semibold mb-3">24/7 Support</h3>
                    <p class="text-blue-100">Round-the-clock customer service and support</p>
                </div>
                <div class="text-center p-6">
                    <i class="fas fa-shield-alt text-4xl mb-4 text-yellow-300"></i>
                    <h3 class="text-xl font-semibold mb-3">Fully Insured</h3>
                    <p class="text-blue-100">All services come with comprehensive insurance</p>
                </div>
                <div class="text-center p-6">
                    <i class="fas fa-money-bill-wave text-4xl mb-4 text-yellow-300"></i>
                    <h3 class="text-xl font-semibold mb-3">Competitive Pricing</h3>
                    <p class="text-blue-100">Affordable rates without compromising quality</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; 2025 3B Transport. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Smooth scroll for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Service buttons redirect logic
        function redirectToService(serviceType) {
            <?php if ($auth->isLoggedIn()): ?>
                // If logged in, redirect based on role
                <?php if ($_SESSION['role'] === 'customer'): ?>
                    if (serviceType === 'delivery') {
                        window.location.href = 'customer/create_parcel.php';
                    } else if (serviceType === 'moving') {
                        window.location.href = 'houseshifting/dashboard.php';
                    } else if (serviceType === 'storage') {
                        window.location.href = 'warehouse/dashboard.php'; // Update this later for warehouse
                    }
                <?php else: ?>
                    window.location.href = '<?php echo $_SESSION['role'] === 'rider' ? 'rider/dashboard.php' : 'admin/dashboard.php'; ?>';
                <?php endif; ?>
            <?php else: ?>
                // If not logged in, redirect to registration
                window.location.href = 'register.php';
            <?php endif; ?>
        }

        // Attach click events to service buttons
        document.querySelectorAll('.bg-blue-600, .bg-green-600, .bg-purple-600').forEach(button => {
            if (button.textContent.includes('Book') || button.textContent.includes('Plan') || button.textContent.includes('Reserve')) {
                button.addEventListener('click', function() {
                    const serviceType = this.textContent.includes('Book') ? 'delivery' : 
                                      this.textContent.includes('Plan') ? 'moving' : 'storage';
                    redirectToService(serviceType);
                });
            }
        });
    </script>
</body>
</html>