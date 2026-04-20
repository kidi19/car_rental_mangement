<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../public/index.php?page=login");
    exit();
}

// Fetch detailed reports data
$total_customers = 0;
$total_merchants = 0;
$total_cars = 0;
$total_bookings = 0;
$total_revenue = 0;
$completed_bookings = 0;
$pending_bookings = 0;
$cancelled_bookings = 0;

// Total customers
$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'customer'");
$stmt->execute();
$stmt->bind_result($total_customers);
$stmt->fetch();
$stmt->close();

// Total merchants
$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'merchant'");
$stmt->execute();
$stmt->bind_result($total_merchants);
$stmt->fetch();
$stmt->close();

// Total cars
$stmt = $conn->prepare("SELECT COUNT(*) FROM cars WHERE admin_approval_status = 'approved'");
$stmt->execute();
$stmt->bind_result($total_cars);
$stmt->fetch();
$stmt->close();

// Total bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings");
$stmt->execute();
$stmt->bind_result($total_bookings);
$stmt->fetch();
$stmt->close();

// Completed bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE booking_status = 'completed'");
$stmt->execute();
$stmt->bind_result($completed_bookings);
$stmt->fetch();
$stmt->close();

// Pending bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE booking_status = 'pending'");
$stmt->execute();
$stmt->bind_result($pending_bookings);
$stmt->fetch();
$stmt->close();

// Cancelled bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE booking_status = 'cancelled'");
$stmt->execute();
$stmt->bind_result($cancelled_bookings);
$stmt->fetch();
$stmt->close();

// Total revenue
$stmt = $conn->prepare("SELECT SUM(amount) FROM payments WHERE status = 'completed'");
$stmt->execute();
$stmt->bind_result($total_revenue);
$stmt->fetch();
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Admin Dashboard</title>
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
                            <a class="nav-link" href="../index.php?page=admin_dashboard">
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../index.php?page=manage_users">
                                Manage Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../index.php?page=admin_manage_cars">
                                Manage Cars
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../index.php?page=monitor_bookings_payments">
                                Monitor Bookings & Payments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="../index.php?page=admin_reports">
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2 text-light">Reports & Analytics</h1>
                </div>

                <div class="row text-center">
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-primary text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Customers</h5>
                                <p class="card-text display-4"><?php echo $total_customers; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-info text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Merchants</h5>
                                <p class="card-text display-4"><?php echo $total_merchants; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-warning text-dark">
                            <div class="card-body">
                                <h5 class="card-title">Total Cars</h5>
                                <p class="card-text display-4"><?php echo $total_cars; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-success text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Bookings</h5>
                                <p class="card-text display-4"><?php echo $total_bookings; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-danger text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Revenue</h5>
                                <p class="card-text display-4">$<?php echo htmlspecialchars(number_format($total_revenue, 2)); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 bg-secondary text-white">
                            <div class="card-body">
                                <h5 class="card-title">Completed Bookings</h5>
                                <p class="card-text display-4"><?php echo $completed_bookings; ?></p>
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
                        <div class="card h-100 bg-danger text-white">
                            <div class="card-body">
                                <h5 class="card-title">Cancelled Bookings</h5>
                                <p class="card-text display-4"><?php echo $cancelled_bookings; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <h2 class="mt-5 mb-3 text-light">Detailed Analytics</h2>
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Booking Status Breakdown</h5>
                                <canvas id="bookingChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">User Role Distribution</h5>
                                <canvas id="userChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../js/script.js"></script>
    <script>
        // Booking Status Chart
        const bookingCtx = document.getElementById('bookingChart').getContext('2d');
        const bookingChart = new Chart(bookingCtx, {
            type: 'pie',
            data: {
                labels: ['Completed', 'Pending', 'Cancelled'],
                datasets: [{
                    data: [<?php echo $completed_bookings; ?>, <?php echo $pending_bookings; ?>, <?php echo $cancelled_bookings; ?>],
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545']
                }]
            }
        });

        // User Role Chart
        const userCtx = document.getElementById('userChart').getContext('2d');
        const userChart = new Chart(userCtx, {
            type: 'doughnut',
            data: {
                labels: ['Customers', 'Merchants', 'Admins'],
                datasets: [{
                    data: [<?php echo $total_customers; ?>, <?php echo $total_merchants; ?>, 1], // Assuming 1 admin
                    backgroundColor: ['#007bff', '#17a2b8', '#6c757d']
                }]
            }
        });
    </script>
</body>
</html>
