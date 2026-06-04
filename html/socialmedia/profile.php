<?php
require_once 'config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Determine which user profile to show
if (isset($_GET['id'])) {
    $profile_id = intval($_GET['id']);
    $is_own_profile = ($profile_id === intval($_SESSION['user_id']));
} else {
    $profile_id = intval($_SESSION['user_id']);
    $is_own_profile = true;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_own_profile) {
    $bio = $_POST['bio'];
    
    // Update profile bio
    $query = "UPDATE profiles SET bio = ? WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $bio, $profile_id);
    $stmt->execute();
    
    // Handle profile picture upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['profile_picture']['name'];
        $file_tmp = $_FILES['profile_picture']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Check if the file is an image
        $allowed_exts = array('jpg', 'jpeg', 'png', 'gif');
        
        if (in_array($file_ext, $allowed_exts)) {
            $new_file_name = time() . '_' . $file_name;
            move_uploaded_file($file_tmp, PROFILE_PICS_DIR . $new_file_name);
            
            // Update profile picture in the database
            $query = "UPDATE profiles SET profile_picture = ? WHERE user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("si", $new_file_name, $profile_id);
            $stmt->execute();
        }
    }
    
    // Redirect to refresh the page
    redirect('profile.php' . ($is_own_profile ? '' : '?id=' . $profile_id));
}

// Get user profile data
$query = "SELECT u.*, p.bio, p.profile_picture FROM users u
          LEFT JOIN profiles p ON u.id = p.user_id
          WHERE u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $profile_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Profile not found
    redirect('index.php');
}

$user = $result->fetch_assoc();

// Get user's stories
$query = "SELECT * FROM stories 
          WHERE user_id = ? 
          AND (visibility = 'public' OR (visibility = 'friends' AND EXISTS (
              SELECT 1 FROM followers 
              WHERE follower_id = ? AND following_id = ?
          )) OR (user_id = ?))
          ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("iiii", $profile_id, $_SESSION['user_id'], $profile_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$stories = [];
while ($row = $result->fetch_assoc()) {
    $stories[] = $row;
}

// Check if current user is following profile user
$is_following = false;
if (!$is_own_profile) {
    $query = "SELECT 1 FROM followers WHERE follower_id = ? AND following_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $_SESSION['user_id'], $profile_id);
    $stmt->execute();
    $is_following = ($stmt->get_result()->num_rows > 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SocialMedia - <?php echo sanitize($user['username']); ?>'s Profile</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-4">
                <!-- Profile information -->
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <img src="<?php echo !empty($user['profile_picture']) ? PROFILE_PICS_DIR . $user['profile_picture'] : 'img/default.jpg'; ?>" 
                             class="rounded-circle mb-3" width="150" height="150">
                        <h3><?php echo sanitize($user['username']); ?></h3>
                        <p class="text-muted"><?php echo sanitize($user['email']); ?></p>
                        <p><?php echo !empty($user['bio']) ? nl2br(sanitize($user['bio'])) : 'No bio yet'; ?></p>
                        
                        <?php if (!$is_own_profile): ?>
                            <?php if ($is_following): ?>
                            <form action="unfollow.php" method="post">
                                <input type="hidden" name="user_id" value="<?php echo $profile_id; ?>">
                                <button type="submit" class="btn btn-outline-secondary">Unfollow</button>
                            </form>
                            <?php else: ?>
                            <form action="follow.php" method="post">
                                <input type="hidden" name="user_id" value="<?php echo $profile_id; ?>">
                                <button type="submit" class="btn btn-primary">Follow</button>
                            </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($is_own_profile): ?>
                <!-- Edit profile form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Edit Profile</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" action="profile.php" enctype="multipart/form-data">
                            <div class="form-group">
                                <label for="bio">Bio</label>
                                <textarea class="form-control" id="bio" name="bio" rows="3"><?php echo sanitize($user['bio']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="profile_picture">Profile Picture</label>
                                <input type="file" class="form-control-file" id="profile_picture" name="profile_picture">
                            </div>
                            <button type="submit" class="btn btn-primary">Update Profile</button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="col-md-8">
                <h4><?php echo $is_own_profile ? 'Your Stories' : sanitize($user['username']) . "'s Stories"; ?></h4>
                
                <?php if (empty($stories)): ?>
                <div class="alert alert-info">No stories to display.</div>
                <?php else: ?>
                    <?php foreach ($stories as $story): ?>
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <img src="<?php echo !empty($user['profile_picture']) ? PROFILE_PICS_DIR . $user['profile_picture'] : 'img/default.jpg'; ?>" 
                                     class="rounded-circle mr-2" width="30" height="30">
                                <?php echo sanitize($user['username']); ?>
                                <span class="badge badge-<?php 
                                    echo $story['visibility'] === 'public' ? 'success' : 
                                         ($story['visibility'] === 'friends' ? 'info' : 'secondary'); 
                                    ?>"><?php echo $story['visibility']; ?></span>
                            </div>
                            <small class="text-muted"><?php echo date('M d, Y h:i A', strtotime($story['created_at'])); ?></small>
                        </div>
                        <?php if (!empty($story['image_path'])): ?>
                        <img src="<?php echo STORIES_DIR . $story['image_path']; ?>" class="card-img-top" alt="Story image">
                        <?php endif; ?>
                        <div class="card-body">
                            <p class="card-text"><?php echo nl2br(sanitize($story['content'])); ?></p>
                        </div>
                        <?php if ($is_own_profile): ?>
                        <div class="card-footer text-right">
                            <form action="delete_story.php" method="post" class="d-inline">
                                <input type="hidden" name="story_id" value="<?php echo $story['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this story?');">Delete</button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html> 