<?php
require_once '../config.php';

// Redirect to login if not logged in or not admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$message = '';
$error = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['file']['name'];
        $file_tmp = $_FILES['file']['tmp_name'];
        $file_size = $_FILES['file']['size'];
        
	
        $allowed_exts = array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt');

	$match_found = false;

	foreach ($allowed_exts as $ext) {
    		if (stripos($file_name, $ext) !== false) {
        		$match_found = true;
        		break;
    		}
	}

        if (!$match_found) {
            $error = "Extension not allowedd. Please upload a file with one of these extensions: " . implode(', ', $allowed_exts);
        } else if ($file_size > 5242880) { // 5MB
            $error = "File size must be less than 5MB";
        } else {
            
            $upload_path = "/var/www/html/socialmedia/uploads/admin/" . $file_name;
            
            if (move_uploaded_file($file_tmp, $upload_path)) {
                $message = "File uploaded successfully: $file_name";
            } else {
                $error = "Failed to upload file";
            }
        }
    } else {
        $error = "Please select a file to upload";
    }
}

// List all uploaded files
$uploaded_files = [];
if (is_dir(ADMIN_DIR)) {
    $files = scandir(ADMIN_DIR);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $uploaded_files[] = [
                'name' => $file,
                'size' => filesize(ADMIN_DIR . $file),
                'modified' => date('Y-m-d H:i:s', filemtime(ADMIN_DIR . $file))
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SocialMedia - Admin File Upload</title>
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
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="stories.php">Stories</a>
                    </li>
                    <li class="nav-item active">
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
        <h2>File Upload</h2>
        <p>Upload files to the server. Allowed file types: jpg, jpeg, png, gif, pdf, doc, docx, txt</p>
        
        <?php if (!empty($message)): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Upload File</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data">
                            <div class="form-group">
                                <label for="file">Select File</label>
                                <input type="file" class="form-control-file" id="file" name="file" required>
                                <small class="form-text text-muted">Maximum file size: 5MB</small>
                            </div>
                            <button type="submit" class="btn btn-primary">Upload</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Uploaded Files</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($uploaded_files)): ?>
                        <p class="text-muted">No files uploaded yet.</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>File Name</th>
                                        <th>Size</th>
                                        <th>Modified</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($uploaded_files as $file): ?>
                                    <tr>
                                        <td><?php echo sanitize($file['name']); ?></td>
                                        <td><?php echo round($file['size'] / 1024, 2); ?> KB</td>
                                        <td><?php echo $file['modified']; ?></td>
                                        <td>
                                            <a href="<?php echo '../' . ADMIN_DIR . $file['name']; ?>" class="btn btn-sm btn-info" target="_blank">View</a>
                                            <a href="delete_file.php?file=<?php echo urlencode($file['name']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?');">Delete</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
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
