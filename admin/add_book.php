<?php
$page_title = 'Add Book';
require_once '../includes/header.php';
requireLogin();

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
        // Check if ISBN already exists
        $stmt = $database->prepare("SELECT id FROM books WHERE isbn = ?");
        $stmt->bind_param("s", $isbn);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['error'] = 'A book with this ISBN already exists.';
        } else {
            // Insert new book
            $stmt = $database->prepare("INSERT INTO books (title, author, category, isbn, quantity, available_quantity) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssii", $title, $author, $category, $isbn, $quantity, $quantity);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Book added successfully!';
                header('Location: manage_books.php');
                exit();
            } else {
                $_SESSION['error'] = 'Error adding book. Please try again.';
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-plus-circle me-2"></i>Add New Book</h2>
    <a href="manage_books.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Books
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Book Information</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="title" class="form-label">Book Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" 
                                   required placeholder="Enter book title">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="author" class="form-label">Author *</label>
                            <input type="text" class="form-control" id="author" name="author" 
                                   value="<?php echo isset($_POST['author']) ? htmlspecialchars($_POST['author']) : ''; ?>" 
                                   required placeholder="Enter author name">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="category" class="form-label">Category *</label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">Select Category</option>
                                <option value="Fiction" <?php echo isset($_POST['category']) && $_POST['category'] == 'Fiction' ? 'selected' : ''; ?>>Fiction</option>
                                <option value="Non-Fiction" <?php echo isset($_POST['category']) && $_POST['category'] == 'Non-Fiction' ? 'selected' : ''; ?>>Non-Fiction</option>
                                <option value="Science Fiction" <?php echo isset($_POST['category']) && $_POST['category'] == 'Science Fiction' ? 'selected' : ''; ?>>Science Fiction</option>
                                <option value="Fantasy" <?php echo isset($_POST['category']) && $_POST['category'] == 'Fantasy' ? 'selected' : ''; ?>>Fantasy</option>
                                <option value="Mystery" <?php echo isset($_POST['category']) && $_POST['category'] == 'Mystery' ? 'selected' : ''; ?>>Mystery</option>
                                <option value="Romance" <?php echo isset($_POST['category']) && $_POST['category'] == 'Romance' ? 'selected' : ''; ?>>Romance</option>
                                <option value="Thriller" <?php echo isset($_POST['category']) && $_POST['category'] == 'Thriller' ? 'selected' : ''; ?>>Thriller</option>
                                <option value="Biography" <?php echo isset($_POST['category']) && $_POST['category'] == 'Biography' ? 'selected' : ''; ?>>Biography</option>
                                <option value="History" <?php echo isset($_POST['category']) && $_POST['category'] == 'History' ? 'selected' : ''; ?>>History</option>
                                <option value="Science" <?php echo isset($_POST['category']) && $_POST['category'] == 'Science' ? 'selected' : ''; ?>>Science</option>
                                <option value="Technology" <?php echo isset($_POST['category']) && $_POST['category'] == 'Technology' ? 'selected' : ''; ?>>Technology</option>
                                <option value="Educational" <?php echo isset($_POST['category']) && $_POST['category'] == 'Educational' ? 'selected' : ''; ?>>Educational</option>
                                <option value="Political Fiction" <?php echo isset($_POST['category']) && $_POST['category'] == 'Political Fiction' ? 'selected' : ''; ?>>Political Fiction</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="isbn" class="form-label">ISBN *</label>
                            <input type="text" class="form-control" id="isbn" name="isbn" 
                                   value="<?php echo isset($_POST['isbn']) ? htmlspecialchars($_POST['isbn']) : ''; ?>" 
                                   required placeholder="978-0-00-000000-0">
                            <div class="form-text">Enter ISBN-13 format (e.g., 978-0-00-000000-0)</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="quantity" class="form-label">Quantity *</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                   value="<?php echo isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : '1'; ?>" 
                                   min="1" required placeholder="Enter quantity">
                            <div class="form-text">Number of copies available in library</div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="manage_books.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Add Book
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
                    <i class="bi bi-info-circle me-2"></i>Book Guidelines
                </h6>
            </div>
            <div class="card-body">
                <h6>ISBN Information:</h6>
                <ul class="small">
                    <li>ISBN should be in 13-digit format</li>
                    <li>Format: 978-0-00-000000-0</li>
                    <li>Each book must have a unique ISBN</li>
                </ul>
                
                <h6 class="mt-3">Quantity Guidelines:</h6>
                <ul class="small">
                    <li>Enter total number of copies</li>
                    <li>All copies will be initially available</li>
                    <li>Quantity can be updated later</li>
                </ul>
                
                <h6 class="mt-3">Categories:</h6>
                <p class="small">Select the most appropriate category for the book. This helps in organizing and searching books efficiently.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
