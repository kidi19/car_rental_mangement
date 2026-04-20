<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("location: ../public/index.php?page=login");
    exit();
}

// Check if booking_id is provided
if (!isset($_GET['booking_id'])) {
    header("location: index.php?page=booking_history");
    exit();
}

$booking_id = $_GET['booking_id'];
$customer_id = $_SESSION['user_id'];
$booking = null;
$payment_success = false;
$error_message = '';

// Fetch booking details
$stmt = $conn->prepare("SELECT b.*, c.brand, c.model, c.year, c.rental_price_per_day, c.car_image, u.fullname as merchant_name FROM bookings b JOIN cars c ON b.car_id = c.car_id JOIN merchants m ON b.merchant_id = m.merchant_id JOIN users u ON m.user_id = u.user_id WHERE b.booking_id = ? AND b.customer_id = ? AND b.booking_status = 'approved' AND b.payment_status = 'pending'");
$stmt->bind_param("ii", $booking_id, $customer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $booking = $result->fetch_assoc();
} else {
    $error_message = "Booking not found, not approved, or already paid.";
    // Optionally redirect if no valid booking to pay for
    // header("location: index.php?page=booking_history");
    // exit();
}
$stmt->close();

// Handle payment submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['make_payment']) && $booking) {
    $payment_method = $_POST['payment_method'];
    $transaction_id = uniqid('TRX_'); // Simulate a unique transaction ID
    $amount = $booking['total_cost'];

    if (empty($payment_method)) {
        $error_message = "Please select a payment method.";
    } else {
        // Insert payment record
        $stmt_payment = $conn->prepare("INSERT INTO payments (booking_id, user_id, amount, payment_method, transaction_id, status) VALUES (?, ?, ?, ?, ?, 'paid')");
        $stmt_payment->bind_param("iidss", $booking_id, $customer_id, $amount, $payment_method, $transaction_id);

        if ($stmt_payment->execute()) {
            // Update booking payment status
            $stmt_update_booking = $conn->prepare("UPDATE bookings SET payment_status = 'paid' WHERE booking_id = ?");
            $stmt_update_booking->bind_param("i", $booking_id);
            $stmt_update_booking->execute();
            $stmt_update_booking->close();

            $payment_success = true;
            // Redirect after successful payment
            header("location: index.php?page=booking_history&payment_status=success");
            exit();
        } else {
            $error_message = "Error processing payment: " . $conn->error;
        }
        $stmt_payment->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Payment - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Complete Your Payment</h1>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                <?php if ($payment_success): ?>
                    <div class="alert alert-success" role="alert">
                        Payment successful! Redirecting to booking history...
                    </div>
                <?php endif; ?>

                <?php if ($booking): ?>
                    <div class="card mb-4 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title mb-3">Booking Details</h5>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <?php if ($booking['car_image']): ?>
                                        <img src="../<?php echo htmlspecialchars($booking['car_image']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?>">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/300x200?text=No+Image" class="img-fluid rounded" alt="No Image">
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-8">
                                    <p><strong>Car:</strong> <?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model'] . ' (' . $booking['year'] . ')'); ?></p>
                                    <p><strong>Merchant:</strong> <?php echo htmlspecialchars($booking['merchant_name']); ?></p>
                                    <p><strong>Rental Dates:</strong> <?php echo htmlspecialchars($booking['start_date']); ?> to <?php echo htmlspecialchars($booking['end_date']); ?></p>
                                    <?php
                                    $start_date = new DateTime($booking['start_date']);
                                    $end_date = new DateTime($booking['end_date']);
                                    $interval = $start_date->diff($end_date);
                                    $days = $interval->days + 1; // Include the start day
                                    ?>
                                    <p><strong>Rental Days:</strong> <?php echo $days; ?> days</p>
                                    <p><strong>Price per Day:</strong> $<?php echo htmlspecialchars(number_format($booking['rental_price_per_day'], 2)); ?></p>
                                    <p class="lead"><strong>Total Amount Due:</strong> <span class="text-danger">$<?php echo htmlspecialchars(number_format($booking['total_cost'], 2)); ?> (<?php echo $days; ?> days × $<?php echo htmlspecialchars(number_format($booking['rental_price_per_day'], 2)); ?>)</span></p>
                                </div>
                            </div>

                            <hr>

                            <h5 class="mb-3">Payment Information</h5>
                            <form action="" method="post">
                                <div class="mb-3">
                                    <label for="payment_method" class="form-label">Payment Method</label>
                                    <select class="form-select" id="payment_method" name="payment_method" required>
                                        <option value="">Select Method</option>
                                        <option value="credit_card">Credit Card</option>
                                        <option value="paypal">PayPal</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="card_number" class="form-label">Card Number</label>
                                    <input type="text" class="form-control" id="card_number" placeholder="**** **** **** ****" disabled>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="expiry_date" class="form-label">Expiry Date</label>
                                        <input type="text" class="form-control" id="expiry_date" placeholder="MM/YY" disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="cvv" class="form-label">CVV</label>
                                        <input type="text" class="form-control" id="cvv" placeholder="***" disabled>
                                    </div>
                                </div>
                                <button type="submit" name="make_payment" class="btn btn-success btn-lg">Pay Now</button>
                                <a href="index.php?page=booking_history" class="btn btn-secondary btn-lg">Cancel</a>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info text-center" role="alert">
                        <?php echo $error_message; ?>
                        <p>Please check your <a href="index.php?page=booking_history">booking history</a>.</p>
                    </div>
                <?php endif; ?>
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

