<?php
require_once 'config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $follower_id = $_SESSION['user_id'];
    $following_id = intval($_POST['user_id']);
    
    // Cannot follow yourself
    if ($follower_id === $following_id) {
        redirect('profile.php');
    }
    
    // Check if the user exists
    $query = "SELECT id FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $following_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // User does not exist
        redirect('index.php');
    }
    
    // Check if already following
    $query = "SELECT id FROM followers WHERE follower_id = ? AND following_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $follower_id, $following_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // Not following yet, insert new follow relationship
        $query = "INSERT INTO followers (follower_id, following_id) VALUES (?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ii", $follower_id, $following_id);
        $stmt->execute();
    }
    
    // Redirect back to the user's profile
    redirect('profile.php?id=' . $following_id);
} else {
    // Invalid request
    redirect('index.php');
}
?> 