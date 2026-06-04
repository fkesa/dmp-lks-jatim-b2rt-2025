<?php
require_once 'config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $follower_id = $_SESSION['user_id'];
    $following_id = intval($_POST['user_id']);
    
    // Delete follow relationship
    $query = "DELETE FROM followers WHERE follower_id = ? AND following_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $follower_id, $following_id);
    $stmt->execute();
    
    // Redirect back to the user's profile
    redirect('profile.php?id=' . $following_id);
} else {
    // Invalid request
    redirect('index.php');
}
?> 