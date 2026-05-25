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

$action = isset($_GET['action']) ? $_GET['action'] : '';
$message = '';
$error = '';
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle Add User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'add') {
    $name = Validator::sanitizeString($_POST['name'] ?? '');
    $mobile = Validator::sanitizeString($_POST['mobile'] ?? '');
    $alternate_mobile = Validator::sanitizeString($_POST['alternate_mobile'] ?? '');
    $address = Validator::sanitizeString($_POST['address'] ?? '');
    $username = Validator::sanitizeString($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($mobile) || empty($username) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif (!Validator::isValidPhone($mobile)) {
        $error = 'Invalid phone number';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Check if username already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Username already exists';
        } else {
            $data = [
                'name' => $name,
                'mobile' => $mobile,
                'alternate_mobile' => $alternate_mobile,
                'address' => $address,
                'username' => $username,
                'password' => $password
            ];
            
            if ($queryBuilder->addUser($data)) {
                header('Location: users.php?status=success');
                exit();
            } else {
                $error = 'Error adding user. Please try again.';
            }
        }
    }
}

// Handle Edit User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'edit') {
    $user_id = intval($_POST['user_id']);
    $name = Validator::sanitizeString($_POST['name'] ?? '');
    $mobile = Validator::sanitizeString($_POST['mobile'] ?? '');
    $alternate_mobile = Validator::sanitizeString($_POST['alternate_mobile'] ?? '');
    $address = Validator::sanitizeString($_POST['address'] ?? '');
    
    if (empty($name) || empty($mobile)) {
        $error = 'Please fill in required fields';
    } elseif (!Validator::isValidPhone($mobile)) {
        $error = 'Invalid phone number';
    } else {
        $data = [
            'name' => $name,
            'mobile' => $mobile,
            'alternate_mobile' => $alternate_mobile,
            'address' => $address
        ];
        
        if ($queryBuilder->updateUser($user_id, $data)) {
            header('Location: users.php?status=updated');
            exit();
        } else {
            $error = 'Error updating user';
        }
    }
}

// Handle Delete User
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    if ($queryBuilder->deleteUser($del_id)) {
        header('Location: users.php?status=deleted');
        exit();
    }
}

// Get users list
$search = isset($_GET['search']) ? Validator::sanitizeString($_GET['search']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$users = $queryBuilder->getAllUsers($search, $limit, $offset);
$total_users = $queryBuilder->countUsers($search);
$total_pages = ceil($total_users / $limit);

// Get single user for edit
$edit_user = null;
if ($action == 'edit' && $user_id > 0) {
    $edit_user = $queryBuilder->getUserById($user_id);
    if (!$edit_user) {
        $action = '';
    }
}

$status = isset($_GET['status']) ? $_GET['status'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - CVMS</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        
        .table {
            margin: 0;
        }
        
        .table thead th {
            background: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: #333;
        }
        
        .table td {
            vertical-align: middle;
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
        
        .edit-btn:hover {
            background: #4d5ac8;
        }
        
        .delete-btn {
            background: #f5576c;
            color: white;
        }
        
        .delete-btn:hover {
            background: #d63447;
        }
        
        .modal {
            display: none;
        }
        
        .modal.active {
            display: block;
        }
        
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            display: none;
        }
        
        .modal-overlay.active {
            display: block;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                margin-left: 200px;
                padding: 15px;
            }
            
            .table-header {
                flex-direction: column;
            }
            
            .search-box {
                width: 100%;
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
            <a href="users.php" class="active"><i class="fas fa-users"></i> Users Management</a>
            <a href="vehicles.php"><i class="fas fa-car"></i> Vehicles</a>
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
            <h2 style="margin: 0;">Users Management</h2>
        </div>
        
        <?php if (!empty($status)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                    if ($status === 'success') echo '✓ User added successfully!';
                    elseif ($status === 'updated') echo '✓ User updated successfully!';
                    elseif ($status === 'deleted') echo '✓ User deleted successfully!';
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
        
        <!-- Add/Edit User Form -->
        <?php if ($action == 'add' || $action == 'edit'): ?>
            <div class="table-card" style="background: #f8f9fa;">
                <h5 style="margin-bottom: 20px;"><?php echo $action == 'add' ? 'Add New User' : 'Edit User'; ?></h5>
                
                <form method="POST">
                    <?php if ($action == 'edit'): ?>
                        <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" class="form-control" name="name" value="<?php echo $edit_user['name'] ?? ''; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mobile Number *</label>
                            <input type="text" class="form-control" name="mobile" value="<?php echo $edit_user['mobile'] ?? ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Alternate Mobile</label>
                            <input type="text" class="form-control" name="alternate_mobile" value="<?php echo $edit_user['alternate_mobile'] ?? ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Address</label>
                            <input type="text" class="form-control" name="address" value="<?php echo $edit_user['address'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <?php if ($action == 'add'): ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username *</label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password *</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo $action == 'add' ? 'Add User' : 'Update User'; ?>
                        </button>
                        <a href="users.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
            <hr style="margin: 30px 0;">
        <?php endif; ?>
        
        <!-- Users Table -->
        <div class="table-card">
            <div class="table-header">
                <h5 style="margin: 0;">Users List</h5>
                <form method="GET" class="search-box">
                    <input type="text" name="search" placeholder="Search by name, mobile..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
                <a href="users.php?action=add" class="add-btn">
                    <i class="fas fa-user-plus"></i> Add User
                </a>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>Username</th>
                            <th>Address</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['name']); ?></td>
                                <td><?php echo htmlspecialchars($user['mobile']); ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['address'] ?? 'N/A'); ?></td>
                                <td><?php echo date('d-M-Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <a href="users.php?action=edit&id=<?php echo $user['id']; ?>" class="action-btn edit-btn">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="users.php?delete=<?php echo $user['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure?');">
                                        <i class="fas fa-trash"></i> Delete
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
                                <a class="page-link" href="users.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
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
