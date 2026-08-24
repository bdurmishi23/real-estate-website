<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Auth;
use App\Models\SavedPropertyModel;
use App\Models\TransactionModel;
use App\Models\UserModel;

$user_id = Auth::requireLogin();

//user data
$user = (new UserModel($conn))->findById($user_id);

if (!$user) {
    session_destroy();
    header("Location: login.php?error=user_not_found");
    exit;
}

//saved properties
$saved_properties = (new SavedPropertyModel($conn))->forUser($user_id);

//purchases
$transactionModel = new TransactionModel($conn);
$purchases = $transactionModel->purchasesWithDetails($user_id);

//rentals
$rentals = $transactionModel->rentalsWithDetails($user_id);

//assignments awaiting this buyer's confirmation
$pending_confirmations = $transactionModel->pendingConfirmationsForUser($user_id);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Belvoir Realty - My Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --black: #0b0b0c;
            --dark-black: #131315;
            --gold: #C4B17D;
            --light-gold: #E3D6AE;
            --gold-deep: #a8925a;
            --white: #FFFFFF;
            --off-white: #FAF9F6;
            --gray: #6b6b6b;
            --gray-dark: #3d3d3d;
            --light-gray: #9a9a9a;
            --line: rgba(11, 11, 12, 0.08);
            --section-bg: #F5F3EF;
            --border-radius: 18px;
            --radius-sm: 10px;
            --box-shadow: 0 4px 16px rgba(11, 11, 12, 0.06);
            --shadow-md: 0 12px 28px rgba(11, 11, 12, 0.10);
            --shadow-lg: 0 22px 48px rgba(11, 11, 12, 0.16);
            --transition: all 0.3s cubic-bezier(.22, 1, .36, 1);
            --ease: cubic-bezier(.22, 1, .36, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background-color: var(--section-bg);
            color: var(--black);
            line-height: 1.6;
        }

        img {
            max-width: 100%;
        }

        /* ===== Top bar ===== */
        header {
            position: sticky;
            top: 0;
            background: linear-gradient(180deg, var(--dark-black) 0%, #1c1c1f 100%);
            box-shadow: var(--shadow-md);
            z-index: 200;
            padding: 16px 0;
        }

        .header-container {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.5px;
            color: var(--white);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logo span {
            color: var(--gold);
        }

        .logo i {
            font-size: 16px;
            color: var(--gold);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .header-nav-link {
            color: var(--light-gray);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            transition: var(--transition);
        }

        .header-nav-link:hover {
            color: var(--gold);
        }

        .header-logout {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--light-gray);
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .header-logout:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        /* ===== Page shell ===== */
        .dashboard {
            max-width: 1280px;
            margin: 0 auto;
            padding: 28px 24px 60px;
        }

        /* ===== Profile banner ===== */
        .profile-banner {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--line);
            padding: 28px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 24px;
            flex-wrap: wrap;
        }

        .profile-avatar-wrap {
            width: 90px;
            height: 90px;
            flex-shrink: 0;
            border-radius: 50%;
            padding: 4px;
            background: linear-gradient(135deg, var(--light-gold), var(--gold-deep));
        }

        .profile-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            display: block;
            border: 3px solid var(--white);
        }

        .profile-info {
            flex: 1;
            min-width: 220px;
        }

        .profile-name {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .profile-username {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 8px;
        }

        .profile-bio {
            color: var(--gray-dark);
            font-size: 14px;
            margin-bottom: 10px;
            max-width: 520px;
        }

        .profile-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            font-size: 13px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--gray);
        }

        .meta-item i {
            color: var(--gold-deep);
        }

        .profile-actions {
            display: flex;
            gap: 10px;
            flex-shrink: 0;
        }

        .btn {
            padding: 11px 20px;
            border-radius: 50px;
            border: none;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            outline: none;
            box-shadow: none;
        }

        .btn:focus,
        .btn:focus-visible,
        .btn:active:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(196, 177, 125, 0.35) !important;
        }

        .btn-primary {
            --bs-btn-color: var(--black);
            --bs-btn-bg: transparent;
            --bs-btn-border-color: transparent;
            --bs-btn-hover-color: var(--black);
            --bs-btn-hover-bg: transparent;
            --bs-btn-hover-border-color: transparent;
            --bs-btn-active-color: var(--black);
            --bs-btn-active-bg: transparent;
            --bs-btn-active-border-color: transparent;
            --bs-btn-focus-shadow-rgb: 196, 177, 125;
            background: linear-gradient(135deg, var(--light-gold), var(--gold)) !important;
            color: var(--black) !important;
            border: none !important;
        }

        .btn-primary:hover {
            filter: brightness(1.05);
            box-shadow: 0 10px 22px rgba(196, 177, 125, 0.4);
            transform: translateY(-1px);
        }

        .btn-primary:disabled {
            opacity: 0.65;
            transform: none;
            box-shadow: none;
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--line);
            color: var(--gray-dark);
        }

        .btn-outline:hover {
            background-color: var(--black);
            border-color: var(--black);
            color: white;
        }

        /* ===== KPI stats ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 28px;
        }

        .stat-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--line);
            padding: 22px 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: var(--transition);
        }

        .stat-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-3px);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            background: linear-gradient(135deg, var(--light-gold), rgba(196,177,125,0.18));
            color: var(--gold-deep);
        }

        .stat-card.stat-attention .stat-icon {
            background: linear-gradient(135deg, #fff3cd, rgba(255, 193, 7, 0.18));
            color: #856404;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 800;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 13px;
            color: var(--gray);
        }

        /* ===== Listings panel ===== */
        .listings-panel {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--line);
            padding: 24px;
            margin-bottom: 24px;
        }

        .listings-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 20px;
        }

        .content-title {
            font-size: 20px;
            font-weight: 700;
        }

        .tabs {
            display: flex;
            gap: 8px;
            background: var(--section-bg);
            padding: 6px;
            border-radius: 30px;
            flex-wrap: wrap;
        }

        .tab {
            padding: 9px 20px;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray);
            font-size: 14px;
            border-radius: 30px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tab:hover {
            color: var(--black);
        }

        .tab.active {
            color: var(--black);
            font-weight: 600;
            background: var(--white);
            box-shadow: var(--box-shadow);
        }

        .tab-count {
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            color: var(--black);
            font-size: 11px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 30px;
        }

        .property-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .property-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--line);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
        }

        .property-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-4px);
        }

        .property-image-wrap {
            position: relative;
            height: 180px;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            overflow: hidden;
        }

        .property-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .property-status {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 5px 13px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .status-active,
        .status-completed {
            background-color: #e3f3ea;
            color: #1e7a46;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-sold,
        .status-purchase {
            background-color: rgba(11,11,12,0.75);
            color: #fff;
        }

        .status-rented {
            background-color: #e4edf9;
            color: #2f5f9e;
        }

        .status-saved {
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            color: var(--black);
        }

        .property-body {
            padding: 18px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .property-title {
            font-weight: 700;
            font-size: 16px;
            margin-bottom: 6px;
            line-height: 1.3;
        }

        .property-address {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: var(--gray);
            margin-bottom: 12px;
        }

        .property-address i {
            color: var(--gold-deep);
        }

        .property-features {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 14px;
        }

        .feature-badge {
            background-color: var(--off-white);
            border: 1px solid var(--line);
            padding: 5px 11px;
            border-radius: 50px;
            font-size: 11.5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .feature-badge i {
            color: var(--gold-deep);
            font-size: 0.7rem;
        }

        .meta-list {
            margin-bottom: 6px;
        }

        .meta-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: var(--gray);
            margin-bottom: 7px;
        }

        .meta-row i {
            color: var(--gold-deep);
            width: 14px;
            text-align: center;
        }

        .meta-row strong {
            color: var(--gray-dark);
            font-weight: 600;
        }

        .property-note {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 12.5px;
            color: var(--gray);
            background: var(--off-white);
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            padding: 10px 12px;
            margin-bottom: 14px;
        }

        .property-note i {
            color: var(--gold-deep);
            margin-top: 2px;
        }

        .property-price {
            font-weight: 800;
            font-size: 18px;
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px dashed var(--line);
        }

        .property-price small {
            font-size: 12px;
            font-weight: 500;
            color: var(--gray);
        }

        .property-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 0 18px 18px;
        }

        .action-btn {
            padding: 8px 14px;
            border-radius: 50px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            border: 1px solid transparent;
            text-decoration: none;
            flex: 1;
            text-align: center;
            white-space: nowrap;
            outline: none;
        }

        .action-btn:focus,
        .action-btn:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgba(196, 177, 125, 0.35);
        }

        .action-btn:disabled {
            opacity: 0.6;
            cursor: default;
        }

        .header-logout:focus,
        .header-logout:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgba(196, 177, 125, 0.35);
        }

        .action-btn-primary {
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            color: var(--black);
        }

        .action-btn-primary:hover {
            filter: brightness(1.05);
        }

        .action-btn-outline {
            background-color: transparent;
            border: 1px solid var(--line);
            color: var(--gray-dark);
        }

        .action-btn-outline:hover {
            background-color: var(--black);
            border-color: var(--black);
            color: white;
        }

        .action-btn-danger-outline {
            background-color: transparent;
            border: 1px solid rgba(179, 38, 30, 0.3);
            color: #b3261e;
        }

        .action-btn-danger-outline:hover {
            background-color: #b3261e;
            border-color: #b3261e;
            color: white;
        }

        /* ===== Pending confirmation card ===== */
        .property-card.pending-card {
            border-color: rgba(255, 193, 7, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-icon {
            width: 84px;
            height: 84px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
            color: var(--gold-deep);
            background: linear-gradient(135deg, var(--light-gold), rgba(196,177,125,0.15));
            margin: 0 auto 24px;
        }

        .empty-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .empty-description {
            color: var(--gray);
        }

        /* ===== Tips card ===== */
        .tips-card {
            background: linear-gradient(150deg, var(--black) 0%, #2a2620 100%);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            padding: 24px 28px;
            color: var(--white);
        }

        .tips-card h4 {
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--light-gold);
            margin-bottom: 14px;
            font-weight: 700;
        }

        .tips-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 10px;
        }

        .tip-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13.5px;
            opacity: 0.9;
        }

        .tip-item i {
            color: var(--light-gold);
            font-size: 12px;
        }

        /* ===== Responsive ===== */
        @media (max-width: 992px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 14px;
            }

            .stat-card {
                padding: 16px;
            }
        }

        @media (max-width: 768px) {
            .profile-banner {
                flex-direction: column;
                text-align: center;
            }

            .profile-meta {
                justify-content: center;
            }

            .profile-actions {
                width: 100%;
            }

            .profile-actions .btn {
                flex: 1;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .listings-panel-head {
                flex-direction: column;
                align-items: stretch;
            }

            .tabs {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .dashboard {
                padding: 20px 14px 40px;
            }

            .header-container {
                padding: 0 16px;
            }
        }

        /* ===== Modals ===== */
        #propertyModal .modal-content,
        #contactModal .modal-content,
        #rentPaymentModal .modal-content,
        #editProfileModal .modal-content {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }

        #rentPaymentModal .modal-header,
        #editProfileModal .modal-header {
            border-bottom: 1px solid var(--line);
            padding: 20px 26px;
        }

        #rentPaymentModal .modal-title,
        #editProfileModal .modal-title {
            font-weight: 700;
        }

        #rentPaymentModal .modal-body,
        #editProfileModal .modal-body {
            padding: 24px 26px;
        }

        #rentPaymentModal .form-label,
        #editProfileModal .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--gray-dark);
        }

        #rentPaymentModal .form-control,
        #editProfileModal .form-control {
            border-radius: var(--radius-sm);
            border: 1px solid var(--line);
            padding: 10px 14px;
        }

        #rentPaymentModal .form-control:focus,
        #editProfileModal .form-control:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(196, 177, 125, 0.2);
        }

        #rentPaymentModal .modal-footer,
        #editProfileModal .modal-footer {
            border-top: 1px solid var(--line);
            padding: 16px 26px;
        }

        #rentPaymentModal .modal-footer .btn-primary,
        #editProfileModal .modal-footer .btn-primary {
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            border: none;
            color: var(--black);
            font-weight: 600;
            border-radius: 30px;
            padding: 9px 24px;
        }

        #rentPaymentModal .modal-footer .btn-primary:hover,
        #editProfileModal .modal-footer .btn-primary:hover {
            filter: brightness(1.05);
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

        /* ===== Custom confirm modal ===== */
        #confirmModal .modal-content {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
        }

        .confirm-icon {
            width: 64px;
            height: 64px;
            margin: 8px auto 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            background: rgba(179, 38, 30, 0.1);
            color: #b3261e;
        }

        #confirmModalMessage {
            color: var(--gray-dark);
            font-size: 14.5px;
            padding: 0 12px;
        }

        .btn-danger-custom {
            background: #b3261e;
            color: #fff;
        }

        .btn-danger-custom:hover {
            filter: brightness(1.1);
        }
    </style>
</head>
<body>
<div id="toastContainer"></div>
<header>
    <div class="header-container">
        <a href="index.php" class="logo">
            <i class="fas fa-home"></i>
            <span>BELVOIR REALTY</span>
        </a>
        <div class="header-actions">
            <a href="property-details.php" class="header-nav-link">Explore Properties</a>
            <button class="header-logout" id="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Log Out
            </button>
        </div>
    </div>
</header>

<div class="dashboard">

    <?php
    $avatar = !empty($user['profile_pic']) ? $user['profile_pic'] : 'assets/images/profilepic.jpg';

    $name = trim($user['first_name'] . ' ' . $user['last_name']);
    if ($name === '') {
        $name = $user['username'];
    }

    $bio = !empty($user['bio']) ? $user['bio'] : 'Home buyer';
    ?>

    <section class="profile-banner">
        <div class="profile-avatar-wrap">
            <img src="<?= htmlspecialchars($avatar) ?>" alt="Avatar" class="profile-avatar">
        </div>
        <div class="profile-info">
            <h1 class="profile-name"><?= htmlspecialchars($name) ?></h1>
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
        </div>
        <div class="profile-actions">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                <i class="fas fa-edit"></i> Edit Profile
            </button>
        </div>
    </section>

    <section class="stats-grid">
        <div class="stat-card<?= !empty($pending_confirmations) ? ' stat-attention' : '' ?>">
            <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
            <div>
                <div class="stat-value"><?= count($pending_confirmations) ?></div>
                <div class="stat-label">Pending Confirmations</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-heart"></i></div>
            <div>
                <div class="stat-value"><?= count($saved_properties) ?></div>
                <div class="stat-label">Saved Homes</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-key"></i></div>
            <div>
                <div class="stat-value"><?= count($purchases) ?></div>
                <div class="stat-label">Purchases</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-house-chimney"></i></div>
            <div>
                <div class="stat-value"><?= count($rentals) ?></div>
                <div class="stat-label">Rentals</div>
            </div>
        </div>
    </section>

    <section class="listings-panel">
        <div class="listings-panel-head">
            <h2 class="content-title">My Activity</h2>
            <div class="tabs">
                <?php if (!empty($pending_confirmations)): ?>
                    <div class="tab active" data-target="section-pending">
                        Pending <span class="tab-count"><?= count($pending_confirmations) ?></span>
                    </div>
                <?php endif; ?>
                <div class="tab<?= empty($pending_confirmations) ? ' active' : '' ?>" data-target="section-saved">Saved Homes</div>
                <div class="tab" data-target="section-purchases">My Purchases</div>
                <div class="tab" data-target="section-rentals">My Rentals</div>
            </div>
        </div>

        <!-- pending buyer confirmations -->
        <?php if (!empty($pending_confirmations)): ?>
            <section id="section-pending" class="tab-panel">
                <div class="property-grid">
                    <?php foreach ($pending_confirmations as $pc): ?>
                        <div class="property-card pending-card" id="pending-txn-<?= $pc['transaction_id'] ?>">
                            <div class="property-image-wrap">
                                <img src="<?= htmlspecialchars($pc['main_image'] ?: 'assets/images/default-property.jpg') ?>" class="property-image" alt="<?= htmlspecialchars($pc['title']) ?>">
                                <span class="property-status status-pending"><?= $pc['transaction_type'] === 'rental' ? 'Rental Offer' : 'Sale Offer' ?></span>
                            </div>
                            <div class="property-body">
                                <h3 class="property-title"><?= htmlspecialchars($pc['title']) ?></h3>
                                <div class="property-address">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?= htmlspecialchars($pc['address'] . ', ' . $pc['city']) ?></span>
                                </div>
                                <div class="property-note">
                                    <i class="fas fa-circle-info"></i>
                                    <span>A seller marked this property as <?= $pc['transaction_type'] === 'rental' ? 'rented' : 'sold' ?> to you on <?= htmlspecialchars($pc['transaction_date']) ?>. Confirm to accept, or decline to put it back on the market.</span>
                                </div>
                                <div class="property-price">
                                    €<?= number_format($pc['amount'], 0) ?>
                                    <?php if ($pc['transaction_type'] === 'rental'): ?><small>/ month</small><?php endif; ?>
                                </div>
                            </div>
                            <div class="property-actions">
                                <button class="action-btn action-btn-danger-outline" onclick="respondToTransaction(<?= $pc['transaction_id'] ?>, 'decline', this)">
                                    <i class="fas fa-xmark"></i> Decline
                                </button>
                                <button class="action-btn action-btn-primary" onclick="respondToTransaction(<?= $pc['transaction_id'] ?>, 'accept', this)">
                                    <i class="fas fa-check"></i> Confirm
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- saved homes -->
        <section id="section-saved" class="tab-panel" <?= !empty($pending_confirmations) ? 'style="display:none"' : '' ?>>
            <?php if (!empty($saved_properties)): ?>
                <div class="property-grid">
                    <?php foreach ($saved_properties as $p): ?>
                        <div class="property-card" id="saved-property-<?= $p['property_id'] ?>">
                            <div class="property-image-wrap">
                                <img src="<?= htmlspecialchars($p['main_image'] ?: 'assets/images/default-property.jpg') ?>" class="property-image" alt="<?= htmlspecialchars($p['title']) ?>">
                                <span class="property-status status-saved">Saved</span>
                            </div>
                            <div class="property-body">
                                <h3 class="property-title"><?= htmlspecialchars($p['title']) ?></h3>
                                <div class="property-address">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?= htmlspecialchars($p['address'] . ', ' . $p['city']) ?></span>
                                </div>
                                <div class="property-features">
                                    <?php if ((int)$p['bedrooms'] > 0): ?>
                                        <span class="feature-badge"><i class="fas fa-bed"></i> <?= (int)$p['bedrooms'] ?></span>
                                    <?php endif; ?>
                                    <?php if ((int)$p['bathrooms'] > 0): ?>
                                        <span class="feature-badge"><i class="fas fa-bath"></i> <?= (int)$p['bathrooms'] ?></span>
                                    <?php endif; ?>
                                    <?php if ((int)$p['sq_ft'] > 0): ?>
                                        <span class="feature-badge"><i class="fas fa-ruler-combined"></i> <?= (int)$p['sq_ft'] ?> m²</span>
                                    <?php endif; ?>
                                </div>
                                <div class="property-price">€<?= number_format($p['price'], 0) ?></div>
                            </div>
                            <div class="property-actions">
                                <a href="javascript:void(0);" class="action-btn action-btn-primary" onclick="openPropertyModal(<?= $p['property_id'] ?>)">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <button class="action-btn action-btn-outline" onclick="openContactModal(<?= $p['user_id'] ?>)">
                                    <i class="fas fa-user"></i> Contact
                                </button>
                                <button class="action-btn action-btn-outline" onclick="removeSavedProperty(<?= $p['property_id'] ?>, this)">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-heart"></i></div>
                    <h3 class="empty-title">No Saved Homes Yet</h3>
                    <p class="empty-description">Browse listings and save your favorites to see them here.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- my purchases -->
        <section id="section-purchases" class="tab-panel" style="display:none">
            <?php if (!empty($purchases)): ?>
                <div class="property-grid">
                    <?php foreach ($purchases as $t): ?>
                        <div class="property-card">
                            <div class="property-image-wrap">
                                <img src="<?= htmlspecialchars($t['main_image'] ?: 'assets/images/default-property.jpg') ?>" class="property-image" alt="<?= htmlspecialchars($t['title']) ?>">
                                <span class="property-status status-purchase">Purchased</span>
                            </div>
                            <div class="property-body">
                                <h3 class="property-title"><?= htmlspecialchars($t['title']) ?></h3>
                                <div class="property-address">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?= htmlspecialchars($t['address'] . ', ' . $t['city']) ?></span>
                                </div>
                                <div class="meta-list">
                                    <div class="meta-row"><i class="fas fa-calendar-alt"></i><span>Purchased <strong><?= htmlspecialchars($t['transaction_date']) ?></strong></span></div>
                                    <div class="meta-row"><i class="fas fa-circle-info"></i><span>Status: <strong><?= ucfirst($t['status']) ?></strong></span></div>
                                </div>
                                <div class="property-price">€<?= number_format($t['amount'], 0) ?></div>
                            </div>
                            <div class="property-actions">
                                <a href="javascript:void(0);" class="action-btn action-btn-primary" onclick="openPropertyModal(<?= $t['property_id'] ?>)">
                                    <i class="fas fa-eye"></i> View Property
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-key"></i></div>
                    <h3 class="empty-title">No Purchases Yet</h3>
                    <p class="empty-description">Once you complete a purchase, it'll show up here.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- my rentals -->
        <section id="section-rentals" class="tab-panel" style="display:none">
            <?php if (!empty($rentals)): ?>
                <div class="property-grid">
                    <?php foreach ($rentals as $r): ?>
                        <div class="property-card">
                            <div class="property-image-wrap">
                                <img src="<?= htmlspecialchars($r['main_image'] ?: 'assets/images/default-property.jpg') ?>" class="property-image" alt="<?= htmlspecialchars($r['title']) ?>">
                                <span class="property-status <?= $r['status'] === 'completed' ? 'status-completed' : 'status-pending' ?>"><?= $r['status'] === 'completed' ? 'Paid' : 'Rent Due' ?></span>
                            </div>
                            <div class="property-body">
                                <h3 class="property-title"><?= htmlspecialchars($r['title']) ?></h3>
                                <div class="property-address">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?= htmlspecialchars($r['address'] . ', ' . $r['city']) ?></span>
                                </div>
                                <div class="meta-list">
                                    <div class="meta-row"><i class="fas fa-calendar-alt"></i><span><?= htmlspecialchars($r['transaction_date']) ?></span></div>
                                    <div class="meta-row"><i class="fas fa-circle-info"></i><span>Status: <strong><?= ucfirst($r['status']) ?></strong></span></div>
                                </div>
                                <div class="property-price">€<?= number_format($r['amount'], 0) ?> <small>/ month</small></div>
                            </div>
                            <div class="property-actions">
                                <?php if ($r['status'] !== 'completed'): ?>
                                    <button class="action-btn action-btn-primary" onclick="openRentPaymentModal(<?= $r['transaction_id'] ?>)">
                                        <i class="fas fa-money-bill-wave"></i> Pay Rent
                                    </button>
                                <?php else: ?>
                                    <button class="action-btn action-btn-outline" disabled>
                                        <i class="fas fa-check"></i> Paid
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-house-chimney"></i></div>
                    <h3 class="empty-title">No Rentals Yet</h3>
                    <p class="empty-description">When you rent a home, it'll appear here.</p>
                </div>
            <?php endif; ?>
        </section>
    </section>

    <section class="tips-card">
        <h4>Tips for Buyers</h4>
        <div class="tips-grid">
            <div class="tip-item"><i class="fas fa-check"></i><span>Save homes to compare them side by side</span></div>
            <div class="tip-item"><i class="fas fa-check"></i><span>Message the agent directly with questions</span></div>
            <div class="tip-item"><i class="fas fa-check"></i><span>Confirm offers promptly to secure your purchase</span></div>
            <div class="tip-item"><i class="fas fa-check"></i><span>Check back often - new listings appear weekly</span></div>
        </div>
    </section>

</div>

<script>
    const CSRF_TOKEN = "<?= \App\Csrf::token() ?>";

    // toast notifications, replaces alert()
    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `app-toast app-toast-${type}`;

        const icon = document.createElement('i');
        icon.className = `fas ${type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'}`;
        const text = document.createElement('span');
        text.textContent = message;

        toast.appendChild(icon);
        toast.appendChild(text);
        container.appendChild(toast);

        requestAnimationFrame(() => toast.classList.add('show'));

        setTimeout(() => {
            toast.classList.remove('show');
            toast.addEventListener('transitionend', () => toast.remove(), { once: true });
        }, 3500);
    }

    // promise-based confirm dialog, replaces window.confirm()
    function confirmAction(message, confirmLabel = 'Confirm') {
        return new Promise(resolve => {
            const modalEl = document.getElementById('confirmModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            const confirmBtn = document.getElementById('confirmModalConfirmBtn');

            document.getElementById('confirmModalMessage').textContent = message;
            confirmBtn.textContent = confirmLabel;

            const onConfirm = () => {
                cleanup();
                resolve(true);
                modal.hide();
            };
            const onHidden = () => {
                cleanup();
                resolve(false);
            };
            function cleanup() {
                confirmBtn.removeEventListener('click', onConfirm);
                modalEl.removeEventListener('hidden.bs.modal', onHidden);
            }

            confirmBtn.addEventListener('click', onConfirm);
            modalEl.addEventListener('hidden.bs.modal', onHidden);
            modal.show();
        });
    }

    // remember which tab was open so a reload doesn't reset the view
    const TAB_STORAGE_KEY = 'buyerpage_active_tab';

    document.querySelectorAll('.tabs .tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.tabs .tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');

            document.querySelectorAll('.tab-panel').forEach(panel => panel.style.display = 'none');
            document.getElementById(tab.dataset.target).style.display = 'block';

            sessionStorage.setItem(TAB_STORAGE_KEY, tab.dataset.target);
        });
    });

    (function restoreActiveTab() {
        const savedTab = sessionStorage.getItem(TAB_STORAGE_KEY);
        if (!savedTab) return;

        const tabEl = document.querySelector(`.tabs .tab[data-target="${savedTab}"]`);
        if (tabEl) tabEl.click();
    })();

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
                showToast("Failed to load property details.", 'error');
            });
    }

    async function removeSavedProperty(propertyId, buttonElement) {
        const confirmed = await confirmAction("Remove this property from your saved homes?", "Remove");
        if (!confirmed) return;

        buttonElement.disabled = true;
        const originalHtml = buttonElement.innerHTML;
        buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        fetch('remove_saved_property.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'property_id=' + encodeURIComponent(propertyId) + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
        })
            .then(response => response.text())
            .then(result => {
                if (result.trim() === 'success') {
                    const card = document.getElementById('saved-property-' + propertyId);
                    if (card) card.remove();
                    showToast("Property removed from saved homes.");
                } else {
                    showToast("Failed to remove property: " + result, 'error');
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = originalHtml;
                }
            })
            .catch(err => {
                console.error(err);
                showToast("An error occurred while removing the property.", 'error');
                buttonElement.disabled = false;
                buttonElement.innerHTML = originalHtml;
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
                showToast("Unable to load agent info.", 'error');
            });
    }

    async function respondToTransaction(transactionId, action, buttonElement) {
        if (action === 'decline') {
            const confirmed = await confirmAction("Decline this offer and put the property back on the market?", "Decline");
            if (!confirmed) return;
        }

        const card = document.getElementById('pending-txn-' + transactionId);
        const buttons = card ? card.querySelectorAll('button') : [buttonElement];
        buttons.forEach(btn => btn.disabled = true);
        const originalText = buttonElement.innerHTML;
        buttonElement.innerHTML = action === 'accept' ? 'Confirming...' : 'Declining...';

        fetch('respond_to_transaction.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'transaction_id=' + encodeURIComponent(transactionId) +
                '&action=' + encodeURIComponent(action) +
                '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
        })
            .then(response => response.text())
            .then(result => {
                if (result.trim() === 'success') {
                    showToast(action === 'accept' ? "Offer confirmed." : "Offer declined.");
                    if (card) card.remove();
                } else {
                    showToast("Failed to respond: " + result, 'error');
                    buttons.forEach(btn => btn.disabled = false);
                    buttonElement.innerHTML = originalText;
                }
            })
            .catch(err => {
                console.error(err);
                showToast("An error occurred while responding.", 'error');
                buttons.forEach(btn => btn.disabled = false);
                buttonElement.innerHTML = originalText;
            });
    }

    const sampleAccounts = [
        { cardNumber: '1234567890123456', cvc: '123', expiry: '12/25' },
        { cardNumber: '9876543210987654', cvc: '456', expiry: '11/24' }
    ];

    function openRentPaymentModal(transactionId) {
        document.getElementById('transaction_id').value = transactionId;
        document.getElementById('rentPaymentForm').reset();
        document.getElementById('rentPaymentError').textContent = '';
        const payBtn = document.getElementById('rentPaymentSubmitBtn');
        payBtn.disabled = false;
        payBtn.textContent = 'Pay';
        new bootstrap.Modal(document.getElementById('rentPaymentModal')).show();
    }

    document.getElementById('rentPaymentForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const cardNumber = document.getElementById('cardNumber').value.trim();
        const cvc = document.getElementById('cvc').value.trim();
        const expiry = document.getElementById('expiry').value.trim();
        const transactionId = document.getElementById('transaction_id').value;
        const payBtn = document.getElementById('rentPaymentSubmitBtn');

        const isValid = sampleAccounts.some(acc =>
            acc.cardNumber === cardNumber && acc.cvc === cvc && acc.expiry === expiry
        );

        if (!isValid) {
            document.getElementById('rentPaymentError').textContent = 'Invalid payment details.';
            return;
        }

        payBtn.disabled = true;
        payBtn.textContent = 'Processing...';
        document.getElementById('rentPaymentError').textContent = '';

        fetch('pay_rent.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `transaction_id=${transactionId}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
        })
            .then(res => res.text())
            .then(data => {
                if (data.trim() === 'success') {
                    showToast('Payment successful!');
                    setTimeout(() => location.reload(), 900);
                } else {
                    document.getElementById('rentPaymentError').textContent = data;
                    payBtn.disabled = false;
                    payBtn.textContent = 'Pay';
                }
            })
            .catch(err => {
                document.getElementById('rentPaymentError').textContent = 'An error occurred. Please try again.';
                payBtn.disabled = false;
                payBtn.textContent = 'Pay';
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

<!-- rent payment -->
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
                    <button type="submit" class="btn btn-primary" id="rentPaymentSubmitBtn">Pay</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- custom confirm dialog, replaces window.confirm() -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center pt-4">
                <div class="confirm-icon"><i class="fas fa-triangle-exclamation"></i></div>
                <p id="confirmModalMessage" class="mb-0"></p>
            </div>
            <div class="modal-footer border-0 justify-content-center pb-4">
                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger-custom" id="confirmModalConfirmBtn" style="border-radius:50px; padding:11px 20px; font-weight:600; font-size:14px; border:none; cursor:pointer;">Confirm</button>
            </div>
        </div>
    </div>
</div>

<!-- edit profile -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="editprofile.php" method="POST" enctype="multipart/form-data">
                <?= \App\Csrf::field() ?>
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
