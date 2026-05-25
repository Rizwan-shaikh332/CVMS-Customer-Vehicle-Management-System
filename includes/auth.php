<?php
/**
 * Authentication Helper Functions
 */

session_start();

require_once __DIR__ . '/../config/database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Hash password using bcrypt
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Admin Login
     */
    public function adminLogin($username, $password) {
        $stmt = $this->db->prepare("SELECT id, username, password FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if (self::verifyPassword($password, $row['password'])) {
                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['admin_username'] = $row['username'];
                $_SESSION['user_type'] = 'admin';
                return true;
            }
        }
        return false;
    }
    
    /**
     * User Login
     */
    public function userLogin($username, $password) {
        $stmt = $this->db->prepare("SELECT id, name, username, password, mobile FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if (self::verifyPassword($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_username'] = $row['username'];
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_mobile'] = $row['mobile'];
                $_SESSION['user_type'] = 'user';
                return true;
            }
        }
        return false;
    }
    
    /**
     * Check if user is logged in as admin
     */
    public static function isAdminLoggedIn() {
        return isset($_SESSION['admin_id']) && $_SESSION['user_type'] === 'admin';
    }
    
    /**
     * Check if user is logged in as regular user
     */
    public static function isUserLoggedIn() {
        return isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'user';
    }
    
    /**
     * Check if any user is logged in
     */
    public static function isLoggedIn() {
        return self::isAdminLoggedIn() || self::isUserLoggedIn();
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        $_SESSION = array();
        session_destroy();
        return true;
    }
    
    /**
     * Create Admin Account
     */
    public function createAdmin($username, $password) {
        $hashedPassword = self::hashPassword($password);
        $stmt = $this->db->prepare("INSERT INTO admins (username, password, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("ss", $username, $hashedPassword);
        return $stmt->execute();
    }
}

$auth = new Auth();
