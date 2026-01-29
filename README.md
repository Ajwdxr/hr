# HR Management System

A comprehensive Human Resources Management System built with PHP and MySQL.

## Features

- **Employee Management**: Add, edit, view, and delete employee records
- **Department Management**: Organize employees by departments
- **Attendance Tracking**: Record and monitor employee attendance
- **Leave Management**: Handle leave requests and approvals
- **User Authentication**: Secure login system with role-based access
- **Dashboard**: Overview of key HR metrics and recent activities

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB)
- Apache web server (XAMPP, WAMP, or similar)
- PHP extensions: mysqli, session

## Installation

### 1. Database Setup

1. Open phpMyAdmin or MySQL command line
2. Import the database schema:
   ```sql
   source database/schema.sql
   ```
   Or run the SQL file directly in phpMyAdmin

### 2. Configuration

1. Edit `config/database.php` and update database credentials if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'hr_system');
   ```

### 3. Setup Script

Run the setup script to initialize the database and create the admin user:

1. Open your browser and navigate to: `http://localhost/ajwad/hr/setup.php`
2. The script will create all necessary tables and set up the admin user

### 4. Password Reset (If Needed)

If you cannot login, use the password reset script:

1. Navigate to: `http://localhost/ajwad/hr/reset_password.php`
2. Reset the admin password
3. **Important**: Delete `reset_password.php` after use for security

## Default Login Credentials

- **Username**: `admin`
- **Password**: `admin123`

**Important**: Change the default password after first login!

## User Roles

- **Admin**: Full system access
- **HR**: Employee and leave management
- **Manager**: Department oversight
- **Employee**: Basic access

## File Structure

```
hr/
├── assets/
│   └── css/
│       └── style.css          # Main stylesheet
├── config/
│   ├── database.php           # Database configuration
│   └── session.php            # Session management
├── database/
│   └── schema.sql             # Database schema
├── includes/
│   ├── header.php             # Header navigation
│   └── footer.php             # Footer
├── index.php                  # Login page
├── dashboard.php              # Main dashboard
├── employees.php              # Employee listing
├── employee_form.php          # Add/Edit employee
├── departments.php             # Department management
├── attendance.php              # Attendance tracking
├── leaves.php                  # Leave management
├── setup.php                   # Initial setup script
├── reset_password.php         # Password reset (delete after use)
└── logout.php                  # Logout handler
```

## Usage

1. **Login**: Access the system at `http://localhost/ajwad/hr/`
2. **Add Employees**: Navigate to Employees → Add New Employee
3. **Create Departments**: Go to Departments → Add Department
4. **Record Attendance**: Use the Attendance page to mark attendance
5. **Manage Leaves**: Approve or reject leave requests in the Leaves section

## Security Notes

- Change default admin password immediately
- Delete `reset_password.php` after initial setup
- Keep database credentials secure
- Use HTTPS in production
- Regularly backup your database

## Troubleshooting

### Cannot Login

1. Make sure the database is set up correctly
2. Run `setup.php` to initialize the database
3. Use `reset_password.php` to reset the admin password
4. Check database connection in `config/database.php`

### Database Connection Error

- Verify MySQL is running
- Check database credentials in `config/database.php`
- Ensure the `hr_system` database exists

### Session Issues

- Check PHP session configuration
- Ensure `session.php` is included in all pages
- Clear browser cookies if needed

## License

This project is open source and available for educational purposes.

## Support

For issues or questions, please check the code comments or database schema for guidance.

