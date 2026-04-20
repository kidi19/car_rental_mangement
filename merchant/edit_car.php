<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is an approved merchant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'merchant' || $_SESSION['merchant_approval_status'] !== 'approved') {
    header("location: ../public/index.php?page=login");
    exit();
}

$merchant_id = $_SESSION['merchant_id'];
$car_id = isset($_GET['car_id']) ? $_GET['car_id'] : null;

if (!$car_id) {
    header("location: index.php?page=manage_cars");
    exit();
}

$car = null;
$success_message = '';
$error_message = '';

// Fetch car details
$stmt = $conn->prepare("SELECT * FROM cars WHERE car_id = ? AND merchant_id = ?");
$stmt->bind_param("ii", $car_id, $merchant_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $car = $result->fetch_assoc();
} else {
    $error_message = "Car not found or you don't have permission to edit it.";
}
$stmt->close();

// Handle car update
if (isset($_POST['update_car']) && $car) {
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
        $car_image_path = $car['car_image']; // Keep existing image by default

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
                // Delete old image if it exists and is not the default placeholder
                if ($car_image_path && file_exists(__DIR__ . '/../' . $car_image_path) && strpos($car_image_path, 'placeholder') === false) {
                    unlink(__DIR__ . '/../' . $car_image_path);
                }
                if (move_uploaded_file($_FILES["car_image"]["tmp_name"], $target_file)) {
                    $car_image_path = 'images/cars/' . $unique_filename;
                } else {
                    $error_message = "Sorry, there was an error uploading your car image.";
                }
            }
        }

        if (empty($error_message)) {
            $stmt = $conn->prepare("UPDATE cars SET brand = ?, model = ?, year = ?, color = ?, mileage = ?, fuel_type = ?, seating_capacity = ?, rental_price_per_day = ?, description = ?, car_image = ? WHERE car_id = ? AND merchant_id = ?");
            $stmt->bind_param("ssisssdssdii", $brand, $model, $year, $color, $mileage, $fuel_type, $seating_capacity, $rental_price_per_day, $description, $car_image_path, $car_id, $merchant_id);

            if ($stmt->execute()) {
                $success_message = "Car details updated successfully!";
                // Update the $car array with new data to reflect changes immediately
                $car['brand'] = $brand;
                $car['model'] = $model;
                $car['year'] = $year;
                $car['color'] = $color;
                $car['mileage'] = $mileage;
                $car['fuel_type'] = $fuel_type;
                $car['seating_capacity'] = $seating_capacity;
                $car['rental_price_per_day'] = $rental_price_per_day;
                $car['description'] = $description;
                $car['car_image'] = $car_image_path;
            } else {
                $error_message = "Error updating car: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Car - Merchant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Edit Car Details</h1>
        <div class="row">
            <div class="col-lg-8 mx-auto">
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

                <?php if ($car): ?>
                    <form action="merchant/edit_car.php?car_id=<?php echo htmlspecialchars($car_id); ?>" method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="brand" class="form-label">Brand <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="brand" name="brand" value="<?php echo htmlspecialchars($car['brand']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="model" class="form-label">Model <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="model" name="model" value="<?php echo htmlspecialchars($car['model']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="year" class="form-label">Year <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="year" name="year" value="<?php echo htmlspecialchars($car['year']); ?>" min="1900" max="<?php echo date('Y'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="color" class="form-label">Color</label>
                            <input type="text" class="form-control" id="color" name="color" value="<?php echo htmlspecialchars($car['color']); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="mileage" class="form-label">Mileage (km)</label>
                            <input type="number" class="form-control" id="mileage" name="mileage" value="<?php echo htmlspecialchars($car['mileage']); ?>" min="0">
                        </div>
                        <div class="mb-3">
                            <label for="fuel_type" class="form-label">Fuel Type</label>
                            <select class="form-select" id="fuel_type" name="fuel_type">
                                <option value="petrol" <?php echo ($car['fuel_type'] == 'petrol') ? 'selected' : ''; ?>>Petrol</option>
                                <option value="diesel" <?php echo ($car['fuel_type'] == 'diesel') ? 'selected' : ''; ?>>Diesel</option>
                                <option value="electric" <?php echo ($car['fuel_type'] == 'electric') ? 'selected' : ''; ?>>Electric</option>
                                <option value="hybrid" <?php echo ($car['fuel_type'] == 'hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="seating_capacity" class="form-label">Seating Capacity</label>
                            <input type="number" class="form-control" id="seating_capacity" name="seating_capacity" value="<?php echo htmlspecialchars($car['seating_capacity']); ?>" min="1" max="20">
                        </div>
                        <div class="mb-3">
                            <label for="rental_price_per_day" class="form-label">Rental Price Per Day ($) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="rental_price_per_day" name="rental_price_per_day" value="<?php echo htmlspecialchars($car['rental_price_per_day']); ?>" min="0.01" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5"><?php echo htmlspecialchars($car['description']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="current_car_image" class="form-label">Current Car Image</label>
                            <?php if ($car['car_image']): ?>
                                <img src="../<?php echo htmlspecialchars($car['car_image']); ?>" class="img-thumbnail d-block mb-2" alt="Current Car Image" style="max-width: 200px;">
                            <?php else: ?>
                                <p>No image uploaded.</p>
                            <?php endif; ?>
                            <label for="car_image" class="form-label">Upload New Car Image</label>
                            <input class="form-control" type="file" id="car_image" name="car_image" accept="image/*">
                        </div>
                        <button type="submit" name="update_car" class="btn btn-primary">Update Car</button>
                        <a href="index.php?page=manage_cars" class="btn btn-secondary">Back to Manage Cars</a>
                    </form>
                <?php else: ?>
                    <div class="alert alert-danger" role="alert">
                        Car not found or an error occurred.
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

