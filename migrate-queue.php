<?php
/**
 * Migration script for message queue system
 */

require_once __DIR__ . '/config/database.php';

try {
    $db = Database::getInstance();
    
    echo "<h2>🔄 Message Queue Migration</h2>";
    
    // Create message_queue table
    $sql1 = "CREATE TABLE IF NOT EXISTS message_queue (
        id INT PRIMARY KEY AUTO_INCREMENT,
        vehicle_id INT NOT NULL,
        user_id INT NOT NULL,
        phone_number VARCHAR(20) NOT NULL,
        message TEXT NOT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        attempt INT DEFAULT 0,
        max_attempts INT DEFAULT 3,
        error_message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        sent_at TIMESTAMP NULL,
        FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_status (status),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($db->query($sql1)) {
        echo "✓ message_queue table created<br>";
    } else {
        throw new Exception("Error creating message_queue: " . $db->error);
    }
    
    // Create message_batch table
    $sql2 = "CREATE TABLE IF NOT EXISTS message_batch (
        id INT PRIMARY KEY AUTO_INCREMENT,
        batch_name VARCHAR(100),
        total_count INT DEFAULT 0,
        sent_count INT DEFAULT 0,
        failed_count INT DEFAULT 0,
        status VARCHAR(20) DEFAULT 'processing',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL,
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($db->query($sql2)) {
        echo "✓ message_batch table created<br>";
    } else {
        throw new Exception("Error creating message_batch: " . $db->error);
    }
    
    echo "<br><strong>Migration completed successfully!</strong><br>";
    echo "<a href='admin/send-reminders.php'>Go to Send Reminders</a>";
    
} catch (Exception $e) {
    echo "<strong style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</strong>";
}
?>
