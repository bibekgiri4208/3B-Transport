<?php
header('Content-Type: application/json');
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if(!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        getTracking();
        break;
    case 'POST':
        updateTracking();
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}

function getTracking() {
    global $db;
    
    $tracking_number = $_GET['tracking'] ?? '';
    $parcel_id = $_GET['parcel_id'] ?? 0;
    
    if($tracking_number) {
        // Get parcel by tracking number
        $query = "SELECT id FROM parcels WHERE tracking_number = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$tracking_number]);
        $parcel = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($parcel) {
            $parcel_id = $parcel['id'];
        }
    }
    
    if(!$parcel_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Parcel ID or tracking number required']);
        return;
    }
    
    // Get tracking history
    $query = "SELECT * FROM delivery_tracking WHERE parcel_id = ? ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([$parcel_id]);
    $tracking_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get current parcel status
    $query = "SELECT status, rider_id FROM parcels WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$parcel_id]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'parcel_id' => $parcel_id,
        'current_status' => $parcel['status'],
        'tracking_history' => $tracking_history
    ]);
}

function updateTracking() {
    global $db, $functions;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $parcel_id = $data['parcel_id'] ?? 0;
    $status = $data['status'] ?? '';
    $description = $data['description'] ?? '';
    $lat = $data['lat'] ?? null;
    $lng = $data['lng'] ?? null;
    
    if(!$parcel_id || !$status) {
        http_response_code(400);
        echo json_encode(['error' => 'Parcel ID and status are required']);
        return;
    }
    
    // Verify permission
    $query = "SELECT * FROM parcels WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$parcel_id]);
    $parcel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$parcel) {
        http_response_code(404);
        echo json_encode(['error' => 'Parcel not found']);
        return;
    }
    
    $can_update = false;
    
    if($_SESSION['role'] == 'admin') {
        $can_update = true;
    } elseif($_SESSION['role'] == 'rider' && $parcel['rider_id'] == $_SESSION['user_id']) {
        $can_update = true;
    }
    
    if($can_update) {
        // Update parcel status
        $update_query = "UPDATE parcels SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        
        if($status == 'picked_up') {
            $update_query = "UPDATE parcels SET status = ?, picked_up_at = CURRENT_TIMESTAMP WHERE id = ?";
        } elseif($status == 'delivered') {
            $update_query = "UPDATE parcels SET status = ?, delivered_at = CURRENT_TIMESTAMP WHERE id = ?";
        }
        
        $update_stmt = $db->prepare($update_query);
        if($update_stmt->execute([$status, $parcel_id])) {
            // Add tracking history
            $functions->addTrackingHistory($parcel_id, $status, $description, $lat, $lng);
            
            echo json_encode([
                'message' => 'Tracking updated successfully',
                'status' => $status,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update tracking']);
        }
    } else {
        http_response_code(403);
        echo json_encode(['error' => 'Permission denied']);
    }
}
?>