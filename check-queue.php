<?php
require_once __DIR__ . '/config/database.php';

$db = Database::getInstance();

// Check message_queue
echo "=== MESSAGE QUEUE ===\n";
$result = $db->query('SELECT * FROM message_queue ORDER BY id DESC LIMIT 10');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "ID: {$row['id']}, Vehicle: {$row['vehicle_id']}, Status: {$row['status']}\n";
        echo "  Message: " . substr($row['message'], 0, 60) . "...\n";
        echo "  Attempt: {$row['attempt']}/{$row['max_attempts']}\n\n";
    }
} else {
    echo "Error: " . $db->error . "\n";
}

// Check message_batch
echo "\n=== MESSAGE BATCH ===\n";
$result = $db->query('SELECT * FROM message_batch ORDER BY id DESC LIMIT 5');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "ID: {$row['id']}, Batch: {$row['batch_name']}, Status: {$row['status']}\n";
        echo "  Total: {$row['total_count']}, Sent: {$row['sent_count']}, Failed: {$row['failed_count']}\n";
    }
} else {
    echo "Error: " . $db->error . "\n";
}
?>
