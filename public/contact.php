<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container my-5 animate-fade-in">
        <h1 class="text-center mb-4 display-4 text-light">Connect with Our Team</h1>
        <div class="row">
            <div class="col-lg-8 mx-auto text-center">
                <p class="lead animate-slide-up">Have a question, feedback, or need assistance? Our dedicated support team is here to help you around the clock.</p>
            </div>
        </div>

        <div class="row mt-4 justify-content-center">
            <div class="col-lg-8">
                <div class="card p-4 shadow-lg animate-zoom-in">
                    <div class="card-body">
                        <h5 class="card-title text-center text-accent mb-4">Send Us a Message</h5>
                        <form>
                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <input type="email" class="form-control" id="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="subject" class="form-label">Subject</label>
                                <input type="text" class="form-control" id="subject">
                            </div>
                            <div class="mb-3">
                                <label for="message" class="form-label">Message</label>
                                <textarea class="form-control" id="message" rows="5" required></textarea>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">Submit Message</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row text-center mt-5">
            <div class="col-md-6 mb-4 animate-slide-left">
                <div class="card h-100 p-3">
                    <div class="card-body">
                        <h5 class="card-title">Our Virtual Hub</h5>
                        <p class="card-text">123 Quantum Drive, Cyber City, Futureland</p>
                        <p class="card-text">Email: <a href="mailto:info@carrental.com" class="text-accent">info@carrental.com</a></p>
                        <p class="card-text">Phone: <a href="tel:+1234567890" class="text-accent">+123 456 7890</a></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4 animate-slide-right">
                <div class="card h-100 p-3">
                    <div class="card-body">
                        <h5 class="card-title">24/7 Global Support</h5>
                        <p class="card-text">Our dedicated support team is available round the clock to assist you with any queries or issues.</p>
                        <p class="card-text"><a href="#" class="btn btn-sm btn-outline-primary mt-2">Start Live Chat</a></p>
                    </div>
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
    <script src="js/script.js"></script>
</body>
</html>
