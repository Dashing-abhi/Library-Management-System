<?php
$page_title = 'Add Student';
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
requireLogin();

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
        // Check if email already exists
        $stmt = $database->prepare("SELECT id FROM students WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['error'] = 'A student with this email already exists.';
        } else {
            // Insert new student
            $stmt = $database->prepare("INSERT INTO students (name, email, phone) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $phone);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Student added successfully!';
                header('Location: manage_students.php');
                exit();
            } else {
                $_SESSION['error'] = 'Error adding student. Please try again.';
            }
        }
    }
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-plus me-2"></i>Add New Student</h2>
    <a href="manage_students.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Students
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Student Information</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                                   required placeholder="Enter student's full name">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                   required placeholder="student@example.com">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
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
                            <i class="bi bi-save me-2"></i>Add Student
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
                    <i class="bi bi-info-circle me-2"></i>Student Guidelines
                </h6>
            </div>
            <div class="card-body">
                <h6>Required Information:</h6>
                <ul class="small">
                    <li><strong>Full Name:</strong> Student's complete name</li>
                    <li><strong>Email:</strong> Valid email address (must be unique)</li>
                    <li><strong>Phone:</strong> 10-digit mobile number</li>
                </ul>
                
                <h6 class="mt-3">Important Notes:</h6>
                <ul class="small">
                    <li>Email address must be unique</li>
                    <li>Phone number should be 10 digits</li>
                    <li>All fields are mandatory</li>
                    <li>Information can be edited later</li>
                </ul>
                
                <h6 class="mt-3">Library Access:</h6>
                <p class="small">Once added, students can borrow books from the library. Their borrowing history will be tracked in the system.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
