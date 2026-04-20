<?php
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="<?php echo BASE_URL; ?>index.php?page=home">Car Rental</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="<?php echo BASE_URL; ?>index.php?page=home">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?php echo BASE_URL; ?>index.php?page=cars">Cars</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?php echo BASE_URL; ?>index.php?page=about">About</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?php echo BASE_URL; ?>index.php?page=contact">Contact</a>
        </li>
        <?php if (isset($_SESSION['user_id'])): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
              <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>customer/profile.php">Profile</a></li>
              <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'customer'): ?>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=customer_dashboard">Customer Dashboard</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=booking_history">My Bookings</a></li>
              <?php endif; ?>
              <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'merchant'): ?>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=merchant_dashboard">Merchant Dashboard</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=booking_requests">Booking Requests</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=active_rentals">Active Rentals</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=earnings_report">Earnings Report</a></li>
              <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=admin_dashboard">Admin Dashboard</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=manage_users">Manage Users</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=admin_manage_cars">Manage Cars</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=monitor_bookings_payments">Monitor Bookings & Payments</a></li>
                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>index.php?page=admin_reports">Reports & Analytics</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>logout.php">Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link" href="<?php echo BASE_URL; ?>index.php?page=login">Login</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="<?php echo BASE_URL; ?>index.php?page=register">Register</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

