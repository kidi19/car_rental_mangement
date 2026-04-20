<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

$page = isset($_GET['page']) ? $_GET['page'] : 'home';

// Basic routing
switch ($page) {
    case 'home':
        include __DIR__ . '/../public/home.php';
        break;
    case 'about':
        include __DIR__ . '/../public/about.php';
        break;
    case 'services':
        include __DIR__ . '/../public/services.php';
        break;
    case 'contact':
        include __DIR__ . '/../public/contact.php';
        break;
    case 'login':
        include __DIR__ . '/../public/login.php';
        break;
    case 'register':
        include __DIR__ . '/../public/register.php';
        break;
    case 'profile':
        include __DIR__ . '/../customer/profile.php';
        break;
    case 'cars':
        include __DIR__ . '/../customer/cars.php';
        break;
    case 'car_detail':
        include __DIR__ . '/../customer/car_detail.php';
        break;
    case 'book_car':
        include __DIR__ . '/../customer/book_car.php';
        break;
    case 'booking_history':
        include __DIR__ . '/../customer/booking_history.php';
        break;
    case 'merchant_dashboard':
        include __DIR__ . '/../merchant/dashboard.php';
        break;
    case 'add_car':
        include __DIR__ . '/../merchant/add_car.php';
        break;
    case 'manage_cars':
        include __DIR__ . '/../merchant/manage_cars.php';
        break;
    case 'edit_car':
        include __DIR__ . '/../merchant/edit_car.php';
        break;
    case 'booking_requests':
        include __DIR__ . '/../merchant/booking_requests.php';
        break;
    case 'active_rentals':
        include __DIR__ . '/../merchant/active_rentals.php';
        break;
    case 'make_payment':
        include __DIR__ . '/../customer/make_payment.php';
        break;
    case 'earnings_report':
        include __DIR__ . '/../merchant/earnings_report.php';
        break;
    case 'submit_review':
        include __DIR__ . '/../customer/submit_review.php';
        break;
    case 'customer_dashboard':
        include __DIR__ . '/../customer/dashboard.php';
        break;
    case 'admin_dashboard':
        include __DIR__ . '/../admin/dashboard.php';
        break;
    case 'manage_users':
        include __DIR__ . '/../admin/manage_users.php';
        break;
    case 'admin_manage_cars': // Renamed to avoid conflict with merchant manage_cars
        include __DIR__ . '/../admin/manage_cars.php';
        break;
    case 'admin_edit_car': // Renamed to avoid conflict with merchant edit_car
        include __DIR__ . '/../admin/edit_car.php';
        break;
    case 'monitor_bookings_payments':
        include __DIR__ . '/../admin/monitor_bookings_payments.php';
        break;
    case 'admin_reports':
        include __DIR__ . '/../admin/reports.php';
        break;
    // Add more cases for other public pages as needed
    default:
        include __DIR__ . '/../public/home.php'; // Default to home page
        break;
}

$conn->close();
?>

