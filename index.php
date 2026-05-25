<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (Auth::isAdminLoggedIn()) {
    header('Location: admin/dashboard.php');
    exit();
} elseif (Auth::isUserLoggedIn()) {
    header('Location: user/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Vehicle Management System - CVMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            padding: 15px 30px !important;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 22px;
            color: #667eea !important;
        }
        
        .navbar-brand i {
            margin-right: 10px;
        }
        
        .main-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        
        .hero-content {
            text-align: center;
            color: white;
            margin-bottom: 50px;
        }
        
        .hero-title {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 15px;
            animation: slideInDown 0.5s ease-out;
        }
        
        .hero-subtitle {
            font-size: 20px;
            opacity: 0.95;
            margin-bottom: 30px;
            animation: slideInUp 0.5s ease-out 0.1s both;
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        
        .buttons-container {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            animation: slideInUp 0.5s ease-out 0.2s both;
        }
        
        .btn-login {
            padding: 14px 40px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-admin {
            background: white;
            color: #667eea;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .btn-admin:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            color: #667eea;
        }
        
        .btn-user {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
        }
        
        .btn-user:hover {
            background: white;
            color: #667eea;
            border-color: white;
        }
        
        .features-section {
            background: white;
            padding: 60px 30px;
            border-radius: 20px 20px 0 0;
            margin-top: 50px;
        }
        
        .features-title {
            text-align: center;
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 40px;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .feature-card {
            text-align: center;
            padding: 30px 20px;
            border-radius: 12px;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            background: #f0f4ff;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .feature-icon {
            font-size: 40px;
            color: #667eea;
            margin-bottom: 15px;
        }
        
        .feature-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        
        .feature-desc {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
        }
        
        footer {
            background: rgba(0, 0, 0, 0.1);
            color: white;
            text-align: center;
            padding: 30px 20px;
            margin-top: 50px;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 32px;
            }
            
            .hero-subtitle {
                font-size: 16px;
            }
            
            .buttons-container {
                flex-direction: column;
            }
            
            .btn-login {
                width: 100%;
                justify-content: center;
            }
            
            .features-section {
                padding: 40px 20px;
            }
            
            .features-title {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <span class="navbar-brand">
                <i class="fas fa-car"></i> CVMS
            </span>
            <span class="navbar-text" style="color: #666;">
                Customer Vehicle Management System
            </span>
        </div>
    </nav>
    
    <!-- Main Container -->
    <div class="main-container">
        <div style="width: 100%;">
            <div class="hero-content">
                <h1 class="hero-title">🚗 Welcome to CVMS</h1>
                <p class="hero-subtitle">Efficiently manage your vehicle documents and expiry dates</p>
                
                <div class="buttons-container">
                    <a href="admin/login.php" class="btn-login btn-admin">
                        <i class="fas fa-shield-alt"></i> Admin Login
                    </a>
                    <a href="user/login.php" class="btn-login btn-user">
                        <i class="fas fa-user"></i> Customer Login
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Features Section -->
    <div class="features-section">
        <h2 class="features-title">✨ Key Features</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">📋</div>
                <div class="feature-title">Vehicle Management</div>
                <div class="feature-desc">Add, edit, and manage multiple vehicles with detailed information</div>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📅</div>
                <div class="feature-title">Expiry Tracking</div>
                <div class="feature-desc">Track insurance, PUC, tax, and permit expiry dates easily</div>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <div class="feature-title">WhatsApp Notifications</div>
                <div class="feature-desc">Get instant reminders via WhatsApp before documents expire</div>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <div class="feature-title">Secure & Safe</div>
                <div class="feature-desc">Your data is encrypted and protected with strong security measures</div>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <div class="feature-title">Reports & Analytics</div>
                <div class="feature-desc">Generate detailed expiry reports and track vehicle information</div>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <div class="feature-title">Mobile Friendly</div>
                <div class="feature-desc">Access your vehicle information anytime, anywhere on any device</div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer>
        <p>&copy; 2026 Customer Vehicle Management System. All rights reserved.</p>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
