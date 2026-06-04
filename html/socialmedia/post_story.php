<?php
require_once 'config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $content = $_POST['content'] ?? '';
    $visibility = $_POST['visibility'] ?? 'public';
    
    // Validate visibility
    if (!in_array($visibility, ['public', 'friends', 'private'])) {
        $visibility = 'public';
    }
    
    // Handle image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['image']['name'];
        $file_tmp = $_FILES['image']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Check if the file is an image
        $allowed_exts = array('jpg', 'jpeg', 'png', 'gif');
        
        if (in_array($file_ext, $allowed_exts)) {
            $new_file_name = time() . '_' . $file_name;
            move_uploaded_file($file_tmp, STORIES_DIR . $new_file_name);
            $image_path = $new_file_name;
        }
    }
    
    // Insert story into database
    $query = "INSERT INTO stories (user_id, content, image_path, visibility) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("isss", $user_id, $content, $image_path, $visibility);
    
    if ($stmt->execute()) {
        // Redirect to home page
        redirect('index.php');
    } else {
        // Error handling
        $error = "Failed to post story: " . $conn->error;
        // For now, just redirect back to index
        redirect('index.php');
    }
} else {
    redirect('index.php');
}
?> 