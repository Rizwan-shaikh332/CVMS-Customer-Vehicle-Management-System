<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (!Auth::isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Get notifications
$query = "SELECT n.*, v.vehicle_number, u.name FROM notifications n 
          JOIN vehicles v ON n.vehicle_id = v.id 
          JOIN users u ON v.user_id = u.id 
          ORDER BY n.sent_at DESC LIMIT 50";

$stmt = $db->prepare($query);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - CVMS</title>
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
        
        .notification-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        
        .notification-title {
            font-weight: 600;
            color: #333;
        }
        
        .notification-meta {
            color: #999;
            font-size: 13px;
            margin: 5px 0;
        }
        
        .notification-message {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-top: 10px;
            white-space: pre-wrap;
            word-break: break-word;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-sent {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-failed {
            background: #ffebee;
            color: #c62828;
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
            <a href="notifications.php" class="active"><i class="fas fa-bell"></i> Notifications</a>
            <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
            <hr style="border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0;">
            <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-navbar">
            <h2 style="margin: 0;">Notification History</h2>
        </div>
        
        <div>
            <?php if (count($notifications) > 0): ?>
                <?php foreach ($notifications as $notif): ?>
                    <div class="notification-card <?php echo $notif['status'] === 'sent' ? '' : 'border-danger'; ?>">
                        <div class="notification-header">
                            <div>
                                <div class="notification-title">
                                    <i class="fas fa-car"></i> <?php echo htmlspecialchars($notif['vehicle_number']); ?>
                                </div>
                                <div class="notification-meta">To: <?php echo htmlspecialchars($notif['name']); ?></div>
                                <div class="notification-meta"><i class="far fa-calendar"></i> <?php echo date('d-M-Y H:i', strtotime($notif['sent_at'])); ?></div>
                            </div>
                            <span class="status-badge status-<?php echo $notif['status']; ?>">
                                <?php echo ucfirst($notif['status']); ?>
                            </span>
                        </div>
                        
                        <div class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No notifications sent yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
