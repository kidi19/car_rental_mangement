<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("location: ../public/index.php?page=login");
    exit();
}

$customer_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Handle booking cancellation
if (isset($_GET['action']) && $_GET['action'] == 'cancel' && isset($_GET['booking_id'])) {
    $booking_id_to_cancel = $_GET['booking_id'];

    // Check if booking belongs to the customer and is in 'pending' status
    $stmt_check = $conn->prepare("SELECT booking_status FROM bookings WHERE booking_id = ? AND customer_id = ?");
    $stmt_check->bind_param("ii", $booking_id_to_cancel, $customer_id);
    $stmt_check->execute();
    $stmt_check->bind_result($current_status);
    $stmt_check->fetch();
    $stmt_check->close();

    if ($current_status == 'pending') {
        $stmt_cancel = $conn->prepare("UPDATE bookings SET booking_status = 'cancelled' WHERE booking_id = ? AND customer_id = ?");
        $stmt_cancel->bind_param("ii", $booking_id_to_cancel, $customer_id);
        if ($stmt_cancel->execute()) {
            $success_message = "Booking cancelled successfully!";
        } else {
            $error_message = "Error cancelling booking: " . $conn->error;
        }
        $stmt_cancel->close();
    } else {
        $error_message = "Only pending bookings can be cancelled.";
    }
}

// Fetch customer's booking history
$bookings = [];
$stmt = $conn->prepare("SELECT b.*, c.brand, c.model, c.year, c.car_image, u.fullname as merchant_name FROM bookings b JOIN cars c ON b.car_id = c.car_id JOIN merchants m ON b.merchant_id = m.merchant_id JOIN users u ON m.user_id = u.user_id WHERE b.customer_id = ? ORDER BY b.booking_date DESC");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">My Booking History</h1>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <?php if (count($bookings) > 0): ?>
            <div class="row">
                <?php foreach ($bookings as $booking): ?>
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
                                        <p class="card-text"><strong>Booking ID:</strong> <?php echo htmlspecialchars($booking['booking_id']); ?></p>
                                        <p class="card-text"><strong>Merchant:</strong> <?php echo htmlspecialchars($booking['merchant_name']); ?></p>
                                        <p class="card-text"><strong>Dates:</strong> <?php echo htmlspecialchars($booking['start_date']); ?> to <?php echo htmlspecialchars($booking['end_date']); ?></p>
                                        <p class="card-text"><strong>Total Cost:</strong> $<?php echo htmlspecialchars(number_format($booking['total_cost'], 2)); ?></p>
                                        <p class="card-text"><strong>Booking Status:</strong> 
                                            <span class="badge bg-<?php
                                                if ($booking['booking_status'] == 'approved') echo 'success';
                                                elseif ($booking['booking_status'] == 'pending') echo 'warning';
                                                elseif ($booking['booking_status'] == 'rejected' || $booking['booking_status'] == 'cancelled') echo 'danger';
                                                else echo 'info';
                                            ?>">
                                                <?php echo htmlspecialchars(ucfirst($booking['booking_status'])); ?>
                                            </span>
                                        </p>
                                        <p class="card-text"><strong>Payment Status:</strong> 
                                            <span class="badge bg-<?php
                                                if ($booking['payment_status'] == 'paid') echo 'success';
                                                elseif ($booking['payment_status'] == 'pending') echo 'warning';
                                                else echo 'danger';
                                            ?>">
                                                <?php echo htmlspecialchars(ucfirst($booking['payment_status'])); ?>
                                            </span>
                                        </p>

                                        <?php if ($booking['booking_status'] == 'pending'): ?>
                                            <a href="index.php?page=booking_history&action=cancel&booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-danger btn-sm mt-2" onclick="return confirm('Are you sure you want to cancel this booking?');">Cancel Booking</a>
                                        <?php elseif ($booking['booking_status'] == 'approved' && $booking['payment_status'] == 'pending'): ?>
                                            <a href="index.php?page=make_payment&booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-success btn-sm mt-2">Make Payment</a>
                                        <?php elseif ($booking['booking_status'] == 'completed' && $booking['payment_status'] == 'paid'): 
                                            // Check if review already exists for this car and customer
                                            $stmt_check_review = $conn->prepare("SELECT review_id FROM reviews WHERE car_id = ? AND customer_id = ?");
                                            $stmt_check_review->bind_param("ii", $booking['car_id'], $customer_id);
                                            $stmt_check_review->execute();
                                            $stmt_check_review->store_result();
                                            if ($stmt_check_review->num_rows == 0): // If no review exists
                                            ?>
                                                <a href="index.php?page=submit_review&car_id=<?php echo $booking['car_id']; ?>&booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-info btn-sm mt-2">Submit Review</a>
                                            <?php else: ?>
                                                <p class="text-muted mt-2">Review Submitted</p>
                                            <?php endif; 
                                            $stmt_check_review->close();
                                        endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                You have no booking history yet. <a href="index.php?page=cars">Browse cars</a> to make your first booking.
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

