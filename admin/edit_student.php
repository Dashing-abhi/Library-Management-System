<?php
$page_title = 'Edit Student';
require_once '../includes/header.php';
requireLogin();

// Get student ID
$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($student_id === 0) {
    $_SESSION['error'] = 'Invalid student ID.';
    header('Location: manage_students.php');
    exit();
}

// Get student details
$stmt = $database->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = 'Student not found.';
    header('Location: manage_students.php');
    exit();
}

$student = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = cleanInput($_POST['name']);
    $email = cleanInput($_POST['email']);
    $phone = cleanInput($_POST['phone']);
    
    // Validate input
    if (empty($name) || empty($email) || empty($phone)) {
        $_SESSION['error'] = 'Please fill all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Please enter a valid email address.';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $_SESSION['error'] = 'Please enter a valid 10-digit phone number.';
    } else {
        // Check if email already exists (excluding current student)
        $stmt = $database->prepare("SELECT id FROM students WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['error'] = 'A student with this email already exists.';
        } else {
            // Update student
            $stmt = $database->prepare("UPDATE students SET name = ?, email = ?, phone = ? WHERE id = ?");
            $stmt->bind_param("sssi", $name, $email, $phone, $student_id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Student updated successfully!';
                header('Location: manage_students.php');
                exit();
            } else {
                $_SESSION['error'] = 'Error updating student. Please try again.';
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-pencil me-2"></i>Edit Student</h2>
    <a href="manage_students.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Students
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Edit Student Information</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($student['name']); ?>" 
                                   required placeholder="Enter student's full name">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($student['email']); ?>" 
                                   required placeholder="student@example.com">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($student['phone']); ?>" 
                                   required placeholder="9876543210"
                                   pattern="[0-9]{10}" maxlength="10">
                            <div class="form-text">Enter 10-digit mobile number</div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="manage_students.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Update Student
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
                    <i class="bi bi-info-circle me-2"></i>Student Information
                </h6>
            </div>
            <div class="card-body">
                <h6>Current Details:</h6>
                <ul class="small">
                    <li><strong>Student ID:</strong> <?php echo $student['id']; ?></li>
                    <li><strong>Full Name:</strong> <?php echo htmlspecialchars($student['name']); ?></li>
                    <li><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></li>
                    <li><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone']); ?></li>
                </ul>
                
                <?php
                // Get issued books count
                $stmt = $database->prepare("SELECT COUNT(*) as count FROM issued_books WHERE student_id = ? AND status = 'issued'");
                $stmt->bind_param("i", $student_id);
                $stmt->execute();
                $issued_result = $stmt->get_result();
                $issued_count = $issued_result->fetch_assoc()['count'];
                
                // Get total books borrowed
                $stmt = $database->prepare("SELECT COUNT(*) as count FROM issued_books WHERE student_id = ?");
                $stmt->bind_param("i", $student_id);
                $stmt->execute();
                $total_result = $stmt->get_result();
                $total_count = $total_result->fetch_assoc()['count'];
                ?>
                
                <h6 class="mt-3">Borrowing History:</h6>
                <ul class="small">
                    <li><strong>Currently Issued:</strong> <?php echo $issued_count; ?> books</li>
                    <li><strong>Total Borrowed:</strong> <?php echo $total_count; ?> books</li>
                    <li><strong>Member Since:</strong> <?php echo formatDate($student['created_at']); ?></li>
                </ul>
                
                <h6 class="mt-3">Important Notes:</h6>
                <ul class="small">
                    <li>Email address must be unique</li>
                    <li>Phone number should be 10 digits</li>
                    <li>All fields are mandatory</li>
                    <li>Student cannot be deleted if books are issued</li>
                </ul>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-warning">
                    <i class="bi bi-clock-history me-2"></i>Recent Activity
                </h6>
            </div>
            <div class="card-body">
                <?php
                // Get recent issued books for this student
                $stmt = $database->prepare("
                    SELECT ib.*, b.title 
                    FROM issued_books ib 
                    LEFT JOIN books b ON ib.book_id = b.id 
                    WHERE ib.student_id = ? 
                    ORDER BY ib.issued_at DESC 
                    LIMIT 3
                ");
                $stmt->bind_param("i", $student_id);
                $stmt->execute();
                $recent_result = $stmt->get_result();
                
                if ($recent_result->num_rows > 0):
                ?>
                    <div class="list-group list-group-flush">
                        <?php while ($row = $recent_result->fetch_assoc()): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold small"><?php echo htmlspecialchars($row['title']); ?></div>
                                    <small class="text-muted"><?php echo formatDateTime($row['issued_at']); ?></small>
                                </div>
                                <span class="badge bg-<?php echo $row['status'] == 'issued' ? 'info' : 'success'; ?> small">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center small">No borrowing activity yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
