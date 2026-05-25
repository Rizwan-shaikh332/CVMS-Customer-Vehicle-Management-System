<?php
/**
 * Database Helper Functions
 */

class QueryBuilder {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get all users
     */
    public function getAllUsers($search = '', $limit = 20, $offset = 0) {
        $query = "SELECT * FROM users";
        
        if (!empty($search)) {
            $search = '%' . $search . '%';
            $query .= " WHERE name LIKE ? OR mobile LIKE ? OR username LIKE ?";
            $stmt = $this->db->prepare($query . " LIMIT ? OFFSET ?");
            $stmt->bind_param("sssii", $search, $search, $search, $limit, $offset);
        } else {
            $stmt = $this->db->prepare($query . " LIMIT ? OFFSET ?");
            $stmt->bind_param("ii", $limit, $offset);
        }
        
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Count total users
     */
    public function countUsers($search = '') {
        if (!empty($search)) {
            $search = '%' . $search . '%';
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM users WHERE name LIKE ? OR mobile LIKE ? OR username LIKE ?");
            $stmt->bind_param("sss", $search, $search, $search);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM users");
        }
        
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['count'];
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($userId) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * Add new user
     */
    public function addUser($data) {
        require_once __DIR__ . '/auth.php';
        
        $hashedPassword = Auth::hashPassword($data['password']);
        $stmt = $this->db->prepare("
            INSERT INTO users (name, mobile, alternate_mobile, address, username, password, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->bind_param(
            "ssssss",
            $data['name'],
            $data['mobile'],
            $data['alternate_mobile'],
            $data['address'],
            $data['username'],
            $hashedPassword
        );
        
        return $stmt->execute();
    }
    
    /**
     * Update user
     */
    public function updateUser($userId, $data) {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET name = ?, mobile = ?, alternate_mobile = ?, address = ?
            WHERE id = ?
        ");
        
        $stmt->bind_param(
            "ssssi",
            $data['name'],
            $data['mobile'],
            $data['alternate_mobile'],
            $data['address'],
            $userId
        );
        
        return $stmt->execute();
    }
    
    /**
     * Delete user
     */
    public function deleteUser($userId) {
        // Delete associated vehicles first
        $stmt = $this->db->prepare("DELETE FROM vehicles WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        // Then delete user
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        return $stmt->execute();
    }
    
    /**
     * Get all vehicles
     */
    public function getAllVehicles($userId = null, $search = '', $limit = 20, $offset = 0) {
        $query = "SELECT * FROM vehicles";
        $params = [];
        $types = "";
        
        if ($userId !== null) {
            $query .= " WHERE user_id = ?";
            $params[] = $userId;
            $types .= "i";
        }
        
        if (!empty($search)) {
            $search = '%' . $search . '%';
            if ($userId !== null) {
                $query .= " AND vehicle_number LIKE ?";
            } else {
                $query .= " WHERE vehicle_number LIKE ?";
            }
            $params[] = $search;
            $types .= "s";
        }
        
        $query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";
        
        $stmt = $this->db->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Count total vehicles
     */
    public function countVehicles($userId = null) {
        if ($userId !== null) {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM vehicles WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM vehicles");
        }
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['count'];
    }
    
    /**
     * Get vehicle by ID
     */
    public function getVehicleById($vehicleId) {
        $stmt = $this->db->prepare("SELECT * FROM vehicles WHERE id = ?");
        $stmt->bind_param("i", $vehicleId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * Add new vehicle
     */
    public function addVehicle($data) {
        $stmt = $this->db->prepare("
            INSERT INTO vehicles 
            (user_id, vehicle_number, vehicle_type, vehicle_image, 
             tax_date, insurance_date, puc_date, permit_date, etax_date, passing_date, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        
        $stmt->bind_param(
            "isssssssss",
            $data['user_id'],
            $data['vehicle_number'],
            $data['vehicle_type'],
            $data['vehicle_image'],
            $data['tax_date'],
            $data['insurance_date'],
            $data['puc_date'],
            $data['permit_date'],
            $data['etax_date'],
            $data['passing_date']
        );
        
        return $stmt->execute() ? $this->db->insert_id : false;
    }
    
    /**
     * Update vehicle
     */
    public function updateVehicle($vehicleId, $data) {
        $fields = [];
        $params = [];
        $types = "";
        
        $allowedFields = ['vehicle_number', 'vehicle_type', 'vehicle_image', 
                         'tax_date', 'insurance_date', 'puc_date', 'permit_date', 'etax_date', 'passing_date'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
                $types .= "s";
            }
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $query = "UPDATE vehicles SET " . implode(", ", $fields) . ", updated_at = NOW() WHERE id = ?";
        $params[] = $vehicleId;
        $types .= "i";
        
        $stmt = $this->db->prepare($query);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }
    
    /**
     * Delete vehicle
     */
    public function deleteVehicle($vehicleId) {
        $stmt = $this->db->prepare("DELETE FROM vehicles WHERE id = ?");
        $stmt->bind_param("i", $vehicleId);
        return $stmt->execute();
    }
    
    /**
     * Get dashboard statistics
     */
    public function getDashboardStats() {
        $stats = [];
        
        // Total users
        $result = $this->db->query("SELECT COUNT(*) as count FROM users");
        $stats['total_users'] = $result->fetch_assoc()['count'];
        
        // Total vehicles
        $result = $this->db->query("SELECT COUNT(*) as count FROM vehicles");
        $stats['total_vehicles'] = $result->fetch_assoc()['count'];
        
        // Expiring documents counts
        $query = "SELECT 
                    SUM(CASE WHEN insurance_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as insurance_expiring,
                    SUM(CASE WHEN puc_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as puc_expiring,
                    SUM(CASE WHEN tax_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as tax_expiring,
                    SUM(CASE WHEN permit_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as permit_expiring,
                    SUM(CASE WHEN etax_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as etax_expiring,
                    SUM(CASE WHEN passing_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as passing_expiring
                  FROM vehicles";
        
        $result = $this->db->query($query);
        $expiring = $result->fetch_assoc();
        $stats['expiring_docs'] = $expiring;
        
        return $stats;
    }
}

$queryBuilder = new QueryBuilder();
