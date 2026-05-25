<?php
/**
 * Message Queue Processor
 * Sends messages in batches of 30 with random delay (35-45 seconds) between each
 * Can be run via cron or AJAX
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/whatsapp.php';

header('Content-Type: application/json');

$db = Database::getInstance();
$whatsapp = new WhatsAppAPI();

// Get status
if (isset($_GET['action']) && $_GET['action'] === 'status') {
    $stmt = $db->prepare("SELECT * FROM message_batch WHERE status = 'processing' ORDER BY created_at DESC LIMIT 1");
    $stmt->execute();
    $batch = $stmt->get_result()->fetch_assoc();
    
    if ($batch) {
        echo json_encode([
            'status' => 'processing',
            'batch_id' => $batch['id'],
            'total' => $batch['total_count'],
            'sent' => $batch['sent_count'],
            'failed' => $batch['failed_count'],
            'remaining' => $batch['total_count'] - $batch['sent_count'] - $batch['failed_count']
        ]);
    } else {
        echo json_encode([
            'status' => 'idle'
        ]);
    }
    exit;
}

// Process pending messages
$batch_per_request = 30; // Send 30 messages per request
$min_delay = 35; // Minimum 35 seconds between messages
$max_delay = 45; // Maximum 45 seconds between messages

// Get current batch
$stmt = $db->prepare("SELECT * FROM message_batch WHERE status = 'processing' ORDER BY id DESC LIMIT 1");
$stmt->execute();
$batch = $stmt->get_result()->fetch_assoc();

if (!$batch) {
    echo json_encode([
        'status' => 'error',
        'message' => 'No active batch'
    ]);
    exit;
}

// Get pending messages (limit to batch size)
$stmt = $db->prepare("
    SELECT * FROM message_queue 
    WHERE status = 'pending' AND attempt < max_attempts
    ORDER BY created_at ASC
    LIMIT ?
");
$stmt->bind_param("i", $batch_per_request);
$stmt->execute();
$result = $stmt->get_result();
$messages = $result->fetch_all(MYSQLI_ASSOC);

$sent = 0;
$failed = 0;

foreach ($messages as $msg) {
    // Send message
    $response = $whatsapp->sendMessage($msg['phone_number'], $msg['message']);
    
    if ($response['status']) {
        // Update as sent
        $updateStmt = $db->prepare("UPDATE message_queue SET status = 'sent', sent_at = NOW() WHERE id = ?");
        $updateStmt->bind_param("i", $msg['id']);
        $updateStmt->execute();
        $sent++;
    } else {
        // Increment attempt
        $newAttempt = $msg['attempt'] + 1;
        if ($newAttempt >= $msg['max_attempts']) {
            // Mark as failed
            $errorMsg = $response['error'] ?? 'Unknown error';
            $updateStmt = $db->prepare("UPDATE message_queue SET status = 'failed', attempt = ?, error_message = ? WHERE id = ?");
            $updateStmt->bind_param("isi", $newAttempt, $errorMsg, $msg['id']);
            $updateStmt->execute();
            $failed++;
        } else {
            // Retry later
            $updateStmt = $db->prepare("UPDATE message_queue SET attempt = ? WHERE id = ?");
            $updateStmt->bind_param("ii", $newAttempt, $msg['id']);
            $updateStmt->execute();
        }
    }
    
    // Delay between messages (random 35-45 seconds)
    $randomDelay = rand($min_delay * 1000000, $max_delay * 1000000);
    usleep($randomDelay);
}

// Update batch stats
$updateBatchStmt = $db->prepare("
    UPDATE message_batch 
    SET sent_count = sent_count + ?, failed_count = failed_count + ?
    WHERE id = ?
");
$updateBatchStmt->bind_param("iii", $sent, $failed, $batch['id']);
$updateBatchStmt->execute();

// Check if batch is complete
$checkStmt = $db->prepare("
    SELECT COUNT(*) as pending FROM message_queue 
    WHERE status = 'pending' AND attempt < max_attempts
");
$checkStmt->execute();
$checkResult = $checkStmt->get_result()->fetch_assoc();

if ($checkResult['pending'] == 0) {
    // Mark batch as complete
    $completeStmt = $db->prepare("UPDATE message_batch SET status = 'completed', completed_at = NOW() WHERE id = ?");
    $completeStmt->bind_param("i", $batch['id']);
    $completeStmt->execute();
    
    $isComplete = true;
} else {
    $isComplete = false;
}

// Get updated batch info
$stmt = $db->prepare("SELECT * FROM message_batch WHERE id = ?");
$stmt->bind_param("i", $batch['id']);
$stmt->execute();
$updatedBatch = $stmt->get_result()->fetch_assoc();

echo json_encode([
    'status' => 'success',
    'sent_in_this_batch' => $sent,
    'failed_in_this_batch' => $failed,
    'total_sent' => $updatedBatch['sent_count'],
    'total_failed' => $updatedBatch['failed_count'],
    'batch_complete' => $isComplete,
    'total' => $updatedBatch['total_count'],
    'remaining' => $updatedBatch['total_count'] - $updatedBatch['sent_count'] - $updatedBatch['failed_count']
]);
?>
