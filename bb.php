<?php
session_start();
require_once 'includes/db.php';

if (! isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (! $user) die("User not found.");

//fetch this user properties
$stmt = $conn->prepare("SELECT * FROM user_properties WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$properties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Belvoir Realty - User Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            font-size: 24px;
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
            font-size: 28px;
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
    </style>
</head>
<body>
<header>
    <div class="header-container">
        <a href="index.php" class="logo">
            <i class="fas fa-home"></i>
            <span>BELVOIR REALTY</span>
        </a>
        <img src="https://randomuser.me/api/portraits/women/44.jpg" alt="User" class="user-avatar">
    </div>
    </div>
</header>

<div class="container">
    <!--left sidebar -->
    <aside class="sidebar">
        <div class="profile-card">
            <img src="assets/images/profilepic.jpg" alt="Profile" class="profile-avatar">
            <h3 class="profile-name">Belina Durmishi</h3>
            <p class="profile-username">@durmishibb</p>
            <p class="profile-bio">Real estate investor and property manager</p>

            <div class="profile-meta">
                <div class="meta-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Tirana, AL</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-envelope"></i>
                    <span>durmishibb@gmail.com</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-phone"></i>
                    <span>+355 68 123 4567</span>
                </div>
            </div>

            <div class="profile-stats">
                <div class="stat-item">
                    <div class="stat-value">8</div>
                    <div class="stat-label">Properties</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">3</div>
                    <div class="stat-label">Rentals</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">12</div>
                    <div class="stat-label">Saved</div>
                </div>
            </div>

            <div class="profile-actions">
                <button class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Profile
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

    <!-- main content -->
    <main class="main-content">
        <!-- header -->
        <div class="content-header">
            <h2 class="content-title">My Properties</h2>
            <button class="btn btn-primary">
                <i class="fas fa-plus"></i> List Property
            </button>
        </div>

        <div class="tabs">
            <div class="tab active" data-panel="active-panel">Active Listings</div>
            <div class="tab"       data-panel="pending-panel">Pending</div>
            <div class="tab"       data-panel="sold-panel">Sold / Rented</div>
        </div>

        <!-- active -->
        <div id="active-panel" class="panel">
            <?php
            $found = false;
            foreach ($properties as $p):
                if ($p['status'] === 'active'):
                    $found = true;
                    ?>
                    <div class="property-card">
                        <div class="property-header">
                            <h3 class="property-title"><?php echo htmlspecialchars($p['title']); ?></h3>
                            <span class="property-status status-active">For Sale</span>
                        </div>
                        <div class="property-details">
                            <div class="property-image-container">
                                <img src="<?php echo htmlspecialchars($p['featured_image'] ?: 'assets/images/default-property.jpg'); ?>"
                                     alt="<?php echo htmlspecialchars($p['title']); ?>" class="property-image">
                                <h4 class="property-address">
                                    <?php echo htmlspecialchars($p['address'] . ', ' . $p['city']); ?>
                                </h4>
                                <div class="property-price">€<?php echo number_format($p['price'], 2); ?></div>
                            </div>
                            <div class="property-info">
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-ruler-combined"></i></div>
                                    <div class="info-content">
                                        <div class="info-label">Size</div>
                                        <div class="info-value"><?php echo htmlspecialchars($p['area_sqft']); ?> sq ft</div>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-bed"></i></div>
                                    <div class="info-content">
                                        <div class="info-label">Beds / Baths</div>
                                        <div class="info-value">
                                            <?php echo (int)$p['bedrooms']; ?> BD • <?php echo (int)$p['bathrooms']; ?> BA
                                        </div>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-calendar-alt"></i></div>
                                    <div class="info-content">
                                        <div class="info-label">Listed On</div>
                                        <div class="info-value">
                                            <?php echo date("M j, Y", strtotime($p['listing_date'])); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="property-actions">
                            <button class="action-btn action-btn-outline">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="action-btn action-btn-primary">
                                <i class="fas fa-eye"></i> View Details
                            </button>
                        </div>
                    </div>
                <?php
                endif;
            endforeach;
            if (!$found):
                ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-home"></i></div>
                    <h3 class="empty-title">No Active Listings</h3>
                    <p class="empty-description">You haven’t listed any properties yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- pending -->
        <div id="pending-panel" class="panel" style="display:none;">
            <?php
            $found = false;
            foreach ($properties as $p):
                if ($p['status'] === 'pending'):
                    $found = true;
                    ?>
                    <div class="property-card">
                        <div class="property-header">
                            <h3 class="property-title"><?php echo htmlspecialchars($p['title']); ?></h3>
                            <span class="property-status status-pending">Pending</span>
                        </div>
                    </div>
                <?php
                endif;
            endforeach;
            if (!$found):
                ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-hourglass-half"></i></div>
                    <h3 class="empty-title">No Pending Listings</h3>
                    <p class="empty-description">Nothing is awaiting approval or offers right now.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- sold/rented -->
        <div id="sold-panel" class="panel" style="display:none;">
            <?php
            $found = false;
            foreach ($properties as $p):
                if ($p['status'] === 'sold' || $p['status'] === 'rented'):
                    $found = true;
                    ?>
                    <div class="property-card">
                        <div class="property-header">
                            <h3 class="property-title"><?php echo htmlspecialchars($p['title']); ?></h3>
                            <span class="property-status status-sold">
            <?php echo $p['status']==='sold' ? 'Sold' : 'Rented'; ?>
          </span>
                        </div>
                    </div>
                <?php
                endif;
            endforeach;
            if (!$found):
                ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-check-circle"></i></div>
                    <h3 class="empty-title">No Sold or Rented Properties</h3>
                    <p class="empty-description">Once a listing closes, it will appear here.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        //tab switching
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', () => {

                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                const panelId = tab.getAttribute('data-panel');
                document.querySelectorAll('.panel').forEach(p => p.style.display = 'none');
                document.getElementById(panelId).style.display = 'block';
            });
        });
    </script>


    <!-- right sidebar -->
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


    </aside>
</div>

<script>
    //tab switching functionality
    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
        });
    });

    //logout functionality
    document.getElementById('logout-btn').addEventListener('click', function () {
        window.location.href = 'logout.php';
    });
</script>
</body>
</html>