<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/whatsapp.php';

echo "<h2>🧪 WhatsApp Send Test</h2>";

// Get a test vehicle
$db = Database::getInstance();
$stmt = $db->prepare("SELECT v.id, v.vehicle_number, u.name, u.mobile FROM vehicles v JOIN users u ON v.user_id = u.id LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "❌ No vehicles found<br>";
    exit;
}

$vehicle = $result->fetch_assoc();
echo "📱 Test Vehicle: " . $vehicle['vehicle_number'] . " - " . $vehicle['name'] . " (" . $vehicle['mobile'] . ")<br><br>";

// Initialize WhatsApp API
$whatsapp = new WhatsAppAPI();

// Send test reminder
echo "<strong>Sending reminder...</strong><br>";
$response = $whatsapp->sendExpiryReminder($vehicle['id']);

echo "<h3>Response from API:</h3>";
echo "<pre>";
if (is_array($response)) {
    echo "<strong>Status:</strong> " . ($response['status'] ? 'TRUE (Sent)' : 'FALSE (Failed)') . "<br>";
    echo "<strong>Full Response:</strong><br>";
    var_dump($response);
} else {
    echo "Response type: " . gettype($response) . "<br>";
    var_dump($response);
}
echo "</pre>";

// Try direct API call to debug
echo "<h3>Direct API Call Test:</h3>";

// Get settings
$stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'message_template'");
$stmt->execute();
$result = $stmt->get_result();
$template = "Hello {NAME}, Your vehicle {VEHICLE} has expiring documents. Please renew.";
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $template = $row['setting_value'];
}

// Get vehicle data
$stmt = $db->prepare("SELECT v.*, u.name, u.mobile FROM vehicles v JOIN users u ON v.user_id = u.id WHERE v.id = ?");
$stmt->bind_param("i", $vehicle['id']);
$stmt->execute();
$result = $stmt->get_result();
$veh = $result->fetch_assoc();

// Build message
$expiringDocs = [];
$docs = [
    'Insurance' => $veh['insurance_date'],
    'PUC' => $veh['puc_date'],
    'Tax' => $veh['tax_date'],
    'Permit' => $veh['permit_date'],
    'E-Tax' => $veh['etax_date'],
    'Passing' => $veh['passing_date']
];

foreach ($docs as $docName => $docDate) {
    if (!empty($docDate) && $docDate !== '0000-00-00') {
        $expiringDocs[] = "- $docName: " . date('d-M-Y', strtotime($docDate));
    }
}

$docsText = empty($expiringDocs) ? 'No documents expiring in next 30 days' : implode("\n", $expiringDocs);
$message = str_replace('{NAME}', $veh['name'], $template);
$message = str_replace('{VEHICLE}', $veh['vehicle_number'], $message);
$message = str_replace('{DOCUMENTS}', $docsText, $message);

// Format phone (remove non-digits, handle Indian format)
$phone = preg_replace('/[^0-9]/', '', $veh['mobile']);
if (strlen($phone) === 11 && substr($phone, 0, 1) === '0') {
    $phone = substr($phone, 1);
}
if (strlen($phone) === 10) {
    $phone = '91' . $phone;
}

echo "<strong>Customer:</strong> " . $veh['name'] . "<br>";
echo "<strong>Original Phone:</strong> " . $veh['mobile'] . "<br>";
echo "<strong>Formatted Phone:</strong> " . $phone . "<br>";
echo "<strong>Message:</strong><br>";
echo "<pre>" . htmlspecialchars($message) . "</pre>";

// Get API credentials
$env_file = __DIR__ . '/.env';
$env_content = file_get_contents($env_file);
preg_match('/WB_API_KEY=(.*)/', $env_content, $matches);
$api_key = trim($matches[1] ?? '');
$api_url = "https://wbapi.in/api/send-text";

echo "<strong>API Key:</strong> " . (empty($api_key) ? "❌ NOT SET" : "✅ " . substr($api_key, 0, 10) . "...") . "<br>";
echo "<strong>API URL:</strong> " . $api_url . "<br><br>";

// Make actual CURL request with detailed logging
echo "<h3>Raw API Request:</h3>";
$postData = [
    'api_key' => $api_key,
    'number' => $phone,
    'msg' => $message
];

$postString = http_build_query($postData);
echo "<strong>POST Data:</strong><br>";
echo "<pre>" . htmlspecialchars($postString) . "</pre>";

echo "<h3>Making Request...</h3>";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $api_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postString);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_VERBOSE, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

// Capture verbose output
$verbose = fopen('php://temp', 'w+');
curl_setopt($ch, CURLOPT_STDERR, $verbose);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

echo "<strong>HTTP Status Code:</strong> " . $http_code . "<br>";
echo "<strong>Response:</strong><br>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

if (!empty($curl_error)) {
    echo "<strong>CURL Error:</strong><br>";
    echo "<pre>" . htmlspecialchars($curl_error) . "</pre>";
}

// Rewind and read verbose output
rewind($verbose);
$verboseLog = stream_get_contents($verbose);
fclose($verbose);

if (!empty($verboseLog)) {
    echo "<details><summary>📊 Verbose Request Log</summary>";
    echo "<pre>" . htmlspecialchars($verboseLog) . "</pre>";
    echo "</details>";
}

echo "<hr>";
echo "<strong>Common Issues:</strong><br>";
echo "1. ❌ API Key invalid or no balance in account<br>";
echo "2. ❌ Phone number format incorrect<br>";
echo "3. ❌ Customer doesn't have WhatsApp or blocked messages<br>";
echo "4. ❌ Message contains special characters not supported<br>";
echo "5. ❌ API rate limit exceeded<br>";
echo "6. ❌ Network/firewall blocking API call<br>";

?>
