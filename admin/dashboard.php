<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../public/index.php?page=login");
    exit();
}

$total_customers = 0;
$total_merchants = 0;
$pending_merchant_approvals = 0;
$total_cars = 0;
$pending_car_approvals = 0;
$total_bookings = 0;
$total_revenue = 0;

// Fetch statistics
$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'customer'");
$stmt->execute();
$stmt->bind_result($total_customers);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'merchant'");
$stmt->execute();
$stmt->bind_result($total_merchants);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM merchants WHERE approval_status = 'pending'");
$stmt->execute();
$stmt->bind_result($pending_merchant_approvals);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM cars");
$stmt->execute();
$stmt->bind_result($total_cars);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM cars WHERE admin_approval_status = 'pending'");
$stmt->execute();
$stmt->bind_result($pending_car_approvals);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings");
$stmt->execute();
$stmt->bind_result($total_bookings);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT SUM(amount) FROM payments WHERE status = 'completed'");
$stmt->execute();
$stmt->bind_result($total_revenue);
$stmt->fetch();
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse" style="height: 100vh;">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" aria-current="page" href="?page=admin_dashboard&sub=dashboard">
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=admin_dashboard&sub=manage_users">
                                Manage Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=admin_dashboard&sub=admin_manage_cars">
                                Manage Cars
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=admin_dashboard&sub=monitor_bookings_payments">
                                Monitor Bookings & Payments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=admin_dashboard&sub=admin_reports">
                                Reports & Analytics
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../public/logout.php">
                                Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <?php
                if (isset($_GET['sub'])) {
                    $sub = $_GET['sub'];
                    if ($sub == 'manage_users') {
                        include 'manage_users.php';
                    } elseif ($sub == 'admin_manage_cars') {
                        include 'manage_cars.php';
                    } elseif ($sub == 'monitor_bookings_payments') {
                        include 'monitor_bookings_payments.php';
                    } elseif ($sub == 'admin_reports') {
                        include 'reports.php';
                    } else {
                        // default in if
                        ?>
                        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                            <h1 class="h2 text-light">Admin Dashboard</h1>
                        </div>

                        <div class="row text-center">
                            <div class="col-md-4 mb-4">
                                <div class="card h-100 bg-primary text-white">
                                    <div class="card-body">
                                        <h5 class="card-title">Total Customers</h5>
                                        <p class="card-text display-4"><?php echo $total_customers; ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php
                    }
                } else {
                    ?>
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2 text-light">Admin Dashboard</h1>
                    </div>

                    <div class="row text-center">
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 bg-primary text-white">
                                <div class="card-body">
                                    <h5 class="card-title">Total Customers</h5>
                                    <p class="card-text display-4"><?php echo $total_customers; ?></p>
                                </div>
                            </div>
                        </div>
                    <?php
                }
                ?>

                <div class="row text-center">
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 bg-info text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Merchants</h5>
                                <p class="card-text display-4"><?php echo $total_merchants; ?></p>
                                <?php if ($pending_merchant_approvals > 0): ?>
                                    <p class="card-text"><a href="?page=admin_dashboard&sub=manage_users&filter_role=merchant&filter_status=pending_approval" class="text-white"><strong><?php echo $pending_merchant_approvals; ?> Pending Approvals</strong></a></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 bg-warning text-dark">
                            <div class="card-body">
                                <h5 class="card-title">Total Cars</h5>
                                <p class="card-text display-4"><?php echo $total_cars; ?></p>
                                <?php if ($pending_car_approvals > 0): ?>
                                    <p class="card-text"><a href="?page=admin_dashboard&sub=admin_manage_cars&filter_status=pending" class="text-dark"><strong><?php echo $pending_car_approvals; ?> Pending Approvals</strong></a></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 bg-success text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Bookings</h5>
                                <p class="card-text display-4"><?php echo $total_bookings; ?></p>
                                <a href="?page=admin_dashboard&sub=monitor_bookings_payments" class="btn btn-light mt-2">View All Bookings</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 bg-danger text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Revenue</h5>
                                <p class="card-text display-4">$<?php echo htmlspecialchars(number_format($total_revenue, 2)); ?></p>
                                <a href="?page=admin_dashboard&sub=monitor_bookings_payments&filter_payment_status=paid" class="btn btn-light mt-2">View Payments</a>
                            </div>
                        </div>
                    </div>
                </div>

                <h2 class="text-center mb-4 text-light">Admin Actions</h2>
                <div class="row text-center">
                    <div class="col-md-4 mb-4">
                        <a href="?page=admin_dashboard&sub=manage_users" class="btn btn-lg btn-outline-primary w-75">Manage Users</a>
                    </div>
                    <div class="col-md-4 mb-4">
                        <a href="?page=admin_dashboard&sub=admin_manage_cars" class="btn btn-lg btn-outline-info w-75">Manage Cars</a>
                    </div>
                    <div class="col-md-4 mb-4">
                        <a href="?page=admin_dashboard&sub=monitor_bookings_payments" class="btn btn-lg btn-outline-success w-75">Monitor Bookings & Payments</a>
                    </div>
                </div>

            </main>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 bg-info text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Merchants</h5>
                                <p class="card-text display-4"><?php echo $total_merchants; ?></p>
                                <?php if ($pending_merchant_approvals > 0): ?>
                                    <p class="card-text"><a href="../index.php?page=manage_users&filter_role=merchant&filter_status=pending_approval" class="text-white"><strong><?php echo $pending_merchant_approvals; ?> Pending Approvals</strong></a></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 bg-warning text-dark">
                            <div class="card-body">
                                <h5 class="card-title">Total Cars</h5>
                                <p class="card-text display-4"><?php echo $total_cars; ?></p>
                                <?php if ($pending_car_approvals > 0): ?>
                                    <p class="card-text"><a href="../index.php?page=admin_manage_cars&filter_status=pending" class="text-dark"><strong><?php echo $pending_car_approvals; ?> Pending Approvals</strong></a></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 bg-success text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Bookings</h5>
                                <p class="card-text display-4"><?php echo $total_bookings; ?></p>
                                <a href="../index.php?page=monitor_bookings_payments" class="btn btn-light mt-2">View All Bookings</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 bg-danger text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Revenue</h5>
                                <p class="card-text display-4">$<?php echo htmlspecialchars(number_format($total_revenue, 2)); ?></p>
                                <a href="../index.php?page=monitor_bookings_payments&filter_payment_status=paid" class="btn btn-light mt-2">View Payments</a>
                            </div>
                        </div>
                    </div>
                </div>

                <h2 class="text-center mb-4 text-light">Admin Actions</h2>
                <div class="row text-center">
                    <div class="col-md-4 mb-4">
                            <a href="../index.php?page=manage_users" class="btn btn-lg btn-outline-primary w-75">Manage Users</a>
                    </div>
                    <div class="col-md-4 mb-4">
                        <a href="../index.php?page=admin_manage_cars" class="btn btn-lg btn-outline-info w-75">Manage Cars</a>
                    </div>
                    <div class="col-md-4 mb-4">
                        <a href="../index.php?page=monitor_bookings_payments" class="btn btn-lg btn-outline-success w-75">Monitor Bookings & Payments</a>
                    </div>
                </div>

                <?php ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
