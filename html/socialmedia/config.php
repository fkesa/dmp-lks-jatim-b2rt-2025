<?php
// Database configuration
$db_host = "localhost";
$db_user = "socialmedia_user";
$db_pass = "N8As4UK5f7KrNUTL";
$db_name = "socialmedia_db";

// Create database connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Define constants
define('UPLOAD_DIR', 'uploads/');
define('PROFILE_PICS_DIR', 'uploads/profiles/');
define('STORIES_DIR', 'uploads/stories/');
define('ADMIN_DIR', '../uploads/admin/');

// Create upload directories if they don't exist
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}
if (!file_exists(PROFILE_PICS_DIR)) {
    mkdir(PROFILE_PICS_DIR, 0777, true);
}
if (!file_exists(STORIES_DIR)) {
    mkdir(STORIES_DIR, 0777, true);
}
if (!file_exists(ADMIN_DIR)) {
    mkdir(ADMIN_DIR, 0777, true);
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitize($input) {
    return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
}
?> 
