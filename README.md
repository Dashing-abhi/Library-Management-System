# Library Management System

A complete full-stack Library Management System built with PHP, MySQL, and Bootstrap 5. This system is admin-focused and designed for librarians to efficiently manage library operations.

## 🚀 Features

### 🔐 Authentication
- Secure admin login system
- Session management
- Protected admin dashboard
- Logout functionality

### 📚 Book Management
- Add new books with complete details
- Edit book information
- Delete books (with validation)
- Search books by title, author, or ISBN
- Track book quantities and availability
- Automatic inventory management

### 👥 Student Management
- Add students to the system
- Edit student information
- Delete students (with validation)
- Search students by name, email, or phone
- Track student borrowing history

### 📖 Book Issue System
- Issue books to students
- Automatic quantity updates
- Set return dates
- Prevent duplicate issues
- Validate book availability

### 📥 Book Return System
- Mark books as returned
- Automatic quantity restoration
- Track overdue books
- Calculate overdue days
- Complete return history

### 📊 Reports & Analytics
- Issued books reports
- Returned books reports
- Overdue books tracking
- Date-wise filtering
- Export to CSV functionality
- Print reports

### 📈 Dashboard Statistics
- Total books count
- Total students count
- Currently issued books
- Returned books count
- Available books
- Overdue books alert
- Recent activity feed

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+ (Core PHP, no frameworks)
- **Database**: MySQL 5.7+ / MariaDB 10.2+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **UI Framework**: Bootstrap 5.3
- **Icons**: Bootstrap Icons 1.11
- **Database Design**: MySQLi with prepared statements

## 📁 Project Structure

```
libraryMs/
├── admin/                    # Admin panel pages
│   ├── dashboard.php        # Admin dashboard
│   ├── add_book.php         # Add new book
│   ├── edit_book.php        # Edit existing book
│   ├── manage_books.php     # Manage all books
│   ├── add_student.php      # Add new student
│   ├── edit_student.php     # Edit existing student
│   ├── manage_students.php  # Manage all students
│   ├── issue_book.php       # Issue book to student
│   ├── return_book.php      # Return issued book
│   ├── reports.php          # Reports and analytics
│   └── logout.php           # Admin logout
├── assets/                  # Static assets
│   ├── css/
│   │   └── style.css        # Custom styles
│   ├── js/
│   │   └── script.js        # Custom JavaScript
│   └── images/              # Image files
├── includes/                # Reusable components
│   ├── config.php           # Database configuration
│   ├── database.php         # Database connection class
│   ├── functions.php        # Common functions
│   ├── header.php           # Page header
│   └── footer.php           # Page footer
├── database/                # Database files
│   └── library_management.sql  # SQL database file
├── login.php               # Login page
├── index.php               # Entry point (redirects)
└── README.md               # This file
```

## 🚀 Installation Guide

### Prerequisites

- XAMPP/WAMP/MAMP (or any PHP & MySQL server)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser (Chrome, Firefox, Safari, Edge)

### Step 1: Download and Setup XAMPP

1. Download XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org)
2. Install XAMPP with Apache and MySQL components
3. Start Apache and MySQL services from XAMPP Control Panel

### Step 2: Database Setup

1. Open your web browser and go to `http://localhost/phpmyadmin`
2. Click on "New" to create a new database
3. Enter database name: `library_management`
4. Click "Create"
5. Select the newly created database
6. Click on "Import" tab
7. Choose the `database/library_management.sql` file from the project
8. Click "Go" to import the database

### Step 3: Project Setup

1. Copy the entire `libraryMs` folder to your XAMPP htdocs directory
   - Windows: `C:/xampp/htdocs/`
   - Mac: `/Applications/XAMPP/htdocs/`
   - Linux: `/opt/lampp/htdocs/`

2. Ensure the folder structure is maintained correctly

### Step 4: Configuration

1. Open `includes/config.php`
2. Verify database settings:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'library_management');
   ```

3. If your MySQL has a different password, update `DB_PASS`

### Step 5: Access the System

1. Open your web browser
2. Go to `http://localhost/libraryMs`
3. You will be redirected to the login page

### Step 6: Login Credentials

Use the following default credentials to login:

- **Email**: `iasabhishek89@gmail.com`
- **Password**: `admin123`

## 📋 Usage Guide

### Adding Books

1. Login to the admin panel
2. Click on "Books" in the sidebar
3. Click "Add New Book"
4. Fill in all required fields:
   - Book Title
   - Author Name
   - Category
   - ISBN (13-digit format)
   - Quantity
5. Click "Add Book"

### Managing Students

1. Click on "Students" in the sidebar
2. Click "Add New Student"
3. Enter student details:
   - Full Name
   - Email Address
   - Phone Number (10 digits)
4. Click "Add Student"

### Issuing Books

1. Click on "Issue Book" in the sidebar
2. Select student from dropdown
3. Select book from dropdown (only available books shown)
4. Set issue date (defaults to today)
5. Set return date (defaults to 14 days)
6. Click "Issue Book"

### Returning Books

1. Click on "Return Book" in the sidebar
2. Find the issued book in the list
3. Click "Return" button next to the book
4. Confirm the return action

### Viewing Reports

1. Click on "Reports" in the sidebar
2. Choose report type:
   - Issued Books
   - Returned Books
   - Overdue Books
3. Filter by date range (if applicable)
4. Export or print reports as needed

## 🔧 Configuration Options

### Database Configuration

Edit `includes/config.php` to change:

- Database host
- Database username
- Database password
- Database name
- Session lifetime
- Application settings

### Customization

- **Colors**: Modify `assets/css/style.css`
- **Layout**: Edit `includes/header.php` and `includes/footer.php`
- **Functionality**: Update `includes/functions.php`

## 🔒 Security Features

- SQL injection prevention using prepared statements
- XSS protection with input sanitization
- Session-based authentication
- Form validation
- CSRF protection (basic implementation)

## 📱 Responsive Design

The system is fully responsive and works on:

- Desktop computers (1920x1080 and above)
- Tablets (768px and above)
- Mobile phones (320px and above)

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check if MySQL service is running
   - Verify database credentials in `config.php`
   - Ensure database exists

2. **Blank White Page**
   - Enable PHP error reporting
   - Check file permissions
   - Verify file paths

3. **Login Not Working**
   - Clear browser cookies
   - Check session settings
   - Verify admin credentials

4. **CSS/JS Not Loading**
   - Check file paths in header.php
   - Verify assets folder permissions
   - Clear browser cache

### Error Reporting

To enable detailed error reporting, add this to `includes/config.php`:

```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 🔄 Database Schema

### Tables

1. **admins** - System administrators
2. **books** - Book inventory
3. **students** - Student records
4. **issued_books** - Book issuance tracking

### Relationships

- `issued_books.book_id` → `books.id`
- `issued_books.student_id` → `students.id`

## 📊 Sample Data

The system comes with pre-loaded sample data:

- 1 admin account
- 10 sample books
- 5 sample students

## 🚀 Performance Optimization

- Database queries use prepared statements
- Efficient SQL queries with proper indexing
- Minimal JavaScript for faster loading
- Optimized CSS with media queries
- Lazy loading for large datasets

## 🔄 Backup & Recovery

### Database Backup

1. Go to phpMyAdmin
2. Select `library_management` database
3. Click "Export"
4. Choose "Quick" method
5. Click "Go" to download backup

### Database Recovery

1. Go to phpMyAdmin
2. Drop existing database (if needed)
3. Create new database
4. Import backup SQL file

## 📧 Support

For issues and support:

1. Check the troubleshooting section
2. Verify all prerequisites are met
3. Review error logs
4. Test with sample data

## 📄 License

This project is open source and available under the MIT License.

## 🔄 Version History

### Version 1.0.0
- Initial release
- Complete library management functionality
- Admin authentication system
- Book and student management
- Issue and return tracking
- Reports and analytics
- Responsive design

---

**Note**: This system is designed for educational and small library use. For large-scale implementations, consider additional security measures and performance optimizations.
