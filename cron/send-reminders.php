<?php
/**
 * Cron Job for Automated WhatsApp Reminders
 * Run this file daily using server cron job: 0 0 * * * /usr/bin/php /path/to/cron/send-reminders.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/whatsapp.php';
require_once __DIR__ . '/../includes/validator.php';

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Initialize WhatsApp API
$whatsapp = new WhatsAppAPI();

// Get vehicles expiring in next 30 days
$query = "
    SELECT v.id, v.vehicle_number, u.name, u.mobile, v.tax_date, v.insurance_date, v.puc_date, 
           v.permit_date, v.etax_date, v.passing_date
    FROM vehicles v
    JOIN users u ON v.user_id = u.id
    WHERE (
        (v.tax_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) OR
        (v.insurance_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) OR
        (v.puc_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) OR
        (v.permit_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) OR
        (v.etax_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) OR
        (v.passing_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY))
    )
";

$stmt = $db->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
$vehicles = $result->fetch_all(MYSQLI_ASSOC);

$sent_count = 0;
$failed_count = 0;

foreach ($vehicles as $vehicle) {
    // Send reminder
    $response = $whatsapp->sendExpiryReminder($vehicle['id']);
    
    if ($response['status']) {
        $sent_count++;
        $message = "Automated reminder sent";
        $status = 'sent';
    } else {
        $failed_count++;
        $message = "Failed to send automated reminder: " . ($response['error'] ?? 'Unknown error');
        $status = 'failed';
    }
    
    // Log notification
    $insertStmt = $db->prepare("
        INSERT INTO notifications (vehicle_id, message, status, sent_at)
        VALUES (?, ?, ?, NOW())
    ");
    $insertStmt->bind_param("iss", $vehicle['id'], $message, $status);
    $insertStmt->execute();
}

// Log cron job execution
$log_message = "Cron job executed: Sent $sent_count reminders, Failed: $failed_count";
error_log($log_message . "\n", 3, __DIR__ . '/../cron/cron.log');

echo "Cron job completed.\n";
echo "Reminders Sent: $sent_count\n";
echo "Failed: $failed_count\n";
