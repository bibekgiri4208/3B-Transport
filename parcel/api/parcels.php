<?php
header('Content-Type: application/json');
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getParcels();
        break;
    case 'POST':
        createParcel();
        break;
    case 'PUT':
        updateParcel();
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}

function getParcels()
{
    global $db, $auth;

    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'];
    $tracking_number = $_GET['tracking'] ?? '';
    $status = $_GET['status'] ?? '';

    if ($tracking_number) {
        // Get specific parcel by tracking number
        $query = "SELECT p.*, u1.first_name as customer_first_name, u1.last_name as customer_last_name,
                         u2.first_name as rider_first_name, u2.last_name as rider_last_name
                  FROM parcels p 
                  LEFT JOIN users u1 ON p.customer_id = u1.id 
                  LEFT JOIN users u2 ON p.rider_id = u2.id 
                  WHERE p.tracking_number = ?";

        if ($role != 'admin') {
            $query .= " AND p.customer_id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$tracking_number, $user_id]);
        } else {
            $stmt = $db->prepare($query);
            $stmt->execute([$tracking_number]);
        }

        $parcel = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($parcel) {
            // Get tracking history
            $tracking_query = "SELECT * FROM delivery_tracking WHERE parcel_id = ? ORDER BY created_at DESC";
            $tracking_stmt = $db->prepare($tracking_query);
            $tracking_stmt->execute([$parcel['id']]);
            $tracking_history = $tracking_stmt->fetchAll(PDO::FETCH_ASSOC);

            $parcel['tracking_history'] = $tracking_history;
            echo json_encode($parcel);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Parcel not found']);
        }
    } else {
        // Get parcels list with filters
        $query = "SELECT p.*, u1.first_name as customer_first_name, u1.last_name as customer_last_name,
                         u2.first_name as rider_first_name, u2.last_name as rider_last_name
                  FROM parcels p 
                  LEFT JOIN users u1 ON p.customer_id = u1.id 
                  LEFT JOIN users u2 ON p.rider_id = u2.id 
                  WHERE 1=1";

        $params = [];

        // Role-based filtering
        if ($role == 'customer') {
            $query .= " AND p.customer_id = ?";
            $params[] = $user_id;
        } elseif ($role == 'rider') {
            $query .= " AND p.rider_id = ?";
            $params[] = $user_id;
        }

        // Status filter
        if ($status) {
            $query .= " AND p.status = ?";
            $params[] = $status;
        }

        $query .= " ORDER BY p.created_at DESC";

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $parcels = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode($parcels);
    }
}

function createParcel()
{
    global $db, $functions;

    if ($_SESSION['role'] != 'customer') {
        http_response_code(403);
        echo json_encode(['error' => 'Only customers can create parcels']);
        return;
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $tracking_number = $functions->generateTrackingNumber();
    $customer_id = $_SESSION['user_id'];
    $pickup_address = $data['pickup_address'];
    $delivery_address = $data['delivery_address'];
    $receiver_name = $data['receiver_name'];
    $receiver_phone = $data['receiver_phone'];
    $package_description = $data['package_description'] ?? '';
    $package_weight = $data['package_weight'];
    $package_value = $data['package_value'] ?? 0;

    // Calculate amount
    $distance = rand(5, 50); // In real app, use Google Distance Matrix API
    $amount = $functions->calculateDeliveryFee($distance, $package_weight);

    $query = "INSERT INTO parcels (tracking_number, customer_id, pickup_address, delivery_address, 
              receiver_name, receiver_phone, package_description, package_weight, package_value, amount) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $db->prepare($query);
    if ($stmt->execute([
        $tracking_number,
        $customer_id,
        $pickup_address,
        $delivery_address,
        $receiver_name,
        $receiver_phone,
        $package_description,
        $package_weight,
        $package_value,
        $amount
    ])) {

        $parcel_id = $db->lastInsertId();
        $functions->addTrackingHistory($parcel_id, 'pending', 'Parcel created and awaiting assignment');

        http_response_code(201);
        echo json_encode([
            'message' => 'Parcel created successfully',
            'tracking_number' => $tracking_number,
            'parcel_id' => $parcel_id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create parcel']);
    }
}

function updateParcel()
{
    global $db, $functions;

    $data = json_decode(file_get_contents('php://input'), true);
    $parcel_id = $data['parcel_id'] ?? 0;
    $status = $data['status'] ?? '';
    $rider_id = $data['rider_id'] ?? null;

    if (!$parcel_id || !$status) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        return;
    }

    // Verify permission
    $query = "SELECT * FROM parcels WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$parcel_id]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$parcel) {
        http_response_code(404);
        echo json_encode(['error' => 'Parcel not found']);
        return;
    }

    $can_update = false;

    if ($_SESSION['role'] == 'admin') {
        $can_update = true;
        if ($rider_id) {
            // Assign to rider
            $update_query = "UPDATE parcels SET rider_id = ?, status = 'assigned', assigned_at = CURRENT_TIMESTAMP WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$rider_id, $parcel_id]);
            $functions->addTrackingHistory($parcel_id, 'assigned', 'Parcel assigned to rider');
        }
    } elseif ($_SESSION['role'] == 'rider' && $parcel['rider_id'] == $_SESSION['user_id']) {
        $can_update = true;
    }

    if ($can_update) {
        $update_query = "UPDATE parcels SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";

        if ($status == 'picked_up') {
            $update_query = "UPDATE parcels SET status = ?, picked_up_at = CURRENT_TIMESTAMP WHERE id = ?";
        } elseif ($status == 'delivered') {
            $update_query = "UPDATE parcels SET status = ?, delivered_at = CURRENT_TIMESTAMP WHERE id = ?";
        }

        $update_stmt = $db->prepare($update_query);
        if ($update_stmt->execute([$status, $parcel_id])) {
            $functions->addTrackingHistory($parcel_id, $status, $data['description'] ?? '');

            echo json_encode(['message' => 'Parcel updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update parcel']);
        }
    } else {
        http_response_code(403);
        echo json_encode(['error' => 'Permission denied']);
    }
}
