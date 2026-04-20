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

$content_only = (basename(__FILE__) != basename($_SERVER['PHP_SELF']));

// Handle add new car
if (isset($_POST['add_car'])) {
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
            $stmt = $conn->prepare("INSERT INTO cars (merchant_id, brand, model, year, color, mileage, fuel_type, seating_capacity, rental_price_per_day, description, car_image, admin_approval_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("issiisisdss", $merchant_id, $brand, $model, $year, $color, $mileage, $fuel_type, $seating_capacity, $rental_price_per_day, $description, $car_image_path);

            if ($stmt->execute()) {
                $success_message = "Car added successfully and is awaiting admin approval!";
            } else {
                $error_message = "Error adding car: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Handle car deactivation/activation
if (isset($_GET['action']) && isset($_GET['car_id'])) {
    $action = $_GET['action'];
    $car_id = $_GET['car_id'];
    $new_status = '';

    if ($action == 'deactivate') {
        $new_status = 'deactivated';
    } elseif ($action == 'activate') {
        $new_status = 'available';
    }

    if (!empty($new_status)) {
        $stmt = $conn->prepare("UPDATE cars SET availability_status = ? WHERE car_id = ? AND merchant_id = ?");
        $stmt->bind_param("sii", $new_status, $car_id, $merchant_id);
        if ($stmt->execute()) {
            $success_message = "Car status updated successfully!";
        } else {
            $error_message = "Error updating car status: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle car deletion
if (isset($_GET['delete_car_id'])) {
    $car_id_to_delete = $_GET['delete_car_id'];
    $stmt = $conn->prepare("DELETE FROM cars WHERE car_id = ? AND merchant_id = ?");
    $stmt->bind_param("ii", $car_id_to_delete, $merchant_id);
    if ($stmt->execute()) {
        $success_message = "Car deleted successfully!";
    } else {
        $error_message = "Error deleting car: " . $conn->error;
    }
    $stmt->close();
}

// Fetch cars listed by this merchant
$cars = [];
$stmt = $conn->prepare("SELECT car_id, brand, model, year, rental_price_per_day, availability_status, car_image FROM cars WHERE merchant_id = ? ORDER BY listing_date DESC");
$stmt->bind_param("i", $merchant_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $cars[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Cars - Merchant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Manage Your Cars</h1>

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

        <div class="text-end mb-4">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCarModal">Add New Car</button>
        </div>

        <?php if (count($cars) > 0): ?>
            <div class="row">
                <?php foreach ($cars as $car): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 shadow-sm">
                            <?php if ($car['car_image']): ?>
                                <img src="../<?php echo htmlspecialchars($car['car_image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>" style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <img src="https://via.placeholder.com/300x200?text=No+Image" class="card-img-top" alt="No Image" style="height: 200px; object-fit: cover;">
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?> (<?php echo htmlspecialchars($car['year']); ?>)</h5>
                                <p class="card-text">Price: $<?php echo htmlspecialchars(number_format($car['rental_price_per_day'], 2)); ?> / Day</p>
                                <p class="card-text">Status: <span class="badge bg-<?php echo ($car['availability_status'] == 'available') ? 'success' : (($car['availability_status'] == 'deactivated') ? 'danger' : 'warning'); ?>"><?php echo htmlspecialchars(ucfirst($car['availability_status'])); ?></span></p>
                                <div class="mt-auto d-flex flex-column">
                                    <a href="index.php?page=edit_car&car_id=<?php echo $car['car_id']; ?>" class="btn btn-info btn-sm mb-2">Edit Car</a>
                                    <?php if ($car['availability_status'] == 'available'): ?>
                                        <a href="index.php?page=manage_cars&action=deactivate&car_id=<?php echo $car['car_id']; ?>" class="btn btn-warning btn-sm mb-2">Deactivate</a>
                                    <?php else: ?>
                                        <a href="index.php?page=manage_cars&action=activate&car_id=<?php echo $car['car_id']; ?>" class="btn btn-success btn-sm mb-2">Activate</a>
                                    <?php endif; ?>
                                    <a href="index.php?page=manage_cars&delete_car_id=<?php echo $car['car_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this car?');">Delete Car</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                You have not listed any cars yet. <a href="index.php?page=add_car">Add a new car</a>.
            </div>
        <?php endif; ?>

        <!-- Add Car Modal -->
        <div class="modal fade" id="addCarModal" tabindex="-1" aria-labelledby="addCarModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addCarModalLabel">Add New Car</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="" method="post" enctype="multipart/form-data">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="brand" class="form-label">Brand *</label>
                                    <input type="text" class="form-control" id="brand" name="brand" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="model" class="form-label">Model *</label>
                                    <input type="text" class="form-control" id="model" name="model" required>
                                </div>
                                <div class="col-md-3">
                                    <label for="year" class="form-label">Year *</label>
                                    <input type="number" class="form-control" id="year" name="year" min="1900" max="<?php echo date('Y'); ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label for="color" class="form-label">Color</label>
                                    <input type="text" class="form-control" id="color" name="color">
                                </div>
                                <div class="col-md-3">
                                    <label for="mileage" class="form-label">Mileage (km)</label>
                                    <input type="number" class="form-control" id="mileage" name="mileage" min="0">
                                </div>
                                <div class="col-md-3">
                                    <label for="fuel_type" class="form-label">Fuel Type</label>
                                    <select class="form-select" id="fuel_type" name="fuel_type">
                                        <option value="petrol">Petrol</option>
                                        <option value="diesel">Diesel</option>
                                        <option value="electric">Electric</option>
                                        <option value="hybrid">Hybrid</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="seating_capacity" class="form-label">Seating Capacity</label>
                                    <input type="number" class="form-control" id="seating_capacity" name="seating_capacity" min="1" max="20">
                                </div>
                                <div class="col-md-3">
                                    <label for="rental_price_per_day" class="form-label">Price/Day ($) *</label>
                                    <input type="number" class="form-control" id="rental_price_per_day" name="rental_price_per_day" min="0.01" step="0.01" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="car_image" class="form-label">Car Image</label>
                                    <input class="form-control" type="file" id="car_image" name="car_image" accept="image/*">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="add_car" class="btn btn-primary">Add Car</button>
                        </div>
                    </form>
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

