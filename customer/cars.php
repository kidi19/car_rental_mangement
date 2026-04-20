<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in (optional for car browsing, but good for consistency)
// if (!isset($_SESSION['user_id'])) {
//     header("location: ../public/index.php?page=login");
//     exit();
// }

$search_brand = isset($_GET['brand']) ? $conn->real_escape_string($_GET['brand']) : '';
$search_model = isset($_GET['model']) ? $conn->real_escape_string($_GET['model']) : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 1000000; // Arbitrary high value
$category = isset($_GET['category']) ? $conn->real_escape_string($_GET['category']) : '';
$availability = isset($_GET['availability']) ? $conn->real_escape_string($_GET['availability']) : 'available';

$sql = "SELECT car_id, brand, model, year, color, rental_price_per_day, car_image, description FROM cars WHERE admin_approval_status = 'approved' AND availability_status = ?";
$params = ['s', $availability];
$param_types = 's';

if (!empty($search_brand)) {
    $sql .= " AND brand LIKE ?";
    $params[0] .= 's';
    $params[] = '%' . $search_brand . '%';
}

if (!empty($search_model)) {
    $sql .= " AND model LIKE ?";
    $params[0] .= 's';
    $params[] = '%' . $search_model . '%';
}

if ($min_price > 0) {
    $sql .= " AND rental_price_per_day >= ?";
    $params[0] .= 'd';
    $params[] = $min_price;
}

if ($max_price < 1000000) {
    $sql .= " AND rental_price_per_day <= ?";
    $params[0] .= 'd';
    $params[] = $max_price;
}

// Add category filter if you add a category column to the cars table.
// For now, let's assume 'fuel_type' can act as a category.
if (!empty($category) && in_array($category, ['petrol', 'diesel', 'electric', 'hybrid'])) {
    $sql .= " AND fuel_type = ?";
    $params[0] .= 's';
    $params[] = $category;
}

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

// Dynamically bind parameters
if (count($params) > 1) {
    // Use a temporary array for call_user_func_array with references
    $tmp = [];
    foreach ($params as $key => $value) {
        $tmp[$key] = &$params[$key];
    }
    call_user_func_array([$stmt, 'bind_param'], $tmp);
}

$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Cars - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Available Cars</h1>

        <form action="index.php" method="GET" class="mb-4 p-4 border rounded shadow-sm bg-light">
            <input type="hidden" name="page" value="cars">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="brand" class="form-label">Brand</label>
                    <input type="text" class="form-control" id="brand" name="brand" value="<?php echo htmlspecialchars($search_brand); ?>" placeholder="e.g., Toyota">
                </div>
                <div class="col-md-3">
                    <label for="model" class="form-label">Model</label>
                    <input type="text" class="form-control" id="model" name="model" value="<?php echo htmlspecialchars($search_model); ?>" placeholder="e.g., Camry">
                </div>
                <div class="col-md-2">
                    <label for="min_price" class="form-label">Min Price/Day</label>
                    <input type="number" class="form-control" id="min_price" name="min_price" value="<?php echo htmlspecialchars($min_price); ?>" min="0">
                </div>
                <div class="col-md-2">
                    <label for="max_price" class="form-label">Max Price/Day</label>
                    <input type="number" class="form-control" id="max_price" name="max_price" value="<?php echo htmlspecialchars($max_price); ?>" min="0">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Search & Filter</button>
                </div>
            </div>
             <div class="row g-3 mt-2">
                <div class="col-md-3">
                    <label for="category" class="form-label">Fuel Type</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">All</option>
                        <option value="petrol" <?php echo ($category == 'petrol') ? 'selected' : ''; ?>>Petrol</option>
                        <option value="diesel" <?php echo ($category == 'diesel') ? 'selected' : ''; ?>>Diesel</option>
                        <option value="electric" <?php echo ($category == 'electric') ? 'selected' : ''; ?>>Electric</option>
                        <option value="hybrid" <?php echo ($category == 'hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="availability" class="form-label">Availability</label>
                    <select class="form-select" id="availability" name="availability">
                        <option value="available" <?php echo ($availability == 'available') ? 'selected' : ''; ?>>Available</option>
                        <option value="rented" <?php echo ($availability == 'rented') ? 'selected' : ''; ?>>Rented</option>
                        <option value="maintenance" <?php echo ($availability == 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                        <option value="deactivated" <?php echo ($availability == 'deactivated') ? 'selected' : ''; ?>>Deactivated</option>
                    </select>
                </div>
            </div>
        </form>

        <div class="row">
            <?php if ($result->num_rows > 0): ?>
                <?php while($car = $result->fetch_assoc()): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 shadow-sm">
                            <?php if ($car['car_image']): ?>
                                <img src="../<?php echo htmlspecialchars($car['car_image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>" style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <img src="https://via.placeholder.com/300x200?text=No+Image" class="card-img-top" alt="No Image" style="height: 200px; object-fit: cover;">
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?> (<?php echo htmlspecialchars($car['year']); ?>)</h5>
                                <p class="card-text">Color: <?php echo htmlspecialchars($car['color']); ?></p>
                                <p class="card-text lead fw-bold mt-auto">$<?php echo htmlspecialchars(number_format($car['rental_price_per_day'], 2)); ?> / Day</p>
                                <a href="index.php?page=car_detail&car_id=<?php echo $car['car_id']; ?>" class="btn btn-primary mt-2">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center" role="alert">
                        No cars found matching your criteria.
                    </div>
                </div>
            <?php endif; ?>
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

