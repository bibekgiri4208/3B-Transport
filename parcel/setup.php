<?php
// Setup script for initial admin creation
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to check if database connection works
function checkDatabaseConnection() {
    try {
        if (!file_exists('config/database.php')) {
            return ['success' => false, 'message' => 'Database configuration file not found.'];
        }
        
        require_once 'config/database.php';
        $database = new Database();
        $conn = $database->getConnection();
        
        if ($conn) {
            // Test if users table exists
            $stmt = $conn->query("SHOW TABLES LIKE 'users'");
            $tableExists = $stmt->rowCount() > 0;
            
            return [
                'success' => true, 
                'message' => 'Database connection successful.',
                'table_exists' => $tableExists
            ];
        }
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
    
    return ['success' => false, 'message' => 'Unknown database error.'];
}

// Handle form submission
if(isset($_POST['setup'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    
    // Check database connection first
    $dbCheck = checkDatabaseConnection();
    
    if(!$dbCheck['success']) {
        $error = $dbCheck['message'];
    } else {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $database = new Database();
        $db = $database->getConnection();
        
        try {
            // Check if admin already exists
            $checkQuery = "SELECT id FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->execute();
            
            if($checkStmt->rowCount() > 0) {
                $error = "An admin account already exists!";
            } else {
                // Create admin user
                $query = "INSERT INTO users (username, email, password, role, first_name, last_name, phone, is_active) 
                          VALUES (:username, :email, :password, 'admin', :first_name, :last_name, '+0000000000', 1)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(":username", $username);
                $stmt->bindParam(":email", $email);
                $stmt->bindParam(":password", $hashed_password);
                $stmt->bindParam(":first_name", $first_name);
                $stmt->bindParam(":last_name", $last_name);
                
                if($stmt->execute()) {
                    $success = "Admin account created successfully!";
                    
                    // Create additional default data
                    $settings_data = [
                        ['base_delivery_fee', '5.00', 'decimal'],
                        ['price_per_km', '0.50', 'decimal'],
                        ['price_per_kg', '1.00', 'decimal'],
                        ['company_name', 'Parcel Delivery System', 'string'],
                        ['company_email', 'info@parcel.com', 'string'],
                        ['currency', 'USD', 'string']
                    ];
                    
                    foreach($settings_data as $setting) {
                        $settings_query = "INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_type) 
                                          VALUES (?, ?, ?)";
                        $settings_stmt = $db->prepare($settings_query);
                        $settings_stmt->execute($setting);
                    }
                    
                } else {
                    $error = "Failed to create admin account.";
                }
            }
        } catch(PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Check if admin already exists
$admin_exists = false;
$db_status = checkDatabaseConnection();

if($db_status['success']) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        $query = "SELECT id FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $admin_exists = $stmt->rowCount() > 0;
    } catch(Exception $e) {
        // Ignore error for initial check
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Parcel Delivery System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .step {
            @apply bg-white p-4 rounded-lg border-l-4 mb-4;
        }
        .step-success {
            @apply border-green-500 bg-green-50;
        }
        .step-warning {
            @apply border-yellow-500 bg-yellow-50;
        }
        .step-error {
            @apply border-red-500 bg-red-50;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full bg-white rounded-lg shadow-md p-6">
        <div class="text-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">🚚 ParcelExpress</h1>
            <p class="text-gray-600">Initial System Setup</p>
        </div>

        <!-- Setup Steps Status -->
        <div class="mb-6">
            <h3 class="text-lg font-semibold mb-3">Setup Checklist</h3>
            
            <!-- Step 1: Database Configuration -->
            <div class="step <?php echo $db_status['success'] ? 'step-success' : 'step-error'; ?>">
                <div class="flex items-center">
                    <span class="text-xl mr-3"><?php echo $db_status['success'] ? '✅' : '❌'; ?></span>
                    <div>
                        <h4 class="font-semibold">Database Connection</h4>
                        <p class="text-sm"><?php echo $db_status['message']; ?></p>
                        <?php if(!$db_status['success']): ?>
                            <p class="text-xs mt-1">Check your config/database.php file and database credentials.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Step 2: Database Tables -->
            <?php if($db_status['success']): ?>
            <div class="step <?php echo $db_status['table_exists'] ? 'step-success' : 'step-warning'; ?>">
                <div class="flex items-center">
                    <span class="text-xl mr-3"><?php echo $db_status['table_exists'] ? '✅' : '⚠️'; ?></span>
                    <div>
                        <h4 class="font-semibold">Database Tables</h4>
                        <p class="text-sm">
                            <?php echo $db_status['table_exists'] ? 'Tables are set up correctly.' : 'Tables not found. Please import the database schema.'; ?>
                        </p>
                        <?php if(!$db_status['table_exists']): ?>
                            <p class="text-xs mt-1">
                                Run the SQL schema from database_schema.sql in your MySQL database.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Step 3: Admin Account -->
            <div class="step <?php echo $admin_exists ? 'step-success' : 'step-warning'; ?>">
                <div class="flex items-center">
                    <span class="text-xl mr-3"><?php echo $admin_exists ? '✅' : '🔧'; ?></span>
                    <div>
                        <h4 class="font-semibold">Admin Account</h4>
                        <p class="text-sm">
                            <?php echo $admin_exists ? 'Admin account exists and is active.' : 'No admin account found.'; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if(isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <strong>Error:</strong> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if(isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?php echo $success; ?>
                <p class="mt-2">
                    <a href="login.php" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 inline-block">
                        Click here to login
                    </a>
                </p>
            </div>
        <?php endif; ?>
        
        <?php if(!$admin_exists && $db_status['success'] && $db_status['table_exists'] && !isset($success)): ?>
            
            <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">
                <p>🔧 Create your first admin account to get started.</p>
            </div>
            
            <form method="POST" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">First Name *</label>
                        <input type="text" name="first_name" value="Admin" required 
                               class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Last Name *</label>
                        <input type="text" name="last_name" value="User" required 
                               class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Username *</label>
                    <input type="text" name="username" value="admin" required 
                           class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email *</label>
                    <input type="email" name="email" value="admin@parcel.com" required 
                           class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Password *</label>
                    <input type="password" name="password" value="password" required 
                           class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Default password: "password" - Change this immediately after login!</p>
                </div>
                
                <button type="submit" name="setup" 
                        class="w-full bg-blue-600 text-white py-3 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 font-semibold">
                    Create Admin Account & Setup System
                </button>
            </form>
            
        <?php elseif($admin_exists): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <p>✅ Setup complete! Admin account already exists.</p>
                <p class="mt-2">
                    <a href="login.php" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 inline-block">
                        Go to Login Page
                    </a>
                </p>
            </div>
        <?php endif; ?>
        
        <!-- Troubleshooting Section -->
        <?php if(!$db_status['success'] || !$db_status['table_exists']): ?>
        <div class="mt-6 bg-gray-100 p-4 rounded-lg">
            <h3 class="font-semibold mb-2">📋 Setup Instructions</h3>
            <ol class="list-decimal list-inside space-y-2 text-sm">
                <li><strong>Create Database:</strong> Create a MySQL database named 'parcel_delivery_system'</li>
                <li><strong>Import Schema:</strong> Run the SQL from database_schema.sql in your database</li>
                <li><strong>Configure Database:</strong> Update config/database.php with your database credentials</li>
                <li><strong>Create Admin:</strong> Use this setup page to create your first admin account</li>
            </ol>
            
            <div class="mt-4">
                <h4 class="font-semibold">Quick SQL for Manual Setup:</h4>
                <pre class="bg-gray-800 text-green-400 p-3 rounded text-xs mt-2 overflow-x-auto">
-- Run this in your MySQL database:
INSERT INTO users (username, email, password, role, first_name, last_name, phone, is_active) 
VALUES ('admin', 'admin@parcel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Admin', 'User', '+1234567890', 1);
                </pre>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>