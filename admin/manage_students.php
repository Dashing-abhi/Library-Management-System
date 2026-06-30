<?php
$page_title = 'Manage Students';
require_once '../includes/header.php';
requireLogin();

// Handle delete action
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $student_id = (int)$_GET['delete'];
    
    // Check if student has issued books
    $stmt = $database->prepare("SELECT COUNT(*) as count FROM issued_books WHERE student_id = ? AND status = 'issued'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $issued_count = $result->fetch_assoc()['count'];
    
    if ($issued_count > 0) {
        $_SESSION['error'] = 'Cannot delete student. They have books issued to them.';
    } else {
        // Delete student
        $stmt = $database->prepare("DELETE FROM students WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Student deleted successfully!';
        } else {
            $_SESSION['error'] = 'Error deleting student. Please try again.';
        }
    }
    
    header('Location: manage_students.php');
    exit();
}

// Handle search
$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';

// Get students
if (!empty($search)) {
    $stmt = $database->prepare("SELECT * FROM students WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY id ASC");
    $search_param = "%$search%";
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
} else {
    $stmt = $database->prepare("SELECT * FROM students ORDER BY id ASC");
}

$stmt->execute();
$students = $stmt->get_result();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-people me-2"></i>Manage Students</h2>
    <a href="add_student.php" class="btn btn-primary">
        <i class="bi bi-person-plus me-2"></i>Add New Student
    </a>
</div>

<!-- Search and Filter -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="bi bi-search me-2"></i>Search Students
        </h6>
    </div>
    <div class="card-body">
        <form method="GET" action="">
            <div class="row">
                <div class="col-md-8">
                    <input type="text" class="form-control" name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search by name, email, or phone...">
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

<!-- Students Table -->
<div class="card shadow">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="bi bi-list-ul me-2"></i>Students List
            <?php if (!empty($search)): ?>
                <small class="text-muted">(Search results for: "<?php echo htmlspecialchars($search); ?>")</small>
            <?php endif; ?>
        </h6>
    </div>
    <div class="card-body">
        <?php if ($students->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Books Issued</th>
                            <th>Registration Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = $students->fetch_assoc()): ?>
                            <?php
                            // Get issued books count for this student
                            $stmt = $database->prepare("SELECT COUNT(*) as count FROM issued_books WHERE student_id = ? AND status = 'issued'");
                            $stmt->bind_param("i", $student['id']);
                            $stmt->execute();
                            $issued_result = $stmt->get_result();
                            $issued_count = $issued_result->fetch_assoc()['count'];
                            ?>
                            <tr>
                                <td><?php echo $student['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($student['name']); ?></strong>
                                </td>
                                <td>
                                    <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars($student['email']); ?>
                                    </a>
                                </td>
                                <td>
                                    <a href="tel:<?php echo htmlspecialchars($student['phone']); ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars($student['phone']); ?>
                                    </a>
                                </td>
                                <td>
                                    <?php if ($issued_count > 0): ?>
                                        <span class="badge bg-warning"><?php echo $issued_count; ?> books</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">0 books</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDate($student['created_at']); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="edit_student.php?id=<?php echo $student['id']; ?>" 
                                           class="btn btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="manage_students.php?delete=<?php echo $student['id']; ?>" 
                                           class="btn btn-outline-danger" 
                                           title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this student?')">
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
                        <strong>Total Students:</strong> <?php echo $students->num_rows; ?> | 
                        <strong>Currently Active:</strong> <?php 
                            $active_count = 0;
                            $students->data_seek(0);
                            while ($student = $students->fetch_assoc()) {
                                $stmt = $database->prepare("SELECT COUNT(*) as count FROM issued_books WHERE student_id = ? AND status = 'issued'");
                                $stmt->bind_param("i", $student['id']);
                                $stmt->execute();
                                $issued_result = $stmt->get_result();
                                if ($issued_result->fetch_assoc()['count'] > 0) {
                                    $active_count++;
                                }
                            }
                            echo $active_count; 
                        ?> students with issued books
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-people text-muted fs-1"></i>
                <h5 class="mt-3 text-muted">No students found</h5>
                <p class="text-muted">
                    <?php if (!empty($search)): ?>
                        No students match your search criteria. <a href="manage_students.php">View all students</a>
                    <?php else: ?>
                        No students registered yet. <a href="add_student.php">Add your first student</a>
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
