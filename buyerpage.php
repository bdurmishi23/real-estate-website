<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];

//user data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: login.php?error=user_not_found");
    exit;
}


//saved properties
$stmt = $conn->prepare("
    SELECT p.*, s.saved_at
    FROM saved_properties s
    JOIN properties p ON s.property_id = p.property_id
    WHERE s.user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$saved_properties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


//purchases
$stmt = $conn->prepare("
    SELECT p.*, t.transaction_date, t.amount, t.transaction_type, t.status
    FROM user_transactions t
    JOIN properties p ON t.property_id = p.property_id
    WHERE t.user_id = ? AND t.transaction_type = 'purchase'
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$purchases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

//rentals
$stmt = $conn->prepare("
    SELECT p.*, t.transaction_id, t.transaction_date, t.amount, t.transaction_type, t.status
    FROM user_transactions t
    JOIN properties p ON t.property_id = p.property_id
    WHERE t.user_id = ? AND t.transaction_type = 'rental'
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$rentals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Belvoir Realty - User Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        :root {
            --black: #000000;
            --dark-black: #111111;
            --gold: #C4B17D;
            --light-gold: #887652;
            --white: #FFFFFF;
            --gray: #666666;
            --light-gray: #888888;
            --dark-overlay: rgba(0, 0, 0, 0.5);
            --section-bg: #FAFAFA;
            --border-radius: 8px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            outline: none !important;
        }

        body {
            background-color: var(--section-bg);
            color: var(--black);
            line-height: 1.6;
        }
        body, html {
            height: 100%;
            width: 100%;
            min-width: 320px;
        }
        .container {
            width: 100%;
            max-width: none;
            margin: 0 auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 280px 1fr 280px;
            gap: 24px;
            padding-top: 80px;
        }


        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            background-color: var(--dark-black);
            box-shadow: var(--box-shadow);
            z-index: 100;
            padding: 15px 0;
        }

        .header-container {
            width: 100%;
            max-width: 1800px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 18px;
            font-weight: 700;
            color: var(--white);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .logo span {
            color: var(--gold);
        }
        .logo span {
            color: var(--gold);
        }

        .logo i {
            font-size: 18px;
            color: var(--gold);
        }

        .nav-links {
            display: flex;
            gap: 24px;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--light-gray);
            font-weight: 500;
            transition: var(--transition);
        }

        .nav-links a:hover {
            color: var(--white);
        }

        .user-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .search-bar {
            position: relative;
        }

        .search-bar input {
            padding: 8px 16px 8px 36px;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            outline: none;
            transition: var(--transition);
            background-color: var(--black);
            border-color: var(--gray);
            color: var(--white);
        }

        .search-bar input:focus {
            border-color: var(--gold);
        }

        .search-bar i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--light-gray);
        }

        .notification-icon {
            position: relative;
            color: var(--light-gray);
            cursor: pointer;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--gold);
            color: white;
            border-radius: 50%;
            width: 16px;
            height: 16px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal input:focus,
        .modal textarea:focus,
        .modal button:focus {
            outline: none;
            box-shadow: none;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            cursor: pointer;
        }

        .sidebar {
            position: sticky;
            top: 80px;
            height: calc(100vh - 100px);
            overflow-y: auto;
        }
        .sidebar, .right-sidebar {
            min-width: 280px;
            max-width: 350px;
        }
        .profile-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 24px;
            text-align: center;
            margin-bottom: 24px;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 16px;
            border: 3px solid var(--gold);
        }

        .profile-name {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .profile-username {
            color: var(--gray);
            margin-bottom: 16px;
            font-size: 14px;
        }

        .profile-bio {
            color: var(--gray);
            margin-bottom: 16px;
            font-size: 14px;
        }

        .profile-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--gray);
        }

        .meta-item i {
            width: 16px;
            text-align: center;
        }

        .profile-stats {
            display: flex;
            justify-content: center;
            gap: 16px;
            margin-bottom: 16px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-weight: 700;
            font-size: 16px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--gray);
        }

        .profile-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 16px;
        }

        .btn {
            padding: 10px 16px;
            border-radius: 50px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }


        .btn-primary {
            background: linear-gradient(135deg, var(--gold), var(--light-gold));
            color: white;
            border-radius: 10px;
            border: none;
            transition: box-shadow 0.2s ease-in-out;
        }

        .btn-primary:focus,
        .btn-primary:focus-visible {
            outline: none !important;
            box-shadow: none !important;
            border: 1px solid transparent;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            box-shadow: 0 6px 12px rgba(196, 177, 125, 0.4);
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--gold);
            color: var(--gold);
        }

        .btn-outline:hover {
            background-color: var(--gold);
            color: white;
        }

        .menu-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 16px;
        }

        .menu-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 8px;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            color: var(--black);
        }

        .menu-item:hover {
            background-color: var(--gold);
            color: var(--white);
        }

        .menu-item.active {
            background-color: var(--gold);
            color: var(--white);
            font-weight: 600;
        }

        .menu-item i {
            width: 20px;
            text-align: center;
        }


        .main-content {
            min-width: 500px;
            flex-grow: 1;
        }

        .content-header {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .content-title {
            font-size: 20px;
            font-weight: 700;
        }

        .tabs {
            display: flex;
            gap: 16px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 16px;
        }

        .tab {
            padding: 8px 16px;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray);
            position: relative;
        }

        .tab.active {
            color: var(--black);
            font-weight: 600;
        }

        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -17px;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--gold);
            border-radius: 3px 3px 0 0;
        }

        .property-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 16px;
            margin-bottom: 16px;
            width: 100%;
        }

        .property-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .property-title {
            font-weight: 600;
            font-size: 18px;
        }

        .property-status {
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }
        .property-details {
            display: flex;
            gap: 24px;
            width: 100%;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-sold {
            background-color: #f8d7da;
            color: #721c24;
        }

        .property-details {
            display: flex;
            gap: 24px;
            margin-bottom: 16px;
        }
        .property-image-container {
            min-width: 300px;
            max-width: 400px;
        }

        .property-image {
            width: 100%;
            height: 180px;
            border-radius: 8px;
            object-fit: cover;
            margin-bottom: 8px;
        }

        .property-address {
            font-weight: 600;
            margin-bottom: 4px;
        }

        .property-price {
            color: var(--gold);
            font-weight: 700;
            margin-bottom: 8px;
            font-size: 18px;
        }

        .property-info {
            flex: 2;
        }

        .info-item {
            display: flex;
            gap: 12px;
            margin-bottom: 12px;
        }

        .info-icon {
            color: var(--gold);
            width: 20px;
            text-align: center;
        }

        .info-content {
            flex: 1;
        }

        .info-label {
            font-size: 14px;
            color: var(--gray);
        }

        .info-value {
            font-weight: 500;
        }

        .property-features {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }

        .feature-badge {
            background-color: var(--section-bg);
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .property-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .action-btn {
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 14px;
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

        .empty-state {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 40px;
            text-align: center;
        }

        .empty-icon {
            font-size: 48px;
            color: var(--gray);
            margin-bottom: 16px;
        }

        .empty-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .empty-description {
            color: var(--gray);
            margin-bottom: 16px;
        }

        .right-sidebar {
            position: sticky;
            top: 80px;
            height: calc(100vh - 100px);
            overflow-y: auto;
        }

        .announcement-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 24px;
            margin-bottom: 24px;
            text-align: center;
        }

        .announcement-icon {
            font-size: 48px;
            color: var(--gold);
            margin-bottom: 16px;
        }

        .announcement-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .announcement-text {
            color: var(--gray);
            margin-bottom: 16px;
            font-size: 14px;
        }

        .market-card {
            background: linear-gradient(135deg, var(--gold), var(--light-gold));
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 16px;
            color: var(--white);
            margin-bottom: 24px;
        }

        .market-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .market-title {
            font-size: 16px;
            font-weight: 600;
        }

        .market-value {
            background-color: rgba(255, 255, 255, 0.2);
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }

        .market-progress {
            margin-bottom: 16px;
        }

        .progress-text {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .progress-bar {
            height: 6px;
            background-color: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            width: 75%;
            background-color: var(--white);
            border-radius: 3px;
        }

        .market-stats {
            display: flex;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .stats-item {
            text-align: center;
        }

        .stats-value {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .stats-label {
            font-size: 12px;
            opacity: 0.8;
        }

        .market-tips {
            margin-top: 16px;
        }

        .tip-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .tip-item i {
            font-size: 12px;
        }

        /*responsive styles */
        @media (max-width: 1400px) {
            .container {
                grid-template-columns: 240px 1fr 240px;
            }
            .sidebar, .right-sidebar {
                min-width: 240px;
            }
        }
        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
                padding-top: 70px;
            }
            .sidebar {
                position: static;
                height: auto;
                order: 2;
                max-width: none;
            }
            .main-content {
                order: 1;
            }
            .header-container {
                padding: 10px;
            }
            .nav-links {
                display: none;
            }
            .search-bar {
                display: none;
            }
        }

        @media (min-width: 2000px) {
            .header-container {
                max-width: 2000px;
            }
            .container {
                max-width: 2000px;
            }
        }
        @media (max-width: 1024px) {
            .container {
                grid-template-columns: 240px 1fr;
            }
            .right-sidebar {
                display: none;
            }
        }
        @media (max-width: 1200px) {
            .property-details {
                flex-direction: column;
            }
            .property-image-container {
                min-width: 100%;
                max-width: 100%;
            }
        }
        @media (max-width: 1600px) {
            .header-container {
                padding: 0 30px;
            }
        }
        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
                padding-top: 70px;
            }
            .sidebar {
                position: static;
                height: auto;
                order: 2;
            }
            .main-content {
                order: 1;
            }
            .header-container {
                padding: 10px;
            }
            .nav-links {
                display: none;
            }a
             .search-bar {
                 display: none;
             }
            .property-details {
                flex-direction: column;
            }
        }
        <!--bootstrap css-->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    </style>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

</head>
<body>
<header>
    <div class="header-container">
        <a href="index.php" class="logo">
            <i class="fas fa-home"></i>
            <span>BELVOIR REALTY</span>
        </a>


        <div class="user-actions">
            <div class="nav-links">
                <a href="property-details.php">Explore Properties</a>
            </div>
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search properties...">
            </div>
            <div class="notification-icon">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">2</span>
            </div>
        </div>
    </div>
</header>

<div class="container">
    <!--left sidebar -->
    <aside class="sidebar">
        <div class="profile-card">
            <?php
            //if profile pic is set then set that one, otherwise set the default
            $avatar = !empty($user['profile_pic']) ? $user['profile_pic'] : 'assets/images/profilepic.jpg';

            //fullname options
            $fullName = trim($user['first_name'] . ' ' . $user['last_name']);
            if ($fullName === '') {
                $fullName = $user['username']; // fallback to username
            }

            //bio options
            $bio = !empty($user['bio']) ? $user['bio'] : 'Home buyer';
            ?>

            <img src="<?= htmlspecialchars($avatar) ?>" alt="Profile" class="profile-avatar">
            <h3 class="profile-name"><?= htmlspecialchars($fullName) ?></h3>
            <p class="profile-username">@<?= htmlspecialchars($user['username']) ?></p>
            <p class="profile-bio"><?= htmlspecialchars($bio) ?></p>

            <div class="profile-meta">
                <div class="meta-item">
                    <i class="fas fa-envelope"></i>
                    <span><?= htmlspecialchars($user['email']) ?></span>
                </div>
                <?php if (!empty($user['phone'])): ?>
                    <div class="meta-item">
                        <i class="fas fa-phone"></i>
                        <span><?= htmlspecialchars($user['phone'] ?? '') ?></span>
                    </div>
                <?php endif; ?>
            </div>


            <div class="profile-stats">
                <div class="stat-item">
                    <div class="stat-value"> </div>
                    <div class="stat-label"> </div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= count($saved_properties) ?></div>
                    <div class="stat-label">Saved Homes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= count($purchases) ?></div>
                    <div class="stat-label">Purchases</div>
                </div>
                <div class="stat-value"> </div>
                <div class="stat-label"> </div>
            </div>

            <div class="profile-actions">
                <button type="button" class="btn btn-primary"
                        data-bs-toggle="modal" data-bs-target="#editProfileModal"
                        style="outline: none; box-shadow: none;">
                    Edit Profile
                </button>


                <button class="btn btn-outline">
                    <i class="fas fa-cog"></i> Settings
                </button>

                <button class="btn btn-outline" id="logout-btn" style="border-color: #c4b17d; color: #c4b17d;">
                    <i class="fas fa-sign-out-alt"></i> Log Out
                </button>
            </div>
        </div>

        <div class="menu-card">
            <h3 class="menu-title">
                <i class="fas fa-bars"></i> Menu
            </h3>
            <a href="#" class="menu-item active">
                <i class="fas fa-home"></i>
                <span>My Properties</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-heart"></i>
                <span>Saved Homes</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-search-dollar"></i>
                <span>Market Analysis</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-file-contract"></i>
                <span>Documents</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-handshake"></i>
                <span>My Agents</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-sliders-h"></i>
                <span>Preferences</span>
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-question-circle"></i>
                <span>Help Center</span>
            </a>
        </div>
    </aside>

    <main class="main-content">


        <!-- tabs -->
        <div class="tabs">
            <div class="tab active" data-target="section-saved">Saved Homes</div>
            <div class="tab" data-target="section-purchases">My Purchases</div>
            <div class="tab" data-target="section-rentals">My Rentals</div> <!-- ✅ New tab -->
        </div>


        <!-- saved homes -->
        <div id="section-saved" class="tab-content active">
            <?php if (!empty($saved_properties)): ?>
                <?php foreach($saved_properties as $p): ?>
                    <div class="property-card">
                        <div class="property-header">
                            <h3 class="property-title"><?= htmlspecialchars($p['title']) ?></h3>
                            <span class="property-status status-active">Saved</span>
                        </div>
                        <div class="property-details">
                            <div class="property-image-container">
                                <img src="<?= htmlspecialchars($p['main_image'] ?? 'assets/images/default-property.jpg') ?>"
                                     alt="Property Image" class="property-image">
                                <div class="property-address"><?= htmlspecialchars($p['address'] . ', ' . $p['city']) ?></div>
                                <div class="property-price">€<?= number_format($p['price'], 2) ?></div>
                            </div>
                            <div class="property-info">
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-bed"></i></div>
                                    <div class="info-value"><?= htmlspecialchars($p['bedrooms']) ?> Beds</div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-bath"></i></div>
                                    <div class="info-value"><?= htmlspecialchars($p['bathrooms']) ?> Baths</div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-ruler-combined"></i></div>
                                    <?= isset($p['sq_ft']) ? htmlspecialchars($p['sq_ft']) . ' sqft' : 'N/A sqft' ?>
                                </div>
                            </div>
                        </div>
                        <div class="property-actions">
                            <a href="#" style="text-decoration: none;" class="action-btn action-btn-primary" onclick="openPropertyModal(<?= $p['property_id'] ?>)">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                            <button class="action-btn action-btn-primary" onclick="openContactModal(<?= $p['user_id'] ?>)">
                                <i class="fas fa-user"></i> Contact Agent
                            </button>

                            <button class="action-btn action-btn-outline" onclick="removeSavedProperty(<?= $p['property_id'] ?>, this)">
                                <i class="fas fa-trash-alt"></i> Remove
                            </button>

                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-heart"></i></div>
                    <h3 class="empty-title">No Saved Homes Yet</h3>
                    <p class="empty-description">
                        Browse listings and save your favorites to see them here.
                    </p>
                </div>
            <?php endif; ?>
        </div>


        <!-- my purchases-->
        <div id="section-purchases" class="tab-content">
            <?php if (!empty($purchases)): ?>
                <?php foreach($purchases as $t): ?>
                    <div class="property-card">
                        <div class="property-header">
                            <h3 class="property-title"><?= htmlspecialchars($t['title']) ?></h3>
                            <span class="property-status <?= $t['transaction_type'] === 'sale' ? 'status-sold' : 'status-rent' ?>">
                        <?= ucfirst($t['transaction_type']) ?>
                    </span>
                        </div>
                        <div class="property-details">
                            <div class="property-image-container">
                                <img src="<?= htmlspecialchars($t['main_image'] ?? 'assets/images/default-property.jpg') ?>" alt="Property" class="property-image">
                                <div class="property-address"><?= htmlspecialchars($t['address'] . ', ' . $t['city']) ?></div>
                                <div class="property-price">€<?= number_format($t['price'], 2) ?></div>
                            </div>
                            <div class="property-info">
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-calendar-alt"></i></div>
                                    <div class="info-value"><?= htmlspecialchars($t['transaction_date']) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-euro-sign"></i></div>
                                    <div class="info-value">€<?= number_format($t['amount'], 2) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-info-circle"></i></div>
                                    <div class="info-value"><?= ucfirst($t['status']) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-shopping-bag"></i></div>
                    <h3 class="empty-title">No Purchases Yet</h3>
                    <p class="empty-description">
                        Once you complete a transaction, it’ll show up here.
                    </p>
                </div>
            <?php endif; ?>
        </div>


        <!-- my rentals -->
        <div id="section-rentals" class="tab-content">
            <?php if (!empty($rentals)): ?>
                <?php foreach($rentals as $r): ?>
                    <div class="property-card">
                        <div class="property-header">
                            <h3 class="property-title"><?= htmlspecialchars($r['title']) ?></h3>
                            <span class="property-status <?= $r['status'] === 'completed' ? 'status-active' : 'status-pending' ?>">
    <?= ucfirst($r['status']) ?> Rental
</span>

                        </div>
                        <div class="property-details">
                            <div class="property-image-container">
                                <img src="<?= htmlspecialchars($r['main_image'] ?? 'assets/images/default-property.jpg') ?>" class="property-image">
                                <div class="property-address"><?= htmlspecialchars($r['address'] . ', ' . $r['city']) ?></div>
                                <div class="property-price">€<?= number_format($r['price'], 2) ?></div>
                            </div>
                            <div class="property-info">
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-calendar-alt"></i></div>
                                    <div class="info-value"><?= htmlspecialchars($r['transaction_date']) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-euro-sign"></i></div>
                                    <div class="info-value">€<?= number_format($r['amount'], 2) ?> / month</div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-info-circle"></i></div>
                                    <div class="info-value"><?= ucfirst($r['status']) ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="property-actions">
                            <button class="action-btn action-btn-primary" onclick="openRentPaymentModal(<?= $r['transaction_id'] ?>)">
                                <i class="fas fa-money-bill-wave"></i> Pay Rent
                            </button>


                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-home"></i></div>
                    <h3 class="empty-title">No Rentals Yet</h3>
                    <p class="empty-description">When you rent a home, it’ll appear here.</p>
                </div>
            <?php endif; ?>
        </div>

    </main>

    <script>
        // tab switching
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', () => {
                //tab activation
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                //show content
                const id = tab.dataset.target;
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                document.getElementById(id).classList.add('active');
            });
        });
    </script>

    <style>
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>




    <!--right sidebar -->
    <aside class="right-sidebar">
        <div class="market-card">
            <div class="market-header">
                <h3 class="market-title">Tirana Market</h3>
                <span class="market-value">Hot</span>
            </div>

            <div class="market-progress">
                <div class="progress-text">
                    <span>Market Activity</span>
                    <span>75%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill"></div>
                </div>
            </div>

            <div class="market-stats">
                <div class="stats-item">
                    <div class="stats-value">€1,850</div>
                    <div class="stats-label">Avg Price/m²</div>
                </div>
                <div class="stats-item">
                    <div class="stats-value">42</div>
                    <div class="stats-label">Days Listed</div>
                </div>
                <div class="stats-item">
                    <div class="stats-value">+8.5%</div>
                    <div class="stats-label">YoY Growth</div>
                </div>
            </div>

            <div class="market-tips">
                <h4>Market Tips:</h4>
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    <span>Consider staging your property</span>
                </div>
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    <span>Professional photos increase views</span>
                </div>
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    <span>Price competitively for quick sale</span>
                </div>
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    <span>Highlight unique features</span>
                </div>
            </div>
        </div>

        <div class="announcement-card">
            <div class="announcement-icon">
                <i class="fas fa-percentage"></i>
            </div>
            <h3 class="announcement-title">Limited Time Offer!</h3>
            <p class="announcement-text">List your property with us and pay only 1.5% commission instead of 3% for a limited time.</p>
            <button class="btn btn-primary" style="background-color: var(--white); color: var(--white);">
                Learn More
            </button>
        </div>
    </aside>
</div>

<script>
    const CSRF_TOKEN = "<?= \App\Csrf::token() ?>";
    // tab switching
    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
        });
    });

    // log out functionality
    document.getElementById('logout-btn').addEventListener('click', function () {
        window.location.href = 'logout.php';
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
    function removeSavedProperty(propertyId, buttonElement) {
        if (!confirm("Are you sure you want to remove this saved property?")) return;

        fetch('remove_saved_property.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'property_id=' + encodeURIComponent(propertyId) + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
        })
            .then(response => response.text())
            .then(result => {
                if (result.trim() === 'success') {
                    // remove the card from the page
                    const card = buttonElement.closest('.property-card');
                    if (card) card.remove();
                } else {
                    alert("Failed to remove property: " + result);
                }
            })
            .catch(err => {
                console.error(err);
                alert("An error occurred while removing the property.");
            });
    }
    function openContactModal(agentId) {
        fetch('get-agent-info.php?id=' + agentId)
            .then(res => {
                if (!res.ok) throw new Error("Failed to fetch agent info");
                return res.text();
            })
            .then(html => {
                document.getElementById("contact-modal-content").innerHTML = html;
                new bootstrap.Modal(document.getElementById("contactModal")).show();
            })
            .catch(err => {
                console.error(err);
                alert("Unable to load agent info.");
            });
    }
    function payRent(propertyId) {
        alert("Pay Rent clicked for Property ID: " + propertyId);

    }
    const sampleAccounts = [
        { cardNumber: '1234567890123456', cvc: '123', expiry: '12/25' },
        { cardNumber: '9876543210987654', cvc: '456', expiry: '11/24' }
    ];

    function openRentPaymentModal(transactionId) {
        document.getElementById('transaction_id').value = transactionId;
        document.getElementById('rentPaymentForm').reset();
        document.getElementById('rentPaymentError').textContent = '';
        new bootstrap.Modal(document.getElementById('rentPaymentModal')).show();
    }

    document.getElementById('rentPaymentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const cardNumber = document.getElementById('cardNumber').value.trim();
        const cvc = document.getElementById('cvc').value.trim();
        const expiry = document.getElementById('expiry').value.trim();
        const transactionId = document.getElementById('transaction_id').value;

        const isValid = sampleAccounts.some(acc =>
            acc.cardNumber === cardNumber && acc.cvc === cvc && acc.expiry === expiry
        );

        if (!isValid) {
            document.getElementById('rentPaymentError').textContent = 'Invalid payment details.';
            return;
        }

        fetch('pay_rent.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `transaction_id=${transactionId}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
        })
            .then(res => res.text())
            .then(data => {
                if (data.trim() === 'success') {
                    alert('Payment successful!');
                    location.reload();
                } else {
                    document.getElementById('rentPaymentError').textContent = data;
                }
            });
    });


</script>
<div class="modal fade" id="propertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" id="property-modal-content">
        </div>
    </div>
</div>
<div class="modal fade" id="contactModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" id="contact-modal-content">
        </div>
    </div>
</div>

</div>
<!--rent payment-->
<div class="modal fade" id="rentPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pay Rent</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="rentPaymentForm">
                    <input type="hidden" name="transaction_id" id="transaction_id">
                    <div class="mb-3">
                        <label for="cardNumber" class="form-label">Account Number</label>
                        <input type="text" class="form-control" id="cardNumber" name="cardNumber" required>
                    </div>
                    <div class="mb-3">
                        <label for="cvc" class="form-label">CVC</label>
                        <input type="text" class="form-control" id="cvc" name="cvc" required>
                    </div>
                    <div class="mb-3">
                        <label for="expiry" class="form-label">Expiry Date (MM/YY)</label>
                        <input type="text" class="form-control" id="expiry" name="expiry" required>
                    </div>
                    <div id="rentPaymentError" class="text-danger mb-2"></div>
                    <button type="submit" class="btn btn-primary">Pay</button>
                </form>
            </div>
        </div>
    </div>
</div>
<!--edit profile -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="editprofile.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProfileLabel">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!--dynamic form fields -->
                    <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" placeholder="First Name" class="form-control mb-2">
                    <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" placeholder="Last Name" class="form-control mb-2">
                    <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" placeholder="Username" class="form-control mb-2">
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" placeholder="Email" class="form-control mb-2">
                    <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="Phone" class="form-control mb-2">
                    <input type="text" name="address" value="<?= htmlspecialchars($user['address'] ?? '') ?>" placeholder="Address" class="form-control mb-2">
                    <input type="text" name="city" value="<?= htmlspecialchars($user['city'] ?? '') ?>" placeholder="City" class="form-control mb-2">
                    <input type="text" name="state" value="<?= htmlspecialchars($user['state'] ?? '') ?>" placeholder="State" class="form-control mb-2">
                    <input type="text" name="zip_code" value="<?= htmlspecialchars($user['zip_code'] ?? '') ?>" placeholder="Zip Code" class="form-control mb-2">
                    <textarea name="bio" placeholder="Your Bio" class="form-control mb-2"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                    <input type="file" name="profile_pic" class="form-control mb-2">
                    <?php if (!empty($user['profile_pic'])): ?>
                        <img src="<?= htmlspecialchars($user['profile_pic']) ?>" class="img-thumbnail mb-2" width="100">
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>