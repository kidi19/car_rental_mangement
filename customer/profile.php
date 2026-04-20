<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("location: ../public/index.php?page=login");
    exit();
}

$user_id = $_SESSION['user_id'];
$fullname = '';
$email = '';
$phone_number = '';
$address = '';
$profile_picture = '';
$update_success = false;
$password_change_success = false;
$error_message = '';
$password_error = '';

// Fetch user data
$stmt = $conn->prepare("SELECT fullname, email, phone_number, address, profile_picture FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($fullname, $email, $phone_number, $address, $profile_picture);
$stmt->fetch();
$stmt->close();

// Handle profile update
if (isset($_POST['update_profile'])) {
    $new_fullname = $_POST['fullname'];
    $new_phone_number = $_POST['phone_number'];
    $new_address = $_POST['address'];

    if (empty($new_fullname) || empty($new_phone_number) || empty($new_address)) {
        $error_message = "Please fill in all profile fields.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET fullname = ?, phone_number = ?, address = ? WHERE user_id = ?");
        $stmt->bind_param("sssi", $new_fullname, $new_phone_number, $new_address, $user_id);

        if ($stmt->execute()) {
            $_SESSION['fullname'] = $new_fullname; // Update session fullname
            $fullname = $new_fullname;
            $phone_number = $new_phone_number;
            $address = $new_address;
            $update_success = true;
        } else {
            $error_message = "Error updating profile: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle profile picture upload
if (isset($_POST['upload_profile_picture']) && isset($_FILES['profile_picture'])) {
    $target_dir = __DIR__ . "/../images/profiles/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $target_file = $target_dir . basename($_FILES["profile_picture"]["name"]);
    $uploadOk = 1;
    $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));

    // Check if image file is a actual image or fake image
    $check = getimagesize($_FILES["profile_picture"]["tmp_name"]);
    if($check !== false) {
        $uploadOk = 1;
    } else {
        $error_message = "File is not an image.";
        $uploadOk = 0;
    }

    // Check file size
    if ($_FILES["profile_picture"]["size"] > 500000) { // 500KB
        $error_message = "Sorry, your file is too large.";
        $uploadOk = 0;
    }

    // Allow certain file formats
    if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif" ) {
        $error_message = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
        $uploadOk = 0;
    }

    // Check if $uploadOk is set to 0 by an error
    if ($uploadOk == 0) {
        // Error message already set
    } else {
        if (move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $target_file)) {
            $new_profile_picture = 'images/profiles/' . basename($_FILES["profile_picture"]["name"]);
            $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
            $stmt->bind_param("si", $new_profile_picture, $user_id);
            if ($stmt->execute()) {
                $profile_picture = $new_profile_picture;
                $update_success = true;
            } else {
                $error_message = "Error updating profile picture: " . $conn->error;
            }
            $stmt->close();
        } else {
            $error_message = "Sorry, there was an error uploading your file.";
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    // Fetch current hashed password from database
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($hashed_current_password);
    $stmt->fetch();
    $stmt->close();

    if (!password_verify($current_password, $hashed_current_password)) {
        $password_error = "Current password is incorrect.";
    } elseif ($new_password !== $confirm_new_password) {
        $password_error = "New passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $password_error = "New password must be at least 6 characters long.";
    } else {
        $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $stmt->bind_param("si", $hashed_new_password, $user_id);

        if ($stmt->execute()) {
            $password_change_success = true;
        } else {
            $password_error = "Error changing password: " . $conn->error;
        }
        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">User Profile</h1>
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <?php if ($update_success): ?>
                    <div class="alert alert-success" role="alert">Profile updated successfully!</div>
                <?php endif; ?>
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert"><?php echo $error_message; ?></div>
                <?php endif; ?>
                <?php if ($password_change_success): ?>
                    <div class="alert alert-success" role="alert">Password changed successfully!</div>
                <?php endif; ?>
                <?php if (!empty($password_error)): ?>
                    <div class="alert alert-danger" role="alert"><?php echo $password_error; ?></div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header">Personal Information</div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <?php if ($profile_picture): ?>
                                <img src="../<?php echo htmlspecialchars($profile_picture); ?>" class="img-thumbnail rounded-circle" alt="Profile Picture" style="width: 150px; height: 150px; object-fit: cover;">
                            <?php else: ?>
                                <img src="https://via.placeholder.com/150" class="img-thumbnail rounded-circle" alt="Profile Picture" style="width: 150px; height: 150px; object-fit: cover;">
                            <?php endif; ?>
                            <h5 class="mt-3"><?php echo htmlspecialchars($fullname); ?></h5>
                            <p class="text-muted"><?php echo htmlspecialchars($email); ?></p>
                        </div>

                        <form action="customer/profile.php" method="post" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="fullname" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="fullname" name="fullname" value="<?php echo htmlspecialchars($fullname); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="phone_number" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($phone_number); ?>">
                            </div>
                            <div class="mb-3">
                                <label for="address" class="form-label">Address</label>
                                <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($address); ?></textarea>
                            </div>
                            <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>

                            <h5 class="mt-4">Upload Profile Picture</h5>
                            <div class="mb-3">
                                <input class="form-control" type="file" id="profile_picture" name="profile_picture" accept="image/*">
                            </div>
                            <button type="submit" name="upload_profile_picture" class="btn btn-secondary">Upload Picture</button>
                        </form>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">Change Password</div>
                    <div class="card-body">
                        <form action="customer/profile.php" method="post">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_new_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" required>
                            </div>
                            <button type="submit" name="change_password" class="btn btn-warning">Change Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-auto">
        <div class="container">
            <p>&copy; 2025 Car Rental Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>

