<?php
// Common Functions

// Start session
function startSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

// Check if admin is logged in
function isLoggedIn() {
    startSession();
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Admin login
function adminLogin($email, $password) {
    global $database;
    
    $stmt = $database->prepare("SELECT id, name, email, password FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        
        // Verify password (assuming plain text for simplicity, but should use password_hash in production)
        if ($password === $admin['password']) {
            startSession();
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            return true;
        }
    }
    
    return false;
}

// Admin logout
function adminLogout() {
    startSession();
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}

// Display success message
function showSuccess($message) {
    return "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                <i class='bi bi-check-circle-fill me-2'></i> {$message}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

// Display error message
function showError($message) {
    return "<div class='alert alert-danger alert-dismissible fade show' role='alert'>
                <i class='bi bi-exclamation-triangle-fill me-2'></i> {$message}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

// Format date
function formatDate($date) {
    return date('d M Y', strtotime($date));
}

// Format datetime
function formatDateTime($datetime) {
    return date('d M Y h:i A', strtotime($datetime));
}

// Clean input
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Check if book is available
function isBookAvailable($book_id) {
    global $database;
    
    $stmt = $database->prepare("SELECT available_quantity FROM books WHERE id = ? AND available_quantity > 0");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows === 1;
}

// Get dashboard statistics
function getDashboardStats() {
    global $database;
    
    $stats = array();
    
    // Total books
    $result = $database->query("SELECT COUNT(*) as total FROM books");
    $stats['total_books'] = $result->fetch_assoc()['total'];
    
    // Total students
    $result = $database->query("SELECT COUNT(*) as total FROM students");
    $stats['total_students'] = $result->fetch_assoc()['total'];
    
    // Issued books
    $result = $database->query("SELECT COUNT(*) as total FROM issued_books WHERE status = 'issued'");
    $stats['issued_books'] = $result->fetch_assoc()['total'];
    
    // Returned books
    $result = $database->query("SELECT COUNT(*) as total FROM issued_books WHERE status = 'returned'");
    $stats['returned_books'] = $result->fetch_assoc()['total'];
    
    // Available books
    $result = $database->query("SELECT SUM(available_quantity) as total FROM books");
    $stats['available_books'] = $result->fetch_assoc()['total'];
    
    return $stats;
}

?>
