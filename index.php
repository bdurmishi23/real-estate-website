<?php
session_start();
require_once __DIR__ . '/includes/db.php';

$agents = [];
$stmt = $conn->prepare("SELECT user_id, first_name, last_name, phone, email, bio, profile_pic FROM users WHERE role = 'seller'");
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $agents[] = $row;
}

$activeProperties = [];
$stmt = $conn->prepare("SELECT * FROM properties WHERE status = 'active' ORDER BY created_at DESC LIMIT 3");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $activeProperties[] = $row;
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Belvoir Realty | Luxury Properties</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css">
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
        }

        .navbar {
            background-color: var(--black);
            padding: 15px 0;
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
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
            height: 70vh;
            background: linear-gradient(rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.1)),
            url('assets/images/homepage.jpg');
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .hero-content {
            text-align: center;
            width: 80%;
            z-index: 10;
        }

        .hero-title {
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .hero-title span {
            display: block;
        }

        .hero-title .regular {
            font-size: 2.5rem;
            color: var(--white);
        }

        .hero-title .highlight {
            font-size: 3.5rem;
            background: linear-gradient(to right, var(--gold), var(--light-gold));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin: 10px 0;
        }

        .search-box {
            background-color: rgba(102, 102, 102, 0.8);
            border-radius: 12px;
            padding: 20px;
            margin-top: 40px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .search-input {
            position: relative;
            flex-grow: 1;
        }

        .search-input input {
            width: 100%;
            padding: 15px 20px 15px 45px;
            border-radius: 8px;
            border: none;
            background-color: rgba(255, 255, 255, 0.9);
        }

        .search-input i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        .search-btn {
            background-color: var(--gold);
            color: var(--black);
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .search-btn:hover {
            background-color: var(--light-gold);
            transform: translateY(-2px);
        }

        .category-section {
            position: relative;
            background-color: var(--white);
            color: var(--black);
            padding: 120px 0 80px;
            margin-top: -100px;
            z-index: 100;
        }

        .category-section::before {
            content: '';
            position: absolute;
            top: -100px;
            left: 0;
            right: 0;
            height: 200px;
            background: var(--white);
            transform: skewY(-3deg);
            z-index: -1;
        }

        .category-title {
            text-align: center;
            margin-bottom: 50px;
            color: var(--black);
        }

        .category-title h2 {
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .category-title p {
            color: var(--gray);
        }

        .category-tile {
            background-color: var(--white);
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            height: 100%;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .category-tile:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }

        .category-icon {
            font-size: 2.5rem;
            color: var(--gold);
            margin-bottom: 20px;
        }

        .category-tile h3 {
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 15px;
            letter-spacing: 1px;
        }

        .category-tile p {
            color: var(--gray);
        }

        .listed-properties {
            background-color: var(--section-bg);
            padding: 100px 0;
            position: relative;
        }

        .section-header {
            position: relative;
            margin-bottom: 60px;
        }

        .section-title {
            font-weight: 800;
            font-size: 2.5rem;
            position: relative;
            display: inline-block;
            padding-left: 20px;
        }

        .section-title::before {
            content: '';
            position: absolute;
            left: 0;
            top: 5px;
            bottom: 5px;
            width: 4px;
            background-color: var(--gold);
        }

        .section-subtitle {
            color: var(--gray);
            margin-top: 15px;
        }

        .property-card {
            background-color: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            height: 100%;
        }

        .property-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .property-image {
            height: 220px;
            width: 100%;
            object-fit: cover;
        }

        .property-details {
            padding: 25px;
        }

        .property-id {
            color: var(--gold);
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .property-title {
            font-weight: 700;
            font-size: 1.2rem;
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .property-location {
            color: var(--gray);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }

        .property-location i {
            margin-right: 8px;
            color: var(--gold);
        }

        .property-features {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .feature-badge {
            background-color: #f5f5f5;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
        }

        .feature-badge i {
            margin-right: 5px;
            color: var(--gold);
            font-size: 0.7rem;
        }

        .property-price {
            margin-top: 15px;
        }

        .price-label {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .price-value {
            font-weight: 700;
            font-size: 1.3rem;
        }

        .view-count {
            position: absolute;
            top: 20px;
            right: 20px;
            display: flex;
            align-items: center;
            color: var(--gold);
            font-size: 0.9rem;
        }

        .view-count i {
            margin-right: 5px;
        }

        .view-all-btn {
            display: inline-block;
            margin-top: 40px;
            padding: 12px 30px;
            border: 2px solid var(--black);
            border-radius: 30px;
            color: var(--black);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .view-all-btn:hover {
            background-color: var(--black);
            color: var(--white);
        }

        .view-all-btn i {
            margin-left: 8px;
            transition: transform 0.3s ease;
        }

        .view-all-btn:hover i {
            transform: translateX(5px);
        }

        .swiper-pagination-bullet {
            background-color: var(--light-gray);
            opacity: 1;
            width: 10px;
            height: 10px;
        }

        .swiper-pagination-bullet-active {
            background-color: var(--gold);
            width: 30px;
            border-radius: 5px;
        }
        .footer {
            background-color: #000;
            color: #fff;
            padding: 60px 0 0;
            font-family: 'Montserrat', sans-serif;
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
            font-size: 28px;
            font-family: 'Montserrat', sans-serif;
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
        .text-gold {
            color: var(--gold);
        }
        .property-card .btn {
            font-size: 13px;
            padding: 6px 12px;
        }
        .property-card .btn-outline-dark:hover {
            background-color: var(--black);
            color: #fff;
        }
        .property-card .btn-outline-secondary:hover {
            background-color: var(--gold);
            color: #000;
        }

        .agent-btn {
            border-radius: 30px !important;
            padding: 8px 20px !important;
            font-weight: 600 !important;
            font-size: 13px !important;
            letter-spacing: 0.5px;
            transition: all 0.3s ease !important;
            border: 2px solid transparent !important;
        }

        .btn-view-listings {
            background-color: var(--gold) !important;
            color: var(--black) !important;
        }

        .btn-view-listings:hover {
            background-color: transparent !important;
            border-color: var(--gold) !important;
            color: var(--gold) !important;
        }

        .btn-read-reviews {
            background-color: transparent !important;
            border-color: var(--gold) !important;
            color: var(--gold) !important;
        }

        .btn-read-reviews:hover {
            background-color: var(--gold) !important;
            color: var(--black) !important;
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


        /* Responsive Adjustments */
        @media (max-width: 992px) {
            .hero-title .regular {
                font-size: 2rem;
            }

            .hero-title .highlight {
                font-size: 2.8rem;
            }

            .section-title {
                font-size: 2rem;
            }
        }

        @media (max-width: 768px) {
            .navbar-brand {
                font-size: 1.2rem;
            }

            .hero-title .regular {
                font-size: 1.8rem;
            }

            .hero-title .highlight {
                font-size: 2.2rem;
            }

            .search-box {
                flex-direction: column;
            }

            .search-input {
                margin-bottom: 15px;
            }

            .search-btn {
                width: 100%;
            }

            .category-section {
                padding: 80px 0 60px;
            }

            .category-section::before {
                top: -50px;
                height: 100px;
            }

            .section-title {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="#">Belvoir Realty</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="#properties-section">Properties</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#agents-section">Agents</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#about-footer">About</a>
                </li>
                <li class="nav-item">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php
                        require_once __DIR__ . '/includes/db.php';
                        $stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
                        $stmt->bind_param("i", $_SESSION['user_id']);
                        $stmt->execute();
                        $roleResult = $stmt->get_result()->fetch_assoc();
                        $role = $roleResult['role'] ?? 'buyer';

                        $userPage = ($role === 'buyer') ? 'buyerpage.php' : 'userpage.php';
                        ?>
                        <a href="<?= $userPage ?>" class="nav-link">
                            <i class="fas fa-user"></i>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="nav-link">
                            <i class="fas fa-user"></i>
                        </a>
                    <?php endif; ?>
                </li>


            </ul>
        </div>
    </div>
</nav>


<section class="hero-section">
    <div class="hero-content">
        <h1 class="hero-title">
            <span class="regular">Discover your</span>
            <span class="highlight">dream property</span>
        </h1>


    </div>
</section>

<section class="category-section">
    <div class="container">
        <div class="category-title">
            <h2>Explore Properties</h2>
            <p>Find your perfect home in our exclusive collection</p>
        </div>

        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="category-tile">
                    <div class="category-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <h3>VILLA</h3>
                    <p>Luxury homes with premium amenities and stunning views</p>
                </div>
            </div>

            <div class="col-md-4 mb-4">
                <div class="category-tile">
                    <div class="category-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <h3>APARTMENTS</h3>
                    <p>Modern living spaces in prime locations</p>
                </div>
            </div>

            <div class="col-md-4 mb-4">
                <div class="category-tile">
                    <div class="category-icon">
                        <i class="fas fa-tree"></i>
                    </div>
                    <h3>LANDS</h3>
                    <p>Prime land parcels for development or investment</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!--listed properties -->

<section id="properties-section" class="listed-properties">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Listed Properties</h2>
            <p class="section-subtitle">Explore endless opportunities for your dream home</p>
        </div>

        <div class="swiper propertySwiper">
            <div class="swiper-wrapper">
                <?php foreach ($activeProperties as $property): ?>
                    <div class="swiper-slide">
                        <div class="property-card">
                            <img src="<?= htmlspecialchars($property['main_image'] ?? 'assets/images/default-property.jpg') ?>"
                                 alt="<?= htmlspecialchars((string)($property['title'] ?? 'Property')) ?>"
                                 class="property-image">
                            <div class="property-details">
                                <div class="property-id">
                                    <?= strtoupper(substr($property['property_type'] ?? 'PROP', 0, 6)) . ($property['id'] ?? '000') ?>
                                </div>
                                <h3 class="property-title">
                                    <?= htmlspecialchars((string)($property['title'] ?? 'No Title')) ?>
                                </h3>
                                <div class="property-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span>
                                <?= htmlspecialchars((string)($property['city'] ?? '')) ?><?= isset($property['country']) ? ', ' . htmlspecialchars((string)$property['country']) : '' ?>
                            </span>
                                </div>
                                <div class="property-features">
                            <span class="feature-badge">
                                <i class="fas fa-ruler-combined"></i>
                                <?= htmlspecialchars((string)($property['sq_ft'] ?? 'N/A')) ?> m²
                            </span>
                                    <span class="feature-badge">
                                <i class="fas fa-bed"></i>
                                <?= htmlspecialchars((string)($property['bedrooms'] ?? '0')) ?> Beds
                            </span>
                                    <span class="feature-badge">
                                <i class="fas fa-home"></i>
                                <?= htmlspecialchars((string)ucfirst($property['property_type'] ?? 'Property')) ?>
                            </span>
                                </div>
                                <div class="property-price">
                                    <div class="price-label">Price</div>
                                    <div class="price-value">€<?= number_format((float)($property['price'] ?? 0), 0, '.', ',') ?></div>
                                </div>
                            </div>
                            <div class="view-count">
                                <i class="fas fa-eye"></i>
                                <span><?= htmlspecialchars((string)($property['view_count'] ?? rand(1, 15))) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination"></div>
        </div>


        <div class="text-center">
            <a href="property-details.php" class="view-all-btn">
                View All Properties
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>

    </div>

</section>
<!--agents section -->

<section id="agents-section" class="listed-properties" style="background-color: var(--white);">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Meet Our Agents</h2>
            <p class="section-subtitle">Connect with our experienced professionals</p>
        </div>
        <div class="row">
            <?php foreach ($agents as $agent): ?>
                <div class="col-md-4 mb-4">
                    <div class="property-card text-center p-4">
                        <img src="<?= htmlspecialchars(!empty($agent['profile_pic']) ? $agent['profile_pic'] : 'assets/images/profilepic.jpg') ?>"
                             alt="Agent Photo"
                             class="rounded-circle mb-3"
                             style="width: 120px; height: 120px; object-fit: cover;">

                        <h5 class="fw-bold"><?= htmlspecialchars($agent['first_name'] . ' ' . $agent['last_name']) ?></h5>
                        <p class="text-muted mb-1"><?= htmlspecialchars(!empty($agent['bio']) ? $agent['bio'] : 'Real Estate Expert') ?></p>

                        <p class="mb-2">
                            <?php if (!empty($agent['phone'])): ?>
                                <i class="fas fa-phone-alt me-2 text-gold"></i><?= htmlspecialchars($agent['phone']) ?><br>
                            <?php endif; ?>
                            <i class="fas fa-envelope me-2 text-gold"></i><?= htmlspecialchars($agent['email']) ?>
                        </p>

                        <p class="text-muted">Verified Agent</p>
                        <div class="agent-actions mt-3">
                            <a href="javascript:void(0);"
                               class="btn agent-btn btn-view-listings me-2"
                               data-seller-id="<?= $agent['user_id'] ?>"
                               onclick="openSellerListings(this)">
                                <i class="fas fa-home me-1"></i> View Listings
                            </a>


                            <a href="javascript:void(0);"
                               class="btn agent-btn btn-read-reviews"
                               onclick="loadReviews(<?= $agent['user_id'] ?>)">
                                <i class="fas fa-star me-1"></i> Read Reviews
                            </a>

                        </div>                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>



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

<script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
<script>
    const CSRF_TOKEN = "<?= \App\Csrf::token() ?>";
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();

                const targetId = this.getAttribute('href');
                if (targetId === '#') return;

                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    targetElement.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate__animated', 'animate__fadeInUp');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.category-tile').forEach(tile => {
            observer.observe(tile);
        });

        //search functionality
        const searchBtn = document.querySelector('.search-btn');
        searchBtn.addEventListener('click', function() {
            const searchInput = document.querySelector('.search-input input');
            alert('Searching for: ' + searchInput.value);
        });

        const swiper = new Swiper('.propertySwiper', {
            slidesPerView: 1,
            spaceBetween: 30,
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            breakpoints: {
                768: {
                    slidesPerView: 2,
                },
                992: {
                    slidesPerView: 3,
                }
            }
        });
    });
    function openSellerListings(button) {
        const sellerId = button.getAttribute('data-seller-id');
        const modalBody = document.getElementById('sellerListingsContent');
        const modal = new bootstrap.Modal(document.getElementById('sellerListingsModal'));

        modalBody.innerHTML = "<p class='text-center'>Loading listings...</p>";
        modal.show();

        //sellerlistings
        fetch(`get_seller_listings.php?seller_id=${sellerId}`)
            .then(res => res.text())
            .then(data => {
                modalBody.innerHTML = data;
            })
            .catch(err => {
                modalBody.innerHTML = "<p class='text-danger text-center'>Failed to load listings.</p>";
            });
    }

    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();

            const targetId = this.getAttribute('href');
            if (targetId === '#') return;

            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;

            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
    function loadReviews(sellerId) {
        const modal = new bootstrap.Modal(document.getElementById('reviewModal'));
        const body = document.getElementById('reviewModalBody');
        const footer = document.getElementById('reviewModalFooter');

        body.innerHTML = "<p class='text-center'>Loading reviews...</p>";
        footer.style.display = 'none';

        fetch('get_reviews.php?seller_id=' + sellerId)
            .then(res => res.json())
            .then(data => {
                body.innerHTML = data.html;
                if (data.canReview) {
                    footer.style.display = 'flex';
                    document.getElementById('reviewSellerId').value = sellerId;
                }
                modal.show();
            })
            .catch(() => {
                body.innerHTML = "<p class='text-danger text-center'>Failed to load reviews.</p>";
            });
    }
    function deleteReview(reviewId, sellerId) {
        if (!confirm("Are you sure you want to delete your review?")) return;

        fetch('delete_review.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `review_id=${encodeURIComponent(reviewId)}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
        })
            .then(res => res.text())
            .then(result => {
                if (result.trim() === 'success') {
                    loadReviews(sellerId); // refresh review list
                } else {
                    alert("Error deleting review: " + result);
                }
            })
            .catch(() => alert("Request failed. Try again."));
    }

    document.getElementById('reviewForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('csrf_token', CSRF_TOKEN);

        fetch('submit_review.php', {
            method: 'POST',
            body: formData
        })
            .then(res => res.text())
            .then(result => {
                if (result.trim() === 'success') {
                    alert("Review submitted successfully.");
                    bootstrap.Modal.getInstance(document.getElementById('writeReviewModal')).hide();
                    loadReviews(formData.get('seller_id'));
                } else {
                    alert("Error: " + result);
                }
            })
            .catch(() => alert("Request failed. Try again."));
    });

</script>
<div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buyer Reviews</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body" id="reviewModalBody">
                <p class="text-center">Loading reviews...</p>
            </div>

            <div class="modal-footer" id="reviewModalFooter" style="display: none;">
                <button class="btn btn-primary" data-bs-target="#writeReviewModal" data-bs-toggle="modal" data-bs-dismiss="modal">
                    <i class="fas fa-pen"></i> Write a Review
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="writeReviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="reviewForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Write a Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="seller_id" id="reviewSellerId">
                <div class="mb-3">
                    <label for="rating" class="form-label">Rating (1–5):</label>
                    <select name="rating" id="rating" class="form-select" required>
                        <option value="" selected disabled>Select rating</option>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>"><?= $i ?> ★</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="comment" class="form-label">Comment:</label>
                    <textarea name="comment" id="comment" class="form-control" rows="4" required></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Submit Review</button>
            </div>
        </form>
    </div>
</div>

<!-- Seller Listings Modal -->
<div class="modal fade" id="sellerListingsModal" tabindex="-1" aria-labelledby="sellerListingsLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sellerListingsLabel">Agent Listings</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="sellerListingsContent">
                <p class="text-center">Loading listings...</p>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
