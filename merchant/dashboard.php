<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is a merchant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'merchant') {
    header("location: ../public/index.php?page=login");
    exit();
}

// Check if merchant is approved
if (isset($_SESSION['merchant_approval_status']) && $_SESSION['merchant_approval_status'] === 'pending') {
    $approval_message = "Your merchant account is currently pending approval from the administrator. You will have full access once approved.";
}

$merchant_id = '';
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT merchant_id, approval_status FROM merchants WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($merchant_id, $approval_status);
$stmt->fetch();
$stmt->close();

$_SESSION['merchant_id'] = $merchant_id;
$_SESSION['merchant_approval_status'] = $approval_status;

// Fetch merchant-specific data for the dashboard (e.g., total cars, pending bookings)
$total_cars = 0;
$pending_bookings = 0;
$approved_bookings = 0;

if (isset($_SESSION['merchant_approval_status']) && $_SESSION['merchant_approval_status'] === 'approved') {
    // Total cars listed by this merchant
    $stmt = $conn->prepare("SELECT COUNT(*) FROM cars WHERE merchant_id = ?");
    $stmt->bind_param("i", $merchant_id);
    $stmt->execute();
    $stmt->bind_result($total_cars);
    $stmt->fetch();
    $stmt->close();

    // Total pending bookings for this merchant
    $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE merchant_id = ? AND booking_status = 'pending'");
    $stmt->bind_param("i", $merchant_id);
    $stmt->execute();
    $stmt->bind_result($pending_bookings);
    $stmt->fetch();
    $stmt->close();

    // Total approved bookings for this merchant
    $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE merchant_id = ? AND booking_status = 'approved'");
    $stmt->bind_param("i", $merchant_id);
    $stmt->execute();
    $stmt->bind_result($approved_bookings);
    $stmt->fetch();
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merchant Dashboard - Car Rental</title>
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
                            <a class="nav-link active" aria-current="page" href="?page=merchant_dashboard&sub=dashboard">
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=merchant_dashboard&sub=add_car">
                                Add New Car
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=merchant_dashboard&sub=manage_cars">
                                My Cars
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=merchant_dashboard&sub=booking_requests">
                                Booking Requests
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=merchant_dashboard&sub=active_rentals">
                                Active Rentals
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?page=merchant_dashboard&sub=earnings_report">
                                Earnings Report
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
                    <h1 class="h2 text-light">Merchant Dashboard</h1>
                </div>

                <?php if (isset($approval_message)): ?>
                    <div class="alert alert-info text-center" role="alert">
                        <?php echo $approval_message; ?>
                    </div>
                <?php endif; ?>

                <?php
                if (isset($_GET['sub'])) {
                    $sub = $_GET['sub'];
                    if ($sub == 'add_car') {
                        include 'add_car.php';
                    } elseif ($sub == 'manage_cars') {
                        include 'manage_cars.php';
                    } elseif ($sub == 'booking_requests') {
                        include 'booking_requests.php';
                    } elseif ($sub == 'active_rentals') {
                        include 'active_rentals.php';
                    } elseif ($sub == 'earnings_report') {
                        include 'earnings_report.php';
                    }
                } else {
                ?>

                <?php if (isset($_SESSION['merchant_approval_status']) && $_SESSION['merchant_approval_status'] === 'approved'): ?>
                    <div class="row text-center">
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 bg-primary text-white">
                                <div class="card-body">
                                    <h5 class="card-title">Total Cars Listed</h5>
                                    <p class="card-text display-4"><?php echo $total_cars; ?></p>
                                    <a href="index.php?page=manage_cars" class="btn btn-light mt-2">Manage Cars</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 bg-warning text-dark">
                                <div class="card-body">
                                    <h5 class="card-title">Pending Bookings</h5>
                                    <p class="card-text display-4"><?php echo $pending_bookings; ?></p>
                                    <a href="index.php?page=booking_requests" class="btn btn-light mt-2">View Pending</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 bg-success text-white">
                                <div class="card-body">
                                    <h5 class="card-title">Approved Bookings</h5>
                                    <p class="card-text display-4"><?php echo $approved_bookings; ?></p>
                                    <a href="index.php?page=active_rentals" class="btn btn-light mt-2">View Approved</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h3 class="mt-4 mb-3 text-light">Recent Completed Bookings</h3>
                    <div class="row">
                        <?php
                        // Fetch recent completed bookings (last 5)
                        $stmt_completed = $conn->prepare("SELECT b.booking_id, b.start_date, b.end_date, b.total_cost, c.brand, c.model, u.fullname as customer_name FROM bookings b JOIN cars c ON b.car_id = c.car_id JOIN users u ON b.customer_id = u.user_id WHERE b.merchant_id = ? AND b.booking_status = 'completed' ORDER BY b.end_date DESC LIMIT 5");
                        $stmt_completed->bind_param("i", $merchant_id);
                        $stmt_completed->execute();
                        $result_completed = $stmt_completed->get_result();
                        if ($result_completed->num_rows > 0) {
                            while ($completed = $result_completed->fetch_assoc()) {
                                echo '<div class="col-md-6 mb-3">';
                                echo '<div class="card">';
                                echo '<div class="card-body">';
                                echo '<h6 class="card-title">' . htmlspecialchars($completed['brand'] . ' ' . $completed['model']) . '</h6>';
                                echo '<p class="card-text">Customer: ' . htmlspecialchars($completed['customer_name']) . '</p>';
                                echo '<p class="card-text">Dates: ' . htmlspecialchars($completed['start_date']) . ' to ' . htmlspecialchars($completed['end_date']) . '</p>';
                                echo '<p class="card-text"><strong>Earned: $' . htmlspecialchars(number_format($completed['total_cost'], 2)) . '</strong></p>';
                                echo '</div></div></div>';
                            }
                        } else {
                            echo '<div class="col-12"><p class="text-muted">No completed bookings yet.</p></div>';
                        }
                        $stmt_completed->close();
                        ?>
                    </div>

                    <div class="mt-5">
                        <h2 class="text-center mb-4 text-light">Quick Actions</h2>
                        <div class="row text-center">
                            <div class="col-md-6 mb-4">
                                <a href="../index.php?page=add_car" class="btn btn-primary btn-lg w-75">Add New Car</a>
                            </div>
                            <div class="col-md-6 mb-4">
                                <a href="index.php?page=manage_cars" class="btn btn-info btn-lg w-75">View/Edit Cars</a>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="text-center p-5 border rounded bg-dark-card-bg">
                        <p class="lead text-light">Please wait for the administrator to approve your merchant account.</p>
                        <p class="text-muted">You will receive an email notification once your account is activated.</p>
                    </div>
                <?php endif; ?>
                <?php } ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
