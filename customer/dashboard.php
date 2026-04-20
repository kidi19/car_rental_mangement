<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("location: ../public/index.php?page=login");
    exit();
}

$customer_id = $_SESSION['user_id'];

// Fetch customer-specific dashboard data
$total_bookings = 0;
$pending_bookings = 0;
$approved_bookings = 0;
$completed_bookings = 0;

// Total bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$stmt->bind_result($total_bookings);
$stmt->fetch();
$stmt->close();

// Pending bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND booking_status = 'pending'");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$stmt->bind_result($pending_bookings);
$stmt->fetch();
$stmt->close();

// Approved bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND booking_status = 'approved'");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$stmt->bind_result($approved_bookings);
$stmt->fetch();
$stmt->close();

// Completed bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND booking_status = 'completed'");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$stmt->bind_result($completed_bookings);
$stmt->fetch();
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Car Rental</title>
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
                            <a class="nav-link active" aria-current="page" href="?page=customer_dashboard&sub=dashboard">
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=customer_dashboard&sub=booking_history">
                                My Bookings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=customer_dashboard&sub=profile">
                                Profile Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=customer_dashboard&sub=cars">
                                Browse Cars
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2 text-light">Customer Dashboard</h1>
                </div>

                <?php
                if (isset($_GET['sub'])) {
                    $sub = $_GET['sub'];
                    if ($sub == 'booking_history') {
                        include '../customer/booking_history.php';
                    } elseif ($sub == 'profile') {
                        include '../customer/profile.php';
                    } elseif ($sub == 'cars') {
                        include '../customer/cars.php';
                    }
                } else {
                ?>

                <div class="row text-center">
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-primary text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Bookings</h5>
                                <p class="card-text display-4"><?php echo $total_bookings; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-warning text-dark">
                            <div class="card-body">
                                <h5 class="card-title">Pending Bookings</h5>
                                <p class="card-text display-4"><?php echo $pending_bookings; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-success text-white">
                            <div class="card-body">
                                <h5 class="card-title">Approved Bookings</h5>
                                <p class="card-text display-4"><?php echo $approved_bookings; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-info text-white">
                            <div class="card-body">
                                <h5 class="card-title">Completed Rentals</h5>
                                <p class="card-text display-4"><?php echo $completed_bookings; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <h2 class="mt-5 mb-3 text-light">Quick Actions</h2>
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <a href="?page=customer_dashboard&sub=cars" class="btn btn-primary btn-lg w-100">Browse Cars</a>
                    </div>
                    <div class="col-md-4 mb-4">
                        <a href="?page=customer_dashboard&sub=booking_history" class="btn btn-secondary btn-lg w-100">View My Bookings</a>
                    </div>
                    <div class="col-md-4 mb-4">
                        <a href="?page=customer_dashboard&sub=profile" class="btn btn-info btn-lg w-100">Update Profile</a>
                    </div>
                </div>

                <?php } ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>

