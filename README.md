# BDE Gym Management System

A comprehensive gym management system with membership tracking, POS, reporting, and social media integration.

## Features

- **Login System**: Secure authentication with admin and staff accounts
- **Dashboard**: Real-time sales tracking (USD & LBP), expenses management, daily reports
- **Client Management**: Add/edit clients, track memberships, search functionality
- **Gym Management**: Package assignment, attendance tracking, membership status monitoring
- **POS System**: Item sales, inventory tracking, debt management, refunds
- **Reports**: Comprehensive reporting with Excel export functionality
- **Package & Items Management**: Create and manage gym packages and POS items
- **Social Media Integration**: Bulk WhatsApp messaging to client groups
- **Settings**: Theme customization, staff account management, permission control

## Installation

### Requirements
- XAMPP/WAMP/MAMP with PHP 7.4+ and MySQL
- Web browser (Chrome, Firefox, Edge)

### Setup Steps

1. **Install XAMPP** (if not already installed)
   - Download from: https://www.apachefriends.org/
   - Install and start Apache and MySQL services

2. **Copy Project Files**
   - Copy the entire `bde-gym-system` folder to `C:\xampp\htdocs\` (or your XAMPP installation directory)

3. **Create Database**
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Create a new database named `bde_gym_system`
   - Import the database schema:
     - Click on the `bde_gym_system` database
     - Go to "Import" tab
     - Choose file: `database/schema.sql`
     - Click "Go"

4. **Configure Database Connection**
   - Open `config/database.php`
   - Update database credentials if needed:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'bde_gym_system');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     ```

5. **First Time Setup**
   - Navigate to: http://localhost/bde-gym-system/admin-setup.php
   - Create your first admin account
   - Username and password will be visible during creation

6. **Login**
   - Go to: http://localhost/bde-gym-system/login.php
   - Use the admin credentials you created

## Default Admin Setup

The system requires an initial admin account setup:
1. First visit `admin-setup.php`
2. Create admin account with username and password
3. After creation, you can create staff accounts with limited permissions

## Usage

### Admin Access
- URL: http://localhost/bde-gym-system/admin-setup.php
- Enter admin password to access account management
- Create new accounts and view existing ones

### Main System
- Login URL: http://localhost/bde-gym-system/login.php
- Dashboard and all features accessible after login

### Key Features Usage

**Adding Clients:**
1. Go to Clients page
2. Click "Add Client"
3. Fill in client details including referral source
4. Save client

**Assigning Packages:**
1. Go to Gym page
2. Search for client
3. Select package
4. Click "Assign Package"

**POS Sales:**
1. Go to POS page
2. Click items to add to cart
3. Optional: Select client
4. Click "Checkout"

**Sending WhatsApp Messages:**
1. Go to Social Media page
2. Type message
3. Select target group (expired/active/all)
4. Click "Send Messages"

## Security Notes

- Change default admin password immediately after setup
- Use strong passwords for all accounts
- Regularly backup your database
- Keep PHP and MySQL updated

## Troubleshooting

**Cannot connect to database:**
- Ensure MySQL is running in XAMPP
- Check database credentials in `config/database.php`

**Login not working:**
- Clear browser cookies
- Check if session directory is writable
- Verify database connection

**WhatsApp messages not sending:**
- Ensure WhatsApp Web is logged in
- Allow pop-ups in browser for WhatsApp links

## Support

For issues or questions, please check:
1. XAMPP is running (Apache and MySQL)
2. Database is properly imported
3. File permissions are correct
4. PHP version is 7.4 or higher

## License

This system is proprietary software for BDE Gym use only.
