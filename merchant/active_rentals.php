<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is an approved merchant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'merchant' || $_SESSION['merchant_approval_status'] !== 'approved') {
    header("location: ../public/index.php?page=login");
    exit();
}

$merchant_id = $_SESSION['merchant_id'];
$success_message = '';
$error_message = '';

// Handle marking rental as completed
if (isset($_GET['action']) && $_GET['action'] == 'complete' && isset($_GET['booking_id'])) {
    $booking_id_to_complete = $_GET['booking_id'];

    // Check if booking belongs to the merchant and is 'approved'
    $stmt_check = $conn->prepare("SELECT car_id, booking_status FROM bookings WHERE booking_id = ? AND merchant_id = ?");
    $stmt_check->bind_param("ii", $booking_id_to_complete, $merchant_id);
    $stmt_check->execute();
    $stmt_check->bind_result($car_id_for_status_update, $current_booking_status);
    $stmt_check->fetch();
    $stmt_check->close();

    if ($current_booking_status == 'approved') {
        // Update booking status to completed
        $stmt_complete = $conn->prepare("UPDATE bookings SET booking_status = 'completed' WHERE booking_id = ? AND merchant_id = ?");
        $stmt_complete->bind_param("ii", $booking_id_to_complete, $merchant_id);
        if ($stmt_complete->execute()) {
            $success_message = "Rental marked as completed!";

            // Update car availability status back to 'available'
            $stmt_update_car = $conn->prepare("UPDATE cars SET availability_status = 'available' WHERE car_id = ?");
            $stmt_update_car->bind_param("i", $car_id_for_status_update);
            $stmt_update_car->execute();
            $stmt_update_car->close();

        } else {
            $error_message = "Error marking rental as completed: " . $conn->error;
        }
        $stmt_complete->close();
    } else {
        $error_message = "Only approved bookings can be marked as completed.";
    }
}

// Fetch active rentals for this merchant
$active_rentals = [];
$stmt = $conn->prepare("SELECT b.*, c.brand, c.model, c.year, c.car_image, u.fullname as customer_name FROM bookings b JOIN cars c ON b.car_id = c.car_id JOIN users u ON b.customer_id = u.user_id WHERE b.merchant_id = ? AND b.booking_status = 'approved' ORDER BY b.start_date ASC");
$stmt->bind_param("i", $merchant_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $active_rentals[] = $row;
}
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Rentals - Merchant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Active Rentals</h1>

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

        <?php if (count($active_rentals) > 0): ?>
            <div class="row">
                <?php foreach ($active_rentals as $booking): ?>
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
                                        <p class="card-text"><strong>Dates:</strong> <?php echo htmlspecialchars($booking['start_date']); ?> to <?php echo htmlspecialchars($booking['end_date']); ?></p>
                                        <p class="card-text"><strong>Total Cost:</strong> $<?php echo htmlspecialchars(number_format($booking['total_cost'], 2)); ?></p>
                                        <p class="card-text"><strong>Booking Date:</strong> <?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($booking['booking_date']))); ?></p>
                                        <div class="mt-3">
                                            <?php if (strtotime($booking['end_date']) < strtotime(date('Y-m-d'))): // Check if end date is in the past ?>
                                                <a href="index.php?page=active_rentals&action=complete&booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Mark this rental as completed?');">Mark as Completed</a>
                                            <?php else: ?>
                                                <p class="text-info">Rental is currently active.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                No active rentals.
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

