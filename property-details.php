<?php
session_start();
include __DIR__ . '/includes/db.php';

use App\Csrf;
use App\Models\PropertyModel;
use App\Models\SavedPropertyModel;

//properties from database - filtered by search query if one was submitted
$propertyModel = new PropertyModel($conn);
$search_query = trim($_GET['q'] ?? '');
$properties = $search_query !== ''
    ? $propertyModel->search($search_query)
    : $propertyModel->activeListings(12);

// which of these are already saved by the current user, so the Save button
// starts in the right state instead of only finding out after a click
$saved_property_ids = isset($_SESSION['user_id'])
    ? (new SavedPropertyModel($conn))->savedPropertyIds((int) $_SESSION['user_id'])
    : [];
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

    <style>
        :root {
            --black: #0b0b0c;
            --charcoal: #17171a;
            --gold: #C4B17D;
            --light-gold: #E3D6AE;
            --gold-deep: #a8925a;
            --white: #FFFFFF;
            --off-white: #FAF9F6;
            --gray: #6b6b6b;
            --gray-dark: #3d3d3d;
            --light-gray: #9a9a9a;
            --line: rgba(11, 11, 12, 0.08);
            --section-bg: #F7F5F1;
            --shadow-sm: 0 4px 14px rgba(11, 11, 12, 0.06);
            --shadow-md: 0 12px 32px rgba(11, 11, 12, 0.10);
            --shadow-lg: 0 24px 56px rgba(11, 11, 12, 0.16);
            --shadow-gold: 0 16px 36px rgba(196, 177, 125, 0.35);
            --radius-sm: 10px;
            --radius-md: 18px;
            --radius-lg: 28px;
            --ease: cubic-bezier(.22, 1, .36, 1);
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            color: var(--black);
            overflow-x: hidden;
            background-color: var(--section-bg);
        }

        img {
            max-width: 100%;
        }

        /* ===== Navbar ===== */
        .navbar {
            background: linear-gradient(180deg, var(--black) 0%, var(--charcoal) 100%);
            box-shadow: var(--shadow-md);
            padding: 16px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            color: var(--gold);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-size: clamp(1.1rem, 1.5vw, 1.4rem);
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
            transition: width 0.3s var(--ease);
        }

        .nav-link:hover::after {
            width: 100%;
        }

        /* ===== Hero ===== */
        .hero-section {
            position: relative;
            min-height: 66vh;
            background:
                linear-gradient(180deg, rgba(11,11,12,0.6) 0%, rgba(11,11,12,0.35) 45%, rgba(11,11,12,0.72) 100%),
                url('assets/images/homepage.jpg');
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 80px 20px 70px;
        }

        .hero-content {
            width: min(92%, 900px);
            text-align: center;
            color: var(--white);
            z-index: 2;
        }

        .hero-title {
            font-weight: 700;
            font-size: clamp(2.2rem, 5vw, 3.4rem);
            margin-bottom: 16px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.35);
        }

        .hero-subtitle {
            font-size: clamp(1rem, 1.6vw, 1.2rem);
            color: rgba(255, 255, 255, 0.88);
            margin-bottom: 34px;
            text-shadow: 0 1px 6px rgba(0, 0, 0, 0.3);
        }

        .hero-search-box {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            padding: 30px;
            max-width: 760px;
            margin: 0 auto;
            box-shadow: var(--shadow-lg);
        }

        .search-title {
            color: var(--black);
            font-weight: 700;
            margin-bottom: 18px;
            font-size: 1.3rem;
            text-align: left;
        }

        .search-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-input-wrap {
            flex-grow: 1;
            min-width: 220px;
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-input-wrap i {
            position: absolute;
            left: 18px;
            color: var(--gold-deep);
            font-size: 0.95rem;
            pointer-events: none;
        }

        .search-input {
            width: 100%;
            padding: 15px 18px 15px 46px;
            border: 1.5px solid var(--line);
            border-radius: 50px;
            font-size: 0.98rem;
            font-family: inherit;
            background: var(--off-white);
            transition: border-color 0.25s var(--ease), box-shadow 0.25s var(--ease);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(196, 177, 125, 0.18);
            background: var(--white);
        }

        .search-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: linear-gradient(135deg, var(--light-gold), var(--gold) 55%, var(--gold-deep));
            color: var(--black);
            border: none;
            padding: 15px 32px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.98rem;
            cursor: pointer;
            transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease), filter 0.25s var(--ease);
            white-space: nowrap;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-gold);
            filter: brightness(1.04);
        }

        .search-btn:active {
            transform: translateY(0);
        }

        /* ===== Property listings ===== */
        .property-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 28px;
            margin: 0 auto 80px;
            max-width: 1280px;
            padding: 0 24px;
        }

        .property-card {
            background-color: var(--white);
            border-radius: var(--radius-md);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--line);
            transition: transform 0.4s var(--ease), box-shadow 0.4s var(--ease);
            display: flex;
            flex-direction: column;
        }

        .property-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-md);
        }

        .property-badge {
            position: absolute;
            top: 16px;
            left: 16px;
            background: linear-gradient(135deg, var(--light-gold), var(--gold-deep));
            color: var(--black);
            padding: 6px 16px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            box-shadow: var(--shadow-sm);
            z-index: 2;
        }

        .property-image-container {
            height: 230px;
            position: relative;
            overflow: hidden;
        }

        .property-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s var(--ease);
        }

        .property-card:hover .property-image {
            transform: scale(1.06);
        }

        .property-details {
            padding: 22px 24px 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .property-price {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--gold-deep);
            margin-bottom: 8px;
        }

        .property-title {
            font-weight: 700;
            font-size: 1.12rem;
            margin-bottom: 10px;
            line-height: 1.35;
        }

        .property-address {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
        }

        .property-address i {
            margin-right: 8px;
            color: var(--gold-deep);
        }

        .property-features {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            color: var(--gray-dark);
            background: var(--off-white);
            border: 1px solid var(--line);
            padding: 6px 12px;
            border-radius: 50px;
        }

        .feature i {
            color: var(--gold-deep);
            font-size: 0.72rem;
        }

        .property-actions {
            display: flex;
            gap: 10px;
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px dashed var(--line);
        }

        .action-btn {
            flex: 1;
            padding: 11px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s var(--ease);
            text-align: center;
            white-space: nowrap;
        }

        .action-btn-primary {
            background: linear-gradient(135deg, var(--light-gold), var(--gold) 55%, var(--gold-deep));
            color: var(--black);
            border: none;
        }

        .action-btn-primary:hover {
            filter: brightness(1.05);
            box-shadow: var(--shadow-gold);
        }

        .action-btn-outline {
            background-color: transparent;
            border: 1px solid var(--line);
            color: var(--gray-dark);
        }

        .action-btn-outline:hover {
            background-color: var(--black);
            border-color: var(--black);
            color: var(--white);
        }

        .action-btn:disabled {
            opacity: 0.65;
            cursor: default;
        }

        .section-title-container {
            text-align: center;
            margin: 64px auto 44px;
            padding: 0 20px;
        }

        .section-title {
            font-weight: 700;
            font-size: 2.3rem;
            position: relative;
            display: inline-block;
            margin-bottom: 16px;
        }

        .section-title:after {
            content: '';
            position: absolute;
            width: 56px;
            height: 3px;
            background: linear-gradient(90deg, var(--light-gold), var(--gold-deep));
            border-radius: 3px;
            bottom: -12px;
            left: 50%;
            transform: translateX(-50%);
        }

        .section-subtitle {
            color: var(--gray);
            font-size: 1.05rem;
            max-width: 700px;
            margin: 0 auto;
        }

        .clear-search-link {
            color: var(--gold-deep);
            font-weight: 600;
            text-decoration: none;
        }

        .clear-search-link:hover {
            text-decoration: underline;
        }

        .no-results {
            text-align: center;
            padding: 70px 20px;
            grid-column: 1 / -1;
            background: var(--white);
            border-radius: var(--radius-md);
            border: 1px solid var(--line);
        }

        .no-results i {
            width: 72px;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border-radius: 50%;
            font-size: 1.8rem;
            color: var(--gold-deep);
            background: linear-gradient(135deg, var(--light-gold), rgba(196,177,125,0.15));
        }

        .no-results h3 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .no-results p {
            color: var(--gray);
        }

        /* ===== Footer ===== */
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

        #about-footer {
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
            .search-form {
                flex-direction: column;
            }

            .search-input-wrap, .search-btn {
                width: 100%;
            }
        }

        @media (max-width: 768px) {
            .hero-section {
                min-height: 60vh;
                padding: 100px 16px 50px;
            }

            .section-title {
                font-size: 1.8rem;
            }

            .property-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .hero-search-box {
                padding: 20px;
            }

            .search-title {
                font-size: 1.1rem;
            }
        }

        /* ===== Toast notifications ===== */
        #toastContainer {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 3000;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: none;
        }

        .app-toast {
            display: flex;
            align-items: center;
            gap: 12px;
            background: var(--white);
            border-radius: 14px;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--line);
            padding: 14px 18px;
            min-width: 260px;
            max-width: 360px;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--gray-dark);
            transform: translateX(120%);
            opacity: 0;
            transition: transform 0.35s var(--ease), opacity 0.35s var(--ease);
            pointer-events: auto;
        }

        .app-toast.show {
            transform: translateX(0);
            opacity: 1;
        }

        .app-toast i {
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .app-toast-success {
            border-left: 3px solid #1e7a46;
        }

        .app-toast-success i {
            color: #1e7a46;
        }

        .app-toast-error {
            border-left: 3px solid #b3261e;
        }

        .app-toast-error i {
            color: #b3261e;
        }

        .app-toast-info {
            border-left: 3px solid var(--gold-deep);
        }

        .app-toast-info i {
            color: var(--gold-deep);
        }
    </style>
</head>
<body>
<div id="toastContainer"></div>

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
                        $role = (new \App\Models\UserModel($conn))->role((int) $_SESSION['user_id']);

                        if ($role === 'buyer') {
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
    <div class="hero-content">
        <h1 class="hero-title">Live Exceptionally.</h1>
        <p class="hero-subtitle">From cozy apartments to luxury estates—find your place in the world.</p>

        <div class="hero-search-box">
            <h3 class="search-title">Find Your Property</h3>
            <form class="search-form" action="property-details.php" method="GET">
                <div class="search-input-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" class="search-input" placeholder="Search by location, property type..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i>Search
                </button>
            </form>
        </div>
    </div>
</section>

<!--property listings -->
<div class="section-title-container">
    <?php if ($search_query !== ''): ?>
        <h2 class="section-title">Search Results</h2>
        <p class="section-subtitle">
            <?php echo count($properties); ?> propert<?php echo count($properties) === 1 ? 'y' : 'ies'; ?> matching "<?php echo htmlspecialchars($search_query); ?>" —
            <a href="property-details.php" class="clear-search-link">Clear search</a>
        </p>
    <?php else: ?>
        <h2 class="section-title">Featured Properties</h2>
        <p class="section-subtitle">Explore our curated selection of luxury homes and estates</p>
    <?php endif; ?>
</div>

<div class="property-grid">
    <?php if (empty($properties)): ?>
        <div class="no-results">
            <i class="fas fa-magnifying-glass"></i>
            <h3>No properties found</h3>
            <p>Try a different location, property type, or <a href="property-details.php" class="clear-search-link">browse all listings</a>.</p>
        </div>
    <?php endif; ?>
    <?php foreach($properties as $property): ?>
        <?php $isSaved = in_array((int) $property['property_id'], $saved_property_ids, true); ?>
        <div class="property-card">
            <div class="property-image-container">
                <span class="property-badge"><?php echo htmlspecialchars($property['transaction_type']); ?></span>
                <img src="<?php echo htmlspecialchars($property['main_image'] ?? 'assets/images/default-property.jpg'); ?>"
                     alt="<?php echo htmlspecialchars($property['title']); ?>"
                     class="property-image">
            </div>
            <div class="property-details">
                <div class="property-price">€<?php echo number_format($property['price']); ?></div>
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
                <div class="property-actions">
                    <button class="action-btn <?= $isSaved ? 'action-btn-primary saved' : 'action-btn-outline' ?> save-btn" data-property-id="<?= $property['property_id'] ?>">
                        <i class="fas fa-heart"></i> <?= $isSaved ? 'Saved' : 'Save' ?>
                    </button>

                    <a href="javascript:void(0);" style="text-decoration: none;" class="action-btn action-btn-primary" onclick="openPropertyModal(<?= $property['property_id'] ?>)">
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

    // toast notifications, replaces alert()
    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `app-toast app-toast-${type}`;

        const icons = { success: 'fa-circle-check', error: 'fa-circle-exclamation', info: 'fa-heart' };
        const icon = document.createElement('i');
        icon.className = `fas ${icons[type] || icons.success}`;
        const text = document.createElement('span');
        text.textContent = message;

        toast.appendChild(icon);
        toast.appendChild(text);
        container.appendChild(toast);

        requestAnimationFrame(() => toast.classList.add('show'));

        setTimeout(() => {
            toast.classList.remove('show');
            toast.addEventListener('transitionend', () => toast.remove(), { once: true });
        }, 3000);
    }

    document.addEventListener('DOMContentLoaded', function() {
        // close the mobile menu when tapping a link inside it or anywhere outside it
        const navbarCollapse = document.getElementById('navbarNav');
        const navbarToggler = document.querySelector('.navbar-toggler');

        function closeNavbarCollapse() {
            if (navbarCollapse.classList.contains('show')) {
                bootstrap.Collapse.getOrCreateInstance(navbarCollapse).hide();
            }
        }

        navbarCollapse.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', closeNavbarCollapse);
        });

        document.addEventListener('click', function (e) {
            if (!navbarCollapse.contains(e.target) && !navbarToggler.contains(e.target)) {
                closeNavbarCollapse();
            }
        });
    });

    function setSaveButtonState(button, saved) {
        button.classList.toggle('saved', saved);
        button.classList.toggle('action-btn-primary', saved);
        button.classList.toggle('action-btn-outline', !saved);
        button.innerHTML = `<i class="fas fa-heart"></i> ${saved ? 'Saved' : 'Save'}`;
    }

    document.querySelectorAll('.save-btn').forEach(button => {
        button.addEventListener('click', function () {
            const propertyId = this.dataset.propertyId;
            const wasSaved = this.classList.contains('saved');
            const endpoint = wasSaved ? 'remove_saved_property.php' : 'save_property.php';

            this.disabled = true;

            fetch(endpoint, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'property_id=' + encodeURIComponent(propertyId) + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
            })
                .then(response => response.text())
                .then(data => {
                    data = data.trim();
                    this.disabled = false;

                    if (data === 'login') {
                        window.location.href = 'login.php';
                    } else if (data === 'success') {
                        setSaveButtonState(this, !wasSaved);
                        showToast(wasSaved ? 'Removed from saved homes.' : 'Property saved.', wasSaved ? 'info' : 'success');
                    } else if (data === 'already_saved' || data === 'not_found') {
                        // page's saved state was out of date (e.g. changed in another tab) -
                        // just sync the button instead of treating it as an error
                        setSaveButtonState(this, data === 'already_saved');
                    } else if (data === 'forbidden') {
                        showToast("Only buyers are allowed to save properties.", 'error');
                    } else {
                        showToast("Something went wrong. Please try again.", 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    this.disabled = false;
                    showToast("An error occurred while saving the property.", 'error');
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
                showToast("Failed to load property details.", 'error');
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
