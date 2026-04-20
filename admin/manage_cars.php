<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../public/index.php?page=login");
    exit();
}

$success_message = '';
$error_message = '';

// Handle add new car
if (isset($_POST['add_car'])) {
    $merchant_id = $_POST['merchant_id'];
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $year = $_POST['year'];
    $color = $_POST['color'];
    $mileage = $_POST['mileage'];
    $fuel_type = $_POST['fuel_type'];
    $seating_capacity = $_POST['seating_capacity'];
    $rental_price_per_day = $_POST['rental_price_per_day'];
    $description = $_POST['description'];

    if (empty($merchant_id) || empty($brand) || empty($model) || empty($year) || empty($rental_price_per_day)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!is_numeric($merchant_id) || !is_numeric($year) || !is_numeric($rental_price_per_day)) {
        $error_message = "Invalid numeric values.";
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
            $stmt = $conn->prepare("INSERT INTO cars (merchant_id, brand, model, year, color, mileage, fuel_type, seating_capacity, rental_price_per_day, description, car_image, admin_approval_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved')");
            $stmt->bind_param("issiissidsss", $merchant_id, $brand, $model, $year, $color, $mileage, $fuel_type, $seating_capacity, $rental_price_per_day, $description, $car_image_path);

            if ($stmt->execute()) {
                $success_message = "Car added successfully and approved!";
            } else {
                $error_message = "Error adding car: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Handle car approval/rejection/removal
if (isset($_GET['action']) && isset($_GET['car_id'])) {
    $action = $_GET['action'];
    $car_id = $_GET['car_id'];

    if ($action == 'approve') {
        $stmt = $conn->prepare("UPDATE cars SET admin_approval_status = 'approved' WHERE car_id = ? AND admin_approval_status = 'pending'");
        $stmt->bind_param("i", $car_id);
        if ($stmt->execute()) {
            $success_message = "Car listing approved successfully!";
        } else {
            $error_message = "Error approving car or car not found/status incorrect.";
        }
        $stmt->close();
    } elseif ($action == 'reject') {
        $stmt = $conn->prepare("UPDATE cars SET admin_approval_status = 'rejected', availability_status = 'deactivated' WHERE car_id = ? AND admin_approval_status = 'pending'");
        $stmt->bind_param("i", $car_id);
        if ($stmt->execute()) {
            $success_message = "Car listing rejected and deactivated.";
        } else {
            $error_message = "Error rejecting car or car not found/status incorrect.";
        }
        $stmt->close();
    } elseif ($action == 'remove') {
        // Fetch car image path before deletion to remove file
        $stmt_img = $conn->prepare("SELECT car_image FROM cars WHERE car_id = ?");
        $stmt_img->bind_param("i", $car_id);
        $stmt_img->execute();
        $stmt_img->bind_result($car_image_to_delete);
        $stmt_img->fetch();
        $stmt_img->close();

        $stmt = $conn->prepare("DELETE FROM cars WHERE car_id = ?");
        $stmt->bind_param("i", $car_id);
        if ($stmt->execute()) {
            // Delete car image file if it exists and is not a placeholder
            if ($car_image_to_delete && file_exists(__DIR__ . '/../' . $car_image_to_delete) && strpos($car_image_to_delete, 'placeholder') === false) {
                unlink(__DIR__ . '/../' . $car_image_to_delete);
            }
            $success_message = "Car removed successfully!";
        } else {
            $error_message = "Error removing car.";
        }
        $stmt->close();
    }
}

// Filtering options
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';
$filter_merchant = isset($_GET['filter_merchant']) ? $_GET['filter_merchant'] : '';

$sql = "SELECT c.*, u.fullname as merchant_name FROM cars c JOIN merchants m ON c.merchant_id = m.merchant_id JOIN users u ON m.user_id = u.user_id WHERE 1=1";
$params = [];
$param_types = '';

if (!empty($filter_status)) {
    $sql .= " AND c.admin_approval_status = ?";
    $param_types .= 's';
    $params[] = $filter_status;
}

if (!empty($filter_merchant)) {
    $sql .= " AND u.fullname LIKE ?";
    $param_types .= 's';
    $params[] = '%' . $filter_merchant . '%';
}

$sql .= " ORDER BY c.listing_date DESC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

if (!empty($param_types)) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$cars = [];
while ($row = $result->fetch_assoc()) {
    $cars[] = $row;
}
$stmt->close();

// Fetch all merchants for filter dropdown
$merchants = [];
$stmt_merchants = $conn->prepare("SELECT u.user_id, u.fullname FROM users u JOIN merchants m ON u.user_id = m.user_id WHERE u.role = 'merchant' ORDER BY u.fullname ASC");
$stmt_merchants->execute();
$result_merchants = $stmt_merchants->get_result();
while ($row = $result_merchants->fetch_assoc()) {
    $merchants[] = $row;
}
$stmt_merchants->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Cars - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Manage Car Listings</h1>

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

        <div class="mb-4">
            <button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#addCarForm" aria-expanded="false" aria-controls="addCarForm">
                Add New Car
            </button>
        </div>
        <div class="collapse mb-4" id="addCarForm">
            <div class="card card-body">
                <h5>Add New Car</h5>
                <form action="index.php?page=admin_manage_cars" method="post" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="merchant_id" class="form-label">Merchant <span class="text-danger">*</span></label>
                            <select class="form-select" id="merchant_id" name="merchant_id" required>
                                <option value="">Select Merchant</option>
                                <?php foreach ($merchants as $merchant): ?>
                                    <option value="<?php echo $merchant['user_id']; ?>"><?php echo htmlspecialchars($merchant['fullname']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="brand" class="form-label">Brand <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="brand" name="brand" required>
                        </div>
                        <div class="col-md-4">
                            <label for="model" class="form-label">Model <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="model" name="model" required>
                        </div>
                        <div class="col-md-3">
                            <label for="year" class="form-label">Year <span class="text-danger">*</span></label>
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
                            <label for="rental_price_per_day" class="form-label">Price/Day ($) <span class="text-danger">*</span></label>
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
                        <div class="col-md-12 d-flex justify-content-end">
                            <button type="submit" name="add_car" class="btn btn-primary">Add Car</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <form action="index.php" method="GET" class="mb-4 p-4 border rounded shadow-sm bg-light">
            <input type="hidden" name="page" value="admin_manage_cars">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="filter_status" class="form-label">Filter by Approval Status</label>
                    <select class="form-select" id="filter_status" name="filter_status">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo ($filter_status == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo ($filter_status == 'approved') ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo ($filter_status == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter_merchant" class="form-label">Filter by Merchant</label>
                    <input type="text" class="form-control" id="filter_merchant" name="filter_merchant" value="<?php echo htmlspecialchars($filter_merchant); ?>" placeholder="Merchant name">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </div>
        </form>

        <?php if (count($cars) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Car</th>
                            <th>Merchant</th>
                            <th>Price/Day</th>
                            <th>Availability</th>
                            <th>Admin Approval</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cars as $car): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($car['car_id']); ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($car['car_image']): ?>
                                            <img src="../<?php echo htmlspecialchars($car['car_image']); ?>" class="img-thumbnail me-2" alt="Car Image" style="width: 60px; height: 40px; object-fit: cover;">
                                        <?php endif; ?>
                                        <span><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'] . ' (' . $car['year'] . ')'); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($car['merchant_name']); ?></td>
                                <td>$<?php echo htmlspecialchars(number_format($car['rental_price_per_day'], 2)); ?></td>
                                <td><span class="badge bg-<?php
                                    if ($car['availability_status'] == 'available') echo 'success';
                                    elseif ($car['availability_status'] == 'rented') echo 'primary';
                                    elseif ($car['availability_status'] == 'maintenance') echo 'warning';
                                    else echo 'danger';
                                ?>"><?php echo htmlspecialchars(ucfirst($car['availability_status'])); ?></span></td>
                                <td><span class="badge bg-<?php
                                    if ($car['admin_approval_status'] == 'approved') echo 'success';
                                    elseif ($car['admin_approval_status'] == 'pending') echo 'warning';
                                    else echo 'danger';
                                ?>"><?php echo htmlspecialchars(ucfirst($car['admin_approval_status'])); ?></span></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <?php if ($car['admin_approval_status'] == 'pending'): ?>
                                            <a href="index.php?page=admin_manage_cars&action=approve&car_id=<?php echo $car['car_id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Approve this car listing?');">Approve</a>
                                            <a href="index.php?page=admin_manage_cars&action=reject&car_id=<?php echo $car['car_id']; ?>" class="btn btn-warning btn-sm" onclick="return confirm('Reject this car listing?');">Reject</a>
                                        <?php endif; ?>
                                        <a href="index.php?page=admin_edit_car&car_id=<?php echo $car['car_id']; ?>" class="btn btn-info btn-sm">Edit</a>
                                        <a href="index.php?page=admin_manage_cars&action=remove&car_id=<?php echo $car['car_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to permanently remove this car?');">Remove</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                No car listings found.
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

