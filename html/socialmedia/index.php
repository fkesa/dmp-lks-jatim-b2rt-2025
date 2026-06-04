<?php
require_once 'config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Get current user data
$user_id = $_SESSION['user_id'];
$query = "SELECT u.*, p.bio, p.profile_picture FROM users u
          LEFT JOIN profiles p ON u.id = p.user_id
          WHERE u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Get stories from followed users and own stories
$query = "SELECT s.*, u.username, p.profile_picture FROM stories s
          JOIN users u ON s.user_id = u.id
          LEFT JOIN profiles p ON u.id = p.user_id
          WHERE s.visibility = 'public' OR s.user_id = ? OR 
          s.user_id IN (SELECT following_id FROM followers WHERE follower_id = ?)
          ORDER BY s.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stories = [];
while ($row = $result->fetch_assoc()) {
    $stories[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SocialMedia - Home</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <!-- Create a new story -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Share a Story</h5>
                    </div>
                    <div class="card-body">
                        <form action="post_story.php" method="post" enctype="multipart/form-data">
                            <div class="form-group">
                                <textarea class="form-control" name="content" rows="3" placeholder="What's on your mind?"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="image">Add an image (optional)</label>
                                <input type="file" class="form-control-file" id="image" name="image">
                            </div>
                            <div class="form-group">
                                <label for="visibility">Who can see this?</label>
                                <select class="form-control" id="visibility" name="visibility">
                                    <option value="public">Public</option>
                                    <option value="friends">Friends only</option>
                                    <option value="private">Only me</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Post Story</button>
                        </form>
                    </div>
                </div>
                
                <!-- Stories feed -->
                <h4>Recent Stories</h4>
                <?php if (empty($stories)): ?>
                <div class="alert alert-info">No stories to display. Follow some users or post your own stories!</div>
                <?php else: ?>
                    <?php foreach ($stories as $story): ?>
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <img src="<?php echo !empty($story['profile_picture']) ? PROFILE_PICS_DIR . $story['profile_picture'] : 'img/default.jpg'; ?>" 
                                     class="rounded-circle mr-2" width="30" height="30">
                                <a href="profile.php?id=<?php echo $story['user_id']; ?>"><?php echo sanitize($story['username']); ?></a>
                            </div>
                            <small class="text-muted"><?php echo date('M d, Y h:i A', strtotime($story['created_at'])); ?></small>
                        </div>
                        <?php if (!empty($story['image_path'])): ?>
                        <img src="<?php echo STORIES_DIR . $story['image_path']; ?>" class="card-img-top" alt="Story image">
                        <?php endif; ?>
                        <div class="card-body">
                            <p class="card-text"><?php echo nl2br(sanitize($story['content'])); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="col-md-4">
                <!-- User profile card -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Your Profile</h5>
                    </div>
                    <div class="card-body text-center">
                        <img src="<?php echo !empty($user['profile_picture']) ? PROFILE_PICS_DIR . $user['profile_picture'] : 'img/default.jpg'; ?>" 
                             class="rounded-circle mb-3" width="100" height="100">
                        <h5><?php echo sanitize($user['username']); ?></h5>
                        <p class="text-muted"><?php echo !empty($user['bio']) ? sanitize($user['bio']) : 'No bio yet'; ?></p>
                        <a href="profile.php" class="btn btn-outline-primary btn-sm">View Profile</a>
                        <?php if (isAdmin()): ?>
                        <a href="admin/index.php" class="btn btn-outline-danger btn-sm mt-2">Admin Panel</a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Suggestions card -->
                <div class="card">
                    <div class="card-header">
                        <h5>People you might know</h5>
                    </div>
                    <div class="card-body">
                        <!-- Suggestions will go here -->
                        <p class="text-muted">Suggestions feature coming soon...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html> 