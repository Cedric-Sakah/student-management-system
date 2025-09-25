# Student Management System - Installation Guide

## Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- phpMyAdmin (optional, for database management)

## Installation Steps

### 1. Download and Extract

1. Download the student management system files
2. Extract to your web server directory (e.g., `htdocs` for XAMPP, `www` for WAMP)

### 2. Database Setup

1. Create a new MySQL database named `student_management`
2. Import the database schema:
   - Open phpMyAdmin or MySQL command line
   - Run the SQL commands from `database_schema.sql`

### 3. Configuration

1. Open `includes/config.php`
2. Update database connection settings:
   ```php
   define('DB_HOST', 'localhost');     // Your database host
   define('DB_USER', 'root');          // Your database username
   define('DB_PASS', '');              // Your database password
   define('DB_NAME', 'student_management'); // Database name
   ```

3. Update site URL if needed:
   ```php
   define('SITE_URL', 'http://localhost/student_management_system');
   ```

### 4. File Permissions

Ensure proper file permissions:
- Files: 644
- Directories: 755
- Make sure the web server can read all files

### 5. Default Admin Account

A default admin account is created automatically:
- **Username:** admin
- **Password:** admin123

**Important:** Change the default password after first login!

## Testing the Installation

1. Open your web browser
2. Navigate to your installation URL (e.g., `http://localhost/student_management_system`)
3. You should see the homepage
4. Test admin login at `/admin/admin_login.php`
5. Test student registration and login

## Features

### Student Features
- User registration and login
- View dashboard with personal information
- Browse available programs and courses
- View grades and academic results
- Generate academic transcripts
- Update profile information

### Admin Features
- Admin dashboard with system overview
- Manage students (add, edit, delete)
- Manage programs and courses
- Record and manage student grades
- Generate reports and transcripts
- System configuration

## File Structure

```
student_management_system/
├── admin/                  # Admin panel files
├── css/                   # Stylesheets
├── includes/              # PHP includes and configuration
├── js/                    # JavaScript files
├── index.php             # Homepage
├── login.php             # Student login
├── register.php          # Student registration
├── dashboard.php         # Student dashboard
├── profile.php           # Student profile
├── results.php           # Student results
├── transcript.php        # Transcript generation
├── programs.php          # Programs listing
├── courses.php           # Courses listing
└── database_schema.sql   # Database structure
```

## Security Considerations

1. Change default admin credentials
2. Use strong passwords
3. Keep PHP and MySQL updated
4. Configure proper file permissions
5. Use HTTPS in production
6. Regular database backups

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Page Not Found Errors**
   - Check file permissions
   - Verify web server configuration
   - Ensure all files are uploaded

3. **Login Issues**
   - Clear browser cache and cookies
   - Check database for user records
   - Verify password hashing

### Support

For technical support or questions:
1. Check the error logs
2. Verify all installation steps
3. Ensure system requirements are met

## License

This project is for educational purposes only.