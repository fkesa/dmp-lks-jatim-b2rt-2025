<?php
require_once '../config.php';

// Redirect to login if not logged in or not admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

if (isset($_GET['file'])) {
    $file_name = $_GET['file'];
    

    $file_path = ADMIN_DIR . $file_name;
    
    if (file_exists($file_path)) {
        if (unlink($file_path)) {
            // Redirect back to the upload page with success message
            redirect('upload.php?msg=deleted');
        } else {
            // Redirect back with error
            redirect('upload.php?error=failed_delete');
        }
    } else {
        // File doesn't exist
        redirect('upload.php?error=not_found');
    }
} else {
    // No file specified
    redirect('upload.php');
}
?> 