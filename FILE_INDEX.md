# 📚 File Index & Project Map - CVMS

## 📁 Complete Project Structure

```
Hatim mamu/                          # Project Root
├── 📄 index.php                     # Home/Landing page
├── 📄 database.sql                  # Database schema & setup
├── 📄 .env                          # Environment configuration
├── 📄 .gitignore                    # Git ignore rules
├── 📖 README.md                     # Project overview
├── 📖 SETUP_GUIDE.md               # Detailed setup instructions
├── 📖 QUICK_REFERENCE.md           # Quick lookup guide
├── 📖 INSTALLATION_CHECKLIST.md    # Setup verification
│
├── 📂 admin/                        # Admin Panel
│   ├── login.php                    # Admin login page
│   ├── dashboard.php                # Admin dashboard with stats
│   ├── users.php                    # User management (CRUD)
│   ├── vehicles.php                 # Vehicle management (CRUD)
│   ├── expiry-reports.php          # Document expiry reports
│   ├── send-reminders.php          # Bulk WhatsApp reminders
│   ├── notifications.php            # Message history
│   └── settings.php                 # API configuration
│
├── 📂 user/                         # User Panel
│   ├── login.php                    # User login page
│   └── dashboard.php                # User vehicle dashboard
│
├── 📂 auth/
│   └── logout.php                   # Logout handler
│
├── 📂 config/
│   ├── env.php                      # Environment loader
│   └── database.php                 # Database connection
│
├── 📂 includes/                     # Core Libraries
│   ├── auth.php                     # Authentication logic
│   ├── validator.php                # Input validation & helpers
│   ├── whatsapp.php                 # WhatsApp API integration
│   └── query_builder.php            # Database queries
│
├── 📂 api/
│   └── send-reminder.php            # WhatsApp reminder API
│
├── 📂 assets/
│   ├── css/
│   │   └── style.css                # Global CSS styles
│   ├── js/
│   │   └── script.js                # JavaScript utilities
│   └── images/                      # App images & icons
│
├── 📂 uploads/
│   └── vehicles/                    # Vehicle image storage
│
└── 📂 cron/
    └── send-reminders.php          # Automated reminder script
```

## 📄 Documentation Files

| File | Purpose | Read When |
|------|---------|-----------|
| `README.md` | Project overview & tech stack | First - understand project |
| `SETUP_GUIDE.md` | Step-by-step installation | Before installing |
| `QUICK_REFERENCE.md` | Quick lookup & commands | During development |
| `INSTALLATION_CHECKLIST.md` | Verification checklist | After installing |
| `database.sql` | Database schema | Setting up database |

## 🔑 Key Files by Function

### Authentication
- `config/database.php` - Database connection
- `includes/auth.php` - Login/logout logic
- `admin/login.php` - Admin login form
- `user/login.php` - User login form
- `auth/logout.php` - Logout handler

### User Management
- `admin/users.php` - Add/edit/delete users
- `includes/query_builder.php` - User queries

### Vehicle Management
- `admin/vehicles.php` - Add/edit/delete vehicles
- `includes/query_builder.php` - Vehicle queries
- `includes/validator.php` - Image validation

### Expiry Management
- `admin/expiry-reports.php` - Filter & view expiry
- `includes/validator.php` - Status calculations

### WhatsApp Integration
- `admin/send-reminders.php` - Bulk reminder UI
- `includes/whatsapp.php` - WhatsApp API class
- `api/send-reminder.php` - API endpoint
- `cron/send-reminders.php` - Automated script

### User Facing
- `user/dashboard.php` - Vehicle display
- `user/login.php` - User login
- `index.php` - Home page

## 🔐 Configuration Files

| File | Edits Needed |
|------|--------------|
| `.env` | Database credentials, API key |
| `config/database.php` | Usually auto from .env |
| `includes/auth.php` | Password hash cost (if needed) |

## 📊 Database Schema

### Tables
1. **admins** - Admin user accounts
2. **users** - Customer accounts
3. **vehicles** - Vehicle information
4. **notifications** - Message history

## 🎨 Frontend Assets

### CSS
- `assets/css/style.css` - Global styles

### JavaScript
- `assets/js/script.js` - Utility functions

### Bootstrap & Icons
- Bootstrap 5 (CDN)
- Font Awesome 6 (CDN)

## 🔄 Main Workflows

### Admin Workflow
1. `admin/login.php` → `admin/dashboard.php`
2. → `admin/users.php` (manage users)
3. → `admin/vehicles.php` (manage vehicles)
4. → `admin/send-reminders.php` (send alerts)
5. → `admin/expiry-reports.php` (view reports)

### User Workflow
1. `user/login.php` → `user/dashboard.php`
2. → View vehicles & expiry status

## 🧩 PHP Classes & Functions

### Auth Class (`includes/auth.php`)
- `Auth::hashPassword()` - Hash password
- `Auth::verifyPassword()` - Verify password
- `Auth::adminLogin()` - Admin login
- `Auth::userLogin()` - User login
- `Auth::isAdminLoggedIn()` - Check admin session
- `Auth::isUserLoggedIn()` - Check user session
- `Auth::logout()` - Logout user

### Validator Class (`includes/validator.php`)
- `Validator::isValidEmail()` - Email validation
- `Validator::isValidPhone()` - Phone validation
- `Validator::isValidImageFile()` - File validation
- `Validator::getExpiryStatus()` - Calculate status
- `Validator::getStatusColor()` - Get color code
- `Validator::sanitizeString()` - XSS prevention

### QueryBuilder Class (`includes/query_builder.php`)
- `getAllUsers()` - Get users with pagination
- `getUserById()` - Get single user
- `addUser()` - Create user
- `updateUser()` - Update user
- `deleteUser()` - Delete user
- `getAllVehicles()` - Get vehicles
- `getVehicleById()` - Get single vehicle
- `addVehicle()` - Create vehicle
- `updateVehicle()` - Update vehicle
- `deleteVehicle()` - Delete vehicle
- `getDashboardStats()` - Dashboard data

### WhatsAppAPI Class (`includes/whatsapp.php`)
- `sendMessage()` - Send WhatsApp message
- `sendExpiryReminder()` - Send expiry alert

## 🚀 API Endpoints

### POST `/api/send-reminder.php`
- Parameter: `vehicle_id` (int)
- Returns: JSON with status & message

## 📱 Pages & Routes

| Route | Role | Purpose |
|-------|------|---------|
| `/` | Public | Home page |
| `/admin/login.php` | Public | Admin login |
| `/user/login.php` | Public | User login |
| `/admin/dashboard.php` | Admin | Dashboard |
| `/admin/users.php` | Admin | Manage users |
| `/admin/vehicles.php` | Admin | Manage vehicles |
| `/admin/expiry-reports.php` | Admin | View reports |
| `/admin/send-reminders.php` | Admin | Send alerts |
| `/admin/notifications.php` | Admin | View messages |
| `/admin/settings.php` | Admin | API settings |
| `/user/dashboard.php` | User | View vehicles |
| `/auth/logout.php` | Any | Logout |

## 🔗 Navigation Structure

```
Home (index.php)
├── Admin Login → Admin Dashboard
│   ├── Users
│   ├── Vehicles
│   ├── Expiry Reports
│   ├── Send Reminders
│   ├── Notifications
│   └── Settings
└── User Login → User Dashboard
```

## 💾 Data Models

### User Object
```
{
  id, name, mobile, alternate_mobile, 
  address, username, password, created_at
}
```

### Vehicle Object
```
{
  id, user_id, vehicle_number, vehicle_model, 
  vehicle_type, vehicle_image, 
  tax_date, insurance_date, puc_date, 
  permit_date, etax_date, passing_date,
  created_at, updated_at
}
```

### Notification Object
```
{
  id, vehicle_id, message, status, sent_at
}
```

## 🎯 Customization Points

1. **Styling** - Edit `assets/css/style.css`
2. **Sidebar Colors** - Edit color in navigation sections
3. **Messages** - Edit strings in PHP files
4. **Database** - Modify schema in `database.sql`
5. **API** - Update endpoint URL in `.env`

## 📖 Learning Resources

- PHP: https://www.php.net
- MySQL: https://www.mysql.com
- Bootstrap: https://getbootstrap.com
- Font Awesome: https://fontawesome.com

---

**File Last Updated**: May 2026  
**Total Files**: 30+  
**Total Lines of Code**: 5000+  
**Documentation Files**: 5
