# Customer Vehicle Management System (CVMS) - Setup Guide

## 🚀 Installation & Setup Instructions

### Prerequisites
- XAMPP installed and running
- PHP 7.4+ with MySQLi support
- MySQL/MariaDB
- Modern web browser

### Step 1: Database Setup

1. **Open phpMyAdmin**
   - Go to `http://localhost/phpmyadmin`
   - Login with default credentials (username: `root`, password: empty)

2. **Create Database**
   - Click on "SQL" tab
   - Copy the entire content from `database.sql` file in the project root
   - Paste it into the SQL editor
   - Click "GO" to execute

   **OR** Import the file:
   - Click on "Import" tab
   - Select `database.sql`
   - Click "Go"

### Step 2: Environment Configuration

1. **Edit `.env` file** (in project root directory)
   ```
   DB_HOST=localhost
   DB_USER=root
   DB_PASS=
   DB_NAME=cvms_db
   WB_API_KEY=your_api_key_here
   ```

2. **Get WhatsApp API Key**
   - Visit https://wbapi.in
   - Create an account
   - Generate API key from dashboard
   - Update `WB_API_KEY` in `.env` file

### Step 3: Project Access

1. **Start XAMPP**
   - Start Apache and MySQL services

2. **Access the Application**
   - Open browser
   - Go to: `http://localhost/Hatim%20mamu/`
   - Or: `http://localhost/Hatim\ mamu/`

### Step 4: Default Login Credentials

#### Admin Login
- **URL**: `http://localhost/Hatim%20mamu/admin/login.php`
- **Username**: `admin`
- **Password**: `admin123`

#### User Login
- **URL**: `http://localhost/Hatim%20mamu/user/login.php`
- **Note**: Users must be created by admin first

---

## 📋 Folder Structure

```
Hatim mamu/
├── admin/                    # Admin panel pages
│   ├── login.php
│   ├── dashboard.php
│   ├── users.php
│   ├── vehicles.php
│   ├── expiry-reports.php
│   ├── notifications.php
│   └── settings.php
├── user/                     # User panel pages
│   ├── login.php
│   └── dashboard.php
├── auth/
│   └── logout.php
├── config/
│   ├── env.php              # Environment configuration
│   └── database.php         # Database connection
├── includes/                # Core functions
│   ├── auth.php            # Authentication
│   ├── validator.php       # Validation & helpers
│   ├── whatsapp.php        # WhatsApp API
│   └── query_builder.php   # Database queries
├── api/                     # API endpoints
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── uploads/
│   └── vehicles/           # Vehicle images storage
├── templates/              # Reusable templates
├── cron/                   # Cron jobs for automation
├── .env                    # Environment variables
├── database.sql           # Database schema
└── index.php              # Home page
```

---

## ✨ Key Features

### Admin Dashboard
- View statistics (total users, vehicles, expiring documents)
- User management (add, edit, delete, search)
- Vehicle management with image upload
- Expiry reports with filtering
- WhatsApp notification history
- Settings for API configuration

### User Dashboard
- View own vehicles
- Check document expiry status
- View expiry dates with color indicators
- Responsive mobile-friendly design

### Vehicle Management
- Add multiple vehicles per user
- Upload vehicle images (JPG, PNG, max 5MB)
- Track 6 document types:
  - Insurance
  - PUC
  - Tax
  - Permit
  - E-Tax
  - Passing

### Document Expiry Management
- Automatic expiry tracking
- Color-coded status indicators:
  - 🔴 Red: Expired
  - 🟠 Orange: Expiring Soon (1-7 days)
  - 🔵 Blue: Expiring (8-30 days)
  - 🟢 Green: Valid (31+ days)

### WhatsApp Integration
- Send automated reminders
- Document expiry alerts
- Message history tracking
- Customizable message templates

---

## 🔧 Admin Operations

### Adding Users
1. Go to Admin Dashboard → Users Management
2. Click "Add User"
3. Fill in required fields (Name, Mobile, Username, Password)
4. Click "Add User"

### Adding Vehicles
1. Go to Admin Dashboard → Vehicles
2. Click "Add Vehicle"
3. Select user
4. Fill vehicle details
5. Upload vehicle image
6. Add expiry dates
7. Click "Add Vehicle"

### Sending WhatsApp Reminders
1. Go to Expiry Reports
2. Select document type and date range
3. Filter results
4. Click "Send Reminder" on vehicle card

### Generating Reports
1. Go to Expiry Reports
2. Select filters:
   - Document Type (Insurance, PUC, Tax, etc.)
   - Time Range (Expired, Today, 7 days, 30 days)
3. View filtered results

---

## 🔐 Security Features

- ✅ Password hashing (bcrypt)
- ✅ SQL injection protection (Prepared statements)
- ✅ XSS protection (HTML sanitization)
- ✅ Session-based authentication
- ✅ File upload validation
- ✅ CSRF protection ready

---

## 📱 Responsive Design

- ✅ Desktop (1920px+)
- ✅ Tablet (768px - 1024px)
- ✅ Mobile (320px - 767px)
- ✅ Touch-friendly buttons
- ✅ Optimized images

---

## 🎨 UI/UX Technologies Used

- Bootstrap 5
- Font Awesome Icons
- Custom CSS Gradients
- Smooth Animations
- Responsive Grid System

---

## 📞 Support

For issues or questions:
1. Check the `.env` configuration
2. Verify database tables exist
3. Ensure PHP extensions enabled (MySQLi)
4. Check file permissions for `/uploads` directory

---

## 📝 License

This project is built for educational and commercial use.

---

**Version**: 1.0  
**Last Updated**: May 2026
