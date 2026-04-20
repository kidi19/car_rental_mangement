<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php
require_once __DIR__ . '/../includes/config.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../includes/navbar.php';

$registration_success = false;
$error_message = '';
$user_role = 'customer';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($fullname) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $error_message = "This email is already registered.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Determine user role and status
            $user_role = isset($_POST['register_as_merchant']) ? 'merchant' : 'customer';
            $user_status = ($user_role == 'merchant') ? 'pending_approval' : 'active';

            // Insert new user into the database
            $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $fullname, $email, $hashed_password, $user_role, $user_status);

            if ($stmt->execute()) {
                $registration_success = true;
                $_SESSION['user_id'] = $stmt->insert_id;
                $_SESSION['fullname'] = $fullname;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $user_role;
                $_SESSION['status'] = $user_status;

                if ($user_role === 'merchant') {
                    $merchant_user_id = $stmt->insert_id;
                    $stmt_merchant = $conn->prepare("INSERT INTO merchants (user_id, approval_status) VALUES (?, 'pending')");
                    $stmt_merchant->bind_param("i", $merchant_user_id);
                    $stmt_merchant->execute();
                    $stmt_merchant->close();
                    header("Location: index.php?page=login&status=pending_approval");
                    exit();
                } else {
                    header("Location: index.php?page=customer_dashboard");
                    exit();
                }
            } else {
                $error_message = "Something went wrong. Please try again later.";
            }
            $stmt->close();
        }
        $stmt_check->close();
    }
}
?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Register Account</h1>
        <div class="row">
            <div class="col-lg-6 mx-auto">
                <?php if ($registration_success && !headers_sent()): ?>
                    <div class="alert alert-success" role="alert">
                        Registration successful! You can now log in.
                    </div>
                <?php elseif (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>?page=register" method="post">
                    <div class="mb-3">
                        <label for="fullname" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="fullname" name="fullname" 
                               value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="register_as_merchant" name="register_as_merchant"
                               <?php echo (isset($_POST['register_as_merchant']) || $user_role === 'merchant') ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="register_as_merchant">Register as Merchant</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Register</button>
                    <p class="mt-3">Already have an account? <a href="index.php?page=login">Login here</a>.</p>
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