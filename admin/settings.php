<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (!Auth::isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $wb_api_key = trim($_POST['wb_api_key'] ?? '');
    $message_template = trim($_POST['message_template'] ?? '');
    
    if (empty($message_template)) {
        $error = 'Message template cannot be empty';
    } else {
        // Update API key in .env file
        if (!empty($wb_api_key)) {
            $env_file = __DIR__ . '/../.env';
            $env_content = file_get_contents($env_file);
            $env_content = preg_replace('/WB_API_KEY=.*/', 'WB_API_KEY=' . $wb_api_key, $env_content);
            file_put_contents($env_file, $env_content);
        }
        
        // Update message template in database
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('message_template', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("ss", $message_template, $message_template);
        
        if ($stmt->execute()) {
            $message = '✓ Settings updated successfully!';
        } else {
            $error = 'Error updating settings: ' . $stmt->error;
        }
    }
}

// Get current API key
$env_file = __DIR__ . '/../.env';
$env_lines = file($env_file);
$current_api_key = '';

foreach ($env_lines as $line) {
    if (strpos($line, 'WB_API_KEY=') === 0) {
        $current_api_key = trim(substr($line, 11));
        break;
    }
}

// Get current message template
$current_message_template = 'Hello {NAME},\n\nYour vehicle document is expiring soon.\n\nVehicle Number: {VEHICLE}\n\nExpiring Documents:\n{DOCUMENTS}\n\nPlease renew it as soon as possible.\n\nThank You.';

$stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'message_template'");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $current_message_template = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - CVMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .sidebar-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(255, 255, 255, 0.1);
            border-left-color: white;
            color: white;
        }
        
        .sidebar-nav i {
            margin-right: 12px;
            width: 20px;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 30px;
        }
        
        .top-navbar {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .settings-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        
        .settings-section {
            margin-bottom: 40px;
        }
        
        .settings-section h5 {
            color: #333;
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-group label {
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .form-control {
            border-radius: 6px;
            border: 2px solid #e0e0e0;
            padding: 10px 15px;
            font-size: 14px;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .info-box {
            background: #f0f4ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
        }
        
        .info-box a {
            color: #667eea;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3>🚗 CVMS</h3>
        </div>
        <div class="sidebar-nav">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="users.php"><i class="fas fa-users"></i> Users Management</a>
            <a href="vehicles.php"><i class="fas fa-car"></i> Vehicles</a>
            <a href="expiry-reports.php"><i class="fas fa-file-alt"></i> Expiry Reports</a>
            <a href="send-reminders.php"><i class="fas fa-envelope"></i> Send Reminders</a>
            <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
            <a href="settings.php" class="active"><i class="fas fa-cog"></i> Settings</a>
            <hr style="border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0;">
            <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-navbar">
            <h2 style="margin: 0;">Settings</h2>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="settings-card">
            <form method="POST">
                <div class="settings-section">
                    <h5><i class="fas fa-envelope"></i> WhatsApp API Configuration</h5>
                    
                    <div class="form-group">
                        <label for="wb_api_key">WhatsApp API Key</label>
                        <input type="text" class="form-control" id="wb_api_key" name="wb_api_key" value="<?php echo htmlspecialchars($current_api_key); ?>" placeholder="Enter your wbapi.in API key">
                        <small class="text-muted">Get your API key from <a href="https://wbapi.in" target="_blank">wbapi.in</a></small>
                    </div>
                    
                    <div class="info-box">
                        <strong><i class="fas fa-info-circle"></i> How to get API Key:</strong>
                        <ol style="margin: 10px 0 0 20px; padding: 0;">
                            <li>Visit <a href="https://wbapi.in" target="_blank">https://wbapi.in</a></li>
                            <li>Create an account or login</li>
                            <li>Generate API key from your dashboard</li>
                            <li>Paste it here and save</li>
                        </ol>
                    </div>
                </div>
                
                <div class="settings-section">
                    <h5><i class="fas fa-message"></i> Message Template</h5>
                    <p style="color: #666; font-size: 13px; margin-bottom: 15px;">Customize the WhatsApp reminder message. Use placeholders: <code>{NAME}</code>, <code>{VEHICLE}</code>, <code>{DOCUMENTS}</code></p>
                    
                    <div class="form-group">
                        <label for="message_template">Message Template</label>
                        <textarea class="form-control" id="message_template" name="message_template" rows="8" placeholder="Enter your message template" style="font-family: monospace; font-size: 13px;"><?php echo htmlspecialchars($current_message_template); ?></textarea>
                        <small class="text-muted d-block mt-2">
                            <strong>Available Placeholders:</strong><br>
                            • <code>{NAME}</code> - Customer name<br>
                            • <code>{VEHICLE}</code> - Vehicle number<br>
                            • <code>{DOCUMENTS}</code> - List of expiring documents
                        </small>
                    </div>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
