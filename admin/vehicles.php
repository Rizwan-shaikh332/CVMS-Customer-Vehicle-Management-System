<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/query_builder.php';
require_once __DIR__ . '/../includes/validator.php';

if (!Auth::isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

$action = isset($_GET['action']) ? $_GET['action'] : '';
$message = '';
$error = '';
$vehicle_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle Add Vehicle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'add') {
    $user_id = intval($_POST['user_id'] ?? 0);
    $vehicle_number = Validator::sanitizeString($_POST['vehicle_number'] ?? '');
    $vehicle_type = Validator::sanitizeString($_POST['vehicle_type'] ?? '');
    
    $tax_date = $_POST['tax_date'] ?? '';
    $insurance_date = $_POST['insurance_date'] ?? '';
    $puc_date = $_POST['puc_date'] ?? '';
    $permit_date = $_POST['permit_date'] ?? '';
    $etax_date = $_POST['etax_date'] ?? '';
    $passing_date = $_POST['passing_date'] ?? '';
    
    $vehicle_image = '';
    
    // Handle image upload
    if (isset($_FILES['vehicle_image']) && $_FILES['vehicle_image']['error'] == UPLOAD_ERR_OK) {
        if (Validator::isValidImageFile($_FILES['vehicle_image'])) {
            $filename = 'vehicle_' . time() . '_' . uniqid() . '.jpg';
            $upload_path = __DIR__ . '/../uploads/vehicles/' . $filename;
            
            if (move_uploaded_file($_FILES['vehicle_image']['tmp_name'], $upload_path)) {
                $vehicle_image = 'uploads/vehicles/' . $filename;
            } else {
                $error = 'Error uploading image';
            }
        } else {
            $error = 'Invalid image file. Please upload JPG or PNG image (max 5MB)';
        }
    }
    
    if (empty($error)) {
        if (empty($user_id) || empty($vehicle_number) || empty($vehicle_type)) {
            $error = 'Please fill in all required fields';
        } else {
            $data = [
                'user_id' => $user_id,
                'vehicle_number' => $vehicle_number,
                'vehicle_type' => $vehicle_type,
                'vehicle_image' => $vehicle_image,
                'tax_date' => $tax_date,
                'insurance_date' => $insurance_date,
                'puc_date' => $puc_date,
                'permit_date' => $permit_date,
                'etax_date' => $etax_date,
                'passing_date' => $passing_date
            ];
            
            if ($queryBuilder->addVehicle($data)) {
                header('Location: vehicles.php?status=success');
                exit();
            } else {
                $error = 'Error adding vehicle';
            }
        }
    }
}

// Handle Edit Vehicle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'edit') {
    $vehicle_id = intval($_POST['vehicle_id']);
    $vehicle_number = Validator::sanitizeString($_POST['vehicle_number'] ?? '');
    $vehicle_type = Validator::sanitizeString($_POST['vehicle_type'] ?? '');
    
    $tax_date = $_POST['tax_date'] ?? '';
    $insurance_date = $_POST['insurance_date'] ?? '';
    $puc_date = $_POST['puc_date'] ?? '';
    $permit_date = $_POST['permit_date'] ?? '';
    $etax_date = $_POST['etax_date'] ?? '';
    $passing_date = $_POST['passing_date'] ?? '';
    
    $data = [
        'vehicle_number' => $vehicle_number,
        'vehicle_type' => $vehicle_type,
        'tax_date' => $tax_date,
        'insurance_date' => $insurance_date,
        'puc_date' => $puc_date,
        'permit_date' => $permit_date,
        'etax_date' => $etax_date,
        'passing_date' => $passing_date
    ];
    
    // Handle new image upload
    if (isset($_FILES['vehicle_image']) && $_FILES['vehicle_image']['error'] == UPLOAD_ERR_OK) {
        if (Validator::isValidImageFile($_FILES['vehicle_image'])) {
            $filename = 'vehicle_' . time() . '_' . uniqid() . '.jpg';
            $upload_path = __DIR__ . '/../uploads/vehicles/' . $filename;
            
            if (move_uploaded_file($_FILES['vehicle_image']['tmp_name'], $upload_path)) {
                $data['vehicle_image'] = 'uploads/vehicles/' . $filename;
            }
        } else {
            $error = 'Invalid image file';
        }
    }
    
    if (empty($error)) {
        if ($queryBuilder->updateVehicle($vehicle_id, $data)) {
            header('Location: vehicles.php?status=updated');
            exit();
        } else {
            $error = 'Error updating vehicle';
        }
    }
}

// Handle Delete Vehicle
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    if ($queryBuilder->deleteVehicle($del_id)) {
        header('Location: vehicles.php?status=deleted');
        exit();
    }
}

// Get vehicles list
$search = isset($_GET['search']) ? Validator::sanitizeString($_GET['search']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$vehicles = $queryBuilder->getAllVehicles(null, $search, $limit, $offset);
$total_vehicles = $queryBuilder->countVehicles(null);
$total_pages = ceil($total_vehicles / $limit);

// Get single vehicle for edit
$edit_vehicle = null;
if ($action == 'edit' && $vehicle_id > 0) {
    $edit_vehicle = $queryBuilder->getVehicleById($vehicle_id);
    if (!$edit_vehicle) {
        $action = '';
    }
}

// Get all users for dropdown
$stmt = $db->prepare("SELECT id, name, mobile FROM users ORDER BY name ASC");
$stmt->execute();
$all_users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$status = isset($_GET['status']) ? $_GET['status'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicles Management - CVMS</title>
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
        
        .table-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .search-box {
            flex: 1;
            min-width: 250px;
        }
        
        .search-box input {
            border-radius: 6px;
            border: 2px solid #e0e0e0;
            padding: 10px 15px;
            width: 100%;
        }
        
        .add-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .action-btn {
            padding: 5px 10px;
            margin: 2px;
            font-size: 13px;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        
        .edit-btn {
            background: #667eea;
            color: white;
        }
        
        .delete-btn {
            background: #f5576c;
            color: white;
        }
        
        .vehicle-image {
            max-width: 50px;
            height: 50px;
            border-radius: 4px;
            object-fit: cover;
        }
        
        .image-preview {
            max-width: 150px;
            margin-top: 10px;
            border-radius: 6px;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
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
        
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                margin-left: 200px;
                padding: 15px;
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
            <a href="vehicles.php" class="active"><i class="fas fa-car"></i> Vehicles</a>
            <a href="expiry-reports.php"><i class="fas fa-file-alt"></i> Expiry Reports</a>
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
            <h2 style="margin: 0;">Vehicles Management</h2>
        </div>
        
        <?php if (!empty($status)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                    if ($status === 'success') echo '✓ Vehicle added successfully!';
                    elseif ($status === 'updated') echo '✓ Vehicle updated successfully!';
                    elseif ($status === 'deleted') echo '✓ Vehicle deleted successfully!';
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Add/Edit Vehicle Form -->
        <?php if ($action == 'add' || $action == 'edit'): ?>
            <div class="table-card" style="background: #f8f9fa;">
                <h5 style="margin-bottom: 20px;"><?php echo $action == 'add' ? 'Add New Vehicle' : 'Edit Vehicle'; ?></h5>
                
                <form method="POST" enctype="multipart/form-data">
                    <?php if ($action == 'edit'): ?>
                        <input type="hidden" name="vehicle_id" value="<?php echo $edit_vehicle['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select User *</label>
                            <select class="form-control" name="user_id" required <?php echo $action == 'edit' ? 'disabled' : ''; ?>>
                                <option value="">-- Select User --</option>
                                <?php foreach ($all_users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo ($action == 'add' && isset($_POST['user_id']) && $_POST['user_id'] == $user['id']) || ($action == 'edit' && $edit_vehicle['user_id'] == $user['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['name']) . ' (' . $user['mobile'] . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vehicle Number *</label>
                            <input type="text" class="form-control" name="vehicle_number" placeholder="MH01AB1234" value="<?php echo $edit_vehicle['vehicle_number'] ?? ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vehicle Type *</label>
                            <select class="form-control" name="vehicle_type" required>
                                <option value="">-- Select Type --</option>
                                <option value="2Wheeler" <?php echo ($edit_vehicle['vehicle_type'] ?? '') == '2Wheeler' ? 'selected' : ''; ?>>2 Wheeler</option>
                                <option value="4Wheeler" <?php echo ($edit_vehicle['vehicle_type'] ?? '') == '4Wheeler' ? 'selected' : ''; ?>>4 Wheeler</option>
                                <option value="Commercial" <?php echo ($edit_vehicle['vehicle_type'] ?? '') == 'Commercial' ? 'selected' : ''; ?>>Commercial</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vehicle Image</label>
                            <input type="file" class="form-control" name="vehicle_image" accept="image/jpeg,image/png">
                            <?php if ($action == 'edit' && !empty($edit_vehicle['vehicle_image'])): ?>
                                <small class="text-muted">Current image:</small><br>
                                <img src="../<?php echo htmlspecialchars($edit_vehicle['vehicle_image']); ?>" class="image-preview" alt="Vehicle">
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <h6 style="margin-top: 25px; margin-bottom: 15px;">Expiry Dates</h6>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tax Date</label>
                            <input type="date" class="form-control" name="tax_date" value="<?php echo $edit_vehicle['tax_date'] ?? ''; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Insurance Date</label>
                            <input type="date" class="form-control" name="insurance_date" value="<?php echo $edit_vehicle['insurance_date'] ?? ''; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">PUC Date</label>
                            <input type="date" class="form-control" name="puc_date" value="<?php echo $edit_vehicle['puc_date'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Permit Date</label>
                            <input type="date" class="form-control" name="permit_date" value="<?php echo $edit_vehicle['permit_date'] ?? ''; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">E-Tax Date</label>
                            <input type="date" class="form-control" name="etax_date" value="<?php echo $edit_vehicle['etax_date'] ?? ''; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Passing Date</label>
                            <input type="date" class="form-control" name="passing_date" value="<?php echo $edit_vehicle['passing_date'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo $action == 'add' ? 'Add Vehicle' : 'Update Vehicle'; ?>
                        </button>
                        <a href="vehicles.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
            <hr style="margin: 30px 0;">
        <?php endif; ?>
        
        <!-- Vehicles Table -->
        <div class="table-card">
            <div class="table-header">
                <h5 style="margin: 0;">Vehicles List</h5>
                <form method="GET" class="search-box">
                    <input type="text" name="search" placeholder="Search by vehicle number..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
                <a href="vehicles.php?action=add" class="add-btn">
                    <i class="fas fa-car-plus"></i> Add Vehicle
                </a>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th style="width: 50px;">Sr. No.</th>
                            <th>Vehicle No.</th>
                            <th>Owner</th>
                            <th>Type</th>
                            <th>Insurance</th>
                            <th>PUC</th>
                            <th>Tax</th>
                            <th>Permit</th>
                            <th style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sr_no = $offset + 1;
                        foreach ($vehicles as $vehicle): 
                            // Get owner info
                            $owner_info = null;
                            foreach ($all_users as $user) {
                                if ($user['id'] == $vehicle['user_id']) {
                                    $owner_info = $user;
                                    break;
                                }
                            }
                        ?>
                            <tr>
                                <td><strong><?php echo $sr_no++; ?></strong></td>
                                <td><strong><?php echo htmlspecialchars($vehicle['vehicle_number']); ?></strong></td>
                                <td>
                                    <div style="font-weight: 600; color: #333;">
                                        <?php echo $owner_info ? htmlspecialchars($owner_info['name']) : 'N/A'; ?>
                                    </div>
                                    <div style="font-size: 12px; color: #666; margin-top: 2px;">
                                        <i class="fas fa-phone"></i> <?php echo $owner_info ? htmlspecialchars($owner_info['mobile']) : 'N/A'; ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($vehicle['vehicle_type']); ?></td>
                                <td>
                                    <?php 
                                    if (!empty($vehicle['insurance_date']) && $vehicle['insurance_date'] !== '0000-00-00') {
                                        $status = Validator::getExpiryStatus($vehicle['insurance_date']);
                                        $color = Validator::getStatusColor($vehicle['insurance_date']);
                                        $is_expired = strtotime($vehicle['insurance_date']) < strtotime('today');
                                        $bg_color = $is_expired ? '#ffebee' : '#fff9c4';
                                        $text_color = $is_expired ? '#c62828' : '#f57f17';
                                    ?>
                                        <span style="background: <?php echo $bg_color; ?>; color: <?php echo $text_color; ?>; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                                            <?php echo date('d-M-Y', strtotime($vehicle['insurance_date'])); ?>
                                        </span>
                                    <?php } else {
                                        echo '<span style="color: #ccc; font-size: 11px;">-</span>';
                                    } ?>
                                </td>
                                <td>
                                    <?php 
                                    if (!empty($vehicle['puc_date']) && $vehicle['puc_date'] !== '0000-00-00') {
                                        $status = Validator::getExpiryStatus($vehicle['puc_date']);
                                        $color = Validator::getStatusColor($vehicle['puc_date']);
                                        $is_expired = strtotime($vehicle['puc_date']) < strtotime('today');
                                        $bg_color = $is_expired ? '#ffebee' : '#fff9c4';
                                        $text_color = $is_expired ? '#c62828' : '#f57f17';
                                    ?>
                                        <span style="background: <?php echo $bg_color; ?>; color: <?php echo $text_color; ?>; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                                            <?php echo date('d-M-Y', strtotime($vehicle['puc_date'])); ?>
                                        </span>
                                    <?php } else {
                                        echo '<span style="color: #ccc; font-size: 11px;">-</span>';
                                    } ?>
                                </td>
                                <td>
                                    <?php 
                                    if (!empty($vehicle['tax_date']) && $vehicle['tax_date'] !== '0000-00-00') {
                                        $status = Validator::getExpiryStatus($vehicle['tax_date']);
                                        $color = Validator::getStatusColor($vehicle['tax_date']);
                                        $is_expired = strtotime($vehicle['tax_date']) < strtotime('today');
                                        $bg_color = $is_expired ? '#ffebee' : '#fff9c4';
                                        $text_color = $is_expired ? '#c62828' : '#f57f17';
                                    ?>
                                        <span style="background: <?php echo $bg_color; ?>; color: <?php echo $text_color; ?>; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                                            <?php echo date('d-M-Y', strtotime($vehicle['tax_date'])); ?>
                                        </span>
                                    <?php } else {
                                        echo '<span style="color: #ccc; font-size: 11px;">-</span>';
                                    } ?>
                                </td>
                                <td>
                                    <?php 
                                    if (!empty($vehicle['permit_date']) && $vehicle['permit_date'] !== '0000-00-00') {
                                        $status = Validator::getExpiryStatus($vehicle['permit_date']);
                                        $color = Validator::getStatusColor($vehicle['permit_date']);
                                        $is_expired = strtotime($vehicle['permit_date']) < strtotime('today');
                                        $bg_color = $is_expired ? '#ffebee' : '#fff9c4';
                                        $text_color = $is_expired ? '#c62828' : '#f57f17';
                                    ?>
                                        <span style="background: <?php echo $bg_color; ?>; color: <?php echo $text_color; ?>; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                                            <?php echo date('d-M-Y', strtotime($vehicle['permit_date'])); ?>
                                        </span>
                                    <?php } else {
                                        echo '<span style="color: #ccc; font-size: 11px;">-</span>';
                                    } ?>
                                </td>
                                <td>
                                    <a href="vehicles.php?action=edit&id=<?php echo $vehicle['id']; ?>" class="action-btn edit-btn">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="vehicles.php?delete=<?php echo $vehicle['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center mt-4">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="vehicles.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
