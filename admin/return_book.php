<?php
$page_title = 'Return Book';
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
requireLogin();

// Handle return action
if (isset($_GET['return']) && !empty($_GET['return'])) {
    $issued_book_id = (int)$_GET['return'];
    
    // Check if the book is issued
    $stmt = $database->prepare("
        SELECT ib.*, b.title, s.name as student_name 
        FROM issued_books ib 
        LEFT JOIN books b ON ib.book_id = b.id 
        LEFT JOIN students s ON ib.student_id = s.id 
        WHERE ib.id = ? AND ib.status = 'issued'
    ");
    $stmt->bind_param("i", $issued_book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['error'] = 'Invalid issued book or book already returned.';
    } else {
        $issued_book = $result->fetch_assoc();
        
        // Return the book
        $database->beginTransaction();
        
        try {
            // Update issued book status
            $stmt = $database->prepare("
                UPDATE issued_books 
                SET status = 'returned', returned_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->bind_param("i", $issued_book_id);
            $stmt->execute();
            
            // Update book available quantity
            $stmt = $database->prepare("
                UPDATE books 
                SET available_quantity = available_quantity + 1 
                WHERE id = ?
            ");
            $stmt->bind_param("i", $issued_book['book_id']);
            $stmt->execute();
            
            $database->commit();
            $_SESSION['success'] = 'Book returned successfully!';
            header('Location: return_book.php');
            exit();
            
        } catch (Exception $e) {
            $database->rollback();
            $_SESSION['error'] = 'Error returning book. Please try again.';
        }
    }
}

// Handle search
$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';

// Get issued books
if (!empty($search)) {
    $stmt = $database->prepare("
        SELECT ib.*, b.title, b.author, s.name as student_name, s.email as student_email 
        FROM issued_books ib 
        LEFT JOIN books b ON ib.book_id = b.id 
        LEFT JOIN students s ON ib.student_id = s.id 
        WHERE ib.status = 'issued' AND (
            b.title LIKE ? OR 
            b.author LIKE ? OR 
            s.name LIKE ? OR 
            s.email LIKE ?
        ) 
        ORDER BY ib.return_date ASC
    ");
    $search_param = "%$search%";
    $stmt->bind_param("ssss", $search_param, $search_param, $search_param, $search_param);
} else {
    $stmt = $database->prepare("
        SELECT ib.*, b.title, b.author, s.name as student_name, s.email as student_email 
        FROM issued_books ib 
        LEFT JOIN books b ON ib.book_id = b.id 
        LEFT JOIN students s ON ib.student_id = s.id 
        WHERE ib.status = 'issued' 
        ORDER BY ib.return_date ASC
    ");
}

$stmt->execute();
$issued_books = $stmt->get_result();
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-box-arrow-in-left me-2"></i>Return Book</h2>
    <a href="dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
    </a>
</div>

<!-- Search and Filter -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="bi bi-search me-2"></i>Search Issued Books
        </h6>
    </div>
    <div class="card-body">
        <form method="GET" action="">
            <div class="row">
                <div class="col-md-8">
                    <input type="text" class="form-control" name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search by book title, author, student name, or email...">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-2"></i>Search
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Issued Books Table -->
<div class="card shadow">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="bi bi-list-ul me-2"></i>Issued Books
            <?php if (!empty($search)): ?>
                <small class="text-muted">(Search results for: "<?php echo htmlspecialchars($search); ?>")</small>
            <?php endif; ?>
        </h6>
    </div>
    <div class="card-body">
        <?php if ($issued_books->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Book Title</th>
                            <th>Author</th>
                            <th>Student Name</th>
                            <th>Student Email</th>
                            <th>Issue Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($book = $issued_books->fetch_assoc()): ?>
                            <?php
                            $days_overdue = 0;
                            $status_class = 'info';
                            $status_text = 'On Time';
                            
                            if (date('Y-m-d') > $book['return_date']) {
                                $days_overdue = (strtotime(date('Y-m-d')) - strtotime($book['return_date'])) / (60 * 60 * 24);
                                $status_class = 'danger';
                                $status_text = 'Overdue';
                            }
                            ?>
                            <tr>
                                <td><?php echo $book['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><?php echo htmlspecialchars($book['student_name']); ?></td>
                                <td>
                                    <a href="mailto:<?php echo htmlspecialchars($book['student_email']); ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars($book['student_email']); ?>
                                    </a>
                                </td>
                                <td><?php echo formatDate($book['issue_date']); ?></td>
                                <td>
                                    <?php echo formatDate($book['return_date']); ?>
                                    <?php if ($days_overdue > 0): ?>
                                        <br><small class="text-danger"><?php echo $days_overdue; ?> days overdue</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="return_book.php?return=<?php echo $book['id']; ?>" 
                                       class="btn btn-success btn-sm" 
                                       onclick="return confirm('Are you sure you want to return this book?')">
                                        <i class="bi bi-check-circle me-1"></i>Return
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Summary -->
            <div class="row mt-3">
                <div class="col-md-12">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Total Issued Books:</strong> <?php echo $issued_books->num_rows; ?> | 
                        <strong>Overdue Books:</strong> <?php 
                            $overdue_count = 0;
                            $issued_books->data_seek(0);
                            while ($book = $issued_books->fetch_assoc()) {
                                if (date('Y-m-d') > $book['return_date']) {
                                    $overdue_count++;
                                }
                            }
                            echo $overdue_count; 
                        ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-box-arrow-in-left text-muted fs-1"></i>
                <h5 class="mt-3 text-muted">No issued books found</h5>
                <p class="text-muted">
                    <?php if (!empty($search)): ?>
                        No issued books match your search criteria. <a href="return_book.php">View all issued books</a>
                    <?php else: ?>
                        No books are currently issued. All books are available in the library.
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mt-4">
    <div class="col-md-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Books to Return Today
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php 
                                $today = date('Y-m-d');
                                $stmt = $database->prepare("
                                    SELECT COUNT(*) as count 
                                    FROM issued_books 
                                    WHERE status = 'issued' AND return_date = ?
                                ");
                                $stmt->bind_param("s", $today);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                            ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-calendar-check fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Overdue Books
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php 
                                $stmt = $database->prepare("
                                    SELECT COUNT(*) as count 
                                    FROM issued_books 
                                    WHERE status = 'issued' AND return_date < CURDATE()
                                ");
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                            ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Due This Week
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php 
                                $week_end = date('Y-m-d', strtotime('+7 days'));
                                $stmt = $database->prepare("
                                    SELECT COUNT(*) as count 
                                    FROM issued_books 
                                    WHERE status = 'issued' 
                                    AND return_date BETWEEN CURDATE() AND ?
                                ");
                                $stmt->bind_param("s", $week_end);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo $result->fetch_assoc()['count'];
                            ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-calendar-week fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
