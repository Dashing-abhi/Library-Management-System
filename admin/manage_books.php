<?php
$page_title = 'Manage Books';
require_once '../includes/header.php';
requireLogin();

// Handle delete action
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $book_id = (int)$_GET['delete'];
    
    // Check if book is issued
    $stmt = $database->prepare("SELECT COUNT(*) as count FROM issued_books WHERE book_id = ? AND status = 'issued'");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $issued_count = $result->fetch_assoc()['count'];
    
    if ($issued_count > 0) {
        $_SESSION['error'] = 'Cannot delete book. It has been issued to students.';
    } else {
        // Delete book
        $stmt = $database->prepare("DELETE FROM books WHERE id = ?");
        $stmt->bind_param("i", $book_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Book deleted successfully!';
        } else {
            $_SESSION['error'] = 'Error deleting book. Please try again.';
        }
    }
    
    header('Location: manage_books.php');
    exit();
}

// Handle search
$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';

// Get books
if (!empty($search)) {
    $stmt = $database->prepare("SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ? ORDER BY id ASC");
    $search_param = "%$search%";
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
} else {
    $stmt = $database->prepare("SELECT * FROM books ORDER BY id ASC");
}

$stmt->execute();
$books = $stmt->get_result();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-book me-2"></i>Manage Books</h2>
    <a href="add_book.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-2"></i>Add New Book
    </a>
</div>

<!-- Search and Filter -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="bi bi-search me-2"></i>Search Books
        </h6>
    </div>
    <div class="card-body">
        <form method="GET" action="">
            <div class="row">
                <div class="col-md-8">
                    <input type="text" class="form-control" name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search by title, author, or ISBN...">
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

<!-- Books Table -->
<div class="card shadow">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="bi bi-list-ul me-2"></i>Books List
            <?php if (!empty($search)): ?>
                <small class="text-muted">(Search results for: "<?php echo htmlspecialchars($search); ?>")</small>
            <?php endif; ?>
        </h6>
    </div>
    <div class="card-body">
        <?php if ($books->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>ISBN</th>
                            <th>Total Quantity</th>
                            <th>Available</th>
                            <th>Added Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($book = $books->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $book['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($book['category']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($book['isbn']); ?></td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $book['quantity']; ?></span>
                                </td>
                                <td>
                                    <?php if ($book['available_quantity'] > 0): ?>
                                        <span class="badge bg-success"><?php echo $book['available_quantity']; ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><?php echo $book['available_quantity']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDate($book['added_date']); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="edit_book.php?id=<?php echo $book['id']; ?>" 
                                           class="btn btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="manage_books.php?delete=<?php echo $book['id']; ?>" 
                                           class="btn btn-outline-danger" 
                                           title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this book?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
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
                        <strong>Total Books:</strong> <?php echo $books->num_rows; ?> | 
                        <strong>Available Copies:</strong> <?php 
                            $total_available = 0;
                            $books->data_seek(0);
                            while ($book = $books->fetch_assoc()) {
                                $total_available += $book['available_quantity'];
                            }
                            echo $total_available; 
                        ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-book text-muted fs-1"></i>
                <h5 class="mt-3 text-muted">No books found</h5>
                <p class="text-muted">
                    <?php if (!empty($search)): ?>
                        No books match your search criteria. <a href="manage_books.php">View all books</a>
                    <?php else: ?>
                        No books in the library yet. <a href="add_book.php">Add your first book</a>
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
