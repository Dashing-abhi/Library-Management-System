<?php
$page_title = 'Issue Book';
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
requireLogin();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $book_id = (int)$_POST['book_id'];
    $student_id = (int)$_POST['student_id'];
    $issue_date = $_POST['issue_date'];
    $return_date = $_POST['return_date'];
    
    // Validate input
    if (empty($book_id) || empty($student_id) || empty($issue_date) || empty($return_date)) {
        $_SESSION['error'] = 'Please fill all required fields.';
    } elseif ($return_date <= $issue_date) {
        $_SESSION['error'] = 'Return date must be after issue date.';
    } else {
        // Check if book is available
        $stmt = $database->prepare("SELECT available_quantity FROM books WHERE id = ?");
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $_SESSION['error'] = 'Book not found.';
        } else {
            $book = $result->fetch_assoc();
            
            if ($book['available_quantity'] <= 0) {
                $_SESSION['error'] = 'Book is not available for issuing.';
            } else {
                // Check if student already has this book issued
                $stmt = $database->prepare("
                    SELECT COUNT(*) as count 
                    FROM issued_books 
                    WHERE book_id = ? AND student_id = ? AND status = 'issued'
                ");
                $stmt->bind_param("ii", $book_id, $student_id);
                $stmt->execute();
                $check_result = $stmt->get_result();
                $already_issued = $check_result->fetch_assoc()['count'];
                
                if ($already_issued > 0) {
                    $_SESSION['error'] = 'This student already has this book issued.';
                } else {
                    // Issue the book
                    $database->beginTransaction();
                    
                    try {
                        // Insert issued book record
                        $stmt = $database->prepare("
                            INSERT INTO issued_books (book_id, student_id, issue_date, return_date, status) 
                            VALUES (?, ?, ?, ?, 'issued')
                        ");
                        $stmt->bind_param("iiss", $book_id, $student_id, $issue_date, $return_date);
                        $stmt->execute();
                        
                        // Update book available quantity
                        $stmt = $database->prepare("
                            UPDATE books 
                            SET available_quantity = available_quantity - 1 
                            WHERE id = ?
                        ");
                        $stmt->bind_param("i", $book_id);
                        $stmt->execute();
                        
                        $database->commit();
                        $_SESSION['success'] = 'Book issued successfully!';
                        header('Location: issue_book.php');
                        exit();
                        
                    } catch (Exception $e) {
                        $database->rollback();
                        $_SESSION['error'] = 'Error issuing book. Please try again.';
                    }
                }
            }
        }
    }
}

require_once '../includes/header.php';

// Get available books
$books_result = $database->query("
    SELECT id, title, author, available_quantity 
    FROM books 
    WHERE available_quantity > 0 
    ORDER BY title
");

// Get students
$students_result = $database->query("
    SELECT id, name, email 
    FROM students 
    ORDER BY name
");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-box-arrow-right me-2"></i>Issue Book</h2>
    <a href="dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Issue Book to Student</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="student_id" class="form-label">Select Student *</label>
                            <select class="form-select" id="student_id" name="student_id" required>
                                <option value="">Choose Student</option>
                                <?php while ($student = $students_result->fetch_assoc()): ?>
                                    <option value="<?php echo $student['id']; ?>" 
                                            <?php echo isset($_POST['student_id']) && $_POST['student_id'] == $student['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($student['name']); ?> - <?php echo htmlspecialchars($student['email']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="book_id" class="form-label">Select Book *</label>
                            <select class="form-select" id="book_id" name="book_id" required>
                                <option value="">Choose Book</option>
                                <?php while ($book = $books_result->fetch_assoc()): ?>
                                    <option value="<?php echo $book['id']; ?>" 
                                            <?php echo isset($_POST['book_id']) && $_POST['book_id'] == $book['id'] ? 'selected' : ''; ?>
                                            data-available="<?php echo $book['available_quantity']; ?>">
                                        <?php echo htmlspecialchars($book['title']); ?> by <?php echo htmlspecialchars($book['author']); ?>
                                        (<?php echo $book['available_quantity']; ?> available)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="issue_date" class="form-label">Issue Date *</label>
                            <input type="date" class="form-control" id="issue_date" name="issue_date" 
                                   value="<?php echo isset($_POST['issue_date']) ? htmlspecialchars($_POST['issue_date']) : date('Y-m-d'); ?>" 
                                   required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="return_date" class="form-label">Return Date *</label>
                            <input type="date" class="form-control" id="return_date" name="return_date" 
                                   value="<?php echo isset($_POST['return_date']) ? htmlspecialchars($_POST['return_date']) : date('Y-m-d', strtotime('+14 days')); ?>" 
                                   required>
                            <div class="form-text">Default: 14 days from issue date</div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-box-arrow-right me-2"></i>Issue Book
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-info">
                    <i class="bi bi-info-circle me-2"></i>Issuing Guidelines
                </h6>
            </div>
            <div class="card-body">
                <h6>Important Notes:</h6>
                <ul class="small">
                    <li>Only available books can be issued</li>
                    <li>Each student can borrow the same book only once</li>
                    <li>Return date must be after issue date</li>
                    <li>Default return period is 14 days</li>
                </ul>
                
                <h6 class="mt-3">Process:</h6>
                <ol class="small">
                    <li>Select student from dropdown</li>
                    <li>Choose available book</li>
                    <li>Set issue and return dates</li>
                    <li>Click "Issue Book" to confirm</li>
                </ol>
                
                <h6 class="mt-3">What happens:</h6>
                <ul class="small">
                    <li>Book quantity decreases by 1</li>
                    <li>Record is added to issued books</li>
                    <li>Student borrowing history is updated</li>
                    <li>Book status changes to "issued"</li>
                </ul>
            </div>
        </div>
        
        <!-- Recent Issues -->
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-warning">
                    <i class="bi bi-clock-history me-2"></i>Recent Issues
                </h6>
            </div>
            <div class="card-body">
                <?php
                $recent_issues = $database->query("
                    SELECT ib.*, b.title, s.name as student_name 
                    FROM issued_books ib 
                    LEFT JOIN books b ON ib.book_id = b.id 
                    LEFT JOIN students s ON ib.student_id = s.id 
                    WHERE ib.status = 'issued' 
                    ORDER BY ib.issued_at DESC 
                    LIMIT 5
                ");
                
                if ($recent_issues->num_rows > 0):
                ?>
                    <div class="list-group list-group-flush">
                        <?php while ($row = $recent_issues->fetch_assoc()): ?>
                            <div class="list-group-item">
                                <div class="fw-bold small"><?php echo htmlspecialchars($row['title']); ?></div>
                                <small class="text-muted">
                                    To: <?php echo htmlspecialchars($row['student_name']); ?><br>
                                    Due: <?php echo formatDate($row['return_date']); ?>
                                </small>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center small">No books issued recently</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Set minimum date to today
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('issue_date').setAttribute('min', today);
    document.getElementById('return_date').setAttribute('min', today);
    
    // Update return date min when issue date changes
    document.getElementById('issue_date').addEventListener('change', function() {
        const issueDate = new Date(this.value);
        const minReturnDate = new Date(issueDate);
        minReturnDate.setDate(minReturnDate.getDate() + 1);
        
        document.getElementById('return_date').setAttribute('min', minReturnDate.toISOString().split('T')[0]);
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
