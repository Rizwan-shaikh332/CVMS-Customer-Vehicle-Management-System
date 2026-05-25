<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/query_builder.php';
require_once __DIR__ . '/../includes/validator.php';

if (!Auth::isUserLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = $queryBuilder->getUserById($user_id);

// Get user's vehicles
$vehicles = $queryBuilder->getAllVehicles($user_id, '', 100, 0);

// Calculate statistics
$total_vehicles = count($vehicles);
$expiring_soon = 0;
$expired = 0;

foreach ($vehicles as $vehicle) {
    $docs = [
        $vehicle['insurance_date'],
        $vehicle['puc_date'],
        $vehicle['tax_date'],
        $vehicle['permit_date'],
        $vehicle['etax_date'],
        $vehicle['passing_date']
    ];
    
    foreach ($docs as $date) {
        if (!empty($date) && $date !== '0000-00-00') {
            $status = Validator::getExpiryStatus($date);
            if ($status === 'Expired') $expired++;
            elseif ($status === 'Expiring Soon') $expiring_soon++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - CVMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 20px;
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.15);
        }
        
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .header-left h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .header-left p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.5);
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: white;
            color: white;
            transform: translateY(-2px);
        }
        
        /* Main Container */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            border-left: 4px solid #667eea;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
            transform: translateY(-3px);
        }
        
        .stat-card.warning {
            border-left-color: #ffc107;
        }
        
        .stat-card.danger {
            border-left-color: #dc3545;
        }
        
        .stat-card.success {
            border-left-color: #28a745;
        }
        
        .stat-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 13px;
            color: #999;
            margin-bottom: 8px;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: #333;
        }
        
        /* Section Title */
        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Vehicles Grid */
        .vehicles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .vehicle-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        
        .vehicle-card:hover {
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.15);
            transform: translateY(-5px);
        }
        
        .vehicle-header-img {
            width: 100%;
            height: 180px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 70px;
            position: relative;
            overflow: hidden;
        }
        
        .vehicle-header-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .vehicle-card-content {
            padding: 25px;
        }
        
        .vehicle-number-section {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }
        
        .vehicle-number {
            font-size: 24px;
            font-weight: 700;
            color: #333;
        }
        
        .vehicle-type-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .vehicle-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .vehicle-info-item {
            font-size: 12px;
            color: #666;
        }
        
        .vehicle-info-item label {
            display: block;
            color: #999;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 4px;
            letter-spacing: 0.5px;
        }
        
        .vehicle-info-item .value {
            font-weight: 600;
            color: #333;
            font-size: 13px;
        }
        
        .doc-title {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
        }
        
        .documents-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        
        .doc-item {
            padding: 10px;
            border-radius: 8px;
            background: #f8f9fa;
            border-left: 3px solid #667eea;
        }
        
        .doc-item.expired {
            background: #ffebee;
            border-left-color: #dc3545;
        }
        
        .doc-item.expiring-soon {
            background: #fff3e0;
            border-left-color: #ff6b35;
        }
        
        .doc-item.valid {
            background: #e8f5e9;
            border-left-color: #28a745;
        }
        
        .doc-name {
            font-size: 11px;
            color: #666;
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .doc-date {
            font-size: 12px;
            font-weight: 700;
            color: #333;
            margin-bottom: 4px;
        }
        
        .doc-status {
            font-size: 10px;
            font-weight: 600;
            padding: 3px 6px;
            border-radius: 4px;
            display: inline-block;
        }
        
        .doc-status.expired {
            background: #dc3545;
            color: white;
        }
        
        .doc-status.expiring-soon {
            background: #ff6b35;
            color: white;
        }
        
        .doc-status.valid {
            background: #28a745;
            color: white;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 40px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }
        
        .empty-icon {
            font-size: 80px;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .empty-text {
            color: #999;
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .empty-subtext {
            color: #ccc;
            font-size: 13px;
        }
        
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                text-align: center;
            }
            
            .header-left h1 {
                font-size: 24px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .vehicles-grid {
                grid-template-columns: 1fr;
            }
            
            .vehicle-info-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .documents-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-container">
            <div class="header-left">
                <h1>🚗 Dashboard</h1>
                <p>Welcome back, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></p>
            </div>
            <a href="../auth/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    
    <!-- Main Container -->
    <div class="main-container">
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">🚗</div>
                <div class="stat-label">Total Vehicles</div>
                <div class="stat-value"><?php echo $total_vehicles; ?></div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon">⏰</div>
                <div class="stat-label">Expiring Soon</div>
                <div class="stat-value"><?php echo $expiring_soon; ?></div>
            </div>
            <div class="stat-card danger">
                <div class="stat-icon">⛔</div>
                <div class="stat-label">Expired</div>
                <div class="stat-value"><?php echo $expired; ?></div>
            </div>
        </div>
        
        <!-- Vehicles Section -->
        <?php if ($total_vehicles > 0): ?>
            <div class="section-title">
                <i class="fas fa-list"></i> Your Vehicles
            </div>
            
            <div class="vehicles-grid">
                <?php foreach ($vehicles as $vehicle): ?>
                    <div class="vehicle-card">
                        <!-- Image Header -->
                        <div class="vehicle-header-img">
                            <?php if (!empty($vehicle['vehicle_image'])): ?>
                                <img src="../<?php echo htmlspecialchars($vehicle['vehicle_image']); ?>" alt="<?php echo htmlspecialchars($vehicle['vehicle_number']); ?>">
                            <?php else: ?>
                                <i class="fas fa-car"></i>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Card Content -->
                        <div class="vehicle-card-content">
                            <!-- Vehicle Number & Type -->
                            <div class="vehicle-number-section">
                                <div class="vehicle-number"><?php echo htmlspecialchars($vehicle['vehicle_number']); ?></div>
                                <span class="vehicle-type-badge">
                                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($vehicle['vehicle_type']); ?>
                                </span>
                            </div>
                            
                            <!-- Vehicle Info -->
                            <div class="vehicle-info-grid">
                                <div class="vehicle-info-item">
                                    <label>Type</label>
                                    <div class="value"><?php echo htmlspecialchars($vehicle['vehicle_type']); ?></div>
                                </div>
                                <div class="vehicle-info-item">
                                    <label>Added On</label>
                                    <div class="value"><?php echo date('d-M-Y', strtotime($vehicle['created_at'])); ?></div>
                                </div>
                            </div>
                            
                            <!-- Documents -->
                            <div class="doc-title">📋 Document Status</div>
                            <div class="documents-grid">
                                <?php 
                                $docs = [
                                    ['label' => 'Insurance', 'date' => $vehicle['insurance_date']],
                                    ['label' => 'PUC', 'date' => $vehicle['puc_date']],
                                    ['label' => 'Tax', 'date' => $vehicle['tax_date']],
                                    ['label' => 'Permit', 'date' => $vehicle['permit_date']],
                                    ['label' => 'E-Tax', 'date' => $vehicle['etax_date']],
                                    ['label' => 'Passing', 'date' => $vehicle['passing_date']]
                                ];
                                
                                foreach ($docs as $doc):
                                    if (!empty($doc['date']) && $doc['date'] !== '0000-00-00'):
                                        $status = Validator::getExpiryStatus($doc['date']);
                                        $status_class = strtolower(str_replace(' ', '-', $status));
                                        if (strpos($status_class, 'expir') !== false && strpos($status_class, 'soon') !== false) {
                                            $status_class = 'expiring-soon';
                                        }
                                ?>
                                    <div class="doc-item <?php echo $status_class; ?>">
                                        <div class="doc-name"><?php echo $doc['label']; ?></div>
                                        <div class="doc-date"><?php echo date('d-M-Y', strtotime($doc['date'])); ?></div>
                                        <span class="doc-status <?php echo $status_class; ?>"><?php echo $status; ?></span>
                                    </div>
                                <?php 
                                    else:
                                ?>
                                    <div class="doc-item">
                                        <div class="doc-name"><?php echo $doc['label']; ?></div>
                                        <div class="doc-date" style="color: #ccc;">Not Added</div>
                                    </div>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-inbox"></i>
                </div>
                <div class="empty-text">No vehicles added yet</div>
                <div class="empty-subtext">Please contact the admin to add your vehicles</div>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
