<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <header class="hero-section text-white text-center d-flex align-items-center justify-content-center">
        <div class="container">
            <h1 class="display-3 animate-fade-in">Drive into Tomorrow</h1>
            <p class="lead animate-slide-up">Your journey, reimagined. Seamless car rentals at your fingertips.</p>
            <a href="index.php?page=cars" class="btn btn-primary btn-lg mt-3 animate-scale-up">Explore Our Fleet</a>
        </div>
    </header>

    <section class="container my-5 text-center">
        <h2 class="mb-4 animate-fade-in">Why Choose Our Future-Forward Rental Service?</h2>
        <div class="row justify-content-center">
            <div class="col-md-4 mb-4 animate-slide-left">
                <div class="card h-100 p-3">
                    <div class="card-body">
                        <img src="images/icons/futuristic_car.png" alt="Futuristic Car" class="img-fluid mb-3" style="max-height: 80px;">
                        <h5 class="card-title">Advanced Fleet</h5>
                        <p class="card-text">Access cutting-edge vehicles, from eco-friendly electric cars to high-performance models.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4 animate-fade-in">
                <div class="card h-100 p-3">
                    <div class="card-body">
                        <img src="images/icons/seamless_experience.png" alt="Seamless Experience" class="img-fluid mb-3" style="max-height: 80px;">
                        <h5 class="card-title">Seamless Experience</h5>
                        <p class="card-text">Effortless booking, payment, and management through our intuitive platform.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4 animate-slide-right">
                <div class="card h-100 p-3">
                    <div class="card-body">
                        <img src="images/icons/global_support.png" alt="Global Support" class="img-fluid mb-3" style="max-height: 80px;">
                        <h5 class="card-title">24/7 Quantum Support</h5>
                        <p class="card-text">Our AI-powered support is always on standby, ensuring peace of mind, anywhere, anytime.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="container-fluid bg-dark-card-bg py-5 text-center">
        <h2 class="text-light mb-4 animate-fade-in">How It Works</h2>
        <div class="row justify-content-center text-center text-color">
            <div class="col-md-3 mb-4 animate-zoom-in">
                <div class="card h-100 p-3">
                    <div class="card-body">
                        <div class="icon-circle mb-3 bg-primary text-white mx-auto d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; border-radius: 50%; font-size: 1.5rem;">1</div>
                        <h5 class="card-title">Find Your Ride</h5>
                        <p class="card-text">Browse our extensive fleet of futuristic vehicles by category, brand, or price.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4 animate-zoom-in delay-1">
                <div class="card h-100 p-3">
                    <div class="card-body">
                        <div class="icon-circle mb-3 bg-success text-white mx-auto d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; border-radius: 50%; font-size: 1.5rem;">2</div>
                        <h5 class="card-title">Book & Confirm</h5>
                        <p class="card-text">Select your dates, submit your booking request, and get quick merchant approval.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4 animate-zoom-in delay-2">
                <div class="card h-100 p-3">
                    <div class="card-body">
                        <div class="icon-circle mb-3 bg-info text-white mx-auto d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; border-radius: 50%; font-size: 1.5rem;">3</div>
                        <h5 class="card-title">Drive & Explore</h5>
                        <p class="card-text">Pick up your chosen vehicle and embark on your next great adventure.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-dark text-white text-center py-3 mt-auto">
        <div class="container">
            <p>&copy; 2025 Car Rental Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
