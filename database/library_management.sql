-- Library Management System Database
-- Created for Library Management System v1.0.0

-- Create database
CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

-- Create admins table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create books table
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    isbn VARCHAR(20) NOT NULL UNIQUE,
    quantity INT NOT NULL DEFAULT 1,
    available_quantity INT NOT NULL DEFAULT 1,
    added_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (title),
    INDEX (author),
    INDEX (category),
    INDEX (isbn)
);

-- Create students table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (name),
    INDEX (email)
);

-- Create issued_books table
CREATE TABLE IF NOT EXISTS issued_books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    student_id INT NOT NULL,
    issue_date DATE NOT NULL,
    return_date DATE NOT NULL,
    status ENUM('issued', 'returned') NOT NULL DEFAULT 'issued',
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    returned_at TIMESTAMP NULL,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX (book_id),
    INDEX (student_id),
    INDEX (status),
    INDEX (issue_date),
    INDEX (return_date)
);

-- Insert default admin user
-- Password: admin123 (plain text for demo, use password_hash in production)
INSERT INTO admins (name, email, password) VALUES 
('Library Admin', 'iasabhishek89@gmail.com', 'admin123')
ON DUPLICATE KEY UPDATE name = VALUES(name), password = VALUES(password);

-- Insert sample books
INSERT INTO books (title, author, category, isbn, quantity, available_quantity) VALUES 
('The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', '978-0-7432-7356-5', 5, 5),
('To Kill a Mockingbird', 'Harper Lee', 'Fiction', '978-0-06-112008-4', 3, 3),
('1984', 'George Orwell', 'Science Fiction', '978-0-452-28423-4', 4, 4),
('Pride and Prejudice', 'Jane Austen', 'Romance', '978-0-14-143951-8', 2, 2),
('The Catcher in the Rye', 'J.D. Salinger', 'Fiction', '978-0-316-76948-0', 3, 3),
('Animal Farm', 'George Orwell', 'Political Fiction', '978-0-452-28424-1', 4, 4),
('Brave New World', 'Aldous Huxley', 'Science Fiction', '978-0-06-085052-4', 2, 2),
('The Hobbit', 'J.R.R. Tolkien', 'Fantasy', '978-0-547-92822-7', 6, 6),
('Harry Potter and the Sorcerer''s Stone', 'J.K. Rowling', 'Fantasy', '978-0-439-70818-8', 8, 8),
('The Da Vinci Code', 'Dan Brown', 'Mystery', '978-0-385-50420-5', 3, 3)
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- Insert sample students
INSERT INTO students (name, email, phone) VALUES 
('John Doe', 'john.doe@email.com', '9876543210'),
('Jane Smith', 'jane.smith@email.com', '9876543211'),
('Mike Johnson', 'mike.johnson@email.com', '9876543212'),
('Sarah Williams', 'sarah.williams@email.com', '9876543213'),
('David Brown', 'david.brown@email.com', '9876543214')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Create view for issued books with details
CREATE VIEW issued_books_details AS
SELECT 
    ib.id,
    ib.book_id,
    ib.student_id,
    ib.issue_date,
    ib.return_date,
    ib.status,
    ib.issued_at,
    ib.returned_at,
    b.title AS book_title,
    b.author AS book_author,
    b.isbn AS book_isbn,
    s.name AS student_name,
    s.email AS student_email,
    s.phone AS student_phone
FROM issued_books ib
LEFT JOIN books b ON ib.book_id = b.id
LEFT JOIN students s ON ib.student_id = s.id;

-- Create view for overdue books
CREATE VIEW overdue_books AS
SELECT 
    ib.id,
    ib.book_id,
    ib.student_id,
    ib.issue_date,
    ib.return_date,
    ib.status,
    b.title AS book_title,
    b.author AS book_author,
    s.name AS student_name,
    s.email AS student_email,
    s.phone AS student_phone,
    DATEDIFF(CURDATE(), ib.return_date) AS days_overdue
FROM issued_books ib
LEFT JOIN books b ON ib.book_id = b.id
LEFT JOIN students s ON ib.student_id = s.id
WHERE ib.status = 'issued' 
AND ib.return_date < CURDATE();

-- Create stored procedure for issuing a book
DELIMITER //
CREATE PROCEDURE IssueBook(
    IN p_book_id INT,
    IN p_student_id INT,
    IN p_issue_date DATE,
    IN p_return_date DATE
)
BEGIN
    DECLARE v_available_quantity INT;
    
    -- Check if book is available
    SELECT available_quantity INTO v_available_quantity 
    FROM books 
    WHERE id = p_book_id;
    
    IF v_available_quantity > 0 THEN
        -- Start transaction
        START TRANSACTION;
        
        -- Insert issued book record
        INSERT INTO issued_books (book_id, student_id, issue_date, return_date, status)
        VALUES (p_book_id, p_student_id, p_issue_date, p_return_date, 'issued');
        
        -- Update available quantity
        UPDATE books 
        SET available_quantity = available_quantity - 1 
        WHERE id = p_book_id;
        
        -- Commit transaction
        COMMIT;
        
        SELECT 'Book issued successfully' AS message;
    ELSE
        SELECT 'Book not available' AS message;
    END IF;
END //
DELIMITER ;

-- Create stored procedure for returning a book
DELIMITER //
CREATE PROCEDURE ReturnBook(
    IN p_issued_book_id INT
)
BEGIN
    DECLARE v_book_id INT;
    DECLARE v_status VARCHAR(20);
    
    -- Get issued book details
    SELECT book_id, status INTO v_book_id, v_status
    FROM issued_books 
    WHERE id = p_issued_book_id;
    
    IF v_status = 'issued' THEN
        -- Start transaction
        START TRANSACTION;
        
        -- Update issued book status
        UPDATE issued_books 
        SET status = 'returned', returned_at = CURRENT_TIMESTAMP
        WHERE id = p_issued_book_id;
        
        -- Update available quantity
        UPDATE books 
        SET available_quantity = available_quantity + 1 
        WHERE id = v_book_id;
        
        -- Commit transaction
        COMMIT;
        
        SELECT 'Book returned successfully' AS message;
    ELSE
        SELECT 'Book already returned' AS message;
    END IF;
END //
DELIMITER ;

-- Create trigger to ensure return_date is after issue_date
DELIMITER //
CREATE TRIGGER check_return_date
BEFORE INSERT ON issued_books
FOR EACH ROW
BEGIN
    IF NEW.return_date < NEW.issue_date THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Return date must be after issue date';
    END IF;
END //
DELIMITER ;

-- Create trigger to prevent negative quantities
DELIMITER //
CREATE TRIGGER check_book_quantity
BEFORE UPDATE ON books
FOR EACH ROW
BEGIN
    IF NEW.available_quantity < 0 THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Available quantity cannot be negative';
    END IF;
END //
DELIMITER ;

-- Show database structure
SHOW TABLES;
SHOW PROCEDURE STATUS WHERE Db = 'library_management';
SHOW TRIGGERS;
