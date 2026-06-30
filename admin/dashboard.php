<?php
$page_title = 'Dashboard';
require_once '../includes/header.php';
requireLogin();

// Get dashboard statistics
$stats = getDashboardStats();

// Get recent issued books
$recent_issued = $database->query("
    SELECT ib.*, b.title, s.name as student_name 
    FROM issued_books ib 
    LEFT JOIN books b ON ib.book_id = b.id 
    LEFT JOIN students s ON ib.student_id = s.id 
    ORDER BY ib.issued_at DESC 
    LIMIT 5
");

// Get overdue books count
$overdue_result = $database->query("
    SELECT COUNT(*) as count 
    FROM issued_books 
    WHERE status = 'issued' AND return_date < CURDATE()
");
$overdue_count = $overdue_result->fetch_assoc()['count'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-speedometer2 me-2"></i>Dashboard</h2>
    <div class="text-muted">
        <i class="bi bi-calendar3 me-1"></i>
        <?php echo date('d M Y'); ?>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Books
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo number_format($stats['total_books']); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-book fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Total Students
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo number_format($stats['total_students']); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-people fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Issued Books
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo number_format($stats['issued_books']); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-box-arrow-right fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Available Books
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo number_format($stats['available_books']); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-check-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Additional Statistics -->
<div class="row mb-4">
    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-graph-up me-2"></i>Quick Stats
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <div class="small text-gray-500">Returned Books</div>
                                <div class="h5 mb-0"><?php echo number_format($stats['returned_books']); ?></div>
                            </div>
                            <div class="ms-3">
                                <i class="bi bi-box-arrow-in-left text-success fs-4"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <div class="small text-gray-500">Overdue Books</div>
                                <div class="h5 mb-0 text-danger"><?php echo number_format($overdue_count); ?></div>
                            </div>
                            <div class="ms-3">
                                <i class="bi bi-exclamation-triangle text-danger fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-clock-history me-2"></i>Recent Activity
                </h6>
            </div>
            <div class="card-body">
                <?php if ($recent_issued->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($row = $recent_issued->fetch_assoc()): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($row['title']); ?></div>
                                    <small class="text-muted">
                                        Issued to <?php echo htmlspecialchars($row['student_name']); ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-<?php echo $row['status'] == 'issued' ? 'info' : 'success'; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                    <div class="small text-muted">
                                        <?php echo formatDateTime($row['issued_at']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No recent activity</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-lightning me-2"></i>Quick Actions
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="add_book.php" class="btn btn-primary w-100">
                            <i class="bi bi-plus-circle me-2"></i>Add Book
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="add_student.php" class="btn btn-success w-100">
                            <i class="bi bi-person-plus me-2"></i>Add Student
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="issue_book.php" class="btn btn-info w-100">
                            <i class="bi bi-box-arrow-right me-2"></i>Issue Book
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="return_book.php" class="btn btn-warning w-100">
                            <i class="bi bi-box-arrow-in-left me-2"></i>Return Book
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
