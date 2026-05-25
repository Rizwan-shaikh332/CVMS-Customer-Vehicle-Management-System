<?php
/**
 * Debug: Check Vehicles and Expiry Status
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/validator.php';

echo "<h2>🔍 Vehicle & Expiry Debug</h2>";

$db = Database::getInstance();

// 1. Check total vehicles
echo "<h3>1. Total Vehicles</h3>";
$result = $db->query("SELECT COUNT(*) as count FROM vehicles");
$row = $result->fetch_assoc();
echo "Total vehicles in database: <strong>" . $row['count'] . "</strong><br>";

// 2. List all vehicles with users
echo "<h3>2. All Vehicles</h3>";
$result = $db->query("SELECT v.id, v.vehicle_number, u.name, v.insurance_date, v.puc_date, v.tax_date, v.permit_date, v.etax_date, v.passing_date FROM vehicles v JOIN users u ON v.user_id = u.id ORDER BY v.created_at DESC");

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; margin-top: 10px;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>Vehicle No</th><th>Owner</th><th>Insurance</th><th>PUC</th><th>Tax</th><th>Permit</th><th>E-Tax</th><th>Passing</th>";
    echo "</tr>";
    
    while ($vehicle = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($vehicle['vehicle_number']) . "</td>";
        echo "<td>" . htmlspecialchars($vehicle['name']) . "</td>";
        echo "<td>" . (!empty($vehicle['insurance_date']) ? $vehicle['insurance_date'] : '❌ Empty') . "</td>";
        echo "<td>" . (!empty($vehicle['puc_date']) ? $vehicle['puc_date'] : '❌ Empty') . "</td>";
        echo "<td>" . (!empty($vehicle['tax_date']) ? $vehicle['tax_date'] : '❌ Empty') . "</td>";
        echo "<td>" . (!empty($vehicle['permit_date']) ? $vehicle['permit_date'] : '❌ Empty') . "</td>";
        echo "<td>" . (!empty($vehicle['etax_date']) ? $vehicle['etax_date'] : '❌ Empty') . "</td>";
        echo "<td>" . (!empty($vehicle['passing_date']) ? $vehicle['passing_date'] : '❌ Empty') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<strong>❌ No vehicles found in database</strong>";
}

// 3. Check vehicles expiring in next 30 days
echo "<h3>3. Vehicles Expiring in Next 30 Days</h3>";
$query = "SELECT v.vehicle_number, u.name, v.insurance_date, v.puc_date, v.tax_date, v.permit_date, v.etax_date, v.passing_date
          FROM vehicles v 
          JOIN users u ON v.user_id = u.id
          WHERE (insurance_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY))
             OR (puc_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY))
             OR (tax_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY))
             OR (permit_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY))
             OR (etax_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY))
             OR (passing_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY))";

$result = $db->query($query);

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; margin-top: 10px;'>";
    echo "<tr style='background: #e8f5e9;'>";
    echo "<th>Vehicle No</th><th>Owner</th><th>Expiring Docs</th>";
    echo "</tr>";
    
    while ($vehicle = $result->fetch_assoc()) {
        $expiring = [];
        if (!empty($vehicle['insurance_date']) && Validator::getDaysUntilExpiry($vehicle['insurance_date']) <= 30) {
            $expiring[] = "Insurance (" . $vehicle['insurance_date'] . ")";
        }
        if (!empty($vehicle['puc_date']) && Validator::getDaysUntilExpiry($vehicle['puc_date']) <= 30) {
            $expiring[] = "PUC (" . $vehicle['puc_date'] . ")";
        }
        if (!empty($vehicle['tax_date']) && Validator::getDaysUntilExpiry($vehicle['tax_date']) <= 30) {
            $expiring[] = "Tax (" . $vehicle['tax_date'] . ")";
        }
        if (!empty($vehicle['permit_date']) && Validator::getDaysUntilExpiry($vehicle['permit_date']) <= 30) {
            $expiring[] = "Permit (" . $vehicle['permit_date'] . ")";
        }
        if (!empty($vehicle['etax_date']) && Validator::getDaysUntilExpiry($vehicle['etax_date']) <= 30) {
            $expiring[] = "E-Tax (" . $vehicle['etax_date'] . ")";
        }
        if (!empty($vehicle['passing_date']) && Validator::getDaysUntilExpiry($vehicle['passing_date']) <= 30) {
            $expiring[] = "Passing (" . $vehicle['passing_date'] . ")";
        }
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($vehicle['vehicle_number']) . "</td>";
        echo "<td>" . htmlspecialchars($vehicle['name']) . "</td>";
        echo "<td>" . (!empty($expiring) ? implode(", ", $expiring) : "❌ None") . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<strong>❌ No vehicles with expiring documents found</strong>";
}

// 4. Today's date info
echo "<h3>4. Current Date Info</h3>";
echo "Today's date: <strong>" . date('Y-m-d') . "</strong><br>";
echo "30 days from today: <strong>" . date('Y-m-d', strtotime('+30 days')) . "</strong><br>";

?>
<hr>
<h3>What to do next:</h3>
<ol>
    <li>If "Total Vehicles" is 0: <a href="admin/vehicles.php">Add vehicles first</a></li>
    <li>If vehicles exist but no expiry dates: Edit vehicles and add expiry dates</li>
    <li>If expiry dates are in the past: Update them to future dates</li>
    <li>Go to <a href="admin/send-reminders.php">Send Reminders</a> page</li>
</ol>
