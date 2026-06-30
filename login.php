<?php
$page_title = 'Login';
require_once 'includes/header.php';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = cleanInput($_POST['email']);
    $password = $_POST['password'];
    
    if (adminLogin($email, $password)) {
        $_SESSION['success'] = 'Login successful! Welcome back.';
        header('Location: admin/dashboard.php');
        exit();
    } else {
        $error = 'Invalid email or password!';
    }
}
?>

<div class="card shadow-lg">
    <div class="card-body p-5">
        <div class="text-center mb-4">
            <i class="bi bi-book-half text-primary fs-1"></i>
            <h3 class="mt-3">Admin Login</h3>
            <p class="text-muted">Enter your credentials to access the library system</p>
        </div>
        
        <?php if (isset($error)): ?>
            <?php echo showError($error); ?>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-envelope"></i>
                    </span>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                           required placeholder="Your email address">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-lock"></i>
                    </span>
                    <input type="password" class="form-control" id="password" name="password" 
                           required placeholder="Enter your password">
                </div>
            </div>
            
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="remember">
                <label class="form-check-label" for="remember">
                    Remember me
                </label>
            </div>
            
            <div class="d-grid">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-box-arrow-in-right me-2"></i> Sign In
                </button>
            </div>
        </form>
        
        <div class="text-center mt-4">
            <small class="text-muted">
                
            </small>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
