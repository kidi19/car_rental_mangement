# Car Rental Management System

This project is a comprehensive car rental management system developed using PHP, HTML, CSS/Bootstrap, JavaScript, and MySQL. It supports three main roles: Customer, Merchant (Renter), and Admin, each with distinct functionalities.

## Features

### Customer
- Account Management (Register, Login, Logout, Profile Update, Change Password)
- Car Browsing & Search (View, Search, Filter, Detailed Info)
- Booking Management (Select Dates, Request, View Status, Cancel, History)
- Payment (View Cost, Make Payment, View Status, Confirmation)
- Reviews & Feedback (Rate Cars, Submit Feedback, View Reviews)

### Merchant / Renter
- Account Management (Register, Login, Logout, Profile Update, Admin Approval)
- Car Management (Add, Upload Images, Set Price, Update, Remove/Deactivate, Mark Availability)
- Booking Management (View Requests, Approve/Reject, View Active, Mark Completed)
- Earnings & Reports (View Completed Bookings, Total Earnings, Payment History)

### Admin
- Authentication (Secure Login, Logout)
- User Management (View Users, Approve/Reject Merchants, Block/Unblock, Assign Roles)
- Car Management (View All, Approve Listings, Edit Details, Remove Inappropriate)
- Booking & Payment Monitoring (View All Bookings, Track Status, Monitor Payments, Handle Issues)
- Reports & Analytics (View Totals for Customers, Merchants, Bookings, Revenue, Generate Reports)

## Technologies Used
- **Backend:** PHP
- **Frontend:** HTML, CSS, JavaScript, Bootstrap
- **Database:** MySQL

## Project Structure
- `public/`: Publicly accessible files (e.g., `index.php`, `.htaccess`)
- `includes/`: Reusable PHP components (e.g., header, footer, database connection)
- `css/`: Stylesheets (Bootstrap integration, `style.css`)
- `js/`: JavaScript files (`script.js`)
- `images/`: Car images, user profile pictures, etc.
- `database/`: Database schema (`database.sql`)
- `admin/`: Admin panel files
- `merchant/`: Merchant-specific files
- `customer/`: Customer-specific files

## Setup Instructions

1.  **Clone the repository:**
    ```bash
    git clone [repository_url]
    ```
2.  **Set up your web server (XAMPP/WAMP/MAMP):**
    - Place the project in your web server's document root (e.g., `C:\xampp\htdocs\car_rental_management`).
3.  **Database Setup:**
    - Create a MySQL database (e.g., `car_rental_db`).
    - Import the `database.sql` file located in the `database/` folder to set up the tables.
4.  **Configure Database Connection:**
    - Edit `includes/config.php` with your database credentials.
5.  **Access the application:**
    - Open your browser and navigate to `http://localhost/car_rental_management/`.

## Contributing
(Optional: Add guidelines for contributions)

## License
(Optional: Add license information)

