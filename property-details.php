<?php
session_start();
include __DIR__ . '/includes/db.php';

use App\Csrf;

//properties from database
$properties = [];
$query = "SELECT * FROM properties WHERE status = 'active' ORDER BY created_at DESC LIMIT 12";
$result = $conn->query($query);
if ($result) {
    $properties = $result->fetch_all(MYSQLI_ASSOC);
}

$accountLink = '<a href="login.php" class="nav-link"><i class="fas fa-user"></i> Login</a>';

if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user) {
        $destination = $user['role'] === 'buyer' ? 'buyerpage.php' : 'userpage.php';
        $accountLink = '<a href="' . $destination . '" class="nav-link"><i class="fas fa-user"></i> Account</a>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luxury Properties | Belvoir Realty</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        :root {
            --black: #000000;
            --gold: #C4B17D;
            --light-gold: #D8C499;
            --white: #FFFFFF;
            --gray: #666666;
            --light-gray: #888888;
            --dark-overlay: rgba(0, 0, 0, 0.5);
            --section-bg: #FAFAFA;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            color: var(--black);
            overflow-x: hidden;
            background-color: var(--section-bg);
        }


        .navbar {
            background-color: var(--black);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            color: var(--gold);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 1.5rem;
        }

        .nav-link {
            color: var(--white);
            font-weight: 500;
            margin: 0 15px;
            position: relative;
        }

        .nav-link:hover {
            color: var(--gold);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -5px;
            left: 0;
            background-color: var(--gold);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .hero-section {
            position: relative;
            height: 60vh;
            overflow: hidden;
            margin-bottom: 100px;
        }

        .hero-image-container {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .hero-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            clip-path: polygon(0 0, 100% 0, 100% 80%, 0 100%);
        }

        .hero-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 80%;
            max-width: 1200px;
            text-align: center;
            color: var(--white);
            z-index: 2;
        }

        .hero-title {
            font-weight: 700;
            font-size: 3.5rem;
            margin-bottom: 20px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .hero-subtitle {
            font-size: 1.2rem;
            margin-bottom: 30px;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        }

        .hero-search-box {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            padding: 30px;
            max-width: 800px;
            margin: 0 auto;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .search-title {
            color: var(--black);
            font-weight: 600;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .search-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .search-input {
            flex-grow: 1;
            min-width: 200px;
            padding: 15px 20px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
        }

        .search-btn {
            background-color: var(--gold);
            color: var(--black);
            border: none;
            padding: 15px 30px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .search-btn:hover {
            background-color: var(--light-gold);
            transform: translateY(-2px);
        }

        .property-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin: 60px auto;
            max-width: 1200px;
            padding: 0 20px;
        }

        .property-card {
            background-color: var(--white);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .property-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .property-badge {
            position: absolute;
            top: 20px;
            left: 20px;
            background-color: var(--gold);
            color: var(--black);
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.8rem;
            z-index: 2;
        }

        .property-image-container {
            height: 250px;
            position: relative;
            overflow: hidden;
        }

        .property-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .property-card:hover .property-image {
            transform: scale(1.05);
        }

        .property-details {
            padding: 25px;
        }

        .property-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gold);
            margin-bottom: 10px;
        }

        .property-title {
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .property-address {
            color: var(--gray);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }

        .property-address i {
            margin-right: 8px;
            color: var(--gold);
        }

        .property-features {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .feature i {
            color: var(--gold);
        }

        .view-details-btn {
            display: block;
            text-align: center;
            background-color: var(--black);
            color: var(--white);
            padding: 12px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .view-details-btn:hover {
            background-color: var(--gold);
            color: var(--black);
        }

        .section-title-container {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-title {
            font-weight: 700;
            font-size: 2.5rem;
            position: relative;
            display: inline-block;
            margin-bottom: 15px;
        }

        .section-title:after {
            content: '';
            position: absolute;
            width: 50%;
            height: 3px;
            background-color: var(--gold);
            bottom: -10px;
            left: 25%;
        }

        .section-subtitle {
            color: var(--gray);
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
        }


        .social-links a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.1);
            color: var(--white);
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            background-color: var(--gold);
            color: var(--black);
        }

        .copyright {
            text-align: center;
            padding-top: 30px;
            margin-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--light-gray);
            font-size: 0.9rem;
        }


        .footer {
            background-color: #000;
            color: #fff;
            padding: 60px 0 0;
            font-family: 'Helvetica Neue', Arial, sans-serif;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
        }

        .brand-column {
            max-width: 250px;
        }

        .brand-name {
            color: #c4b17d;
            font-family: 'Montserrat', sans-serif;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 15px;
            letter-spacing: 1px;
        }

        .brand-tagline {
            color: #ccc;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .social-icons {
            display: flex;
            gap: 15px;
        }

        .social-icon {
            color: #c4b17d;
            font-size: 16px;
            width: 36px;
            height: 36px;
            border: 1px solid #c4b17d;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .social-icon:hover {
            background-color: #c4b17d;
            color: #000;
        }

        #about-footer {
            background-color: #000;
            color: #fff;
            padding: 60px 0 0;
            font-family: 'Montserrat', sans-serif;
        }
        .footer-column {
            margin-bottom: 30px;
        }

        .footer-title {
            color: #c4b17d;
            font-family: 'Montserrat', sans-serif;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-title::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 40px;
            height: 2px;
            background-color: #c4b17d;
        }

        .footer-links {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #ccc;
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .footer-links a:hover {
            color: #c4b17d;
            padding-left: 5px;
        }

        .newsletter-desc {
            color: #ccc;
            font-size: 14px;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .newsletter-form input {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 15px;
            border: 1px solid #333;
            background-color: #111;
            color: #fff;
            border-radius: 4px;
            font-size: 14px;
        }

        .newsletter-form input:focus {
            outline: none;
            border-color: #c4b17d;
        }

        .newsletter-form button {
            background-color: #c4b17d;
            color: #000;
            border: none;
            padding: 12px 25px;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .newsletter-form button:hover {
            background-color: #c4b17d;
        }

        .footer-bottom {
            border-top: 1px solid #333;
            padding: 20px 0;
            text-align: center;
            margin-top: 40px;
        }

        .footer-bottom p {
            color: #999;
            font-size: 13px;
            margin: 0;
        }
        .action-btn {
            padding: 8px 16px;
            border-radius:60px;
            font-size: 17px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .action-btn-primary {
            background-color: var(--gold);
            color: var(--white);
            border: none;
        }

        .action-btn-primary:hover {
            background-color: var(--light-gold);
        }

        .action-btn-outline {
            background-color: transparent;
            border: 1px solid var(--gold);
            color: var(--gold);
        }

        .action-btn-outline:hover {
            background-color: var(--gold);
            color: white;
        }


        @media (max-width: 768px) {
            .footer-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .brand-column {
                max-width: 100%;
            }

            .footer-column {
                margin-bottom: 0;
            }
        }

        @media (max-width: 992px) {
            .hero-title {
                font-size: 2.8rem;
            }

            .hero-subtitle {
                font-size: 1.1rem;
            }

            .search-form {
                flex-direction: column;
            }

            .search-input, .search-btn {
                width: 100%;
            }
        }

        .belvoir-logo {
            position: absolute;
            top: 30px;
            left: 30px;
            z-index: 10;
            color: #C4B17D !important;
            font-size: 1.2rem;
            text-decoration: none;
            cursor: pointer;
            display: flex;
            align-items: center;
        }

        .belvoir-logo i {
            font-size: 1.5rem;
        }

        @media (max-width: 768px) {
            .belvoir-logo {
                position: static;
                text-align: center;
                margin-bottom: 2rem;
                padding-top: 20px;
                width: 100%;
                justify-content: center;
            }
        }
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        @media (max-width: 768px) {
            .hero-section {
                height: 70vh;
            }

            .hero-image {
                clip-path: polygon(0 0, 100% 0, 100% 90%, 0 100%);
            }

            .hero-title {
                font-size: 2.2rem;
            }

            .section-title {
                font-size: 2rem;
            }

            .property-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .hero-section {
                height: 60vh;
                margin-bottom: 60px;
            }

            .hero-title {
                font-size: 1.8rem;
            }

            .hero-search-box {
                padding: 20px;
            }

            .search-title {
                font-size: 1.2rem;
            }
        }


    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-home" style="margin-right: 8px;"></i> BELVOIR REALTY
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="#about-footer">About</a>
                </li>
                <li class="nav-item">
                    <?php
                    if (isset($_SESSION['user_id'])) {
                        require_once __DIR__ . '/includes/db.php';

                        $user_id = (int)$_SESSION['user_id'];
                        $stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $user = $result->fetch_assoc();

                        if ($user && $user['role'] === 'buyer') {
                            echo '<a href="buyerpage.php" class="nav-link"><i class="fas fa-user"></i> Account</a>';
                        } else {
                            echo '<a href="userpage.php" class="nav-link"><i class="fas fa-user"></i> Account</a>';
                        }
                    } else {
                        echo '<a href="login.php" class="nav-link"><i class="fas fa-user"></i> Login</a>';
                    }
                    ?>
                </li>

            </ul>
        </div>
    </div>
</nav>

<section class="hero-section">
    <div class="hero-image-container">
        <img src="https://images.unsplash.com/photo-1605276374104-dee2a0ed3cd6?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80"
             alt="Luxury Properties" class="hero-image">
        <div class="hero-overlay"></div>
    </div>

    <div class="hero-content">
        <h1 class="hero-title">Live Exceptionally.</h1>
        <p class="hero-subtitle">From cozy apartments to luxury estates—find your place in the world.</p>


    </div>
</section>

<!--property listings -->
<div class="section-title-container">
    <h2 class="section-title">Featured Properties</h2>
    <p class="section-subtitle">Explore our curated selection of luxury homes and estates</p>
</div>

<div class="property-grid">
    <?php foreach($properties as $property): ?>
        <div class="property-card">
            <div class="property-image-container">
                <span class="property-badge"><?php echo htmlspecialchars($property['transaction_type']); ?></span>
                <img src="<?php echo htmlspecialchars($property['main_image'] ?? 'assets/images/default-property.jpg'); ?>"
                     alt="<?php echo htmlspecialchars($property['title']); ?>"
                     class="property-image">
            </div>
            <div class="property-details">
                <div class="property-price">$<?php echo number_format($property['price']); ?></div>
                <h3 class="property-title"><?php echo htmlspecialchars($property['title']); ?></h3>
                <div class="property-address">
                    <i class="fas fa-map-marker-alt"></i>
                    <span><?php echo htmlspecialchars($property['address']); ?></span>
                </div>
                <div class="property-features">
                    <span class="feature">
                        <i class="fas fa-bed"></i>
                        <?php echo htmlspecialchars($property['bedrooms']); ?> Beds
                    </span>
                    <span class="feature">
                        <i class="fas fa-bath"></i>
                        <?php echo htmlspecialchars($property['bathrooms']); ?> Baths
                    </span>
                    <span class="feature">
                        <i class="fas fa-ruler-combined"></i>
                        <?php echo htmlspecialchars($property['sq_ft']); ?> sqft
                    </span>
                </div>
                <div class="property-actions text-left mt-3">
                    <button class="action-btn action-btn-primary save-btn" data-property-id="<?= $property['property_id'] ?>">
                        <i class="fas fa-heart"></i> Save
                    </button>

                    <a href="#" style="text-decoration: none;" class="action-btn action-btn-primary" onclick="openPropertyModal(<?= $property['property_id'] ?>)">
                        <i class="fas fa-eye"></i> View Details
                    </a>
                </div>

            </div>
        </div>
    <?php endforeach; ?>
</div>


<footer id="about-footer">
    <div class="footer-container">
        <div class="footer-column brand-column">
            <h2 class="brand-name">Belvoir Realty</h2>
            <p class="brand-tagline">Crafting unforgettable travel experiences since 2015.</p>
            <div class="social-icons">
                <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
            </div>
        </div>

        <div class="footer-column">
            <h3 class="footer-title">Quick Links</h3>
            <ul class="footer-links">
                <li><a href="#">About Us</a></li>
                <li><a href="#">News & Articles</a></li>
                <li><a href="#">Our Team</a></li>
                <li><a href="#">Contact Us</a></li>
            </ul>
        </div>

        <div class="footer-column">
            <h3 class="footer-title">Support</h3>
            <ul class="footer-links">
                <li><a href="#">FAQ</a></li>
                <li><a href="#">Help Center</a></li>
                <li><a href="#">Feedback</a></li>
                <li><a href="#">Privacy Policy</a></li>
            </ul>
        </div>

        <div class="footer-column newsletter-column">
            <h3 class="footer-title">Newsletter</h3>
            <p class="newsletter-desc">Subscribe to get updates on exciting deals.</p>
            <form class="newsletter-form">
                <input type="email" placeholder="Your email" required>
                <button type="submit">Subscribe</button>
            </form>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; Designed and developed by Belina Durmishi.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const CSRF_TOKEN = "<?= \App\Csrf::token() ?>";

    document.addEventListener('DOMContentLoaded', function() {
        // hover effect
        document.querySelectorAll('.property-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                const img = this.querySelector('.property-image');
                img.style.transform = 'scale(1.05)';
            });

            card.addEventListener('mouseleave', function() {
                const img = this.querySelector('.property-image');
                img.style.transform = 'scale(1)';
            });
        });


        const searchForm = document.querySelector('.search-form');
        if (searchForm) {
            searchForm.addEventListener('submit', function(e) {
                e.preventDefault();

                alert('Search functionality would be implemented here');
            });
        }
    });
    document.querySelectorAll('.save-btn').forEach(button => {
        button.addEventListener('click', function () {
            const propertyId = this.dataset.propertyId;

            fetch('save_property.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'property_id=' + encodeURIComponent(propertyId) + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
            })
                .then(response => response.text())
                .then(data => {
                    data = data.trim();

                    if (data === 'login') {
                        window.location.href = 'login.php';
                    } else if (data === 'success') {
                        this.innerHTML = '<i class="fas fa-check-circle"></i> Saved';
                        this.classList.remove('btn-outline-dark');
                        this.classList.add('btn-success');
                        this.disabled = true;
                    } else if (data === 'already_saved') {
                        alert("This property is already saved to your list.");
                    } else if (data === 'forbidden') {
                        alert("Only buyers are allowed to save properties.");
                    } else {
                        alert("Something went wrong. Please try again.");
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("An error occurred while saving the property.");
                });
        });
    });

    function openPropertyModal(propertyId) {
        fetch('get-property-details.php?id=' + propertyId)
            .then(response => {
                if (!response.ok) throw new Error('Request failed');
                return response.text();
            })
            .then(html => {
                document.getElementById('property-modal-content').innerHTML = html;
                new bootstrap.Modal(document.getElementById('propertyModal')).show();
            })
            .catch(err => {
                console.error(err);
                alert("Failed to load property details.");
            });
    }
</script>
<div class="modal fade" id="propertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" id="property-modal-content">
            <!-- Loaded dynamically -->
        </div>
    </div>
</div>

</body>
</html>