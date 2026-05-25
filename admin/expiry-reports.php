<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validator.php';

if (!Auth::isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Get filter parameters
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
$filter_range = isset($_GET['filter_range']) ? $_GET['filter_range'] : '';

// Build query based on filters
$where_conditions = [];
$params = [];
$types = "";

if (!empty($filter_type)) {
    $doc_field = '';
    switch ($filter_type) {
        case 'insurance':
            $doc_field = 'insurance_date';
            break;
        case 'puc':
            $doc_field = 'puc_date';
            break;
        case 'tax':
            $doc_field = 'tax_date';
            break;
        case 'permit':
            $doc_field = 'permit_date';
            break;
        case 'etax':
            $doc_field = 'etax_date';
            break;
        case 'passing':
            $doc_field = 'passing_date';
            break;
    }
    
    if ($doc_field) {
        if ($filter_range === 'expired') {
            $where_conditions[] = "$doc_field < CURDATE()";
        } elseif ($filter_range === 'today') {
            $where_conditions[] = "$doc_field = CURDATE()";
        } elseif ($filter_range === '7days') {
            $where_conditions[] = "$doc_field BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
        } elseif ($filter_range === '30days') {
            $where_conditions[] = "$doc_field BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        }
    }
}

$query = "SELECT v.*, u.name, u.mobile FROM vehicles v JOIN users u ON v.user_id = u.id";

if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}

$query .= " ORDER BY v.created_at DESC";

$stmt = $db->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$vehicles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expiry Reports - CVMS</title>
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
        
        .filter-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .filter-row {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .filter-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .btn-filter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-filter:hover {
            transform: translateY(-2px);
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 4px;
        }
        
        .status-expired {
            background: #ffebee;
            color: #c62828;
        }
        
        .status-expiring {
            background: #fff3e0;
            color: #e65100;
        }
        
        .status-valid {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .reports-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .reports-table table {
            margin: 0;
            font-size: 13px;
        }
        
        .reports-table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .reports-table thead th {
            border: none;
            padding: 15px;
            font-weight: 600;
            text-align: center;
        }
        
        .reports-table tbody tr:hover {
            background: #f5f5f5;
        }
        
        .reports-table tbody td {
            padding: 12px 8px;
            text-align: center;
            vertical-align: middle;
            border-bottom: 1px solid #eee;
        }
        
        .reports-table .vehicle-col {
            text-align: left;
        }
        
        .vehicle-info {
            font-weight: 600;
            color: #333;
        }
        
        .owner-info {
            font-size: 12px;
            color: #666;
            margin-top: 3px;
        }
        
        .doc-item {
            font-size: 11px;
        }
        
        .doc-date {
            font-weight: 600;
            margin-top: 2px;
        }
        
        .doc-status {
            display: inline-block;
            padding: 3px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
            margin-top: 2px;
        }
        
        .btn-edit-action {
            background: #667eea;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-edit-action:hover {
            background: #764ba2;
            transform: translateY(-2px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            text-decoration: none;
            color: white;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                margin-left: 200px;
            }
            
            .reports-table table {
                font-size: 11px;
            }
            
            .reports-table thead th,
            .reports-table tbody td {
                padding: 8px 4px;
            }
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
            <a href="expiry-reports.php" class="active"><i class="fas fa-file-alt"></i> Expiry Reports</a>
            <a href="send-reminders.php"><i class="fas fa-envelope"></i> Send Reminders</a>
            <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
            <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
            <hr style="border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0;">
            <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-navbar">
            <h2 style="margin: 0;">Expiry Reports</h2>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-card">
            <h6 style="margin-bottom: 15px;">Filter Documents</h6>
            <form method="GET" class="filter-row">
                <div class="filter-group">
                    <label for="filter_type">Document Type</label>
                    <select id="filter_type" name="filter_type">
                        <option value="">-- All Documents --</option>
                        <option value="insurance" <?php echo $filter_type === 'insurance' ? 'selected' : ''; ?>>Insurance</option>
                        <option value="puc" <?php echo $filter_type === 'puc' ? 'selected' : ''; ?>>PUC</option>
                        <option value="tax" <?php echo $filter_type === 'tax' ? 'selected' : ''; ?>>Tax</option>
                        <option value="permit" <?php echo $filter_type === 'permit' ? 'selected' : ''; ?>>Permit</option>
                        <option value="etax" <?php echo $filter_type === 'etax' ? 'selected' : ''; ?>>E-Tax</option>
                        <option value="passing" <?php echo $filter_type === 'passing' ? 'selected' : ''; ?>>Passing</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="filter_range">Time Range</label>
                    <select id="filter_range" name="filter_range">
                        <option value="">-- All Dates --</option>
                        <option value="expired" <?php echo $filter_range === 'expired' ? 'selected' : ''; ?>>Expired</option>
                        <option value="today" <?php echo $filter_range === 'today' ? 'selected' : ''; ?>>Expiring Today</option>
                        <option value="7days" <?php echo $filter_range === '7days' ? 'selected' : ''; ?>>Next 7 Days</option>
                        <option value="30days" <?php echo $filter_range === '30days' ? 'selected' : ''; ?>>Next 30 Days</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-filter">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="expiry-reports.php" class="btn btn-secondary" style="padding: 10px 20px; border-radius: 6px;">
                    <i class="fas fa-redo"></i> Reset
                </a>
            </form>
        </div>
        
        <!-- Vehicles List -->
        <div class="reports-table">
            <?php if (count($vehicles) > 0): ?>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th style="text-align: left;">Vehicle Details</th>
                            <th>Insurance</th>
                            <th>PUC</th>
                            <th>Tax</th>
                            <th>Permit</th>
                            <th>E-Tax</th>
                            <th>Passing</th>
                            <th style="text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <tr>
                                <td class="vehicle-col">
                                    <div class="vehicle-info"><?php echo htmlspecialchars($vehicle['vehicle_number']); ?></div>
                                    <div class="owner-info">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($vehicle['name']); ?><br>
                                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($vehicle['mobile']); ?>
                                    </div>
                                </td>
                                
                                <?php 
                                $docs = [
                                    'insurance_date',
                                    'puc_date',
                                    'tax_date',
                                    'permit_date',
                                    'etax_date',
                                    'passing_date'
                                ];
                                
                                foreach ($docs as $doc_field):
                                    $date = $vehicle[$doc_field];
                                    if (!empty($date) && $date !== '0000-00-00'):
                                        $status = Validator::getExpiryStatus($date);
                                        $color = Validator::getStatusColor($date);
                                ?>
                                <td>
                                    <div class="doc-item">
                                        <div class="doc-date"><?php echo date('d-M-Y', strtotime($date)); ?></div>
                                        <span class="doc-status" style="background: <?php echo $color; ?>22; color: <?php echo $color; ?>; border: 1px solid <?php echo $color; ?>44;">
                                            <?php echo $status; ?>
                                        </span>
                                    </div>
                                </td>
                                <?php else: ?>
                                <td>
                                    <span style="color: #ccc; font-size: 11px;">-</span>
                                </td>
                                <?php endif; endforeach; ?>
                                
                                <td style="text-align: center;">
                                    <a href="vehicles.php?action=edit&id=<?php echo $vehicle['id']; ?>" class="btn-edit-action">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="padding: 40px 20px; text-align: center; color: #666;">
                    <i class="fas fa-info-circle" style="font-size: 32px; color: #ccc; margin-bottom: 15px; display: block;"></i>
                    <p style="margin: 0;">No vehicles found with the selected filters.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
