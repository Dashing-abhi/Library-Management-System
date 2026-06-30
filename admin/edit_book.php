<?php
$page_title = 'Edit Book';
require_once '../includes/header.php';
requireLogin();

// Get book ID
$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($book_id === 0) {
    $_SESSION['error'] = 'Invalid book ID.';
    header('Location: manage_books.php');
    exit();
}

// Get book details
$stmt = $database->prepare("SELECT * FROM books WHERE id = ?");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = 'Book not found.';
    header('Location: manage_books.php');
    exit();
}

$book = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = cleanInput($_POST['title']);
    $author = cleanInput($_POST['author']);
    $category = cleanInput($_POST['category']);
    $isbn = cleanInput($_POST['isbn']);
    $quantity = (int)$_POST['quantity'];
    
    // Validate input
    if (empty($title) || empty($author) || empty($category) || empty($isbn) || $quantity <= 0) {
        $_SESSION['error'] = 'Please fill all required fields with valid values.';
    } else {
        // Check if ISBN already exists (excluding current book)
        $stmt = $database->prepare("SELECT id FROM books WHERE isbn = ? AND id != ?");
        $stmt->bind_param("si", $isbn, $book_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['error'] = 'A book with this ISBN already exists.';
        } else {
            // Calculate new available quantity
            $issued_count = $book['quantity'] - $book['available_quantity'];
            $new_available_quantity = max(0, $quantity - $issued_count);
            
            // Update book
            $stmt = $database->prepare("UPDATE books SET title = ?, author = ?, category = ?, isbn = ?, quantity = ?, available_quantity = ? WHERE id = ?");
            $stmt->bind_param("ssssiii", $title, $author, $category, $isbn, $quantity, $new_available_quantity, $book_id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Book updated successfully!';
                header('Location: manage_books.php');
                exit();
            } else {
                $_SESSION['error'] = 'Error updating book. Please try again.';
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-pencil me-2"></i>Edit Book</h2>
    <a href="manage_books.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Books
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Edit Book Information</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="title" class="form-label">Book Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo htmlspecialchars($book['title']); ?>" 
                                   required placeholder="Enter book title">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="author" class="form-label">Author *</label>
                            <input type="text" class="form-control" id="author" name="author" 
                                   value="<?php echo htmlspecialchars($book['author']); ?>" 
                                   required placeholder="Enter author name">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="category" class="form-label">Category *</label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">Select Category</option>
                                <option value="Fiction" <?php echo $book['category'] == 'Fiction' ? 'selected' : ''; ?>>Fiction</option>
                                <option value="Non-Fiction" <?php echo $book['category'] == 'Non-Fiction' ? 'selected' : ''; ?>>Non-Fiction</option>
                                <option value="Science Fiction" <?php echo $book['category'] == 'Science Fiction' ? 'selected' : ''; ?>>Science Fiction</option>
                                <option value="Fantasy" <?php echo $book['category'] == 'Fantasy' ? 'selected' : ''; ?>>Fantasy</option>
                                <option value="Mystery" <?php echo $book['category'] == 'Mystery' ? 'selected' : ''; ?>>Mystery</option>
                                <option value="Romance" <?php echo $book['category'] == 'Romance' ? 'selected' : ''; ?>>Romance</option>
                                <option value="Thriller" <?php echo $book['category'] == 'Thriller' ? 'selected' : ''; ?>>Thriller</option>
                                <option value="Biography" <?php echo $book['category'] == 'Biography' ? 'selected' : ''; ?>>Biography</option>
                                <option value="History" <?php echo $book['category'] == 'History' ? 'selected' : ''; ?>>History</option>
                                <option value="Science" <?php echo $book['category'] == 'Science' ? 'selected' : ''; ?>>Science</option>
                                <option value="Technology" <?php echo $book['category'] == 'Technology' ? 'selected' : ''; ?>>Technology</option>
                                <option value="Educational" <?php echo $book['category'] == 'Educational' ? 'selected' : ''; ?>>Educational</option>
                                <option value="Political Fiction" <?php echo $book['category'] == 'Political Fiction' ? 'selected' : ''; ?>>Political Fiction</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="isbn" class="form-label">ISBN *</label>
                            <input type="text" class="form-control" id="isbn" name="isbn" 
                                   value="<?php echo htmlspecialchars($book['isbn']); ?>" 
                                   required placeholder="978-0-00-000000-0">
                            <div class="form-text">Enter ISBN-13 format (e.g., 978-0-00-000000-0)</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="quantity" class="form-label">Total Quantity *</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                   value="<?php echo $book['quantity']; ?>" 
                                   min="<?php echo ($book['quantity'] - $book['available_quantity']); ?>" 
                                   required placeholder="Enter quantity">
                            <div class="form-text">Current issued: <?php echo ($book['quantity'] - $book['available_quantity']); ?> copies</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Available Copies</label>
                            <div class="form-control-plaintext">
                                <span class="badge bg-<?php echo $book['available_quantity'] > 0 ? 'success' : 'danger'; ?>">
                                    <?php echo $book['available_quantity']; ?>
                                </span>
                                <small class="text-muted">Automatically calculated</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="manage_books.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Update Book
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
                    <i class="bi bi-info-circle me-2"></i>Book Information
                </h6>
            </div>
            <div class="card-body">
                <h6>Current Status:</h6>
                <ul class="small">
                    <li><strong>Total Copies:</strong> <?php echo $book['quantity']; ?></li>
                    <li><strong>Available:</strong> <?php echo $book['available_quantity']; ?></li>
                    <li><strong>Issued:</strong> <?php echo ($book['quantity'] - $book['available_quantity']); ?></li>
                </ul>
                
                <h6 class="mt-3">Important Notes:</h6>
                <ul class="small">
                    <li>You cannot reduce quantity below the number of issued copies</li>
                    <li>Available copies will be automatically calculated</li>
                    <li>ISBN must be unique across all books</li>
                </ul>
                
                <h6 class="mt-3">Book History:</h6>
                <p class="small">
                    <strong>Added on:</strong> <?php echo formatDate($book['added_date']); ?><br>
                    <strong>Last Updated:</strong> <?php echo formatDateTime($book['added_date']); ?>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
