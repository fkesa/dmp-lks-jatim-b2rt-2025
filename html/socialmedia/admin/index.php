<?php
require_once '../config.php';

// Redirect to login if not logged in or not admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get statistics
$query = "SELECT COUNT(*) as user_count FROM users";
$result = $conn->query($query);
$user_count = $result->fetch_assoc()['user_count'];

$query = "SELECT COUNT(*) as story_count FROM stories";
$result = $conn->query($query);
$story_count = $result->fetch_assoc()['story_count'];

// Get recent users
$query = "SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5";
$result = $conn->query($query);
$recent_users = [];
while ($row = $result->fetch_assoc()) {
    $recent_users[] = $row;
}

// Get recent stories
$query = "SELECT s.*, u.username FROM stories s JOIN users u ON s.user_id = u.id ORDER BY s.created_at DESC LIMIT 5";
$result = $conn->query($query);
$recent_stories = [];
while ($row = $result->fetch_assoc()) {
    $recent_stories[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SocialMedia - Admin Dashboard</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-danger">
        <div class="container">
            <a class="navbar-brand" href="index.php">Admin Dashboard</a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item active">
                        <a class="nav-link" href="index.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="stories.php">Stories</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="upload.php">Upload Files</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Back to Site</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="container mt-4">
        <h2>Admin Dashboard</h2>
        <p>Welcome, <?php echo $_SESSION['username']; ?>!</p>
        
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Users</h5>
                        <p class="card-text display-4"><?php echo $user_count; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Stories</h5>
                        <p class="card-text display-4"><?php echo $story_count; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Admin Tools</h5>
                        <a href="upload.php" class="btn btn-light">Upload Files</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Users -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Recent Users</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo sanitize($user['username']); ?></td>
                            <td><?php echo sanitize($user['email']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $user['role'] === 'admin' ? 'danger' : 'secondary'; ?>">
                                    <?php echo $user['role']; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <a href="users.php" class="btn btn-primary btn-sm">View All Users</a>
            </div>
        </div>
        
        <!-- Recent Stories -->
        <div class="card">
            <div class="card-header">
                <h5>Recent Stories</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Content</th>
                            <th>Visibility</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_stories as $story): ?>
                        <tr>
                            <td><?php echo $story['id']; ?></td>
                            <td><?php echo sanitize($story['username']); ?></td>
                            <td><?php echo strlen($story['content']) > 50 ? substr(sanitize($story['content']), 0, 50) . '...' : sanitize($story['content']); ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $story['visibility'] === 'public' ? 'success' : 
                                        ($story['visibility'] === 'friends' ? 'info' : 'secondary'); 
                                    ?>"><?php echo $story['visibility']; ?></span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($story['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <a href="stories.php" class="btn btn-primary btn-sm">View All Stories</a>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html> 