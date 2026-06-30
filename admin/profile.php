<?php
$page_title = 'My Profile';
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
requireLogin();

$admin_id = $_SESSION['admin_id'];
$success_message = '';
$error_message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = cleanInput($_POST['name']);
    $email = cleanInput($_POST['email']);
    $phone = cleanInput($_POST['phone']);
    $address = cleanInput($_POST['address']);
    $institution_name = cleanInput($_POST['institution_name']);
    $city = cleanInput($_POST['city']);
    $state = cleanInput($_POST['state']);
    $bio = cleanInput($_POST['bio']);
    
    // Validate input
    if (empty($name) || empty($email)) {
        $error_message = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        // Check if email is already taken by another admin
        $stmt = $database->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error_message = 'This email is already taken by another admin.';
        } else {
            // Handle profile picture upload
            $profile_picture = '';
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                $upload_dir = '../assets/images/profiles/';
                
                // Create directory if it doesn't exist
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_ext = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                $allowed_ext = array('jpg', 'jpeg', 'png', 'gif');
                
                if (in_array(strtolower($file_ext), $allowed_ext)) {
                    $file_size = $_FILES['profile_picture']['size'];
                    
                    if ($file_size > 5 * 1024 * 1024) { // 5MB limit
                        $error_message = 'Profile picture size should be less than 5MB.';
                    } else {
                        // Generate unique filename
                        $profile_picture = 'admin_' . $admin_id . '_' . time() . '.' . $file_ext;
                        $upload_path = $upload_dir . $profile_picture;
                        
                        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                            // Delete old profile picture if exists
                            $stmt = $database->prepare("SELECT profile_picture FROM admins WHERE id = ?");
                            $stmt->bind_param("i", $admin_id);
                            $stmt->execute();
                            $old_result = $stmt->get_result();
                            $old_admin = $old_result->fetch_assoc();
                            
                            if (!empty($old_admin['profile_picture']) && file_exists($upload_dir . $old_admin['profile_picture'])) {
                                unlink($upload_dir . $old_admin['profile_picture']);
                            }
                        } else {
                            $error_message = 'Error uploading profile picture.';
                            $profile_picture = '';
                        }
                    }
                } else {
                    $error_message = 'Only JPG, JPEG, PNG, and GIF files are allowed.';
                }
            }
            
            // If no error occurred, update the profile
            if (empty($error_message)) {
                if (!empty($profile_picture)) {
                    // Update with profile picture
                    $stmt = $database->prepare("
                        UPDATE admins 
                        SET name = ?, email = ?, phone = ?, address = ?, 
                            institution_name = ?, city = ?, state = ?, bio = ?, profile_picture = ?
                        WHERE id = ?
                    ");
                    $stmt->bind_param("sssssssssi", $name, $email, $phone, $address, $institution_name, $city, $state, $bio, $profile_picture, $admin_id);
                } else {
                    // Update without profile picture
                    $stmt = $database->prepare("
                        UPDATE admins 
                        SET name = ?, email = ?, phone = ?, address = ?, 
                            institution_name = ?, city = ?, state = ?, bio = ?
                        WHERE id = ?
                    ");
                    $stmt->bind_param("ssssssssi", $name, $email, $phone, $address, $institution_name, $city, $state, $bio, $admin_id);
                }
                
                if ($stmt->execute()) {
                    $_SESSION['admin_name'] = $name;
                    $_SESSION['admin_email'] = $email;
                    $success_message = 'Profile updated successfully!';
                } else {
                    $error_message = 'Error updating profile. Please try again.';
                }
            }
        }
    }
}

// Get admin profile information
$stmt = $database->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin_result = $stmt->get_result();
$admin = $admin_result->fetch_assoc();

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-circle me-2"></i>My Profile</h2>
    <a href="dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
    </a>
</div>

<?php if (!empty($success_message)): ?>
    <?php echo showSuccess($success_message); ?>
<?php endif; ?>

<?php if (!empty($error_message)): ?>
    <?php echo showError($error_message); ?>
<?php endif; ?>

<div class="row">
    <div class="col-lg-4">
        <!-- Profile Picture Card -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-image me-2"></i>Profile Picture
                </h6>
            </div>
            <div class="card-body text-center">
                <?php if (!empty($admin['profile_picture'])): ?>
                    <img src="<?php echo '../assets/images/profiles/' . htmlspecialchars($admin['profile_picture']); ?>" 
                         alt="Profile Picture" class="img-fluid rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                <?php else: ?>
                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" 
                         style="width: 150px; height: 150px; margin: 0 auto;">
                        <i class="bi bi-person-circle text-muted" style="font-size: 80px;"></i>
                    </div>
                <?php endif; ?>
                
                <button class="btn btn-sm btn-outline-primary" onclick="document.getElementById('profilePictureFile').click()">
                    <i class="bi bi-upload me-1"></i>Change Picture
                </button>
            </div>
        </div>

        <!-- Quick Info Card -->
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-info-circle me-2"></i>Quick Info
                </h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="text-muted small">Admin ID</label>
                    <p class="fw-bold"><?php echo $admin['id']; ?></p>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Member Since</label>
                    <p class="fw-bold"><?php echo formatDate($admin['created_at']); ?></p>
                </div>
                <div>
                    <label class="text-muted small">Last Updated</label>
                    <p class="fw-bold"><?php echo isset($admin['updated_at']) ? formatDateTime($admin['updated_at']) : 'Not updated'; ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <!-- Edit Profile Form -->
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-pencil-square me-2"></i>Edit Profile Information
                </h6>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <!-- Personal Information Section -->
                    <h5 class="mb-3">
                        <i class="bi bi-person me-2"></i>Personal Information
                    </h5>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($admin['name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>" 
                                   placeholder="Enter your phone number">
                        </div>
                        <div class="col-md-6">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" 
                                   value="<?php echo htmlspecialchars($admin['city'] ?? ''); ?>" 
                                   placeholder="Enter your city">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="state" class="form-label">State/Province</label>
                            <input type="text" class="form-control" id="state" name="state" 
                                   value="<?php echo htmlspecialchars($admin['state'] ?? ''); ?>" 
                                   placeholder="Enter your state">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2" 
                                  placeholder="Enter your address"><?php echo htmlspecialchars($admin['address'] ?? ''); ?></textarea>
                    </div>

                    <hr>

                    <!-- Professional Information Section -->
                    <h5 class="mb-3">
                        <i class="bi bi-building me-2"></i>Professional Information
                    </h5>

                    <div class="mb-3">
                        <label for="institution_name" class="form-label">Institution/Organization Name</label>
                        <input type="text" class="form-control" id="institution_name" name="institution_name" 
                               value="<?php echo htmlspecialchars($admin['institution_name'] ?? ''); ?>" 
                               placeholder="Enter institution name">
                    </div>

                    <div class="mb-3">
                        <label for="bio" class="form-label">Bio/About</label>
                        <textarea class="form-control" id="bio" name="bio" rows="3" 
                                  placeholder="Tell us about yourself"><?php echo htmlspecialchars($admin['bio'] ?? ''); ?></textarea>
                    </div>

                    <!-- File Upload -->
                    <div class="mb-3">
                        <label for="profilePictureFile" class="form-label">Profile Picture</label>
                        <input type="file" name="profile_picture" id="profilePictureFile" class="form-control" accept="image/*">
                        <small class="form-text text-muted">Formats: JPG, JPEG, PNG, GIF | Max size: 5MB</small>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="d-flex justify-content-between pt-3">
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-submit form when file is selected
document.getElementById('profilePictureFile').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        // Optional: Show preview
        const reader = new FileReader();
        reader.onload = function(event) {
            console.log('Image selected:', event.target.result);
        };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
