<?php
class Functions {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function generateTrackingNumber($serviceType = 'parcel_delivery') {
        if ($serviceType === 'parcel_delivery') {
            // New sequential format for parcel delivery: PD0001, PD0002, etc.
            try {
                // Get the last tracking number for parcel delivery
                $query = "SELECT tracking_number FROM parcels WHERE tracking_number LIKE 'PD%' ORDER BY id DESC LIMIT 1";
                $stmt = $this->conn->prepare($query);
                $stmt->execute();
                $lastTracking = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($lastTracking && preg_match('/^PD(\d+)$/', $lastTracking['tracking_number'], $matches)) {
                    $nextNumber = intval($matches[1]) + 1;
                } else {
                    $nextNumber = 1;
                }
                
                return 'PD' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
                
            } catch (Exception $e) {
                error_log("Error generating sequential tracking number: " . $e->getMessage());
                // Fallback to old format if error occurs
                return 'PD' . date('Ymd') . strtoupper(substr(uniqid(), -6));
            }
        } else {
            // Keep existing format for other services
            return 'HS' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT); // Example for house shifting
        }
    }

    // ALL OTHER METHODS REMAIN EXACTLY THE SAME AS YOUR ORIGINAL CODE
    public function getParcelStatusBadge($status) {
        $badges = [
            'pending' => '<span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full text-xs">Pending</span>',
            'assigned' => '<span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">Assigned</span>',
            'picked_up' => '<span class="bg-purple-100 text-purple-800 px-2 py-1 rounded-full text-xs">Picked Up</span>',
            'in_transit' => '<span class="bg-orange-100 text-orange-800 px-2 py-1 rounded-full text-xs">In Transit</span>',
            'delivered' => '<span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs">Delivered</span>',
            'cancelled' => '<span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs">Cancelled</span>'
        ];
        return $badges[$status] ?? $badges['pending'];
    }

    public function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371; // Earth's radius in kilometers

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) + 
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * 
             sin($dLon/2) * sin($dLon/2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        
        return $earthRadius * $c; // Distance in kilometers
    }

    public function calculateDeliveryFee($distance, $weight) {
        try {
            $query = "SELECT setting_key, setting_value FROM system_settings 
                     WHERE setting_key IN ('base_delivery_fee', 'price_per_km', 'price_per_kg')";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $settings = [];
            while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            
            // Default values if settings not found in database
            $base_fee = floatval($settings['base_delivery_fee'] ?? 5.00);
            $price_per_km = floatval($settings['price_per_km'] ?? 0.50);
            $price_per_kg = floatval($settings['price_per_kg'] ?? 1.00);

            return $base_fee + ($distance * $price_per_km) + ($weight * $price_per_kg);
            
        } catch (Exception $e) {
            // Fallback calculation if database query fails
            error_log("Error calculating delivery fee: " . $e->getMessage());
            return 5.00 + ($distance * 0.50) + ($weight * 1.00);
        }
    }

    public function addTrackingHistory($parcel_id, $status, $description = '', $lat = null, $lng = null) {
        try {
            $query = "INSERT INTO delivery_tracking (parcel_id, status, description, location_lat, location_lng) 
                      VALUES (:parcel_id, :status, :description, :lat, :lng)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":parcel_id", $parcel_id);
            $stmt->bindParam(":status", $status);
            $stmt->bindParam(":description", $description);
            $stmt->bindParam(":lat", $lat);
            $stmt->bindParam(":lng", $lng);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error adding tracking history: " . $e->getMessage());
            return false;
        }
    }

    public function getDashboardStats($user_id, $role) {
        $stats = [];
        
        try {
            switch($role) {
                case 'admin':
                    $stats['total_parcels'] = $this->getCount("SELECT COUNT(*) FROM parcels");
                    $stats['total_customers'] = $this->getCount("SELECT COUNT(*) FROM users WHERE role='customer'");
                    $stats['total_riders'] = $this->getCount("SELECT COUNT(*) FROM users WHERE role='rider'");
                    $stats['pending_parcels'] = $this->getCount("SELECT COUNT(*) FROM parcels WHERE status='pending'");
                    break;
                    
                case 'rider':
                    $stats['total_deliveries'] = $this->getCount("SELECT COUNT(*) FROM parcels WHERE rider_id = ?", [$user_id]);
                    $stats['pending_deliveries'] = $this->getCount("SELECT COUNT(*) FROM parcels WHERE rider_id = ? AND status IN ('assigned', 'picked_up', 'in_transit')", [$user_id]);
                    $stats['completed_deliveries'] = $this->getCount("SELECT COUNT(*) FROM parcels WHERE rider_id = ? AND status='delivered'", [$user_id]);
                    break;
                    
                case 'customer':
                    $stats['total_parcels'] = $this->getCount("SELECT COUNT(*) FROM parcels WHERE customer_id = ?", [$user_id]);
                    $stats['pending_parcels'] = $this->getCount("SELECT COUNT(*) FROM parcels WHERE customer_id = ? AND status IN ('pending', 'assigned', 'picked_up', 'in_transit')", [$user_id]);
                    $stats['delivered_parcels'] = $this->getCount("SELECT COUNT(*) FROM parcels WHERE customer_id = ? AND status='delivered'", [$user_id]);
                    break;
            }
        } catch (Exception $e) {
            error_log("Error getting dashboard stats: " . $e->getMessage());
            // Return empty stats on error
            return [
                'total_parcels' => 0,
                'total_customers' => 0,
                'total_riders' => 0,
                'pending_parcels' => 0,
                'total_deliveries' => 0,
                'pending_deliveries' => 0,
                'completed_deliveries' => 0,
                'delivered_parcels' => 0
            ];
        }
        
        return $stats;
    }
    
    private function getCount($query, $params = []) {
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        } catch (Exception $e) {
            error_log("Error getting count: " . $e->getMessage());
            return 0;
        }
    }
}

// Initialize functions
$functions = new Functions($db);
?>