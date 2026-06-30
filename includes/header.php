<?php
require_once 'config.php';
require_once 'database.php';
require_once 'functions.php';
startSession();

// Fetch admin profile picture
$admin_profile_pic = '';
if (isLoggedIn()) {
    $admin_id = $_SESSION['admin_id'];
    $stmt = $database->prepare("SELECT profile_picture FROM admins WHERE id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin_data = $result->fetch_assoc();
    if (!empty($admin_data['profile_picture'])) {
        $admin_profile_pic = $admin_data['profile_picture'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/libraryMs/assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/libraryMs/assets/images/favicon.ico">
</head>
<body>
    <?php if (isLoggedIn()): ?>
    <!-- Admin Layout -->
    <div class="d-flex">
        <!-- Sidebar -->
        <nav class="sidebar bg-dark text-white">
            <div class="sidebar-header p-3">
                <h4 class="mb-0">
                    <i class="bi bi-book-half me-2"></i>
                    Library System
                </h4>
            </div>
            
            <ul class="nav nav-pills flex-column p-3">
                <li class="nav-item">
                    <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
                       href="dashboard.php">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'manage_books.php' || basename($_SERVER['PHP_SELF']) == 'add_book.php' || basename($_SERVER['PHP_SELF']) == 'edit_book.php' ? 'active' : ''; ?>" 
                       href="manage_books.php">
                        <i class="bi bi-book me-2"></i> Books
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'manage_students.php' || basename($_SERVER['PHP_SELF']) == 'add_student.php' || basename($_SERVER['PHP_SELF']) == 'edit_student.php' ? 'active' : ''; ?>" 
                       href="manage_students.php">
                        <i class="bi bi-people me-2"></i> Students
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'issue_book.php' ? 'active' : ''; ?>" 
                       href="issue_book.php">
                        <i class="bi bi-box-arrow-right me-2"></i> Issue Book
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'return_book.php' ? 'active' : ''; ?>" 
                       href="return_book.php">
                        <i class="bi bi-box-arrow-in-left me-2"></i> Return Book
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" 
                       href="reports.php">
                        <i class="bi bi-file-earmark-text me-2"></i> Reports
                    </a>
                </li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <div class="flex-grow-1">
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-link d-md-none" id="sidebarToggle">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    
                    <div class="navbar-nav ms-auto">
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" 
                               data-bs-toggle="dropdown" aria-expanded="false" style="gap: 8px;">
                                <?php if (!empty($admin_profile_pic)): ?>
                                    <img src="<?php echo '/libraryMs/assets/images/profiles/' . htmlspecialchars($admin_profile_pic); ?>" 
                                         alt="Profile" class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover; border: 2px solid rgba(255,255,255,0.3);">
                                <?php else: ?>
                                    <i class="bi bi-person-circle fs-5"></i>
                                <?php endif; ?>
                                <span class="d-none d-sm-inline"><?php echo $_SESSION['admin_name']; ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="profile.php">
                                    <i class="bi bi-person me-2"></i> My Profile
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>
            
            <!-- Page Content -->
            <main class="p-4">
                <?php
                // Display success/error messages
                if (isset($_SESSION['success'])) {
                    echo showSuccess($_SESSION['success']);
                    unset($_SESSION['success']);
                }
                if (isset($_SESSION['error'])) {
                    echo showError($_SESSION['error']);
                    unset($_SESSION['error']);
                }
                ?>
    <?php else: ?>
    <!-- Login Layout -->
    <div class="container-fluid vh-100">
        <div class="row h-100">
            <div class="col-lg-6 d-none d-lg-block bg-primary bg-gradient">
                <div class="d-flex flex-column justify-content-center h-100 text-white p-5">
                    <h1 class="display-4 fw-bold mb-4">
                        <i class="bi bi-book-half me-3"></i>
                        Library Management
                    </h1>
                    <p class="lead mb-4">
                        Efficiently manage your library with our comprehensive system. 
                        Track books, manage students, and streamline the book issuance process.
                    </p>
                    <div class="mt-4">
                        <div class="d-flex align-items-center mb-3">
                            <i class="bi bi-check-circle-fill me-3 fs-4"></i>
                            <span>Complete book management</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="bi bi-check-circle-fill me-3 fs-4"></i>
                            <span>Student database management</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill me-3 fs-4"></i>
                            <span>Issue and return tracking</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 d-flex align-items-center justify-content-center">
                <div class="w-100" style="max-width: 400px;">
    <?php endif; ?>
