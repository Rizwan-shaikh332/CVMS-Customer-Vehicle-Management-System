# 📋 Installation Checklist - CVMS

Complete this checklist to get your CVMS system running:

## ✅ Pre-Installation

- [ ] XAMPP installed and running (Apache + MySQL)
- [ ] PHP 7.4+ with MySQLi extension enabled
- [ ] Project copied to `c:/xampp/htdocs/Hatim mamu/`
- [ ] XAMPP Apache service started
- [ ] XAMPP MySQL service started
- [ ] phpMyAdmin accessible at `http://localhost/phpmyadmin`

## ✅ Database Setup

- [ ] Open phpMyAdmin
- [ ] Import `database.sql` file or create manually
- [ ] Verify `cvms_db` database created
- [ ] Verify all 4 tables created:
  - [ ] admins
  - [ ] users
  - [ ] vehicles
  - [ ] notifications
- [ ] Check admin user exists (username: admin)

## ✅ Configuration

- [ ] Edit `.env` file with correct values:
  - [ ] `DB_HOST=localhost`
  - [ ] `DB_USER=root`
  - [ ] `DB_PASS=` (empty for default)
  - [ ] `DB_NAME=cvms_db`
  - [ ] `WB_API_KEY=your_key_here` (or empty for now)

## ✅ File Permissions

- [ ] Verify `/uploads/vehicles` folder exists
- [ ] Set `/uploads/vehicles` permissions to 755
- [ ] Check `/uploads` folder writable

## ✅ WhatsApp API (Optional)

- [ ] Visit https://wbapi.in
- [ ] Create account
- [ ] Generate API key
- [ ] Update `WB_API_KEY` in `.env`
- [ ] Test in `admin/settings.php`

## ✅ Testing

### Admin Login
- [ ] Go to `http://localhost/Hatim%20mamu/admin/login.php`
- [ ] Login with: admin / admin123
- [ ] View Dashboard
- [ ] Check all menu items work

### Add User Test
- [ ] Admin → Users → Add User
- [ ] Fill form with test data
- [ ] Click Add User
- [ ] Verify user appears in list

### Add Vehicle Test
- [ ] Admin → Vehicles → Add Vehicle
- [ ] Select user
- [ ] Fill vehicle details
- [ ] Upload test image
- [ ] Add expiry dates
- [ ] Submit and verify

### User Login Test
- [ ] Go to `http://localhost/Hatim%20mamu/user/login.php`
- [ ] Login with created user credentials
- [ ] View vehicles in dashboard
- [ ] Verify expiry status display

## ✅ Advanced Features

- [ ] WhatsApp API configured and tested
- [ ] Send test reminder from Send Reminders page
- [ ] Check notification history
- [ ] Verify filters work in Expiry Reports

## ✅ Security Audit

- [ ] Default admin password changed (if needed)
- [ ] `.env` file protected from web access
- [ ] `/uploads` directory outside public_html (ideal)
- [ ] Database backups scheduled
- [ ] Error logging configured

## ✅ Performance Check

- [ ] Pages load quickly (<2 seconds)
- [ ] Images display properly
- [ ] Forms submit without errors
- [ ] Search functionality works
- [ ] Pagination displays correctly

## ✅ Documentation

- [ ] README.md reviewed
- [ ] SETUP_GUIDE.md read
- [ ] QUICK_REFERENCE.md saved
- [ ] Database schema understood
- [ ] Folder structure familiar

## 🆘 Troubleshooting

### If Database Connection Fails
- [ ] Verify MySQL is running
- [ ] Check `.env` credentials
- [ ] Ensure `cvms_db` database exists
- [ ] Check user has MySQL access

### If Login Fails
- [ ] Clear browser cache
- [ ] Check database has admin user
- [ ] Verify PHP sessions enabled
- [ ] Check cookies allowed

### If Image Upload Fails
- [ ] Check `/uploads/vehicles` exists
- [ ] Verify folder permissions (755)
- [ ] Check file size (max 5MB)
- [ ] Verify JPG/PNG format

### If WhatsApp Doesn't Work
- [ ] Check API key in settings
- [ ] Verify internet connection
- [ ] Test cURL with API endpoint
- [ ] Check wbapi.in service status

## 📊 Post-Installation

- [ ] Create backup of database
- [ ] Document any customizations
- [ ] Train admin users
- [ ] Set up monitoring
- [ ] Plan maintenance schedule

## 🎉 Success Indicators

✅ Admin can login successfully  
✅ Users can be created and managed  
✅ Vehicles can be added with images  
✅ Expiry dates display with correct status  
✅ WhatsApp reminders can be sent  
✅ User dashboard displays vehicles  
✅ All pages load without errors  
✅ Mobile view is responsive  

## 📞 Support Resources

- See `SETUP_GUIDE.md` for detailed instructions
- Check `QUICK_REFERENCE.md` for quick answers
- Review database.sql for schema details
- Check code comments for technical details

---

**Ready to Deploy?** ✅ If all checkboxes are checked, your CVMS is ready!

**Need Help?** Refer to documentation files included in project root.
