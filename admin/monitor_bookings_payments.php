<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../public/index.php?page=login");
    exit();
}

$success_message = '';
$error_message = '';

// Handle status updates for bookings and payments (optional, can be done from separate pages too)
if (isset($_GET['action']) && isset($_GET['booking_id'])) {
    $action = $_GET['action'];
    $booking_id = $_GET['booking_id'];

    if ($action == 'update_booking_status' && isset($_GET['new_status'])) {
        $new_status = $_GET['new_status'];
        if (in_array($new_status, ['pending', 'approved', 'rejected', 'cancelled', 'completed'])) {
            $stmt = $conn->prepare("UPDATE bookings SET booking_status = ? WHERE booking_id = ?");
            $stmt->bind_param("si", $new_status, $booking_id);
            if ($stmt->execute()) {
                $success_message = "Booking status updated to " . $new_status . " successfully!";
            } else {
                $error_message = "Error updating booking status.";
            }
            $stmt->close();
        } else {
            $error_message = "Invalid booking status provided.";
        }
    } elseif ($action == 'update_payment_status' && isset($_GET['new_status'])) {
        $new_status = $_GET['new_status'];
        if (in_array($new_status, ['pending', 'paid', 'refunded'])) {
            $stmt = $conn->prepare("UPDATE bookings SET payment_status = ? WHERE booking_id = ?");
            $stmt->bind_param("si", $new_status, $booking_id);
            if ($stmt->execute()) {
                $success_message = "Payment status updated to " . $new_status . " successfully!";
            } else {
                $error_message = "Error updating payment status.";
            }
            $stmt->close();
        } else {
            $error_message = "Invalid payment status provided.";
        }
    }
}

// Filtering options
$filter_booking_status = isset($_GET['filter_booking_status']) ? $_GET['filter_booking_status'] : '';
$filter_payment_status = isset($_GET['filter_payment_status']) ? $_GET['filter_payment_status'] : '';
$filter_customer = isset($_GET['filter_customer']) ? $_GET['filter_customer'] : '';
$filter_merchant = isset($_GET['filter_merchant']) ? $_GET['filter_merchant'] : '';

$sql = "SELECT b.*, c.brand, c.model, c.year, cu.fullname as customer_name, mu.fullname as merchant_name FROM bookings b JOIN cars c ON b.car_id = c.car_id JOIN users cu ON b.customer_id = cu.user_id JOIN merchants m ON b.merchant_id = m.merchant_id JOIN users mu ON m.user_id = mu.user_id WHERE 1=1";
$params = [];
$param_types = '';

if (!empty($filter_booking_status)) {
    $sql .= " AND b.booking_status = ?";
    $param_types .= 's';
    $params[] = $filter_booking_status;
}

if (!empty($filter_payment_status)) {
    $sql .= " AND b.payment_status = ?";
    $param_types .= 's';
    $params[] = $filter_payment_status;
}

if (!empty($filter_customer)) {
    $sql .= " AND cu.fullname LIKE ?";
    $param_types .= 's';
    $params[] = '%' . $filter_customer . '%';
}

if (!empty($filter_merchant)) {
    $sql .= " AND mu.fullname LIKE ?";
    $param_types .= 's';
    $params[] = '%' . $filter_merchant . '%';
}

$sql .= " ORDER BY b.booking_date DESC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

if (!empty($param_types)) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$bookings = [];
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
    <title>Monitor Bookings & Payments - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Monitor Bookings & Payments</h1>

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

        <form action="index.php" method="GET" class="mb-4 p-4 border rounded shadow-sm bg-light">
            <input type="hidden" name="page" value="monitor_bookings_payments">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="filter_booking_status" class="form-label">Booking Status</label>
                    <select class="form-select" id="filter_booking_status" name="filter_booking_status">
                        <option value="">All</option>
                        <option value="pending" <?php echo ($filter_booking_status == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo ($filter_booking_status == 'approved') ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo ($filter_booking_status == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                        <option value="cancelled" <?php echo ($filter_booking_status == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="completed" <?php echo ($filter_booking_status == 'completed') ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filter_payment_status" class="form-label">Payment Status</label>
                    <select class="form-select" id="filter_payment_status" name="filter_payment_status">
                        <option value="">All</option>
                        <option value="pending" <?php echo ($filter_payment_status == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="paid" <?php echo ($filter_payment_status == 'paid') ? 'selected' : ''; ?>>Paid</option>
                        <option value="refunded" <?php echo ($filter_payment_status == 'refunded') ? 'selected' : ''; ?>>Refunded</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filter_customer" class="form-label">Customer Name</label>
                    <input type="text" class="form-control" id="filter_customer" name="filter_customer" value="<?php echo htmlspecialchars($filter_customer); ?>" placeholder="Customer name">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </div>
        </form>

        <?php if (count($bookings) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Car</th>
                            <th>Customer</th>
                            <th>Merchant</th>
                            <th>Dates</th>
                            <th>Total Cost</th>
                            <th>Booking Status</th>
                            <th>Payment Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($booking['booking_id']); ?></td>
                                <td><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model'] . ' (' . $booking['year'] . ')'); ?></td>
                                <td><?php echo htmlspecialchars($booking['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['merchant_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['start_date']); ?> to <?php echo htmlspecialchars($booking['end_date']); ?></td>
                                <td>$<?php echo htmlspecialchars(number_format($booking['total_cost'], 2)); ?></td>
                                <td><span class="badge bg-<?php
                                    if ($booking['booking_status'] == 'approved') echo 'success';
                                    elseif ($booking['booking_status'] == 'pending') echo 'warning';
                                    elseif ($booking['booking_status'] == 'rejected' || $booking['booking_status'] == 'cancelled') echo 'danger';
                                    else echo 'info';
                                ?>"><?php echo htmlspecialchars(ucfirst($booking['booking_status'])); ?></span></td>
                                <td><span class="badge bg-<?php
                                    if ($booking['payment_status'] == 'paid') echo 'success';
                                    elseif ($booking['payment_status'] == 'pending') echo 'warning';
                                    else echo 'danger';
                                ?>"><?php echo htmlspecialchars(ucfirst($booking['payment_status'])); ?></span></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="index.php?page=monitor_bookings_payments&action=update_booking_status&new_status=approved&booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-success btn-sm">Approve Booking</a>
                                        <a href="index.php?page=monitor_bookings_payments&action=update_booking_status&new_status=rejected&booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-danger btn-sm">Reject Booking</a>
                                        <!-- More actions can be added, e.g., mark payment as refunded -->
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                No bookings or payments found.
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

