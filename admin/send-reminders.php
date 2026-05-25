<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validator.php';
require_once __DIR__ . '/../includes/whatsapp.php';

if (!Auth::isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Base URL for AJAX calls
$baseUrl = '/Hatim mamu/';


$filter_type = isset($_POST['filter_type']) ? $_POST['filter_type'] : '';
$filter_range = isset($_POST['filter_range']) ? $_POST['filter_range'] : '';
$message = '';
$error = '';

// Get filtered vehicles - ALWAYS apply default filter on page load
$vehicles = [];
$where_conditions = [];

// Apply filter: use POST values if submitted, otherwise use default
if (!empty($filter_type)) {
    // User selected a specific document type
    $doc_field = '';
    switch ($filter_type) {
        case 'insurance': $doc_field = 'insurance_date'; break;
        case 'puc': $doc_field = 'puc_date'; break;
        case 'tax': $doc_field = 'tax_date'; break;
        case 'permit': $doc_field = 'permit_date'; break;
        case 'etax': $doc_field = 'etax_date'; break;
        case 'passing': $doc_field = 'passing_date'; break;
    }
    
    if ($doc_field) {
        if (empty($filter_range)) {
            // Show documents expiring in next 30 days
            $where_conditions[] = "$doc_field IS NOT NULL AND $doc_field != '0000-00-00' AND $doc_field BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        } elseif ($filter_range === 'expired') {
            $where_conditions[] = "$doc_field IS NOT NULL AND $doc_field != '0000-00-00' AND $doc_field < CURDATE()";
        } elseif ($filter_range === 'today') {
            $where_conditions[] = "$doc_field = CURDATE()";
        } elseif ($filter_range === '7days') {
            $where_conditions[] = "$doc_field IS NOT NULL AND $doc_field != '0000-00-00' AND $doc_field BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
        } elseif ($filter_range === '30days') {
            $where_conditions[] = "$doc_field IS NOT NULL AND $doc_field != '0000-00-00' AND $doc_field BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        }
    }
} else {
    // Default: show ALL vehicles that have ANY expiry date set (regardless of status)
    $where_conditions[] = "(
        (insurance_date IS NOT NULL AND insurance_date != '0000-00-00') OR
        (puc_date IS NOT NULL AND puc_date != '0000-00-00') OR
        (tax_date IS NOT NULL AND tax_date != '0000-00-00') OR
        (permit_date IS NOT NULL AND permit_date != '0000-00-00') OR
        (etax_date IS NOT NULL AND etax_date != '0000-00-00') OR
        (passing_date IS NOT NULL AND passing_date != '0000-00-00')
    )";
}

// Execute query
$query = "SELECT v.*, u.name, u.mobile FROM vehicles v JOIN users u ON v.user_id = u.id";
if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}
$query .= " ORDER BY v.created_at DESC";

$stmt = $db->prepare($query);
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    $vehicles = $result->fetch_all(MYSQLI_ASSOC);
}

// Handle bulk send
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_reminders'])) {
    $selected_vehicles = isset($_POST['selected_vehicles']) ? $_POST['selected_vehicles'] : [];
    
    if (empty($selected_vehicles)) {
        $error = 'Please select at least one vehicle';
    } else {
        // Create a new batch
        $batch_name = 'Batch_' . date('Y-m-d_H-i-s');
        $total_count = count($selected_vehicles);
        
        $batchStmt = $db->prepare("INSERT INTO message_batch (batch_name, total_count, status) VALUES (?, ?, 'processing')");
        $batchStmt->bind_param("si", $batch_name, $total_count);
        $batchStmt->execute();
        $batch_id = $batchStmt->insert_id;
        
        // Add all messages to queue
        $queued = 0;
        foreach ($selected_vehicles as $vehicle_id) {
            $vehicle_id = intval($vehicle_id);
            
            // Check if vehicle already has a pending message in queue
            $checkStmt = $db->prepare("SELECT id FROM message_queue WHERE vehicle_id = ? AND status = 'pending' LIMIT 1");
            $checkStmt->bind_param("i", $vehicle_id);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                continue; // Skip this vehicle, already queued
            }
            
            // Get vehicle and user details
            $vehicleStmt = $db->prepare("
                SELECT v.*, u.id as user_id, u.name, u.mobile 
                FROM vehicles v 
                JOIN users u ON v.user_id = u.id 
                WHERE v.id = ?
            ");
            $vehicleStmt->bind_param("i", $vehicle_id);
            $vehicleStmt->execute();
            $vehicleResult = $vehicleStmt->get_result();
            
            if ($vehicleResult->num_rows > 0) {
                $vehicle = $vehicleResult->fetch_assoc();
                
                // Build message using WhatsAppAPI
                $whatsapp = new WhatsAppAPI();
                
                // Use reflection to access private method
                $class = new ReflectionClass('WhatsAppAPI');
                $methodBuild = $class->getMethod('buildExpiryMessage');
                $methodBuild->setAccessible(true);
                $message = $methodBuild->invoke($whatsapp, $vehicle);
                
                $methodFormat = $class->getMethod('formatPhoneNumber');
                $methodFormat->setAccessible(true);
                $phone = $methodFormat->invoke($whatsapp, $vehicle['mobile']);
                
                // Add to queue
                $queueStmt = $db->prepare("
                    INSERT INTO message_queue (vehicle_id, user_id, phone_number, message, status) 
                    VALUES (?, ?, ?, ?, 'pending')
                ");
                $queueStmt->bind_param("iiss", $vehicle_id, $vehicle['user_id'], $phone, $message);
                if ($queueStmt->execute()) {
                    $queued++;
                }
            }
        }
        
        $message = "✓ Queued $queued messages for sending. Processing will start automatically...";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Reminders - CVMS</title>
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
        
        .vehicle-list {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        
        .vehicle-checkbox {
            margin-bottom: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 3px solid #667eea;
        }
        
        .vehicle-checkbox:hover {
            background: #f0f4ff;
        }
        
        .expiring-documents {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 4px;
            padding: 10px;
            margin-top: 8px;
        }
        
        .doc-badge {
            display: inline-block;
            margin-right: 6px;
            margin-bottom: 4px;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            color: white;
            white-space: nowrap;
        }
        
        .vehicle-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn-send {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .select-all-checkbox {
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                margin-left: 200px;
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
            <a href="expiry-reports.php"><i class="fas fa-file-alt"></i> Expiry Reports</a>
            <a href="send-reminders.php" class="active"><i class="fas fa-envelope"></i> Send Reminders</a>
            <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
            <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
            <hr style="border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0;">
            <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-navbar">
            <h2 style="margin: 0;"><i class="fas fa-envelope"></i> Send WhatsApp Reminders</h2>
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
        
        <!-- Filter Section -->
        <div class="filter-card">
            <h5 style="margin-bottom: 15px;">Filter Vehicles to Remind</h5>
            <form method="POST">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Document Type</label>
                        <select class="form-control" name="filter_type">
                            <option value="">-- All Documents --</option>
                            <option value="insurance">Insurance</option>
                            <option value="puc">PUC</option>
                            <option value="tax">Tax</option>
                            <option value="permit">Permit</option>
                            <option value="etax">E-Tax</option>
                            <option value="passing">Passing</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Time Range</label>
                        <select class="form-control" name="filter_range">
                            <option value="">-- All Dates --</option>
                            <option value="expired">Expired</option>
                            <option value="today">Expiring Today</option>
                            <option value="7days">Next 7 Days</option>
                            <option value="30days">Next 30 Days</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100" name="filter">
                            <i class="fas fa-search"></i> Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Vehicles List -->
        <?php if (count($vehicles) > 0): ?>
            <div class="vehicle-list">
                <form method="POST">
                    <div class="select-all-checkbox">
                        <input type="checkbox" id="select-all"> 
                        <label for="select-all"><strong>Select All</strong></label>
                    </div>
                    
                    <?php foreach ($vehicles as $vehicle): ?>
                        <div class="vehicle-checkbox">
                            <div class="vehicle-info">
                                <div style="flex: 1;">
                                    <input type="checkbox" name="selected_vehicles[]" value="<?php echo $vehicle['id']; ?>" class="vehicle-check">
                                    <strong><?php echo htmlspecialchars($vehicle['vehicle_number']); ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($vehicle['name']); ?> 
                                        - <i class="fas fa-phone"></i> <?php echo htmlspecialchars($vehicle['mobile']); ?>
                                    </small>
                                    <br>
                                    <small style="margin-top: 8px; display: block;">
                                        <div class="expiring-documents">
                                            <strong style="color: #333;">📋 Expiring Documents:</strong>
                                            <div style="margin-top: 6px;">
                                                <?php 
                                                $expiring_docs = [];
                                                $docs = [
                                                    'insurance_date' => '🛡️ Insurance',
                                                    'puc_date' => '💨 PUC',
                                                    'tax_date' => '💰 Tax',
                                                    'permit_date' => '📄 Permit',
                                                    'etax_date' => '📱 E-Tax',
                                                    'passing_date' => '✅ Passing'
                                                ];
                                                
                                                foreach ($docs as $field => $label) {
                                                    if (!empty($vehicle[$field])) {
                                                        $status = Validator::getExpiryStatus($vehicle[$field]);
                                                        $color = Validator::getStatusColor($vehicle[$field]);
                                                        $expiring_docs[] = $label;
                                                        ?>
                                                        <span class="doc-badge" style="background: <?php echo $color; ?>;">
                                                            <?php echo htmlspecialchars($label); ?> • <?php echo date('d-m-Y', strtotime($vehicle[$field])); ?>
                                                        </span>
                                                        <?php
                                                    }
                                                }
                                                
                                                if (empty($expiring_docs)) {
                                                    echo '<small style="color: #666;">No documents to track</small>';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div style="margin-top: 25px;">
                        <button type="submit" name="send_reminders" class="btn-send">
                            <i class="fas fa-paper-plane"></i> Send Reminders to Selected
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-circle"></i> 
                <strong>No vehicles found!</strong> Please:
                <ul style="margin: 10px 0 0 20px;">
                    <li>✅ Add vehicles: Go to <a href="vehicles.php"><strong>Vehicles</strong></a></li>
                    <li>✅ Add expiry dates: Edit each vehicle and set at least one expiry date</li>
                    <li>✅ Refresh this page after adding data</li>
                    <li>For debugging, visit <a href="../debug_vehicles.php"><strong>debug_vehicles.php</strong></a></li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Task Progress Indicator -->
    <div class="task-indicator" id="taskIndicator">
        <svg class="progress-ring" id="progressRing">
            <circle class="progress-ring-circle" id="progressCircle" stroke="white" r="39" cx="40" cy="40" />
        </svg>
        <div class="task-count">
            <div class="task-number" id="taskNumber">0</div>
            <div class="task-label">Sending...</div>
        </div>
    </div>
    
    <!-- Task Popup Details -->
    <div class="task-popup" id="taskPopup">
        <div class="task-popup-title">📬 Message Queue</div>
        <div class="task-stat">
            <span class="task-stat-label">Total:</span>
            <span class="task-stat-value" id="taskTotal">0</span>
        </div>
        <div class="task-stat">
            <span class="task-stat-label">Sent:</span>
            <span class="task-stat-value" id="taskSent">0</span>
        </div>
        <div class="task-stat">
            <span class="task-stat-label">Remaining:</span>
            <span class="task-stat-value" id="taskRemaining">0</span>
        </div>
        <div class="task-progress-bar">
            <div class="task-progress-fill" id="taskProgressFill"></div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Task Progress Manager
        const TaskProgress = {
            taskIndicator: document.getElementById('taskIndicator'),
            taskPopup: document.getElementById('taskPopup'),
            taskNumber: document.getElementById('taskNumber'),
            taskTotal: document.getElementById('taskTotal'),
            taskSent: document.getElementById('taskSent'),
            taskRemaining: document.getElementById('taskRemaining'),
            taskProgressFill: document.getElementById('taskProgressFill'),
            progressCircle: document.getElementById('progressCircle'),
            pollInterval: null,
            
            show: function() {
                this.taskIndicator.classList.add('active');
                this.pollProgress();
            },
            
            hide: function() {
                this.taskIndicator.classList.remove('active');
                this.taskPopup.classList.remove('show');
                if (this.pollInterval) {
                    clearInterval(this.pollInterval);
                }
            },
            
            pollProgress: function() {
                fetch('<?php echo $baseUrl; ?>process-queue.php?action=status')
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'processing') {
                            this.updateProgress(data);
                            if (!this.pollInterval) {
                                this.pollInterval = setInterval(() => this.pollProgress(), 2000);
                            }
                        } else if (data.status === 'idle') {
                            this.hide();
                        }
                    })
                    .catch(error => console.error('Error polling progress:', error));
            },
            
            updateProgress: function(data) {
                const progress = (data.sent / data.total) * 100;
                
                this.taskNumber.textContent = data.sent;
                this.taskTotal.textContent = data.total;
                this.taskSent.textContent = data.sent;
                this.taskRemaining.textContent = data.remaining;
                
                // Update progress bar
                this.taskProgressFill.style.width = progress + '%';
                
                // Update progress ring
                const circumference = 2 * Math.PI * 39;
                const offset = circumference - (progress / 100) * circumference;
                this.progressCircle.style.strokeDashoffset = offset;
                
                // Show popup on hover
                this.taskIndicator.addEventListener('mouseenter', () => {
                    this.taskPopup.classList.add('show');
                });
                
                this.taskPopup.addEventListener('mouseleave', () => {
                    this.taskPopup.classList.remove('show');
                });
                
                // Auto-hide when complete
                if (progress >= 100) {
                    setTimeout(() => this.hide(), 2000);
                }
            },
            
            processQueue: function() {
                fetch('<?php echo $baseUrl; ?>process-queue.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            this.pollProgress();
                            if (!data.batch_complete) {
                                setTimeout(() => this.processQueue(), 500);
                            }
                        }
                    })
                    .catch(error => console.error('Error processing queue:', error));
            }
        };
        
        // Check if there's an active batch on page load
        window.addEventListener('load', function() {
            fetch('<?php echo $baseUrl; ?>process-queue.php?action=status')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'processing') {
                        TaskProgress.show();
                        // Start processing queue
                        TaskProgress.processQueue();
                    }
                });
        });
        
        // Select all checkbox functionality
        const selectAllCheckbox = document.getElementById('select-all');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('.vehicle-check');
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
            });
            
            // Update select-all checkbox state
            document.querySelectorAll('.vehicle-check').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const selectAll = document.getElementById('select-all');
                    const allChecked = document.querySelectorAll('.vehicle-check:checked').length === document.querySelectorAll('.vehicle-check').length;
                    selectAll.checked = allChecked;
                });
            });
            
            // Handle form submission
            const form = document.querySelector('form[method="POST"]');
            if (form) {
                form.addEventListener('submit', function() {
                    setTimeout(() => {
                        TaskProgress.show();
                        TaskProgress.processQueue();
                    }, 1000);
                });
            }
        }
    </script>
</body>
</html>
