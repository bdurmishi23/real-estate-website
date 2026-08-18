<?php
session_start();
require_once __DIR__ . '/includes/db.php';

// if logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
if ($user_id <= 0) {
    die("Invalid session user_id.");
}

// get user
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: login.php?error=user_not_found");
    exit;
}

//arrays initialized with null values
$properties = [];
$saved_properties = [];
$purchases = [];

//active listed properties
if ($user['role'] === 'seller') {
    $stmt = $conn->prepare("SELECT * FROM properties WHERE user_id = ? AND status = 'active'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $properties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
//sold or rented properties
    $stmt = $conn->prepare("SELECT * FROM properties WHERE user_id = ? AND (status = 'sold' OR status = 'rented')");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $properties_sold = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


// saved and purchased properties
} else {
    // Saved properties
    $stmt = $conn->prepare("
        SELECT p.*
        FROM saved_properties s
        JOIN properties p ON s.property_id = p.property_id
        WHERE s.user_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $saved_properties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    //purchased properties
    $stmt = $conn->prepare("
        SELECT p.*
        FROM user_transactions t
        JOIN properties p ON t.property_id = p.property_id
        WHERE t.user_id = ? AND t.transaction_type = 'purchase'
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $purchases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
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
        .select-outline {
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 500;
            border: 1px solid var(--gold);
            color: var(--gold);
            background-color: transparent;
            cursor: pointer;
            transition: var(--transition);
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg%20fill='%23C4B17D'%20height='10'%20viewBox='0%200%2024%2024'%20width='10'%20xmlns='http://www.w3.org/2000/svg'%3E%3Cpath%20d='M7%2010l5%205%205-5H7z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 12px;
        }

        .select-outline:hover {
            background-color: var(--gold);
            color: white;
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
            height: calc(100vh - 80px);
            display: grid;
            grid-template-columns: 280px 1fr 280px;
            grid-template-rows: auto 1fr;
            gap: 24px;
            padding: 20px;
            padding-top: 100px;
            box-sizing: border-box;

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
            font-size: 16px;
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
            font-size: 16px;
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
        .profile-card, .menu-card {
            flex-shrink: 0;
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
            display: flex;
            flex-direction: column;
            height: 100%;
            min-width: 0;
        }

        .content-header {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-shrink: 0;
        }

        .content-title {
            font-size: 24px;
            font-weight: 700;
        }



        .tabs {
            display: flex;
            gap: 16px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 16px;
            margin-bottom: 20px;
            position: sticky;
            top: 80px;
            background: var(--section-bg);
            z-index: 10;
            padding-top: 10px;
            flex-shrink: 0;
        }

        .tab {
            padding: 12px 24px;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray);
            position: relative;
            font-size: 16px;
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

        .tabs-container {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .tab-panel {
            flex-grow: 1;
            overflow-y: auto;
            padding-bottom: 20px;
        }
        .tab-content {
            flex-grow: 1;
            overflow-y: auto;
            padding-bottom: 40px;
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
            min-width: 350px;
            max-width: 450px;
        }

        .property-image {
            width: 100%;
            height: 220px;
            border-radius: 8px;
            object-fit: cover;
            margin-bottom: 12px;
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
            border: 1px solid var(--gold);
            color: var(--white);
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
            padding: 60px 40px;
            text-align: center;
            margin-top: 20px;
            height: 300px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .empty-icon {
            font-size: 64px;
            color: var(--gray);
            margin-bottom: 24px;
        }

        .empty-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 12px;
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
        .sidebar, .right-sidebar {
            position: sticky;
            top: 80px;
            height: calc(100vh - 100px);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 24px;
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

</head>
<body>
<header>
    <div class="header-container">
        <a href="index.php" class="logo">
            <i class="fas fa-home"></i>
            <span>BELVOIR REALTY</span>
        </a>
        </div>
    </div>
</header>

<div class="container">

    <aside class="sidebar">
        <div class="profile-card">
            <?php
            //if ppic is  provided  change to that one, if not then to default
            $avatar = !empty($user['profile_pic'])
                ? $user['profile_pic']
                : 'assets/images/profilepic.jpg';

            // full name options
            $name = trim($user['first_name'].' '.$user['last_name']);
            if ($name === '') {
                $name = $user['username'];
            }

            // bio options
            $bio = !empty($user['bio'])
                ? $user['bio']
                : ($user['role']==='seller' ? 'Property seller' : 'Home buyer');
            ?>
            <img src="<?= htmlspecialchars($avatar) ?>"
                 alt="Avatar"
                 class="profile-avatar">

            <h3 class="profile-name"><?= htmlspecialchars($name) ?></h3>
            <p class="profile-username">@<?= htmlspecialchars($user['username']) ?></p>
            <p class="profile-bio"><?= htmlspecialchars($bio) ?></p>

            <div class="profile-meta">
                <div class="meta-item">
                    <i class="fas fa-envelope"></i>
                    <span><?= htmlspecialchars($user['email']) ?></span>
                </div>
                <?php if (! empty($user['phone'])): ?>
                    <div class="meta-item">
                        <i class="fas fa-phone"></i>
                        <span><?= htmlspecialchars($user['phone'] ?? '') ?></span>
                    </div>
                <?php endif; ?>
            </div>



            <div class="profile-actions">

                <button type="button" class="btn btn-primary"
                        data-bs-toggle="modal" data-bs-target="#editProfileModal"
                        style="outline: none; box-shadow: none;">
                    <i class="fas fa-edit"></i>
                    Edit Profile
                </button>

                <button class="btn btn-outline">
                    <i class="fas fa-cog"></i> Settings
                </button>
                <button class="btn btn-outline" id="logout-btn"
                        style="border-color:#c4b17d;color:#c4b17d">
                    <i class="fas fa-sign-out-alt"></i> Log Out
                </button>
            </div>
        </div>
    </aside>



    <main class="main-content">
        <div class="content-header">
            <h2 class="content-title">My Properties</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPropertyModal">
                <i class="fas fa-plus"></i> List Property
            </button>
        </div>

        <div class="tabs">
            <div class="tab active" data-target="active">Active Listings</div>
            <div class="tab"        data-target="sold">Sold/Rented</div>
        </div>

        <!-- active -->
        <section id="active" class="tab-panel">
            <?php if (empty($properties)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-home"></i></div>
                    <h3 class="empty-title">No Properties Yet</h3>
                    <p class="empty-description">You haven't listed any properties yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($properties as $p): ?>
                    <div class="property-card">
                        <div class="property-header">
                            <h3 class="property-title"><?= htmlspecialchars($p['title']) ?></h3>

                        </div>
                        <div class="property-details">
                            <div class="property-image-container">
                                <img src="<?= htmlspecialchars($p['main_image'] ?: 'assets/images/default-property.jpg') ?>" class="property-image">
                                <h4 class="property-address"><?= htmlspecialchars($p['address'] . ', ' . $p['city']) ?></h4>
                                <div class="property-price">€<?= number_format($p['price'], 2) ?></div>
                            </div>
                            <div class="property-info">
                            </div>
                        </div>
                        <div class="property-actions">
                            <a href="#" style="text-decoration: none;" class="action-btn action-btn-primary" onclick="openPropertyModal(<?= $p['property_id'] ?>)">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                            <button class="action-btn action-btn-outline" onclick="openEditModal(<?= $p['property_id'] ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="action-btn action-btn-outline" onclick="deleteProperty(<?= $p['property_id'] ?>)">
                                <i class="fas fa-trash"></i> Delete
                            </button>

                            <!--status dropdown -->
                            <select class="select-outline mt-2"
                                    style="max-width: 150px;"
                                    onchange="updateStatus(<?= $p['property_id'] ?>, this.value)">
                                <option value="active" <?= $p['status'] === 'active' ? 'selected' : '' ?>>Active</option>

                                <?php if (strtolower($p['transaction_type']) === 'sale'): ?>
                                    <option value="sold" <?= $p['status'] === 'sold' ? 'selected' : '' ?>>Sold</option>
                                <?php elseif (strtolower($p['transaction_type']) === 'rent'): ?>
                                    <option value="rented" <?= $p['status'] === 'rented' ? 'selected' : '' ?>>Rented</option>
                                <?php endif; ?>
                            </select>


                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>


        </section>



        <!-- sold rented -->
        <section id="sold" class="tab-panel" style="display:none">
            <?php if (empty($properties_sold)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-check-circle"></i></div>
                    <h3 class="empty-title">No Sold or Rented Listings</h3>
                    <p class="empty-description">
                        You don’t have any completed sales or rentals yet.
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($properties_sold as $p): ?>
                    <div class="property-card">
                        <div class="property-header">
                            <h3 class="property-title"><?= htmlspecialchars($p['title']) ?></h3>
                        </div>
                        <div class="property-details">
                            <div class="property-image-container">
                                <img src="<?= htmlspecialchars($p['main_image'] ?: 'assets/images/default-property.jpg') ?>" class="property-image">
                                <h4 class="property-address"><?= htmlspecialchars($p['address'] . ', ' . $p['city']) ?></h4>
                                <div class="property-price">€<?= number_format($p['price'], 2) ?></div>
                            </div>
                        </div>
                        <div class="property-actions">
                            <a href="#" style="text-decoration: none" class="action-btn action-btn-primary" onclick="openPropertyModal(<?= $p['property_id'] ?>)">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                            <button class="action-btn action-btn-outline" onclick="openEditModal(<?= $p['property_id'] ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="action-btn action-btn-outline" onclick="deleteProperty(<?= $p['property_id'] ?>)">
                                <i class="fas fa-trash"></i> Delete
                            </button>

                            <!--status dropdown -->
                            <select class="form-select form-select-sm mt-2" style="max-width: 150px;"
                                    onchange="updateStatus(<?= $p['property_id'] ?>, this.value)">
                                <option value="active" <?= $p['status'] === 'active' ? 'selected' : '' ?>>Active</option>

                                <?php if (strtolower($p['transaction_type']) === 'sale'): ?>
                                    <option value="sold" <?= $p['status'] === 'sold' ? 'selected' : '' ?>>Sold</option>
                                <?php elseif (strtolower($p['transaction_type']) === 'rent'): ?>
                                    <option value="rented" <?= $p['status'] === 'rented' ? 'selected' : '' ?>>Rented</option>
                                <?php endif; ?>
                            </select>

                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

    </main>

    <script>
        document.querySelectorAll('.tabs .tab').forEach(tab => {
            tab.addEventListener('click', () => {

                document.querySelectorAll('.tabs .tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                document.querySelectorAll('.tab-panel').forEach(panel => panel.style.display = 'none');
                document.getElementById(tab.dataset.target).style.display = 'block';
            });
        });

        document.querySelector('.tabs .tab').click();
    </script>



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
    const CSRF_TOKEN = "<?= \App\Csrf::token() ?>";

    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
        });
    });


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
    const modal = document.getElementById('addPropertyModal');
    modal.addEventListener('hidden.bs.modal', () => {
        location.reload();
    });

    function openEditModal(propertyId) {
        fetch('edit_property_form.php?id=' + propertyId)
            .then(response => {
                if (!response.ok) throw new Error('Failed to load property data');
                return response.text();
            })
            .then(html => {
                document.getElementById('edit-property-modal-content').innerHTML = html;
                new bootstrap.Modal(document.getElementById('editPropertyModal')).show();
            })
            .catch(error => {
                console.error(error);
                alert("Failed to load edit form.");
            });
    }
    function deleteProperty(propertyId) {
        if (!confirm("Are you sure you want to delete this property?")) return;

        fetch('delete_property.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `property_id=${propertyId}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
        })
            .then(response => response.text())
            .then(result => {
                if (result.trim() === 'success') {
                    alert("Property deleted successfully.");
                    location.reload();
                } else {
                    alert("Failed to delete property: " + result);
                }
            })
            .catch(error => {
                alert("An error occurred: " + error);
            });
    }
    function updateStatus(propertyId, newStatus) {
        if (newStatus === 'sold' || newStatus === 'rented') {

            document.getElementById('modal-property-id').value = propertyId;
            document.getElementById('modal-new-status').value = newStatus;
            document.getElementById('buyer-username-input').value = '';


            const modal = new bootstrap.Modal(document.getElementById('buyerUsernameModal'));
            modal.show();
        } else {

            fetch('update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `property_id=${propertyId}&status=${encodeURIComponent(newStatus)}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
            })
                .then(response => response.text())
                .then(data => {
                    if (data.trim() === 'success') {
                        alert("Status updated successfully.");
                        location.reload();
                    } else {
                        alert("Error: " + data);
                    }
                })
                .catch(err => alert("Request failed: " + err));
        }
    }

    function submitBuyerUsername() {
        const buyerUsername = document.getElementById('buyer-username-input').value.trim();
        const propertyId = document.getElementById('modal-property-id').value;
        const newStatus = document.getElementById('modal-new-status').value;

        if (!buyerUsername) {
            alert("Buyer username is required.");
            return;
        }

        fetch('update_status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `property_id=${propertyId}&status=${encodeURIComponent(newStatus)}&buyer_username=${encodeURIComponent(buyerUsername)}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
        })
            .then(response => response.text())
            .then(data => {
                if (data.trim() === 'success') {
                    alert("Status updated and buyer assigned.");
                    location.reload();
                } else {
                    alert("Error: " + data);
                }
            })
            .catch(err => alert("Request failed: " + err));
    }

</script>

<div class="modal fade" id="propertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" id="property-modal-content">
        </div>
    </div>
</div>

<div class="modal fade" id="addPropertyModal" tabindex="-1" aria-labelledby="addPropertyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="add_property.php" enctype="multipart/form-data">
                <?= \App\Csrf::field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="addPropertyModalLabel">Add New Property</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="property_type" class="form-label">Property Type</label>
                        <select class="form-select" name="property_type" required>
                            <option value="" disabled selected>Select type</option>
                            <option value="Apartment">Apartment</option>
                            <option value="Villa">Villa</option>
                            <option value="Land">Land</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="transaction_type" class="form-label">Transaction Type</label>
                        <select class="form-select" name="transaction_type" required>
                            <option value="" disabled selected>Select transaction</option>
                            <option value="Sale">Sale</option>
                            <option value="Rent">Rent</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" class="form-control" name="address" required>
                    </div>

                    <div class="mb-3">
                        <label for="city" class="form-label">City</label>
                        <input type="text" class="form-control" name="city" required>
                    </div>

                    <div class="mb-3">
                        <label for="state" class="form-label">State</label>
                        <input type="text" class="form-control" name="state" required>
                    </div>

                    <div class="mb-3">
                        <label for="zip_code" class="form-label">ZIP Code</label>
                        <input type="text" class="form-control" name="zip_code" required>
                    </div>

                    <div class="mb-3">
                        <label for="price" class="form-label">Price (€)</label>
                        <input type="number" class="form-control" name="price" step="0.01" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="bedrooms" class="form-label">Bedrooms</label>
                            <input type="number" class="form-control" name="bedrooms" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="bathrooms" class="form-label">Bathrooms</label>
                            <input type="number" class="form-control" name="bathrooms" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="sq_ft" class="form-label">Square Feet</label>
                        <input type="number" class="form-control" name="sq_ft" required>
                    </div>

                    <div class="mb-3">
                        <label for="main_image" class="form-label">Main Image</label>
                        <input type="file" class="form-control" name="main_image" accept="image/*" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Property</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="editPropertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" id="edit-property-modal-content">
        </div>
    </div>
</div>

<div class="modal fade" id="buyerUsernameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3">
            <div class="modal-header">
                <h5 class="modal-title">Assign Buyer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="buyer-username-input" class="form-control" placeholder="Enter buyer's username">
                <input type="hidden" id="modal-property-id">
                <input type="hidden" id="modal-new-status">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitBuyerUsername()">Confirm</button>
            </div>
        </div>
    </div>
</div>
<!-- edit profile modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="editprofile.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProfileLabel">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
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