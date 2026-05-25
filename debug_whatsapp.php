<?php
/**
 * Debug WhatsApp API Integration
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/includes/validator.php';
require_once __DIR__ . '/includes/whatsapp.php';

echo "<h2>🔍 WhatsApp API Debug</h2>";

// 1. Check API Configuration
echo "<h3>1. API Configuration</h3>";
echo "API Key: <strong>" . (empty(WB_API_KEY) ? '❌ NOT SET' : (WB_API_KEY === 'your_api_key_here' ? '❌ DEFAULT (not changed)' : '✅ SET - ' . substr(WB_API_KEY, 0, 10) . '...')) . "</strong><br>";
echo "API URL: <strong>" . WB_API_URL . "</strong><br>";

if (empty(WB_API_KEY) || WB_API_KEY === 'your_api_key_here') {
    echo "<div style='background: #ffe0e0; border: 1px solid #ff6b6b; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>❌ ERROR: API Key not configured!</strong><br>";
    echo "Go to <a href='admin/settings.php'>Admin Settings</a> and enter your WhatsApp API key from <a href='https://wbapi.in' target='_blank'>wbapi.in</a>";
    echo "</div>";
}

// 2. Check Vehicles with Users
echo "<h3>2. Vehicles & Phone Numbers</h3>";
$db = Database::getInstance();
$result = $db->query("SELECT v.id, v.vehicle_number, u.name, u.mobile FROM vehicles v JOIN users u ON v.user_id = u.id LIMIT 5");

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; margin-top: 10px;'>";
    echo "<tr style='background: #f0f0f0;'><th>Vehicle</th><th>Owner</th><th>Mobile</th><th>Status</th></tr>";
    
    while ($vehicle = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($vehicle['vehicle_number']) . "</td>";
        echo "<td>" . htmlspecialchars($vehicle['name']) . "</td>";
        echo "<td>" . htmlspecialchars($vehicle['mobile']) . "</td>";
        
        // Check phone number format
        $phone = $vehicle['mobile'];
        $phone_clean = preg_replace('/[^0-9]/', '', $phone);
        
        if (strlen($phone_clean) === 10) {
            echo "<td>⚠️ 10 digits (needs +91)</td>";
        } elseif (strlen($phone_clean) === 12 && strpos($phone_clean, '91') === 0) {
            echo "<td>✅ Valid (91 + 10 digits)</td>";
        } elseif (strlen($phone_clean) === 13 && strpos($phone_clean, '+91') === 0) {
            echo "<td>✅ Valid (+91 + 10 digits)</td>";
        } else {
            echo "<td>❌ Invalid format</td>";
        }
        
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<strong>❌ No vehicles found</strong>";
}

// 3. Test API Endpoint
echo "<h3>3. API Endpoint Test</h3>";
if (!empty(WB_API_KEY) && WB_API_KEY !== 'your_api_key_here') {
    echo "<p>Testing connection to wbapi.in...</p>";
    
    // Get first vehicle
    $result = $db->query("SELECT v.id, u.mobile FROM vehicles v JOIN users u ON v.user_id = u.id LIMIT 1");
    
    if ($result->num_rows > 0) {
        $vehicle = $result->fetch_assoc();
        $test_number = $vehicle['mobile'];
        
        // Ensure proper format
        $test_number = preg_replace('/[^0-9]/', '', $test_number);
        if (strlen($test_number) === 10) {
            $test_number = '91' . $test_number;
        }
        
        $test_message = "Test message from CVMS - " . date('d-m-Y H:i:s');
        
        echo "Test Number: <strong>" . $test_number . "</strong><br>";
        echo "Test Message: <strong>" . htmlspecialchars($test_message) . "</strong><br>";
        echo "Sending test...";
        
        $whatsapp = new WhatsAppAPI();
        $response = $whatsapp->sendMessage($test_number, $test_message);
        
        if ($response['status']) {
            echo "<div style='background: #e8f5e9; border: 1px solid #4caf50; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
            echo "<strong>✅ API Response (Status: TRUE)</strong><br>";
            echo "Response: " . htmlspecialchars(substr($response['response'] ?? '', 0, 200)) . "...<br>";
            echo "<small>Check your WhatsApp to confirm message was delivered.</small>";
            echo "</div>";
        } else {
            echo "<div style='background: #ffe0e0; border: 1px solid #ff6b6b; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
            echo "<strong>❌ API Response (Status: FALSE)</strong><br>";
            echo "Error: " . htmlspecialchars($response['error'] ?? 'Unknown error') . "<br>";
            echo "</div>";
        }
    }
}

// 4. Instructions for fixing phone numbers
echo "<h3>4. Phone Number Format Guide</h3>";
echo "<ol>";
echo "<li><strong>Indian Numbers:</strong> Must include country code +91 or 91<br>";
echo "   ✅ Correct: 919876543210 or +919876543210<br>";
echo "   ❌ Wrong: 9876543210";
echo "<li><strong>Update Phone Numbers:</strong><br>";
echo "   Go to <a href='admin/users.php'>Admin → Users</a> and update mobile numbers with country code<br>";
echo "   Or <a href='admin/vehicles.php'>Admin → Vehicles</a> to check user phone numbers";
echo "</li>";
echo "</ol>";

// 5. Recent Notifications Log
echo "<h3>5. Recent Reminder Logs</h3>";
$result = $db->query("SELECT * FROM notifications ORDER BY sent_at DESC LIMIT 10");

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; margin-top: 10px;'>";
    echo "<tr style='background: #f0f0f0;'><th>Time</th><th>Status</th><th>Message</th></tr>";
    
    while ($notification = $result->fetch_assoc()) {
        $status_color = $notification['status'] === 'sent' ? '#e8f5e9' : '#ffe0e0';
        $status_icon = $notification['status'] === 'sent' ? '✅' : '❌';
        
        echo "<tr style='background: $status_color;'>";
        echo "<td>" . $notification['sent_at'] . "</td>";
        echo "<td>" . $status_icon . " " . htmlspecialchars($notification['status']) . "</td>";
        echo "<td>" . htmlspecialchars(substr($notification['message'], 0, 100)) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<strong>No reminders sent yet</strong>";
}

?>
<hr>
<h3>Next Steps:</h3>
<ol>
    <li>Make sure all phone numbers have +91 country code</li>
    <li>Verify API Key is correct at <a href='https://wbapi.in'>wbapi.in</a></li>
    <li>Test by sending a reminder from <a href='admin/send-reminders.php'>Send Reminders</a></li>
    <li>Check WhatsApp on your phone to see if message arrives</li>
</ol>
