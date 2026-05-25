<?php
/**
 * Debug Authentication and Database
 */

echo "<h2>🔍 CVMS Authentication Debug</h2>";

// 1. Check .env file
echo "<h3>1. Environment Configuration</h3>";
require_once __DIR__ . '/config/env.php';

echo "DB_HOST: " . DB_HOST . "<br>";
echo "DB_USER: " . DB_USER . "<br>";
echo "DB_NAME: " . DB_NAME . "<br>";

// 2. Try database connection
echo "<h3>2. Database Connection Test</h3>";
try {
    require_once __DIR__ . '/config/database.php';
    $db = Database::getInstance();
    echo "✅ Database connection successful<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    exit;
}

// 3. Check admin user in database
echo "<h3>3. Admin User in Database</h3>";
$stmt = $db->prepare("SELECT id, username, password FROM admins WHERE username = 'admin'");
if (!$stmt) {
    echo "❌ Query failed: " . $db->error . "<br>";
    exit;
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "✅ Admin user found<br>";
    echo "ID: " . $row['id'] . "<br>";
    echo "Username: " . $row['username'] . "<br>";
    echo "Password Hash: " . $row['password'] . "<br>";
    echo "Hash Length: " . strlen($row['password']) . "<br>";
} else {
    echo "❌ Admin user NOT found in database<br>";
    echo "Available admins:<br>";
    $result2 = $db->query("SELECT id, username, password FROM admins");
    while ($row = $result2->fetch_assoc()) {
        echo "- " . $row['username'] . " (ID: " . $row['id'] . ")<br>";
    }
    exit;
}

// 4. Test password verification
echo "<h3>4. Password Verification Test</h3>";
$test_password = "admin123";
$stored_hash = $row['password'];

echo "Testing password: '$test_password'<br>";
echo "Stored hash: $stored_hash<br><br>";

if (password_verify($test_password, $stored_hash)) {
    echo "✅ Password verification SUCCESSFUL<br>";
    echo "The password 'admin123' matches the stored hash!<br>";
} else {
    echo "❌ Password verification FAILED<br>";
    echo "The password does NOT match the stored hash<br><br>";
    
    // Generate a correct hash and show it
    $correct_hash = password_hash($test_password, PASSWORD_BCRYPT, ['cost' => 12]);
    echo "<strong>Correct hash for 'admin123':</strong><br>";
    echo $correct_hash . "<br><br>";
    
    echo "<strong>To fix this, run this SQL:</strong><br>";
    echo "UPDATE admins SET password = '" . $correct_hash . "' WHERE username = 'admin';<br>";
}

// 5. Test authentication function
echo "<h3>5. Auth Function Test</h3>";
require_once __DIR__ . '/includes/auth.php';

$auth = new Auth();
if ($auth->adminLogin('admin', 'admin123')) {
    echo "✅ adminLogin() function PASSED<br>";
    echo "Session admin_id: " . $_SESSION['admin_id'] . "<br>";
    echo "Session admin_username: " . $_SESSION['admin_username'] . "<br>";
} else {
    echo "❌ adminLogin() function FAILED<br>";
}

echo "<hr>";
echo "<h3>Summary</h3>";
echo "If you see ❌ in 'Password Verification Test', you need to update the database password hash using the SQL provided above.";
?>
