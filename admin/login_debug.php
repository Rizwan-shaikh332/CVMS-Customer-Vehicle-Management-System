<?php
/**
 * Admin Login with Detailed Debugging
 * This version logs exactly what's happening
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$error = '';
$debug = '';

// Log request info
$debug .= "REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD'] . "\n";
$debug .= "SESSION_ID: " . session_id() . "\n";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    $debug .= "Username received: '" . $username . "' (length: " . strlen($username) . ")\n";
    $debug .= "Password received: '" . str_repeat('*', strlen($password)) . "' (length: " . strlen($password) . ")\n";
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter username and password';
        $debug .= "ERROR: Username or password is empty\n";
    } else {
        $debug .= "Attempting login...\n";
        
        if ($auth->adminLogin($username, $password)) {
            $debug .= "LOGIN SUCCESSFUL\n";
            $debug .= "Session admin_id: " . $_SESSION['admin_id'] . "\n";
            
            // Log before redirect
            error_log("LOGIN SUCCESS - Redirecting to dashboard");
            
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Invalid username or password';
            $debug .= "LOGIN FAILED\n";
            
            // Manual test to see if password matches
            $stmt = $GLOBALS['db']->prepare("SELECT password FROM admins WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $hash = $row['password'];
                $verify = password_verify($password, $hash);
                $debug .= "Password verify result: " . ($verify ? "TRUE" : "FALSE") . "\n";
                $debug .= "Hash from DB: " . substr($hash, 0, 20) . "...\n";
            } else {
                $debug .= "Username not found in database\n";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - CVMS (Debug Mode)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            width: 100%;
            max-width: 500px;
            animation: slideInUp 0.5s ease-out;
        }
        
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-box {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            padding: 40px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-header h1 {
            color: #667eea;
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .debug-box {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            font-family: monospace;
            font-size: 12px;
            max-height: 200px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px 15px;
            font-size: 14px;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 8px;
            width: 100%;
            color: white;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>🔐 Admin Login</h1>
                <p style="color: #999; font-size: 12px;">Debug Mode</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" value="admin" required autocomplete="off">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" value="admin123" required autocomplete="off">
                </div>
                
                <button type="submit" class="btn btn-login">Login</button>
            </form>
            
            <?php if (!empty($debug)): ?>
                <div class="debug-box">
<strong>Debug Info:</strong>
<?php echo htmlspecialchars($debug); ?>
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 20px; text-align: center; font-size: 12px; color: #999;">
                <p>Debug mode - credentials pre-filled for testing</p>
                <a href="../index.php" style="color: #667eea;">← Back to Home</a>
            </div>
        </div>
    </div>
</body>
</html>
