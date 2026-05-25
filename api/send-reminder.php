<?php
/**
 * WhatsApp Reminder API Endpoint
 * Send WhatsApp reminders to customers about expiring documents
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/whatsapp.php';
require_once __DIR__ . '/../includes/validator.php';

// Check if admin is logged in
if (!Auth::isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'status' => false,
        'message' => 'Unauthorized access'
    ]);
    exit();
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode([
        'status' => false,
        'message' => 'Invalid request method'
    ]);
    exit();
}

$vehicle_id = isset($_POST['vehicle_id']) ? intval($_POST['vehicle_id']) : 0;

if ($vehicle_id === 0) {
    http_response_code(400);
    echo json_encode([
        'status' => false,
        'message' => 'Vehicle ID required'
    ]);
    exit();
}

// Get vehicle details
$stmt = $db->prepare("
    SELECT v.*, u.name, u.mobile 
    FROM vehicles v 
    JOIN users u ON v.user_id = u.id 
    WHERE v.id = ?
");
$stmt->bind_param("i", $vehicle_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        'status' => false,
        'message' => 'Vehicle not found'
    ]);
    exit();
}

$vehicle = $result->fetch_assoc();

// Initialize WhatsApp API
$whatsapp = new WhatsAppAPI();

// Send reminder
$response = $whatsapp->sendExpiryReminder($vehicle_id);

if ($response['status']) {
    // Log notification in database
    $message = "Reminder sent via WhatsApp";
    $status = 'sent';
    
    $insertStmt = $db->prepare("
        INSERT INTO notifications (vehicle_id, message, status, sent_at)
        VALUES (?, ?, ?, NOW())
    ");
    $insertStmt->bind_param("iss", $vehicle_id, $message, $status);
    $insertStmt->execute();
    
    http_response_code(200);
    echo json_encode([
        'status' => true,
        'message' => 'WhatsApp reminder sent successfully',
        'phone' => $vehicle['mobile'],
        'vehicle_number' => $vehicle['vehicle_number']
    ]);
} else {
    // Log failed notification
    $message = "Failed to send WhatsApp reminder: " . ($response['error'] ?? 'Unknown error');
    $status = 'failed';
    
    $insertStmt = $db->prepare("
        INSERT INTO notifications (vehicle_id, message, status, sent_at)
        VALUES (?, ?, ?, NOW())
    ");
    $insertStmt->bind_param("iss", $vehicle_id, $message, $status);
    $insertStmt->execute();
    
    http_response_code(500);
    echo json_encode([
        'status' => false,
        'message' => 'Failed to send WhatsApp reminder',
        'error' => $response['error'] ?? 'Unknown error'
    ]);
}
