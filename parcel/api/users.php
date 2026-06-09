<?php
header('Content-Type: application/json');
require_once '../includes/auth.php';

if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['type']) && $_GET['type'] === 'riders') {
            getRidersForAssignment();
        } else {
            getUsers();
        }
        break;
    case 'POST':
        createUser();
        break;
    case 'PUT':
        updateUser();
        break;
    case 'DELETE':
        deleteUser();
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}

function getUsers()
{
    global $db;

    $role = $_GET['role'] ?? '';
    $query = "SELECT u.*, r.vehicle_type, r.is_online, r.total_deliveries,
                     CONCAT(u.first_name, ' ', u.last_name, ' - ', r.vehicle_type) as display_name
              FROM users u 
              LEFT JOIN riders r ON u.id = r.user_id 
              WHERE 1=1";

    $params = [];

    if ($role) {
        $query .= " AND u.role = ?";
        $params[] = $role;
    }

    // If specifically requesting riders, filter only riders
    if ($role === 'rider') {
        $query .= " AND r.vehicle_type IS NOT NULL";
    }

    $query .= " ORDER BY u.created_at DESC";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Remove passwords from response
    foreach ($users as &$user) {
        unset($user['password']);
        
        // For riders, ensure display_name is set even if vehicle_type is null
        if ($user['role'] === 'rider' && empty($user['display_name'])) {
            $user['display_name'] = $user['first_name'] . ' ' . $user['last_name'] . ' - No Vehicle';
        }
    }

    echo json_encode($users);
}

function getRidersForAssignment()
{
    global $db;

    $query = "SELECT u.id, u.first_name, u.last_name, r.vehicle_type,
                     CONCAT(u.first_name, ' ', u.last_name, ' - ', COALESCE(r.vehicle_type, 'No Vehicle')) as display_name
              FROM users u 
              LEFT JOIN riders r ON u.id = r.user_id 
              WHERE u.role = 'rider' AND u.is_active = 1
              ORDER BY u.first_name, u.last_name";

    $stmt = $db->prepare($query);
    $stmt->execute();
    $riders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($riders);
}

function createUser()
{
    global $db, $auth;

    $data = json_decode(file_get_contents('php://input'), true);

    $username = $data['username'];
    $email = $data['email'];
    $password = $data['password'];
    $role = $data['role'];
    $first_name = $data['first_name'];
    $last_name = $data['last_name'];
    $phone = $data['phone'];

    if ($auth->register($username, $email, $password, $role, $first_name, $last_name, $phone)) {
        http_response_code(201);
        echo json_encode(['message' => 'User created successfully']);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'User creation failed']);
    }
}

function updateUser()
{
    global $db;

    $data = json_decode(file_get_contents('php://input'), true);
    $user_id = $data['id'];
    $updates = [];
    $params = [];

    $allowed_fields = ['first_name', 'last_name', 'phone', 'is_active'];

    foreach ($allowed_fields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
        }
    }

    if (empty($updates)) {
        http_response_code(400);
        echo json_encode(['error' => 'No valid fields to update']);
        return;
    }

    $params[] = $user_id;
    $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";

    $stmt = $db->prepare($query);
    if ($stmt->execute($params)) {
        echo json_encode(['message' => 'User updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update user']);
    }
}

function deleteUser()
{
    global $db;

    $user_id = $_GET['id'] ?? 0;

    if (!$user_id) {
        http_response_code(400);
        echo json_encode(['error' => 'User ID required']);
        return;
    }

    // Prevent admin from deleting themselves
    if ($user_id == $_SESSION['user_id']) {
        http_response_code(400);
        echo json_encode(['error' => 'Cannot delete your own account']);
        return;
    }

    $query = "UPDATE users SET is_active = 0 WHERE id = ?";
    $stmt = $db->prepare($query);

    if ($stmt->execute([$user_id])) {
        echo json_encode(['message' => 'User deactivated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to deactivate user']);
    }
}
