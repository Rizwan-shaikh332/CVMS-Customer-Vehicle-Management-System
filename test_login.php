<?php
/**
 * Simple Login Test
 * Test the login with hardcoded credentials
 */

session_start();

echo "<h2>🧪 Login Test</h2>";

// Load required files
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Test 1: Direct auth test
echo "<h3>Test 1: Direct Auth Test</h3>";
$auth = new Auth();
if ($auth->adminLogin('admin', 'admin123')) {
    echo "✅ Login successful with hardcoded credentials<br>";
    echo "Session created: admin_id = " . $_SESSION['admin_id'] . "<br>";
} else {
    echo "❌ Login failed even with correct credentials<br>";
}

// Test 2: Check if sessions work
echo "<h3>Test 2: Session Check</h3>";
if (isset($_SESSION['admin_id'])) {
    echo "✅ Session variable admin_id is set: " . $_SESSION['admin_id'] . "<br>";
} else {
    echo "❌ Session variable admin_id is NOT set<br>";
}

// Test 3: Test form submission
echo "<h3>Test 3: Form Submission Simulation</h3>";
$_POST['username'] = 'admin';
$_POST['password'] = 'admin123';
$_SERVER['REQUEST_METHOD'] = 'POST';

echo "Simulating form submission with:<br>";
echo "- username: admin<br>";
echo "- password: admin123<br>";

if (!empty($_POST['username']) && !empty($_POST['password'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    $auth2 = new Auth();
    if ($auth2->adminLogin($username, $password)) {
        echo "✅ Form submission would work<br>";
        echo "User would be redirected to dashboard.php<br>";
    } else {
        echo "❌ Form submission would fail<br>";
    }
}

// Test 4: Redirect test
echo "<h3>Test 4: Try Manual Redirect</h3>";
echo "If you see this page and Tests 1-3 all show ✅, then:<br>";
echo "1. Clear browser cache (Ctrl+Shift+Delete)<br>";
echo "2. Close all browser tabs with 'localhost'<br>";
echo "3. Go to admin/login.php and try again<br>";

?>
<hr>
<h3>Quick Fixes to Try:</h3>
<ol>
    <li><strong>Clear Browser Cache:</strong> Press Ctrl+Shift+Delete and clear all cache</li>
    <li><strong>Close Browser Completely:</strong> Close all tabs/windows and reopen</li>
    <li><strong>Disable Browser Extensions:</strong> Try in incognito/private mode</li>
    <li><strong>Try Different Browser:</strong> Test in Chrome, Firefox, or Edge</li>
    <li><strong>Check URL:</strong> Make sure you're visiting exactly: http://localhost/Hatim%20mamu/admin/login.php</li>
</ol>

<p><a href="admin/login.php">← Go back to login page</a></p>
