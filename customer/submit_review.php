<?php
require_once __DIR__ . '/../includes/config.php';

// Redirect if accessed directly
if (basename(__FILE__) == basename($_SERVER['PHP_SELF'])) {
    $query = "?page=submit_review";
    if (isset($_GET['car_id'])) $query .= "&car_id=" . $_GET['car_id'];
    if (isset($_GET['booking_id'])) $query .= "&booking_id=" . $_GET['booking_id'];
    header("location: ../index.php" . $query);
    exit();
}

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("location: ../public/index.php?page=login");
    exit();
}

// Check if car_id and booking_id are provided
if (!isset($_GET['car_id']) || !isset($_GET['booking_id'])) {
    header("location: index.php?page=booking_history");
    exit();
}

$car_id = $_GET['car_id'];
$booking_id = $_GET['booking_id'];
$customer_id = $_SESSION['user_id'];

$car = null;
$review_success = false;
$error_message = '';

// Verify if the customer has completed this booking and can submit a review
$stmt_check_booking = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE booking_id = ? AND car_id = ? AND customer_id = ? AND booking_status = 'completed' AND payment_status = 'paid'");
$stmt_check_booking->bind_param("iii", $booking_id, $car_id, $customer_id);
$stmt_check_booking->execute();
$stmt_check_booking->bind_result($can_review);
$stmt_check_booking->fetch();
$stmt_check_booking->close();

if ($can_review == 0) {
    $error_message = "You can only review cars for completed and paid bookings.";
    // header("location: index.php?page=booking_history"); // Optional: redirect if not eligible
    // exit();
}

// Check if a review already exists for this booking/car by this customer
$stmt_check_review = $conn->prepare("SELECT review_id FROM reviews WHERE car_id = ? AND customer_id = ?");
$stmt_check_review->bind_param("ii", $car_id, $customer_id);
$stmt_check_review->execute();
$stmt_check_review->store_result();

if ($stmt_check_review->num_rows > 0) {
    $error_message = "You have already submitted a review for this car.";
}
$stmt_check_review->close();

// Fetch car details for display
$stmt_car_details = $conn->prepare("SELECT brand, model, year, car_image FROM cars WHERE car_id = ?");
$stmt_car_details->bind_param("i", $car_id);
$stmt_car_details->execute();
$result_car_details = $stmt_car_details->get_result();
if ($result_car_details->num_rows == 1) {
    $car = $result_car_details->fetch_assoc();
} else {
    $error_message = "Car details not found.";
}
$stmt_car_details->close();


// Handle review submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_review']) && empty($error_message)) {
    $rating = $_POST['rating'];
    $comment = $_POST['comment'];

    if (empty($rating) || $rating < 1 || $rating > 5) {
        $error_message = "Please provide a rating between 1 and 5 stars.";
    } else {
        $stmt_insert_review = $conn->prepare("INSERT INTO reviews (car_id, customer_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt_insert_review->bind_param("iiis", $car_id, $customer_id, $rating, $comment);

        if ($stmt_insert_review->execute()) {
            $review_success = true;
            // Redirect to car detail page or booking history
            header("location: index.php?page=car_detail&car_id=$car_id&review_status=success");
            exit();
        } else {
            $error_message = "Error submitting review: " . $conn->error;
        }
        $stmt_insert_review->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Review - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Submit Review for <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'] . ' (' . $car['year'] . ')'); ?></h1>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <?php if ($review_success): ?>
                    <div class="alert alert-success" role="alert">
                        Your review has been submitted successfully!
                    </div>
                <?php elseif (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($car && empty($error_message)): // Only show form if car details loaded and no major error ?>
                    <div class="card mb-4 shadow-sm">
                        <div class="card-body">
                            <div class="text-center mb-4">
                                <?php if ($car['car_image']): ?>
                                    <img src="../<?php echo htmlspecialchars($car['car_image']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>" style="max-height: 200px; object-fit: cover;">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/300x200?text=No+Image" class="img-fluid rounded" alt="No Image" style="max-height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <h5 class="mt-3"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?> (<?php echo htmlspecialchars($car['year']); ?>)</h5>
                            </div>

                            <form action="" method="post">
                                <div class="mb-3">
                                    <label for="rating" class="form-label">Rating <span class="text-danger">*</span></label>
                                    <select class="form-select" id="rating" name="rating" required>
                                        <option value="">Select a rating</option>
                                        <option value="5">5 Stars - Excellent</option>
                                        <option value="4">4 Stars - Very Good</option>
                                        <option value="3">3 Stars - Good</option>
                                        <option value="2">2 Stars - Fair</option>
                                        <option value="1">1 Star - Poor</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="comment" class="form-label">Comment</label>
                                    <textarea class="form-control" id="comment" name="comment" rows="5" placeholder="Share your experience..."></textarea>
                                </div>
                                <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
                                <a href="index.php?page=booking_history" class="btn btn-secondary">Back to My Bookings</a>
                            </form>
                        </div>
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

