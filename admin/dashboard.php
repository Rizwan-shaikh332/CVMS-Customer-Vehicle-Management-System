<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/query_builder.php';
require_once __DIR__ . '/../includes/validator.php';

// Check if admin is logged in
if (!Auth::isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

$stats = $queryBuilder->getDashboardStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CVMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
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
        
        .sidebar-nav a:hover {
            background: rgba(255, 255, 255, 0.1);
            border-left-color: white;
            color: white;
        }
        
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
            padding: 15px 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .top-navbar h1 {
            margin: 0;
            color: #333;
            font-size: 24px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-info a {
            color: #667eea;
            text-decoration: none;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid #667eea;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card.warning {
            border-left-color: #f5576c;
        }
        
        .stat-card.success {
            border-left-color: #26de81;
        }
        
        .stat-card.info {
            border-left-color: #4d6cff;
        }
        
        .stat-icon {
            font-size: 32px;
            color: #667eea;
            margin-bottom: 15px;
        }
        
        .stat-card.warning .stat-icon {
            color: #f5576c;
        }
        
        .stat-card.success .stat-icon {
            color: #26de81;
        }
        
        .stat-card.info .stat-icon {
            color: #4d6cff;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #999;
            font-size: 14px;
        }
        
        .quick-action-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                margin-left: 200px;
                padding: 15px;
            }
            
            .top-navbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3>🚗 CVMS</h3>
            <p style="margin: 5px 0 0 0; font-size: 12px; opacity: 0.8;">Admin Panel</p>
        </div>
        
        <div class="sidebar-nav">
            <a href="dashboard.php" class="active">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="users.php">
                <i class="fas fa-users"></i> Users Management
            </a>
            <a href="vehicles.php">
                <i class="fas fa-car"></i> Vehicles
            </a>
            <a href="expiry-reports.php">
                <i class="fas fa-file-alt"></i> Expiry Reports
            </a>
            <a href="send-reminders.php">
                <i class="fas fa-envelope"></i> Send Reminders
            </a>
            <a href="notifications.php">
                <i class="fas fa-bell"></i> Notifications
            </a>
            <a href="settings.php">
                <i class="fas fa-cog"></i> Settings
            </a>
            <hr style="border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0;">
            <a href="../auth/logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-navbar">
            <div>
                <h1>Dashboard</h1>
            </div>
            <div class="user-info">
                <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong></span>
                <a href="settings.php" title="Settings">
                    <i class="fas fa-user-circle" style="font-size: 24px;"></i>
                </a>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-car"></i></div>
                    <div class="stat-value"><?php echo $stats['total_vehicles']; ?></div>
                    <div class="stat-label">Total Vehicles</div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="stat-value"><?php echo $stats['expiring_docs']['insurance_expiring'] ?? 0; ?></div>
                    <div class="stat-label">Insurance Expiring</div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card info">
                    <div class="stat-icon"><i class="fas fa-clipboard-check"></i></div>
                    <div class="stat-value"><?php echo $stats['expiring_docs']['puc_expiring'] ?? 0; ?></div>
                    <div class="stat-label">PUC Expiring</div>
                </div>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card success">
                    <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                    <div class="stat-value"><?php echo $stats['expiring_docs']['tax_expiring'] ?? 0; ?></div>
                    <div class="stat-label">Tax Expiring</div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="fas fa-ticket-alt"></i></div>
                    <div class="stat-value"><?php echo $stats['expiring_docs']['permit_expiring'] ?? 0; ?></div>
                    <div class="stat-label">Permit Expiring</div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card info">
                    <div class="stat-icon"><i class="fas fa-coins"></i></div>
                    <div class="stat-value"><?php echo $stats['expiring_docs']['etax_expiring'] ?? 0; ?></div>
                    <div class="stat-label">E-Tax Expiring</div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card success">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-value"><?php echo $stats['expiring_docs']['passing_expiring'] ?? 0; ?></div>
                    <div class="stat-label">Passing Expiring</div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);">
                    <h5 style="margin-bottom: 15px;">Quick Actions</h5>
                    <a href="users.php?action=add" class="quick-action-btn me-2">
                        <i class="fas fa-user-plus"></i> Add User
                    </a>
                    <a href="vehicles.php?action=add" class="quick-action-btn me-2">
                        <i class="fas fa-car-plus"></i> Add Vehicle
                    </a>
                    <a href="expiry-reports.php" class="quick-action-btn">
                        <i class="fas fa-file-download"></i> Generate Report
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
