<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../public/index.php?page=login");
    exit();
}

$success_message = '';
$error_message = '';

// Handle add new user
if (isset($_POST['add_user'])) {
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($fullname) || empty($email) || empty($password) || empty($role)) {
        $error_message = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } elseif (!in_array($role, ['customer', 'merchant', 'admin'])) {
        $error_message = "Invalid role.";
    } else {
        // Check if email already exists
        $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $error_message = "Email already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $status = ($role == 'merchant') ? 'pending_approval' : 'active';

            $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $fullname, $email, $hashed_password, $role, $status);

            if ($stmt->execute()) {
                if ($role == 'merchant') {
                    $user_id = $stmt->insert_id;
                    $stmt_merchant = $conn->prepare("INSERT INTO merchants (user_id, approval_status) VALUES (?, 'pending')");
                    $stmt_merchant->bind_param("i", $user_id);
                    $stmt_merchant->execute();
                    $stmt_merchant->close();
                }
                $success_message = "User added successfully!";
            } else {
                $error_message = "Error adding user: " . $conn->error;
            }
            $stmt->close();
        }
        $stmt_check->close();
    }
}

// Handle edit user
if (isset($_POST['edit_user'])) {
    $edit_user_id = $_POST['edit_user_id'];
    $fullname = $_POST['edit_fullname'];
    $email = $_POST['edit_email'];
    $role = $_POST['edit_role'];
    $status = $_POST['edit_status'];

    if (empty($fullname) || empty($email) || empty($role) || empty($status)) {
        $error_message = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif (!in_array($role, ['customer', 'merchant', 'admin'])) {
        $error_message = "Invalid role.";
    } elseif (!in_array($status, ['active', 'inactive', 'pending_approval', 'blocked'])) {
        $error_message = "Invalid status.";
    } else {
        // Check if email already exists for another user
        $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt_check->bind_param("si", $email, $edit_user_id);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $error_message = "Email already exists for another user.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET fullname = ?, email = ?, role = ?, status = ? WHERE user_id = ?");
            $stmt->bind_param("ssssi", $fullname, $email, $role, $status, $edit_user_id);

            if ($stmt->execute()) {
                // If changing to merchant, ensure merchant table entry
                if ($role == 'merchant') {
                    $stmt_merchant_check = $conn->prepare("SELECT merchant_id FROM merchants WHERE user_id = ?");
                    $stmt_merchant_check->bind_param("i", $edit_user_id);
                    $stmt_merchant_check->execute();
                    $stmt_merchant_check->store_result();
                    if ($stmt_merchant_check->num_rows == 0) {
                        $stmt_merchant = $conn->prepare("INSERT INTO merchants (user_id, approval_status) VALUES (?, 'pending')");
                        $stmt_merchant->bind_param("i", $edit_user_id);
                        $stmt_merchant->execute();
                        $stmt_merchant->close();
                    }
                    $stmt_merchant_check->close();
                } else {
                    // If not merchant, remove from merchants table
                    $stmt_delete_merchant = $conn->prepare("DELETE FROM merchants WHERE user_id = ?");
                    $stmt_delete_merchant->bind_param("i", $edit_user_id);
                    $stmt_delete_merchant->execute();
                    $stmt_delete_merchant->close();
                }
                $success_message = "User updated successfully!";
            } else {
                $error_message = "Error updating user: " . $conn->error;
            }
            $stmt->close();
        }
        $stmt_check->close();
    }
}

// Handle delete user
if (isset($_GET['delete_user_id'])) {
    $delete_user_id = $_GET['delete_user_id'];

    // Prevent admin from deleting their own account
    if ($delete_user_id == $_SESSION['user_id']) {
        $error_message = "You cannot delete your own account.";
    } else {
        // Delete from merchants if exists
        $stmt_delete_merchant = $conn->prepare("DELETE FROM merchants WHERE user_id = ?");
        $stmt_delete_merchant->bind_param("i", $delete_user_id);
        $stmt_delete_merchant->execute();
        $stmt_delete_merchant->close();

        // Delete user (this will cascade to related tables if set up)
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $delete_user_id);
        if ($stmt->execute()) {
            $success_message = "User deleted successfully!";
        } else {
            $error_message = "Error deleting user: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle user status and role updates
if (isset($_GET['action']) && isset($_GET['user_id'])) {
    $action = $_GET['action'];
    $target_user_id = $_GET['user_id'];

    // Prevent admin from modifying their own account via this interface
    if ($target_user_id == $_SESSION['user_id']) {
        $error_message = "You cannot modify your own account through this interface.";
    } else {
        if ($action == 'approve_merchant') {
            // Update user role to merchant and status to active
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE user_id = ? AND role = 'merchant' AND status = 'pending_approval'");
            $stmt->bind_param("i", $target_user_id);
            if ($stmt->execute()) {
                // Update merchant approval status
                $stmt_merchant = $conn->prepare("UPDATE merchants SET approval_status = 'approved' WHERE user_id = ? AND approval_status = 'pending'");
                $stmt_merchant->bind_param("i", $target_user_id);
                $stmt_merchant->execute();
                $stmt_merchant->close();
                $success_message = "Merchant account approved successfully!";
            } else {
                $error_message = "Error approving merchant or merchant not found/status incorrect.";
            }
            $stmt->close();
        } elseif ($action == 'reject_merchant') {
            // Update user status to inactive or blocked based on policy for rejection
            $stmt = $conn->prepare("UPDATE users SET status = 'inactive' WHERE user_id = ? AND role = 'merchant' AND status = 'pending_approval'");
            $stmt->bind_param("i", $target_user_id);
            if ($stmt->execute()) {
                 // Update merchant approval status
                $stmt_merchant = $conn->prepare("UPDATE merchants SET approval_status = 'rejected' WHERE user_id = ? AND approval_status = 'pending'");
                $stmt_merchant->bind_param("i", $target_user_id);
                $stmt_merchant->execute();
                $stmt_merchant->close();
                $success_message = "Merchant account rejected.";
            } else {
                $error_message = "Error rejecting merchant or merchant not found/status incorrect.";
            }
            $stmt->close();
        } elseif ($action == 'block') {
            $stmt = $conn->prepare("UPDATE users SET status = 'blocked' WHERE user_id = ? AND status != 'blocked'");
            $stmt->bind_param("i", $target_user_id);
            if ($stmt->execute()) {
                $success_message = "User blocked successfully!";
            } else {
                $error_message = "Error blocking user.";
            }
            $stmt->close();
        } elseif ($action == 'unblock') {
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE user_id = ? AND status = 'blocked'");
            $stmt->bind_param("i", $target_user_id);
            if ($stmt->execute()) {
                $success_message = "User unblocked successfully!";
            } else {
                $error_message = "Error unblocking user.";
            }
            $stmt->close();
        } elseif ($action == 'change_role') {
            $new_role = $_GET['new_role']; // new_role should be 'customer' or 'admin'
            if (in_array($new_role, ['customer', 'admin'])) {
                 $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
                 $stmt->bind_param("si", $new_role, $target_user_id);
                 if ($stmt->execute()) {
                    // If changing from merchant to customer/admin, also remove from merchants table
                    if ($new_role !== 'merchant') {
                        $stmt_delete_merchant = $conn->prepare("DELETE FROM merchants WHERE user_id = ?");
                        $stmt_delete_merchant->bind_param("i", $target_user_id);
                        $stmt_delete_merchant->execute();
                        $stmt_delete_merchant->close();
                    }
                     $success_message = "User role updated to " . $new_role . " successfully!";
                 } else {
                     $error_message = "Error changing user role.";
                 }
                 $stmt->close();
            } else {
                $error_message = "Invalid role specified.";
            }
        }
    }
}

// Filtering options
$filter_role = isset($_GET['filter_role']) ? $_GET['filter_role'] : '';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';

$sql = "SELECT u.user_id, u.fullname, u.email, u.role, u.status, m.approval_status as merchant_approval FROM users u LEFT JOIN merchants m ON u.user_id = m.user_id WHERE 1=1";
$params = [];
$param_types = '';

if (!empty($filter_role)) {
    $sql .= " AND u.role = ?";
    $param_types .= 's';
    $params[] = $filter_role;
}

if (!empty($filter_status)) {
    $sql .= " AND u.status = ?";
    $param_types .= 's';
    $params[] = $filter_status;
}

$sql .= " ORDER BY u.registration_date DESC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

if (!empty($param_types)) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5">
        <h1 class="text-center mb-4">Manage Users</h1>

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
            <button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#addUserForm" aria-expanded="false" aria-controls="addUserForm">
                Add New User
            </button>
        </div>
        <div class="collapse mb-4" id="addUserForm">
            <div class="card card-body">
                <h5>Add New User</h5>
                <form action="index.php?page=manage_users" method="post">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="fullname" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="fullname" name="fullname" required>
                        </div>
                        <div class="col-md-4">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="col-md-4">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="col-md-4">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="customer">Customer</option>
                                <option value="merchant">Merchant</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <form action="index.php" method="GET" class="mb-4 p-4 border rounded shadow-sm bg-light">
            <input type="hidden" name="page" value="manage_users">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="filter_role" class="form-label">Filter by Role</label>
                    <select class="form-select" id="filter_role" name="filter_role">
                        <option value="">All Roles</option>
                        <option value="customer" <?php echo ($filter_role == 'customer') ? 'selected' : ''; ?>>Customer</option>
                        <option value="merchant" <?php echo ($filter_role == 'merchant') ? 'selected' : ''; ?>>Merchant</option>
                        <option value="admin" <?php echo ($filter_role == 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter_status" class="form-label">Filter by Status</label>
                    <select class="form-select" id="filter_status" name="filter_status">
                        <option value="">All Statuses</option>
                        <option value="active" <?php echo ($filter_status == 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($filter_status == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        <option value="pending_approval" <?php echo ($filter_status == 'pending_approval') ? 'selected' : ''; ?>>Pending Approval</option>
                        <option value="blocked" <?php echo ($filter_status == 'blocked') ? 'selected' : ''; ?>>Blocked</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </div>
        </form>

        <?php if (count($users) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Merchant Approval</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['user_id']); ?></td>
                                <td><?php echo htmlspecialchars($user['fullname']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars(ucfirst($user['role'])); ?></span></td>
                                <td><span class="badge bg-<?php
                                    if ($user['status'] == 'active') echo 'success';
                                    elseif ($user['status'] == 'pending_approval') echo 'warning';
                                    elseif ($user['status'] == 'blocked') echo 'danger';
                                    else echo 'info';
                                ?>"><?php echo htmlspecialchars(ucfirst($user['status'])); ?></span></td>
                                <td>
                                    <?php if ($user['role'] == 'merchant'): ?>
                                        <span class="badge bg-<?php
                                            if ($user['merchant_approval'] == 'approved') echo 'success';
                                            elseif ($user['merchant_approval'] == 'pending') echo 'warning';
                                            else echo 'danger';
                                        ?>">
                                            <?php echo htmlspecialchars(ucfirst($user['merchant_approval'])); ?>
                                        </span>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['user_id'] != $_SESSION['user_id']): // Prevent admin from acting on self ?>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#editUserModal" data-user-id="<?php echo $user['user_id']; ?>" data-fullname="<?php echo htmlspecialchars($user['fullname']); ?>" data-email="<?php echo htmlspecialchars($user['email']); ?>" data-role="<?php echo $user['role']; ?>" data-status="<?php echo $user['status']; ?>">Edit</button>
                                            <a href="index.php?page=manage_users&delete_user_id=<?php echo $user['user_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                                            <?php if ($user['role'] == 'merchant' && $user['merchant_approval'] == 'pending'): ?>
                                                <a href="index.php?page=manage_users&action=approve_merchant&user_id=<?php echo $user['user_id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Approve this merchant?');">Approve</a>
                                                <a href="index.php?page=manage_users&action=reject_merchant&user_id=<?php echo $user['user_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject this merchant?');">Reject</a>
                                            <?php endif; ?>

                                            <?php if ($user['status'] == 'active' || $user['status'] == 'inactive' || $user['status'] == 'pending_approval'): ?>
                                                <a href="index.php?page=manage_users&action=block&user_id=<?php echo $user['user_id']; ?>" class="btn btn-warning btn-sm">Block</a>
                                            <?php elseif ($user['status'] == 'blocked'): ?>
                                                <a href="index.php?page=manage_users&action=unblock&user_id=<?php echo $user['user_id']; ?>" class="btn btn-success btn-sm">Unblock</a>
                                            <?php endif; ?>

                                            <?php if ($user['role'] != 'admin'): ?>
                                                <a href="index.php?page=manage_users&action=change_role&new_role=admin&user_id=<?php echo $user['user_id']; ?>" class="btn btn-secondary btn-sm" onclick="return confirm('Make this user an Admin?');">Make Admin</a>
                                            <?php endif; ?>
                                            <?php if ($user['role'] != 'customer'): ?>
                                                <a href="index.php?page=manage_users&action=change_role&new_role=customer&user_id=<?php echo $user['user_id']; ?>" class="btn btn-secondary btn-sm" onclick="return confirm('Make this user a Customer?');">Make Customer</a>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Your Account</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                No users found matching your criteria.
            </div>
        <?php endif; ?>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-auto">
        <div class="container">
            <p>&copy; 2025 Car Rental Management System. All rights reserved.</p>
        </div>
    </footer>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="index.php?page=manage_users" method="post">
                    <div class="modal-body">
                        <input type="hidden" id="edit_user_id" name="edit_user_id">
                        <div class="mb-3">
                            <label for="edit_fullname" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="edit_fullname" name="edit_fullname" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="edit_email" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_role" class="form-label">Role</label>
                            <select class="form-select" id="edit_role" name="edit_role" required>
                                <option value="customer">Customer</option>
                                <option value="merchant">Merchant</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-select" id="edit_status" name="edit_status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="pending_approval">Pending Approval</option>
                                <option value="blocked">Blocked</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_user" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
    <script>
        // Populate edit modal with user data
        var editUserModal = document.getElementById('editUserModal');
        editUserModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var userId = button.getAttribute('data-user-id');
            var fullname = button.getAttribute('data-fullname');
            var email = button.getAttribute('data-email');
            var role = button.getAttribute('data-role');
            var status = button.getAttribute('data-status');

            document.getElementById('edit_user_id').value = userId;
            document.getElementById('edit_fullname').value = fullname;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_role').value = role;
            document.getElementById('edit_status').value = status;
        });
    </script>
</body>
</html>

