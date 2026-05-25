<?php
/**
 * Database Connection
 * MySQL Database Configuration and Connection
 */

require_once __DIR__ . '/env.php';

class Database {
    private $connection;
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $user = DB_USER;
    private $pass = DB_PASS;
    
    public function connect() {
        try {
            $this->connection = new mysqli($this->host, $this->user, $this->pass, $this->db_name);
            
            if ($this->connection->connect_error) {
                die('Connection Failed: ' . $this->connection->connect_error);
            }
            
            // Set charset to UTF-8
            $this->connection->set_charset("utf8");
            
            return $this->connection;
        } catch (Exception $e) {
            echo 'Database Connection Error: ' . $e->getMessage();
            return false;
        }
    }
    
    public static function getInstance() {
        static $instance = null;
        if ($instance === null) {
            $db = new Database();
            $instance = $db->connect();
        }
        return $instance;
    }
}

// Get database connection instance
$db = Database::getInstance();
