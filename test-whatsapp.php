<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/whatsapp.php';

echo "<h2>🧪 WhatsApp Integration Test</h2>";

// Check API configuration
$env_file = __DIR__ . '/.env';
$env_content = file_get_contents($env_file);

if (strpos($env_content, 'WB_API_KEY=') !== false) {
    preg_match('/WB_API_KEY=(.*)/', $env_content, $matches);
    $api_key = trim($matches[1] ?? '');
    echo $api_key ? "✅ API Key configured: " . substr($api_key, 0, 10) . "...<br>" : "❌ API Key not found<br>";
} else {
    echo "❌ API Key not found in .env<br>";
}

// Check database connection
try {
    $db = Database::getInstance();
    echo "✅ Database connected<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    exit;
}

// Check settings table
$result = $db->query("SELECT COUNT(*) as count FROM information_schema.TABLES WHERE TABLE_NAME = 'settings' AND TABLE_SCHEMA = DATABASE()");
$row = $result->fetch_assoc();
if ($row['count'] > 0) {
    echo "✅ Settings table exists<br>";
    
    // Check message template
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'message_template'");
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        echo "✅ Message template configured<br>";
        $row = $result->fetch_assoc();
        echo "<details><summary>View Template</summary><pre>" . htmlspecialchars($row['setting_value']) . "</pre></details>";
    } else {
        echo "⚠️ Message template not found - using default<br>";
    }
} else {
    echo "❌ Settings table NOT found - <a href='migrate-settings.php'>Run migration</a><br>";
}

// Test phone number formatting
echo "<h3>Phone Number Formatting Tests:</h3>";
$whatsapp = new WhatsAppAPI();

// Use reflection to access private method
$class = new ReflectionClass('WhatsAppAPI');
$method = $class->getMethod('formatPhoneNumber');
$method->setAccessible(true);

$test_numbers = [
    '7517458787',
    '07517458787',
    '917517458787',
    '+917517458787',
    '9876543210',
    '919876543210'
];

foreach ($test_numbers as $phone) {
    $formatted = $method->invoke($whatsapp, $phone);
    echo "$phone → <strong>$formatted</strong><br>";
}

// Check for vehicles with users
echo "<h3>Sample Vehicles:</h3>";
$stmt = $db->prepare("SELECT v.id, v.vehicle_number, u.name, u.mobile FROM vehicles v JOIN users u ON v.user_id = u.id LIMIT 3");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Vehicle</th><th>Owner</th><th>Mobile</th><th>Formatted</th></tr>";
    while ($vehicle = $result->fetch_assoc()) {
        $formatted = $method->invoke($whatsapp, $vehicle['mobile']);
        echo "<tr>";
        echo "<td>" . htmlspecialchars($vehicle['vehicle_number']) . "</td>";
        echo "<td>" . htmlspecialchars($vehicle['name']) . "</td>";
        echo "<td>" . htmlspecialchars($vehicle['mobile']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($formatted) . "</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No vehicles found in database<br>";
}

echo "<br><hr>";
echo "<a href='admin/settings.php'>Go to Settings</a> | <a href='admin/send-reminders.php'>Go to Send Reminders</a>";
?>
