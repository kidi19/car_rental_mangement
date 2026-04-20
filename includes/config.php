<?php

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Default for XAMPP
define('DB_PASSWORD', '');     // Default for XAMPP
define('DB_NAME', 'car_rental_db');

// Define the base URL for the application
// IMPORTANT: Adjust this to your actual project URL
// If your project is at http://localhost/car_rental_management/public/
// then set it to '/car_rental_management/public/'
// If your project is directly under htdocs, e.g., http://localhost/public/
// then set it to '/public/'
define('BASE_URL', '/car_rental_management/public/');

// Attempt to connect to MySQL database
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>