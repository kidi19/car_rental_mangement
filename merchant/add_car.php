<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is an approved merchant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'merchant' || $_SESSION['merchant_approval_status'] !== 'approved') {
    header("location: ../public/index.php?page=login");
    exit();
}

$merchant_id = $_SESSION['merchant_id'];
$upload_success = false;
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $year = $_POST['year'];
    $color = $_POST['color'];
    $mileage = $_POST['mileage'];
    $fuel_type = $_POST['fuel_type'];
    $seating_capacity = $_POST['seating_capacity'];
    $rental_price_per_day = $_POST['rental_price_per_day'];
    $description = $_POST['description'];

    if (empty($brand) || empty($model) || empty($year) || empty($rental_price_per_day)) {
        $error_message = "Please fill in all required fields.";
    } else {
        $car_image_path = null;

        // Handle car image upload
        if (isset($_FILES['car_image']) && $_FILES['car_image']['error'] == 0) {
            $target_dir = __DIR__ . "/../images/cars/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $original_filename = basename($_FILES["car_image"]["name"]);
            $imageFileType = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
            $unique_filename = uniqid() . '.' . $imageFileType;
            $target_file = $target_dir . $unique_filename;

            $uploadOk = 1;

            $check = getimagesize($_FILES["car_image"]["tmp_name"]);
            if($check === false) {
                $error_message = "File is not an image.";
                $uploadOk = 0;
            }
            if ($_FILES["car_image"]["size"] > 5000000) { // 5MB
                $error_message = "Sorry, your image file is too large.";
                $uploadOk = 0;
            }
            if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif" ) {
                $error_message = "Sorry, only JPG, JPEG, PNG & GIF files are allowed for car images.";
                $uploadOk = 0;
            }

            if ($uploadOk == 1) {
                if (move_uploaded_file($_FILES["car_image"]["tmp_name"], $target_file)) {
                    $car_image_path = 'images/cars/' . $unique_filename;
                } else {
                    $error_message = "Sorry, there was an error uploading your car image.";
                }
            }
        }

        if (empty($error_message)) {
            $stmt = $conn->prepare("INSERT INTO cars (merchant_id, brand, model, year, color, mileage, fuel_type, seating_capacity, rental_price_per_day, description, car_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssisssdss", $merchant_id, $brand, $model, $year, $color, $mileage, $fuel_type, $seating_capacity, $rental_price_per_day, $description, $car_image_path);

            if ($stmt->execute()) {
                $upload_success = true;
                // Clear form fields after successful submission
                $brand = $model = $color = $description = '';
                $year = $mileage = $seating_capacity = $rental_price_per_day = null;
                $fuel_type = '';
            } else {
                $error_message = "Error adding car: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

$content_only = (basename(__FILE__) != basename($_SERVER['PHP_SELF']));

if (!$content_only) {
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Car - Merchant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse" style="height: 100vh;">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="?sub=dashboard">
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="?sub=add_car">
                                Add New Car
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?sub=manage_cars">
                                Manage Cars
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?sub=booking_requests">
                                Booking Requests
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?sub=active_rentals">
                                Active Rentals
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?sub=earnings_report">
                                Earnings Report
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../public/logout.php">
                                Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
<?php
}

?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 text-light">Add New Car</h1>
</div>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <?php if ($upload_success): ?>
                    <div class="alert alert-success" role="alert">
                        Car added successfully and is awaiting admin approval!
                    </div>
                <?php elseif (!empty($error_message)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <form action="merchant/add_car.php" method="post" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="brand" class="form-label">Brand <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="brand" name="brand" value="<?php echo htmlspecialchars($brand ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="model" class="form-label">Model <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="model" name="model" value="<?php echo htmlspecialchars($model ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="year" class="form-label">Year <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="year" name="year" value="<?php echo htmlspecialchars($year ?? ''); ?>" min="1900" max="<?php echo date('Y'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="color" class="form-label">Color</label>
                        <input type="text" class="form-control" id="color" name="color" value="<?php echo htmlspecialchars($color ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label for="mileage" class="form-label">Mileage (km)</label>
                        <input type="number" class="form-control" id="mileage" name="mileage" value="<?php echo htmlspecialchars($mileage ?? ''); ?>" min="0">
                    </div>
                    <div class="mb-3">
                        <label for="fuel_type" class="form-label">Fuel Type</label>
                        <select class="form-select" id="fuel_type" name="fuel_type">
                            <option value="petrol" <?php echo (($fuel_type ?? '') == 'petrol') ? 'selected' : ''; ?>>Petrol</option>
                            <option value="diesel" <?php echo (($fuel_type ?? '') == 'diesel') ? 'selected' : ''; ?>>Diesel</option>
                            <option value="electric" <?php echo (($fuel_type ?? '') == 'electric') ? 'selected' : ''; ?>>Electric</option>
                            <option value="hybrid" <?php echo (($fuel_type ?? '') == 'hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="seating_capacity" class="form-label">Seating Capacity</label>
                        <input type="number" class="form-control" id="seating_capacity" name="seating_capacity" value="<?php echo htmlspecialchars($seating_capacity ?? ''); ?>" min="1" max="20">
                    </div>
                    <div class="mb-3">
                        <label for="rental_price_per_day" class="form-label">Rental Price Per Day ($) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="rental_price_per_day" name="rental_price_per_day" value="<?php echo htmlspecialchars($rental_price_per_day ?? ''); ?>" min="0.01" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="5"><?php echo htmlspecialchars($description ?? ''); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="car_image" class="form-label">Car Image</label>
                        <input class="form-control" type="file" id="car_image" name="car_image" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-primary">Add Car</button>
                </form>
            </div>
        </div>
    </div>

<?php if (!$content_only): ?>
    </main>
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
<?php endif; ?>

