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

// Handle booking approval/rejection
if (isset($_GET['action']) && isset($_GET['booking_id'])) {
    $action = $_GET['action'];
    $booking_id = $_GET['booking_id'];
    $new_status = '';

    if ($action == 'approve') {
        $new_status = 'approved';
    } elseif ($action == 'reject') {
        $new_status = 'rejected';
    }

    if (!empty($new_status)) {
        // Update booking status
        $stmt_update = $conn->prepare("UPDATE bookings SET booking_status = ? WHERE booking_id = ? AND merchant_id = ? AND booking_status = 'pending'");
        $stmt_update->bind_param("sii", $new_status, $booking_id, $merchant_id);

        if ($stmt_update->execute() && $stmt_update->affected_rows > 0) {
            $success_message = "Booking " . $new_status . " successfully!";

            // If approved, update car availability status
            if ($new_status == 'approved') {
                $stmt_car_id = $conn->prepare("SELECT car_id FROM bookings WHERE booking_id = ?");
                $stmt_car_id->bind_param("i", $booking_id);
                $stmt_car_id->execute();
                $stmt_car_id->bind_result($car_id_for_update);
                $stmt_car_id->fetch();
                $stmt_car_id->close();

                if ($car_id_for_update) {
                    $stmt_update_car = $conn->prepare("UPDATE cars SET availability_status = 'rented' WHERE car_id = ?");
                    $stmt_update_car->bind_param("i", $car_id_for_update);
                    $stmt_update_car->execute();
                    $stmt_update_car->close();
                }
            }
        } else {
            $error_message = "Error updating booking status or booking not found/already processed.";
        }
        $stmt_update->close();
    }
}

// Fetch pending booking requests for this merchant
$pending_requests = [];
$stmt = $conn->prepare("SELECT b.*, c.brand, c.model, c.year, c.car_image, u.fullname as customer_name FROM bookings b JOIN cars c ON b.car_id = c.car_id JOIN users u ON b.customer_id = u.user_id WHERE b.merchant_id = ? AND b.booking_status = 'pending' ORDER BY b.booking_date ASC");
$stmt->bind_param("i", $merchant_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $pending_requests[] = $row;
}
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Requests - Merchant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Pending Booking Requests</h1>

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

        <?php if (count($pending_requests) > 0): ?>
            <div class="row">
                <?php foreach ($pending_requests as $booking): ?>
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
                                            <a href="index.php?page=booking_requests&action=approve&booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-success btn-sm me-2" onclick="return confirm('Approve this booking?');">Approve</a>
                                            <a href="index.php?page=booking_requests&action=reject&booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject this booking?');">Reject</a>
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
                No pending booking requests.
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

