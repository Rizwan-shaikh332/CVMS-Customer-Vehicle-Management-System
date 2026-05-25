# Quick Reference Guide - CVMS

## 🔑 Default Credentials

```
Admin Login:
  URL: http://localhost/Hatim%20mamu/admin/login.php
  Username: admin
  Password: admin123

User Login:
  URL: http://localhost/Hatim%20mamu/user/login.php
  (Create users through admin panel)
```

## 📁 Important Files

| File | Purpose |
|------|---------|
| `database.sql` | Database schema and tables |
| `.env` | Configuration and API keys |
| `config/database.php` | DB connection setup |
| `includes/auth.php` | Authentication logic |
| `includes/validator.php` | Input validation |
| `includes/whatsapp.php` | WhatsApp API integration |

## 🚀 Core Pages

### Admin Panel
- **Dashboard**: `admin/dashboard.php` - Overview and statistics
- **Users**: `admin/users.php` - User management (CRUD)
- **Vehicles**: `admin/vehicles.php` - Vehicle management
- **Expiry Reports**: `admin/expiry-reports.php` - Document tracking
- **Send Reminders**: `admin/send-reminders.php` - Bulk WhatsApp sending
- **Notifications**: `admin/notifications.php` - Message history
- **Settings**: `admin/settings.php` - API configuration

### User Panel
- **Dashboard**: `user/dashboard.php` - View own vehicles

### Authentication
- **Admin Login**: `admin/login.php`
- **User Login**: `user/login.php`
- **Logout**: `auth/logout.php`

## 🔧 Configuration

### .env Variables
```
DB_HOST=localhost          # MySQL host
DB_USER=root              # MySQL username
DB_PASS=                  # MySQL password
DB_NAME=cvms_db           # Database name
WB_API_KEY=YOUR_KEY_HERE  # WhatsApp API key
WB_API_URL=https://wbapi.in/api/send-text
APP_NAME=CVMS
APP_URL=http://localhost/Hatim%20mamu
```

### WhatsApp API Setup
1. Visit https://wbapi.in
2. Create account and get API key
3. Update `WB_API_KEY` in `.env`
4. Go to `admin/settings.php` to configure

## 📊 Database Tables

### admins
- id, username, password, created_at

### users
- id, name, mobile, alternate_mobile, address, username, password, created_at

### vehicles
- id, user_id, vehicle_number, vehicle_model, vehicle_type, vehicle_image
- tax_date, insurance_date, puc_date, permit_date, etax_date, passing_date
- created_at, updated_at

### notifications
- id, vehicle_id, message, status, sent_at

## 🎯 Workflow Examples

### Adding a New User
1. Admin → Users → Add User
2. Fill form and submit
3. User can now login with credentials

### Adding a Vehicle
1. Admin → Vehicles → Add Vehicle
2. Select user
3. Fill vehicle details and dates
4. Upload image
5. Save

### Sending Reminders
1. Admin → Send Reminders
2. Filter by document type and date range
3. Select vehicles
4. Click "Send Reminders"

### Generating Reports
1. Admin → Expiry Reports
2. Apply filters
3. View vehicles with expiring docs

## 🔐 Security Notes

- All passwords are hashed with bcrypt
- SQL prepared statements prevent injection
- HTML sanitization prevents XSS
- File upload validation enforced
- Session-based authentication
- XAMPP should only be used for development

## 📱 Features by Role

### Admin Can:
✅ View dashboard statistics
✅ Manage users (CRUD)
✅ Manage vehicles
✅ Track document expiry
✅ Send WhatsApp reminders
✅ View notification history
✅ Configure API settings

### User Can:
✅ View own vehicles
✅ Check expiry dates
✅ Receive WhatsApp alerts
✅ Access from mobile devices

## 🆘 Troubleshooting

### Database Error
- Check MySQL running
- Verify `.env` credentials
- Run `database.sql` import

### WhatsApp Not Working
- Check API key in settings
- Verify internet connection
- Ensure wbapi.in is accessible

### Image Upload Fails
- Check folder permissions (755)
- Verify file size limits
- Check PHP configuration

### Login Issues
- Clear browser cache
- Check cookies enabled
- Verify database has user

## 📞 Developer Info

**Project**: Customer Vehicle Management System  
**Version**: 1.0  
**Platform**: PHP + MySQL + Bootstrap  
**Status**: Production Ready  

---

For detailed setup, see `SETUP_GUIDE.md`
