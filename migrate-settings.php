<?php
/**
 * Migration script to add settings table
 * Run this file once to update your database
 */

require_once __DIR__ . '/config/database.php';

try {
    $db = Database::getInstance();
    
    // Create settings table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value LONGTEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($db->query($sql)) {
        echo "✓ Settings table created successfully!<br>";
    } else {
        throw new Exception("Error creating settings table: " . $db->error);
    }
    
    // Insert default message template if not exists
    $stmt = $db->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    $template = "Hello {NAME},\n\nYour vehicle document is expiring soon.\n\nVehicle Number: {VEHICLE}\n\nExpiring Documents:\n{DOCUMENTS}\n\nPlease renew it as soon as possible.\n\nThank You.";
    $key = "message_template";
    $stmt->bind_param("ss", $key, $template);
    
    if ($stmt->execute()) {
        echo "✓ Default message template inserted!<br>";
    } else {
        throw new Exception("Error inserting template: " . $stmt->error);
    }
    
    echo "<br><strong>Migration completed successfully!</strong><br>";
    echo "<a href='admin/settings.php'>Go to Settings</a>";
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
