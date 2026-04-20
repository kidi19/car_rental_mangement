<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is an approved merchant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'merchant' || $_SESSION['merchant_approval_status'] !== 'approved') {
    header("location: ../public/index.php?page=login");
    exit();
}

$merchant_id = $_SESSION['merchant_id'];

$total_earnings = 0;
$completed_bookings = [];

// Fetch completed bookings and calculate total earnings
$stmt = $conn->prepare("SELECT b.*, c.brand, c.model, c.year, c.rental_price_per_day, c.car_image, u.fullname as customer_name FROM bookings b JOIN cars c ON b.car_id = c.car_id JOIN users u ON b.customer_id = u.user_id WHERE b.merchant_id = ? AND b.booking_status = 'completed' AND b.payment_status = 'paid' ORDER BY b.end_date DESC");
$stmt->bind_param("i", $merchant_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $completed_bookings[] = $row;
    $total_earnings += $row['total_cost'];
}
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings Report - Merchant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Your Earnings Report</h1>

        <div class="card mb-4 shadow-sm">
            <div class="card-body text-center">
                <h5 class="card-title">Total Earnings from Completed Rentals</h5>
                <p class="card-text display-4 text-success">$<?php echo htmlspecialchars(number_format($total_earnings, 2)); ?></p>
            </div>
        </div>

        <h2 class="mt-5 mb-3">Completed Bookings</h2>
        <?php if (count($completed_bookings) > 0): ?>
            <div class="row">
                <?php foreach ($completed_bookings as $booking): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card h-100 shadow-sm">
                            <div class="row g-0">
                                <div class="col-md-4">
                                    <?php if ($booking['car_image']): ?>
                                        <img src="../<?php echo htmlspecialchars($booking['car_image']); ?>" class="img-fluid rounded-start" alt="<?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?>" style="height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/150x150?text=No+Image" class="img-fluid rounded-start" alt="No Image" style="height: 100%; object-fit: cover;">
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-8">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?> (<?php echo htmlspecialchars($booking['year']); ?>)</h5>
                                        <p class="card-text"><strong>Customer:</strong> <?php echo htmlspecialchars($booking['customer_name']); ?></p>
                                        <p class="card-text"><strong>Rental Dates:</strong> <?php echo htmlspecialchars($booking['start_date']); ?> to <?php echo htmlspecialchars($booking['end_date']); ?></p>
                                        <p class="card-text"><strong>Total Paid:</strong> $<?php echo htmlspecialchars(number_format($booking['total_cost'], 2)); ?></p>
                                        <p class="card-text"><strong>Completion Date:</strong> <?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($booking['booking_date']))); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                No completed bookings with payments yet.
            </div>
        <?php endif; ?>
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

