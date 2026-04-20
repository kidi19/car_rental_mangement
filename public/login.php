<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Login to Your Account</h1>
        <div class="row">
            <div class="col-lg-6 mx-auto">
                <?php
                require_once __DIR__ . '/../includes/config.php';

                $error_message = '';
                $info_message = '';

                if (isset($_GET['status']) && $_GET['status'] == 'pending_approval') {
                    $info_message = "Your merchant registration is pending admin approval. You will be able to log in fully once approved.";
                }

                if ($_SERVER["REQUEST_METHOD"] == "POST") {
                    $email = $_POST['email'];
                    $password = $_POST['password'];

                    if (empty($email) || empty($password)) {
                        $error_message = "Please fill in all fields.";
                    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $error_message = "Invalid email format.";
                    } else {
                        $stmt = $conn->prepare("SELECT user_id, fullname, email, password, role, status FROM users WHERE email = ?");
                        $stmt->bind_param("s", $email);
                        $stmt->execute();
                        $stmt->store_result();

                        if ($stmt->num_rows == 1) {
                            $stmt->bind_result($user_id, $fullname, $email, $hashed_password, $role, $status);
                            $stmt->fetch();

                            if (password_verify($password, $hashed_password)) {
                                if ($status == 'active' || ($role == 'merchant' && $status == 'pending_approval')) {
                                    $_SESSION['user_id'] = $user_id;
                                    $_SESSION['fullname'] = $fullname;
                                    $_SESSION['email'] = $email;
                                    $_SESSION['role'] = $role;
                                    $_SESSION['status'] = $status;

                                    // Redirect based on role
                                    if ($role == 'admin') {
                                        header("location: " . BASE_URL . "index.php?page=admin_dashboard");
                                    } elseif ($role == 'merchant') {
                                        header("location: " . BASE_URL . "index.php?page=merchant_dashboard");
                                    } elseif ($role == 'customer') {
                                        header("location: " . BASE_URL . "index.php?page=customer_dashboard");
                                    } else {
                                        header("location: " . BASE_URL . "index.php?page=home");
                                    }
                                    exit();
                                } else {
                                    $error_message = "Your account is " . $status . ". Please contact support.";
                                }
                            } else {
                                $error_message = "Invalid password.";
                            }
                        } else {
                            $error_message = "No account found with that email address.";
                        }
                        $stmt->close();
                    }
                }
                ?>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $error_message; ?>
                    </div>
                <?php elseif (!empty($info_message)): ?>
                    <div class="alert alert-info" role="alert">
                        <?php echo $info_message; ?>
                    </div>
                <?php endif; ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>?page=login" method="post">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Login</button>
                    <p class="mt-3">Don't have an account? <a href="index.php?page=register">Register here</a>.</p>
                </form>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-auto">
        <div class="container">
            <p>&copy; 2025 Car Rental Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>

