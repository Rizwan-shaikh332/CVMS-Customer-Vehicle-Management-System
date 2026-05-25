# 🚗 Customer Vehicle Management System (CVMS)

A complete web-based solution for managing customer vehicles and tracking document expiry dates with WhatsApp notifications.

## ✨ Features

### 🔐 Authentication
- Separate admin and user login systems
- Password hashing with bcrypt
- Session-based authentication
- Secure logout functionality

### 📊 Admin Dashboard
- Real-time statistics dashboard
- Total users and vehicles count
- Expiring documents overview
- Quick action buttons

### 👥 User Management
- Add new users with validation
- Edit user information
- Delete users with cascade
- Search users by name/mobile
- Pagination support

### 🚗 Vehicle Management
- Add multiple vehicles per user
- Vehicle image upload (JPG, PNG)
- Track 6 document types (Insurance, PUC, Tax, Permit, E-Tax, Passing)
- Edit vehicle details
- Delete vehicles
- Vehicle search functionality

### 📅 Expiry Management
- Automatic expiry date tracking
- Color-coded status indicators:
  - 🔴 Red: Expired
  - 🟠 Orange: Expiring Soon (1-7 days)
  - 🔵 Blue: Expiring (8-30 days)
  - 🟢 Green: Valid (31+ days)

### 📋 Expiry Reports
- Filter by document type
- Filter by time range
- View detailed expiry information
- Export-ready data

### 📱 WhatsApp Integration
- Send automated reminders
- Document expiry alerts
- Notification history tracking
- Message templates
- API integration with wbapi.in

### 👤 User Dashboard
- View own vehicles
- Check expiry status
- Mobile-friendly interface
- Real-time status updates

### 📱 Responsive Design
- Desktop optimized
- Tablet friendly
- Mobile responsive
- Touch-friendly buttons

---

## 🛠️ Technology Stack

| Layer | Technology |
|-------|-----------|
| **Frontend** | HTML5, CSS3, Bootstrap 5, JavaScript |
| **Backend** | PHP 7.4+ |
| **Database** | MySQL 5.7+ / MariaDB |
| **Server** | XAMPP / Apache |
| **API** | WhatsApp API (wbapi.in) |
| **Icons** | Font Awesome 6 |

---

## 📋 System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- XAMPP or similar local server
- Modern web browser (Chrome, Firefox, Safari, Edge)
- Internet connection (for WhatsApp API)

---

## 🚀 Quick Start

### 1. Install & Setup

```bash
# Copy project to XAMPP htdocs
cp -r cvms c:/xampp/htdocs/

# Start XAMPP (Apache & MySQL)
# Open browser: http://localhost/cvms
```

### 2. Database Setup

- Open phpMyAdmin: `http://localhost/phpmyadmin`
- Import `database.sql` file
- Create database automatically

### 3. Configuration

Edit `.env` file:
```
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=cvms_db
WB_API_KEY=your_api_key_here
```

### 4. Access Application

- **Home**: `http://localhost/cvms`
- **Admin Panel**: `http://localhost/cvms/admin/login.php`
- **User Panel**: `http://localhost/cvms/user/login.php`

### 5. Default Credentials

```
Username: admin
Password: admin123
```

---

## 📁 Project Structure

```
cvms/
├── admin/                     # Admin panel
│   ├── login.php
│   ├── dashboard.php
│   ├── users.php
│   ├── vehicles.php
│   ├── expiry-reports.php
│   ├── notifications.php
│   └── settings.php
├── user/                      # User panel
│   ├── login.php
│   └── dashboard.php
├── auth/
│   └── logout.php
├── config/
│   ├── env.php
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── validator.php
│   ├── whatsapp.php
│   └── query_builder.php
├── api/
│   └── send-reminder.php
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── uploads/
│   └── vehicles/
├── cron/
│   └── send-reminders.php
├── database.sql
├── .env
└── index.php
```

---

## 🔐 Security Features

✅ **SQL Injection Prevention** - Prepared statements  
✅ **XSS Protection** - Input sanitization  
✅ **Password Hashing** - bcrypt algorithm  
✅ **Session Security** - Secure session management  
✅ **File Upload Validation** - MIME type checking  
✅ **CSRF Ready** - Token implementation ready  

---

## 📱 API Endpoints

### Send WhatsApp Reminder
```
POST /api/send-reminder.php
Parameters:
  - vehicle_id (int)

Response:
{
  "status": true,
  "message": "WhatsApp reminder sent successfully",
  "phone": "9876543210",
  "vehicle_number": "MH01AB1234"
}
```

---

## 🎨 UI Components

- ✨ Modern gradient backgrounds
- 🎯 Smooth animations
- 📊 Data tables with pagination
- 📋 Modal dialogs
- 🔔 Alert notifications
- 📱 Mobile-first design
- ♿ Accessible forms

---

## 🔄 Workflow

### Admin Workflow
1. Login to admin panel
2. Add users
3. Add vehicles for users
4. Set expiry dates
5. Monitor expiry dates
6. Send WhatsApp reminders
7. View notification history

### User Workflow
1. Receive login credentials
2. Login to user panel
3. View own vehicles
4. Check expiry dates
5. Get WhatsApp reminders

---

## 📊 Database Schema

### Admins Table
- id, username, password, created_at

### Users Table
- id, name, mobile, alternate_mobile, address, username, password, created_at

### Vehicles Table
- id, user_id, vehicle_number, vehicle_model, vehicle_type, vehicle_image
- tax_date, insurance_date, puc_date, permit_date, etax_date, passing_date
- created_at, updated_at

### Notifications Table
- id, vehicle_id, message, status, sent_at

---

## 🚀 Performance Optimizations

- Database indexes on frequently used columns
- Prepared statements for query optimization
- Efficient pagination
- Image optimization
- Responsive image loading
- Browser caching headers

---

## 🐛 Troubleshooting

### Database Connection Error
- Check MySQL is running
- Verify `.env` credentials
- Ensure database exists

### WhatsApp API Not Working
- Verify API key in settings
- Check internet connection
- Ensure wbapi.in service is active

### File Upload Issues
- Check `/uploads/vehicles` permissions (755)
- Verify file size limit
- Ensure PHP upload_max_filesize configured

### Login Issues
- Clear browser cache
- Check PHP sessions enabled
- Verify cookies allowed

---

## 📝 License

This project is created for educational and commercial use.

---

## 👨‍💻 Developer

**Customer Vehicle Management System v1.0**  
Built with ❤️ for vehicle management

---

## 📞 Support & Documentation

Refer to `SETUP_GUIDE.md` for detailed setup instructions.

---

**Last Updated**: May 2026  
**Version**: 1.0
