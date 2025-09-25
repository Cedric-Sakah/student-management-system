# Student Management System

A comprehensive web-based student management system built with PHP and MySQL. This system allows educational institutions to manage student records, courses, grades, and generate academic transcripts.

## Features

### Student Portal
- **User Registration & Authentication**: Secure student registration and login system
- **Personal Dashboard**: Overview of student information, enrolled courses, and recent grades
- **Profile Management**: Update personal information and academic details
- **Course Browsing**: View available programs and courses
- **Grade Tracking**: Access to academic results and performance metrics
- **Transcript Generation**: Generate official academic transcripts

### Admin Panel
- **Admin Dashboard**: Comprehensive overview of system statistics
- **Student Management**: Add, edit, delete, and manage student records
- **Course Management**: Manage programs, courses, and academic offerings
- **Grade Management**: Record and update student grades and marks
- **Reporting**: Generate various academic reports and analytics
- **System Configuration**: Manage system settings and configurations

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript
- **Styling**: Custom CSS with responsive design
- **Security**: Password hashing, SQL injection prevention, session management

## Installation

### Prerequisites
- Web server (Apache/Nginx)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- phpMyAdmin (optional)

### Quick Setup
1. Clone or download the project files
2. Create a MySQL database named `student_management`
3. Import the database schema from `database_schema.sql`
4. Configure database settings in `includes/config.php`
5. Access the application through your web browser

For detailed installation instructions, see [INSTALLATION.md](INSTALLATION.md)

## Default Credentials

### Admin Access
- **URL**: `/admin/admin_login.php`
- **Username**: admin
- **Password**: admin123

**Important**: Change the default password after first login!

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server with mod_rewrite enabled
- Minimum 512MB RAM
- 100MB disk space

## File Structure

```
student_management_system/
├── admin/                 # Admin panel
│   ├── admin_login.php
│   └── admin_dashboard.php
├── css/                   # Stylesheets
│   ├── style.css
│   └── admin_style.css
├── includes/              # Core PHP files
│   ├── config.php
│   ├── functions.php
│   ├── auth.php
│   └── admin_auth.php
├── js/                    # JavaScript files
├── index.php             # Homepage
├── login.php             # Student login
├── register.php          # Student registration
├── dashboard.php         # Student dashboard
└── database_schema.sql   # Database structure
```

## Key Features Explained

### Authentication System
- Secure password hashing using PHP's `password_hash()`
- Session-based authentication
- Role-based access control (Student/Admin)
- Protection against SQL injection

### Student Management
- Complete student lifecycle management
- Academic program assignment
- Enrollment tracking
- Status management (Active/Inactive/Graduated)

### Grade Management
- Flexible grading system
- Support for multiple assessment types
- GPA calculation
- Grade point conversion
- Academic transcript generation

### Responsive Design
- Mobile-friendly interface
- Cross-browser compatibility
- Modern UI/UX design
- Accessible navigation

## Security Features

- **SQL Injection Prevention**: Prepared statements and input sanitization
- **Password Security**: Strong password hashing and verification
- **Session Management**: Secure session handling and timeout
- **Input Validation**: Server-side validation for all user inputs
- **Access Control**: Role-based permissions and authentication checks

## Database Schema

The system uses a normalized database structure with the following main tables:
- `students`: Student information and credentials
- `admins`: Administrator accounts
- `programs`: Academic programs
- `courses`: Course information
- `student_enrollments`: Student-course relationships
- `marks`: Grade and assessment records

## Contributing

This project is designed for educational purposes. Contributions and improvements are welcome:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is released under the MIT License. See LICENSE file for details.

## Support

For support and questions:
- Check the documentation
- Review the installation guide
- Examine the code comments
- Test with sample data

## Changelog

### Version 1.0
- Initial release
- Basic student and admin functionality
- Grade management system
- Transcript generation
- Responsive design

## Future Enhancements

- Email notifications
- Advanced reporting
- Course scheduling
- Payment integration
- Mobile application
- API development

---

**Note**: This system is designed for educational and demonstration purposes. For production use, additional security measures and testing are recommended.