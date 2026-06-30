<?php
// Redirect to login page if not logged in
require_once 'includes/functions.php';

if (isLoggedIn()) {
    header('Location: admin/dashboard.php');
} else {
    header('Location: login.php');
}
exit();
?>
