# BDE Gym System - XAMPP Setup Guide

## 📋 Prerequisites
1. XAMPP installed on your computer
2. Web browser (Chrome, Firefox, etc.)

## 🚀 Setup Steps

### 1. Copy Files to XAMPP
1. Copy the entire `ab` folder to your XAMPP `htdocs` directory:
   - Usually located at: `C:\xampp\htdocs\`
   - Final path should be: `C:\xampp\htdocs\ab\`

### 2. Start XAMPP Services
1. Open XAMPP Control Panel
2. Start **Apache** service
3. Start **MySQL** service

### 3. Create Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click "New" to create a new database
3. Name it: `bde_gym_system`
4. Click "Create"

### 4. Import Database Schema
1. In phpMyAdmin, select the `bde_gym_system` database
2. Click "Import" tab
3. Choose the `schema.sql` file from your project
4. Click "Go" to import

### 5. Create Admin Account
1. Go to: `http://localhost/ab/admin-setup.php`
2. Create your first admin account
3. Username: `admin`
4. Password: (choose a strong password)

### 6. Access the System
- **Login Page**: `http://localhost/ab/login.php`
- **Main System**: `http://localhost/ab/`

## 🔧 Configuration
The database configuration is in `config/database.php`:
- Host: `localhost`
- Database: `bde_gym_system`
- Username: `root`
- Password: (empty by default)

## 📱 Features Available
- ✅ Dashboard with sales overview
- ✅ Client management with edit/delete
- ✅ Gym membership assignment
- ✅ POS system with debt tracking
- ✅ Reports and analytics
- ✅ Package & item management
- ✅ WhatsApp integration
- ✅ Theme customization
- ✅ Admin database access
- ✅ Multi-user permissions

## 🆘 Troubleshooting
1. **Can't access pages**: Make sure Apache is running in XAMPP
2. **Database errors**: Check if MySQL is running and database exists
3. **Permission errors**: Make sure you created an admin account first
4. **CSS not loading**: Check if files are in `assets/css/` folder

## 🔐 Default Login
After setup, login with your admin credentials at:
`http://localhost/ab/login.php`
