<?php
require_once __DIR__ . '/../includes/config.php';

// Redirect if accessed directly
if (basename(__FILE__) == basename($_SERVER['PHP_SELF'])) {
    $query = isset($_GET['car_id']) ? "?page=book_car&car_id=" . $_GET['car_id'] : "?page=book_car";
    header("location: ../index.php" . $query);
    exit();
}

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("location: ../public/index.php?page=login");
    exit();
}

// Check if car_id is provided
if (!isset($_GET['car_id'])) {
    header("location: ../public/index.php?page=cars");
    exit();
}

$car_id = $_GET['car_id'];
$customer_id = $_SESSION['user_id'];
$car = null;
$booking_success = false;
$error_message = '';

// Fetch car details
$stmt = $conn->prepare("SELECT c.*, u.fullname as merchant_name FROM cars c JOIN merchants m ON c.merchant_id = m.merchant_id JOIN users u ON m.user_id = u.user_id WHERE c.car_id = ? AND c.availability_status = 'available' AND c.admin_approval_status = 'approved'");
$stmt->bind_param("i", $car_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $car = $result->fetch_assoc();
} else {
    // Car not found, not available, or not approved
    header("location: ../public/index.php?page=cars");
    exit();
}
$stmt->close();

// Handle booking request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['book_car'])) {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $pickup_location = $_POST['pickup_location'] ?? null;
    $return_location = $_POST['return_location'] ?? null;

    $current_date = date('Y-m-d');

    if (empty($start_date) || empty($end_date)) {
        $error_message = "Please select both start and end dates.";
    } elseif (strtotime($start_date) < strtotime($current_date)) {
        $error_message = "Start date cannot be in the past.";
    } elseif (strtotime($end_date) <= strtotime($start_date)) {
        $error_message = "End date must be after the start date.";
    } else {
        // Calculate total cost
        $start_timestamp = strtotime($start_date);
        $end_timestamp = strtotime($end_date);
        $diff_seconds = abs($end_timestamp - $start_timestamp);
        $days = floor($diff_seconds / (60 * 60 * 24));
        // Add 1 to include both start and end days in the rental period
        $total_days = $days + 1;
        $total_cost = $total_days * $car['rental_price_per_day'];

        // Check for existing bookings that overlap with the requested dates
        $stmt_check = $conn->prepare("SELECT booking_id FROM bookings WHERE car_id = ? AND booking_status IN ('pending', 'approved') AND ((? BETWEEN start_date AND end_date) OR (? BETWEEN start_date AND end_date) OR (start_date BETWEEN ? AND ?) OR (end_date BETWEEN ? AND ?))");
        $stmt_check->bind_param("issssss", $car_id, $start_date, $end_date, $start_date, $end_date, $start_date, $end_date);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $error_message = "This car is already booked for a portion of the selected dates. Please choose different dates.";
        } else {
            $stmt_book = $conn->prepare("INSERT INTO bookings (car_id, customer_id, merchant_id, start_date, end_date, total_cost, pickup_location, return_location) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt_book->bind_param("iiisddss", $car_id, $customer_id, $car['merchant_id'], $start_date, $end_date, $total_cost, $pickup_location, $return_location);

            if ($stmt_book->execute()) {
                $booking_success = true;
                // Optionally, update car availability_status to 'rented' immediately or upon merchant approval
                // For now, let's keep it 'available' until merchant approval.
                // header("location: index.php?page=booking_history"); // Redirect to booking history
                // exit();
            } else {
                $error_message = "Error processing booking: " . $conn->error;
            }
            $stmt_book->close();
        }
        $stmt_check->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Car - <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Book: <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></h1>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <?php if ($booking_success): ?>
                    <div class="alert alert-success" role="alert">
                        Booking request submitted successfully! Awaiting merchant approval. <a href="index.php?page=booking_history">View your bookings</a>.
                    </div>
                <?php elseif (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <div class="card mb-4 shadow-sm">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <?php if ($car['car_image']): ?>
                                    <img src="../<?php echo htmlspecialchars($car['car_image']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/300x200?text=No+Image" class="img-fluid rounded" alt="No Image">
                                <?php endif; ?>
                            </div>
                            <div class="col-md-8">
                                <h5 class="card-title mb-3"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?> (<?php echo htmlspecialchars($car['year']); ?>)</h5>
                                <p><strong>Price:</strong> $<?php echo htmlspecialchars(number_format($car['rental_price_per_day'], 2)); ?> / Day</p>
                                <p><strong>Merchant:</strong> <?php echo htmlspecialchars($car['merchant_name']); ?></p>
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($car['description']); ?></p>
                            </div>
                        </div>

                        <hr>

                        <form action="" method="post">
                            <div class="mb-3">
                                <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="start_date" name="start_date" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="end_date" class="form-label">End Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="end_date" name="end_date" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="pickup_location" class="form-label">Pickup Location</label>
                                <input type="text" class="form-control" id="pickup_location" name="pickup_location" placeholder="Enter pickup location (optional)">
                            </div>
                            <div class="mb-3">
                                <label for="return_location" class="form-label">Return Location</label>
                                <input type="text" class="form-control" id="return_location" name="return_location" placeholder="Enter return location (optional)">
                            </div>
                            <button type="submit" name="book_car" class="btn btn-primary">Request Booking</button>
                            <a href="index.php?page=car_detail&car_id=<?php echo htmlspecialchars($car_id); ?>" class="btn btn-secondary">Back to Car Details</a>
                        </form>
                    </div>
                </div>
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

