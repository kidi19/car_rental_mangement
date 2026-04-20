<?php
require_once __DIR__ . '/../includes/config.php';

// Check if car_id is provided
if (!isset($_GET['car_id'])) {
    header("location: ../public/index.php?page=cars");
    exit();
}

$car_id = $_GET['car_id'];
$car = null;

$stmt = $conn->prepare("SELECT c.*, u.fullname as merchant_name FROM cars c JOIN merchants m ON c.merchant_id = m.merchant_id JOIN users u ON m.user_id = u.user_id WHERE c.car_id = ? AND c.admin_approval_status = 'approved'");
$stmt->bind_param("i", $car_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $car = $result->fetch_assoc();
} else {
    // Car not found or not approved
    header("location: ../public/index.php?page=cars");
    exit();
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?> - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></h1>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card mb-4 shadow-sm">
                    <?php if ($car['car_image']): ?>
                        <img src="../<?php echo htmlspecialchars($car['car_image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>" style="height: 400px; object-fit: cover;">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/800x400?text=No+Image" class="card-img-top" alt="No Image" style="height: 400px; object-fit: cover;">
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title">Details</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><strong>Brand:</strong> <?php echo htmlspecialchars($car['brand']); ?></li>
                            <li class="list-group-item"><strong>Model:</strong> <?php echo htmlspecialchars($car['model']); ?></li>
                            <li class="list-group-item"><strong>Year:</strong> <?php echo htmlspecialchars($car['year']); ?></li>
                            <li class="list-group-item"><strong>Color:</strong> <?php echo htmlspecialchars($car['color']); ?></li>
                            <li class="list-group-item"><strong>Mileage:</strong> <?php echo htmlspecialchars($car['mileage']); ?> km</li>
                            <li class="list-group-item"><strong>Fuel Type:</strong> <?php echo htmlspecialchars($car['fuel_type']); ?></li>
                            <li class="list-group-item"><strong>Seating Capacity:</strong> <?php echo htmlspecialchars($car['seating_capacity']); ?></li>
                            <li class="list-group-item"><strong>Rental Price:</strong> $<?php echo htmlspecialchars(number_format($car['rental_price_per_day'], 2)); ?> / Day</li>
                            <li class="list-group-item"><strong>Merchant:</strong> <?php echo htmlspecialchars($car['merchant_name']); ?></li>
                            <li class="list-group-item"><strong>Description:</strong> <?php echo htmlspecialchars($car['description']); ?></li>
                            <li class="list-group-item"><strong>Availability:</strong> <span class="badge bg-<?php echo ($car['availability_status'] == 'available') ? 'success' : 'warning'; ?>"><?php echo htmlspecialchars(ucfirst($car['availability_status'])); ?></span></li>
                        </ul>
                        <div class="mt-4 text-center">
                            <?php if ($car['availability_status'] == 'available' && isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
                                <a href="index.php?page=book_car&car_id=<?php echo $car['car_id']; ?>" class="btn btn-primary btn-lg">Rent This Car</a>
                            <?php elseif (!isset($_SESSION['user_id'])): ?>
                                <p class="alert alert-info">Please <a href="index.php?page=login">login</a> to rent this car.</p>
                            <?php elseif ($_SESSION['role'] !== 'customer'): ?>
                                <p class="alert alert-warning">Only customers can rent cars.</p>
                            <?php else: ?>
                                <p class="alert alert-danger">This car is currently not available for rent.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8 mx-auto mt-5">
                <h2 class="mb-4">Customer Reviews</h2>
                <?php
                // Re-establish connection for reviews or pass existing connection
                $conn_reviews = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
                if ($conn_reviews->connect_error) {
                    die("Connection failed: " . $conn_reviews->connect_error);
                }

                $reviews = [];
                $stmt_reviews = $conn_reviews->prepare("SELECT r.*, u.fullname FROM reviews r JOIN users u ON r.customer_id = u.user_id WHERE r.car_id = ? ORDER BY r.review_date DESC");
                $stmt_reviews->bind_param("i", $car_id);
                $stmt_reviews->execute();
                $result_reviews = $stmt_reviews->get_result();

                while ($row = $result_reviews->fetch_assoc()) {
                    $reviews[] = $row;
                }
                $stmt_reviews->close();
                $conn_reviews->close();
                ?>

                <?php if (count($reviews) > 0): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="card mb-3 shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title">Rating: 
                                    <?php for ($i = 0; $i < $review['rating']; $i++): ?>
                                        <span class="text-warning">&#9733;</span>
                                    <?php endfor; ?>
                                    <?php for ($i = $review['rating']; $i < 5; $i++): ?>
                                        <span class="text-muted">&#9733;</span>
                                    <?php endfor; ?>
                                </h5>
                                <h6 class="card-subtitle mb-2 text-muted">By <?php echo htmlspecialchars($review['fullname']); ?> on <?php echo date('M d, Y', strtotime($review['review_date'])); ?></h6>
                                <?php if (!empty($review['comment'])): ?>
                                    <p class="card-text">"<?php echo htmlspecialchars($review['comment']); ?>"</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info" role="alert">
                        No reviews yet for this car. Be the first to review!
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

