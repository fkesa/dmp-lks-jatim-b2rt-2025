<?php
require_once 'config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['story_id'])) {
    $story_id = intval($_POST['story_id']);
    $user_id = $_SESSION['user_id'];
    
    // Check if the story belongs to the user or if the user is an admin
    if (isAdmin()) {
        // Admins can delete any story
        $query = "DELETE FROM stories WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $story_id);
    } else {
        // Regular users can only delete their own stories
        $query = "DELETE FROM stories WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ii", $story_id, $user_id);
    }
    
    $stmt->execute();
    
    // Redirect back to the profile page
    redirect('profile.php');
} else {
    // Invalid request
    redirect('index.php');
}
?> 