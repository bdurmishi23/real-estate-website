<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Auth;
use App\Models\PropertyModel;
use App\Models\UserModel;

// if logged in
$user_id = Auth::requireLogin();
if ($user_id <= 0) {
    die("Invalid session user_id.");
}

// get user
$user = (new UserModel($conn))->findById($user_id);

if (!$user) {
    session_destroy();
    header("Location: login.php?error=user_not_found");
    exit;
}

// this dashboard is seller-only; buyers have their own dashboard
if ($user['role'] !== 'seller') {
    header("Location: buyerpage.php");
    exit;
}

//active listed properties
$propertyModel = new PropertyModel($conn);
$properties = $propertyModel->activeForSeller($user_id);
//sold or rented properties
$properties_sold = $propertyModel->soldOrRentedForSeller($user_id);

//dashboard summary stats, computed from the seller's own listings.
//Sale value and rental income are kept separate rather than summed together
//- a one-time sale price and a recurring monthly rent aren't the same kind
//of number, and adding them produces a total that doesn't mean anything.
$activeCount = count($properties);
$soldRentedCount = count($properties_sold);
$allListings = array_merge($properties, $properties_sold);
$saleValue = array_sum(array_column(
    array_filter($allListings, fn($p) => strtolower($p['transaction_type']) === 'sale'),
    'price'
));
$monthlyRentalIncome = array_sum(array_column(
    array_filter($allListings, fn($p) => strtolower($p['transaction_type']) === 'rent'),
    'price'
));
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Belvoir Realty - User Profile</title>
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
            /* Bootstrap 5.3 drives .btn-primary's colors through these custom
               properties rather than plain color/border-color, so overriding
               background/border directly isn't enough on its own - neutralize
               the variables it reads from too. */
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
        }

        .tab {
            padding: 9px 20px;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray);
            font-size: 14px;
            border-radius: 30px;
            transition: var(--transition);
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

        .status-active {
            background-color: #e3f3ea;
            color: #1e7a46;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-sold {
            background-color: rgba(11,11,12,0.75);
            color: #fff;
        }

        .status-rented {
            background-color: #e4edf9;
            color: #2f5f9e;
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

        .property-price {
            font-weight: 800;
            font-size: 18px;
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px dashed var(--line);
        }

        .property-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 0 18px 18px;
        }

        .action-btn {
            padding: 7px 14px;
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

        .header-logout:focus,
        .header-logout:focus-visible,
        .status-dropdown-trigger:focus,
        .status-dropdown-trigger:focus-visible {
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

        /* ===== Custom status dropdown ===== */
        .status-dropdown {
            position: relative;
            margin: 0 18px 18px;
        }

        .status-dropdown-trigger {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 16px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid var(--line);
            color: var(--gray-dark);
            background-color: var(--off-white);
            cursor: pointer;
            transition: var(--transition);
        }

        .status-dropdown-trigger:hover {
            border-color: var(--gold);
        }

        .status-dropdown-trigger i {
            font-size: 11px;
            color: var(--gold-deep);
            transition: transform 0.25s var(--ease);
        }

        .status-dropdown.open .status-dropdown-trigger {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(196, 177, 125, 0.2);
        }

        .status-dropdown.open .status-dropdown-trigger i {
            transform: rotate(180deg);
        }

        .status-dropdown-menu {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% + 8px);
            background: var(--white);
            border-radius: 14px;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--line);
            padding: 6px;
            z-index: 30;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-6px);
            transition: opacity 0.2s var(--ease), transform 0.2s var(--ease), visibility 0.2s;
        }

        .status-dropdown.open .status-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .status-dropdown-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            color: var(--gray-dark);
            cursor: pointer;
            transition: var(--transition);
        }

        .status-dropdown-option i {
            width: 16px;
            text-align: center;
            color: var(--gold-deep);
            font-size: 12px;
        }

        .status-dropdown-option:hover {
            background: var(--off-white);
            color: var(--black);
        }

        .status-dropdown-option.selected {
            background: linear-gradient(135deg, var(--light-gold), rgba(196, 177, 125, 0.15));
            font-weight: 700;
            color: var(--black);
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
        #addPropertyModal .modal-content,
        #editPropertyModal .modal-content,
        #buyerUsernameModal .modal-content,
        #editProfileModal .modal-content {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }

        #addPropertyModal .modal-header,
        #buyerUsernameModal .modal-header,
        #editProfileModal .modal-header {
            border-bottom: 1px solid var(--line);
            padding: 20px 26px;
        }

        #addPropertyModal .modal-title,
        #buyerUsernameModal .modal-title,
        #editProfileModal .modal-title {
            font-weight: 700;
        }

        #addPropertyModal .modal-body,
        #buyerUsernameModal .modal-body,
        #editProfileModal .modal-body {
            padding: 24px 26px;
        }

        #addPropertyModal .form-label,
        #buyerUsernameModal .form-label,
        #editProfileModal .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--gray-dark);
        }

        #addPropertyModal .form-control,
        #addPropertyModal .form-select,
        #buyerUsernameModal .form-control,
        #editProfileModal .form-control {
            border-radius: var(--radius-sm);
            border: 1px solid var(--line);
            padding: 10px 14px;
        }

        #addPropertyModal .form-control:focus,
        #addPropertyModal .form-select:focus,
        #buyerUsernameModal .form-control:focus,
        #editProfileModal .form-control:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(196, 177, 125, 0.2);
        }

        #addPropertyModal .modal-footer,
        #buyerUsernameModal .modal-footer,
        #editProfileModal .modal-footer {
            border-top: 1px solid var(--line);
            padding: 16px 26px;
        }

        #addPropertyModal .modal-footer .btn-primary,
        #buyerUsernameModal .modal-footer .btn-primary,
        #editProfileModal .modal-footer .btn-primary {
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            border: none;
            color: var(--black);
            font-weight: 600;
            border-radius: 30px;
            padding: 9px 24px;
        }

        #addPropertyModal .modal-footer .btn-primary:hover,
        #buyerUsernameModal .modal-footer .btn-primary:hover,
        #editProfileModal .modal-footer .btn-primary:hover {
            filter: brightness(1.05);
        }

        #addPropertyModal .modal-footer .btn-secondary,
        #buyerUsernameModal .modal-footer .btn-outline-secondary {
            border-radius: 30px;
            padding: 9px 24px;
        }

        .buyer-modal-divider {
            display: flex;
            align-items: center;
            text-align: center;
            color: var(--gray);
            font-size: 12px;
            margin: 16px 0 14px;
        }

        .buyer-modal-divider::before,
        .buyer-modal-divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid var(--line);
        }

        .buyer-modal-divider span {
            padding: 0 12px;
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

        /* ===== Buyer info on sold/rented cards ===== */
        .property-buyer {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            color: var(--gray);
            margin-bottom: 12px;
        }

        .property-buyer i {
            color: var(--gold-deep);
        }

        .property-buyer strong {
            color: var(--gray-dark);
            font-weight: 600;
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
        <button class="header-logout" id="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </button>
    </div>
</header>

<div class="dashboard">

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
                <?php if (! empty($user['phone'])): ?>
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
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-house-chimney"></i></div>
            <div>
                <div class="stat-value"><?= $activeCount ?></div>
                <div class="stat-label">Active Listings</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-handshake"></i></div>
            <div>
                <div class="stat-value"><?= $soldRentedCount ?></div>
                <div class="stat-label">Sold / Rented</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-sack-dollar"></i></div>
            <div>
                <div class="stat-value">€<?= number_format($saleValue, 0) ?></div>
                <div class="stat-label">Sale Value</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-calendar-days"></i></div>
            <div>
                <div class="stat-value">€<?= number_format($monthlyRentalIncome, 0) ?></div>
                <div class="stat-label">Monthly Rental Income</div>
            </div>
        </div>
    </section>

    <section class="listings-panel">
        <div class="listings-panel-head">
            <h2 class="content-title">My Properties</h2>
            <div class="tabs">
                <div class="tab active" data-target="active">Active Listings</div>
                <div class="tab" data-target="sold">Sold/Rented</div>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPropertyModal">
                <i class="fas fa-plus"></i> List Property
            </button>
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
                <div class="property-grid">
                    <?php foreach ($properties as $p): ?>
                        <div class="property-card">
                            <div class="property-image-wrap">
                                <img src="<?= htmlspecialchars($p['main_image'] ?: 'assets/images/default-property.jpg') ?>" class="property-image" alt="<?= htmlspecialchars($p['title']) ?>">
                                <span class="property-status status-<?= htmlspecialchars($p['status']) ?>"><?= htmlspecialchars($p['status']) ?></span>
                            </div>
                            <div class="property-body">
                                <h3 class="property-title"><?= htmlspecialchars($p['title']) ?></h3>
                                <div class="property-address">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?= htmlspecialchars($p['address'] . ', ' . $p['city']) ?></span>
                                </div>
                                <div class="property-features">
                                    <span class="feature-badge"><i class="fas fa-home"></i> <?= htmlspecialchars($p['property_type']) ?></span>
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
                                <button class="action-btn action-btn-outline" onclick="openEditModal(<?= $p['property_id'] ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="action-btn action-btn-outline" onclick="deleteProperty(<?= $p['property_id'] ?>, this)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <div class="status-dropdown">
                                <button type="button" class="status-dropdown-trigger" onclick="toggleStatusDropdown(this)">
                                    <span class="status-dropdown-label"><?= htmlspecialchars(ucfirst($p['status'])) ?></span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="status-dropdown-menu">
                                    <div class="status-dropdown-option<?= $p['status'] === 'active' ? ' selected' : '' ?>" onclick="selectStatus(this, <?= $p['property_id'] ?>, 'active')">
                                        <i class="fas fa-circle-check"></i> Active
                                    </div>
                                    <?php if (strtolower($p['transaction_type']) === 'sale'): ?>
                                        <div class="status-dropdown-option<?= $p['status'] === 'sold' ? ' selected' : '' ?>" onclick="selectStatus(this, <?= $p['property_id'] ?>, 'sold')">
                                            <i class="fas fa-tag"></i> Mark as Sold
                                        </div>
                                    <?php elseif (strtolower($p['transaction_type']) === 'rent'): ?>
                                        <div class="status-dropdown-option<?= $p['status'] === 'rented' ? ' selected' : '' ?>" onclick="selectStatus(this, <?= $p['property_id'] ?>, 'rented')">
                                            <i class="fas fa-key"></i> Mark as Rented
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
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
                <div class="property-grid">
                    <?php foreach ($properties_sold as $p): ?>
                        <div class="property-card">
                            <div class="property-image-wrap">
                                <img src="<?= htmlspecialchars($p['main_image'] ?: 'assets/images/default-property.jpg') ?>" class="property-image" alt="<?= htmlspecialchars($p['title']) ?>">
                                <span class="property-status status-<?= htmlspecialchars($p['status']) ?>"><?= htmlspecialchars($p['status']) ?></span>
                            </div>
                            <div class="property-body">
                                <h3 class="property-title"><?= htmlspecialchars($p['title']) ?></h3>
                                <div class="property-address">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?= htmlspecialchars($p['address'] . ', ' . $p['city']) ?></span>
                                </div>
                                <div class="property-features">
                                    <span class="feature-badge"><i class="fas fa-home"></i> <?= htmlspecialchars($p['property_type']) ?></span>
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
                                <?php if (!empty($p['buyer_display_name'])): ?>
                                    <div class="property-buyer">
                                        <i class="fas fa-user"></i>
                                        <span><?= $p['status'] === 'rented' ? 'Rented to' : 'Sold to' ?>: <strong><?= htmlspecialchars($p['buyer_display_name']) ?></strong></span>
                                    </div>
                                <?php endif; ?>
                                <div class="property-price">€<?= number_format($p['price'], 0) ?></div>
                            </div>
                            <div class="property-actions">
                                <a href="javascript:void(0);" class="action-btn action-btn-primary" onclick="openPropertyModal(<?= $p['property_id'] ?>)">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <button class="action-btn action-btn-outline" onclick="openEditModal(<?= $p['property_id'] ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="action-btn action-btn-outline" onclick="deleteProperty(<?= $p['property_id'] ?>, this)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <div class="status-dropdown">
                                <button type="button" class="status-dropdown-trigger" onclick="toggleStatusDropdown(this)">
                                    <span class="status-dropdown-label"><?= $p['status'] === 'active' ? 'Back to Active' : htmlspecialchars(ucfirst($p['status'])) ?></span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="status-dropdown-menu">
                                    <div class="status-dropdown-option<?= $p['status'] === 'active' ? ' selected' : '' ?>" onclick="selectStatus(this, <?= $p['property_id'] ?>, 'active')">
                                        <i class="fas fa-rotate-left"></i> Back to Active
                                    </div>
                                    <?php if (strtolower($p['transaction_type']) === 'sale'): ?>
                                        <div class="status-dropdown-option<?= $p['status'] === 'sold' ? ' selected' : '' ?>" onclick="selectStatus(this, <?= $p['property_id'] ?>, 'sold')">
                                            <i class="fas fa-tag"></i> Sold
                                        </div>
                                    <?php elseif (strtolower($p['transaction_type']) === 'rent'): ?>
                                        <div class="status-dropdown-option<?= $p['status'] === 'rented' ? ' selected' : '' ?>" onclick="selectStatus(this, <?= $p['property_id'] ?>, 'rented')">
                                            <i class="fas fa-key"></i> Rented
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </section>

    <section class="tips-card">
        <h4>Tips for Sellers</h4>
        <div class="tips-grid">
            <div class="tip-item"><i class="fas fa-check"></i><span>Consider staging your property</span></div>
            <div class="tip-item"><i class="fas fa-check"></i><span>Professional photos increase views</span></div>
            <div class="tip-item"><i class="fas fa-check"></i><span>Price competitively for a quick sale</span></div>
            <div class="tip-item"><i class="fas fa-check"></i><span>Highlight unique features</span></div>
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
    function confirmAction(message, confirmLabel = 'Delete') {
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

    // shows a thumbnail preview as soon as an image file is chosen, before upload
    function previewImage(input, previewImgId) {
        const file = input.files && input.files[0];
        const img = document.getElementById(previewImgId);
        if (!img) return;

        if (!file) {
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            img.src = e.target.result;
            img.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }

    // remember which tab was open so a reload after an action (delete,
    // status change, etc.) doesn't dump the seller back on "Active Listings"
    const TAB_STORAGE_KEY = 'userpage_active_tab';

    document.querySelectorAll('.tabs .tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.tabs .tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');

            document.querySelectorAll('.tab-panel').forEach(panel => panel.style.display = 'none');
            document.getElementById(tab.dataset.target).style.display = 'block';

            sessionStorage.setItem(TAB_STORAGE_KEY, tab.dataset.target);
        });
    });

    // restore whichever tab was open before this page load (e.g. after a
    // reload triggered by deleting/editing something from "Sold/Rented")
    (function restoreActiveTab() {
        const savedTab = sessionStorage.getItem(TAB_STORAGE_KEY);
        if (!savedTab) return;

        const tabEl = document.querySelector(`.tabs .tab[data-target="${savedTab}"]`);
        if (tabEl) tabEl.click();
    })();

    // disable the submit button on the Add/Edit Property forms once
    // submitted, so a slow upload can't be double-submitted by an extra
    // click (the Edit form is loaded dynamically, so this is delegated)
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form.closest('#addPropertyModal') || form.closest('#editPropertyModal')) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';
            }
        }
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
                showToast("Failed to load property details.", 'error');
            });
    }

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
                showToast("Failed to load edit form.", 'error');
            });
    }

    async function deleteProperty(propertyId, button) {
        const confirmed = await confirmAction("Are you sure you want to delete this property? This cannot be undone.", "Delete");
        if (!confirmed) return;

        button.disabled = true;
        const originalHtml = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        fetch('delete_property.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `property_id=${propertyId}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
        })
            .then(response => response.text())
            .then(result => {
                result = result.trim();
                if (result === 'success') {
                    showToast("Property deleted successfully.");
                    setTimeout(() => location.reload(), 900);
                } else if (result === 'has_history') {
                    showToast("This property has sale/rental history and can't be deleted.", 'error');
                    button.disabled = false;
                    button.innerHTML = originalHtml;
                } else {
                    showToast("Failed to delete property: " + result, 'error');
                    button.disabled = false;
                    button.innerHTML = originalHtml;
                }
            })
            .catch(error => {
                showToast("An error occurred: " + error, 'error');
                button.disabled = false;
                button.innerHTML = originalHtml;
            });
    }

    // custom status dropdown (replaces the native <select>)
    function toggleStatusDropdown(trigger) {
        const dropdown = trigger.closest('.status-dropdown');
        const isOpen = dropdown.classList.contains('open');

        document.querySelectorAll('.status-dropdown.open').forEach(d => d.classList.remove('open'));

        if (!isOpen) {
            dropdown.classList.add('open');
        }
    }

    function selectStatus(optionEl, propertyId, value) {
        const dropdown = optionEl.closest('.status-dropdown');
        dropdown.classList.remove('open');
        updateStatus(propertyId, value, dropdown.querySelector('.status-dropdown-trigger'));
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.status-dropdown')) {
            document.querySelectorAll('.status-dropdown.open').forEach(d => d.classList.remove('open'));
        }
    });

    function updateStatus(propertyId, newStatus, trigger) {
        if (newStatus === 'sold' || newStatus === 'rented') {
            document.getElementById('modal-property-id').value = propertyId;
            document.getElementById('modal-new-status').value = newStatus;
            document.getElementById('buyer-username-input').value = '';
            document.getElementById('buyer-name-input').value = '';

            const modal = new bootstrap.Modal(document.getElementById('buyerUsernameModal'));
            modal.show();
        } else {
            if (trigger) trigger.disabled = true;

            fetch('update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `property_id=${propertyId}&status=${encodeURIComponent(newStatus)}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
            })
                .then(response => response.text())
                .then(data => {
                    if (data.trim() === 'success') {
                        showToast("Status updated successfully.");
                        setTimeout(() => location.reload(), 900);
                    } else {
                        showToast("Error: " + data, 'error');
                        if (trigger) trigger.disabled = false;
                    }
                })
                .catch(err => {
                    showToast("Request failed: " + err, 'error');
                    if (trigger) trigger.disabled = false;
                });
        }
    }

    function submitBuyerUsername() {
        const buyerUsername = document.getElementById('buyer-username-input').value.trim();
        const buyerName = document.getElementById('buyer-name-input').value.trim();
        const propertyId = document.getElementById('modal-property-id').value;
        const newStatus = document.getElementById('modal-new-status').value;

        if (!buyerUsername && !buyerName) {
            showToast("Enter either the buyer's username or their name.", 'error');
            return;
        }

        if (buyerUsername && buyerName) {
            showToast("Enter only one: either a username or a name, not both.", 'error');
            return;
        }

        const buyerParam = buyerUsername
            ? `buyer_username=${encodeURIComponent(buyerUsername)}`
            : `buyer_name=${encodeURIComponent(buyerName)}`;

        const confirmBtn = document.getElementById('buyerAssignConfirmBtn');
        confirmBtn.disabled = true;
        const originalText = confirmBtn.textContent;
        confirmBtn.textContent = 'Confirming...';

        fetch('update_status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `property_id=${propertyId}&status=${encodeURIComponent(newStatus)}&${buyerParam}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
        })
            .then(response => response.text())
            .then(data => {
                if (data.trim() === 'success') {
                    bootstrap.Modal.getInstance(document.getElementById('buyerUsernameModal'))?.hide();
                    showToast("Status updated and buyer assigned.");
                    setTimeout(() => location.reload(), 900);
                } else {
                    showToast("Error: " + data, 'error');
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = originalText;
                }
            })
            .catch(err => {
                showToast("Request failed: " + err, 'error');
                confirmBtn.disabled = false;
                confirmBtn.textContent = originalText;
            });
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
                        <input type="number" class="form-control" name="price" step="0.01" min="0" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="bedrooms" class="form-label">Bedrooms</label>
                            <input type="number" class="form-control" name="bedrooms" min="0" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="bathrooms" class="form-label">Bathrooms</label>
                            <input type="number" class="form-control" name="bathrooms" min="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="sq_ft" class="form-label">Square Feet</label>
                        <input type="number" class="form-control" name="sq_ft" min="0" required>
                    </div>

                    <div class="mb-3">
                        <label for="main_image" class="form-label">Main Image</label>
                        <input type="file" class="form-control" name="main_image" accept="image/*" onchange="previewImage(this, 'addImagePreview')">
                        <small class="text-muted">Optional - you can add one later from Edit.</small>
                        <img id="addImagePreview" src="" alt="Preview" class="img-fluid rounded mt-2" style="max-height: 180px; display: none;">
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
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Buyer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="buyer-username-input">Buyer's username</label>
                <input type="text" id="buyer-username-input" class="form-control mb-2" placeholder="e.g. sara_buyer">
                <div class="buyer-modal-divider"><span>or, if they don't have an account</span></div>
                <label class="form-label" for="buyer-name-input">Buyer's full name</label>
                <input type="text" id="buyer-name-input" class="form-control" placeholder="e.g. Sara Lila">
                <input type="hidden" id="modal-property-id">
                <input type="hidden" id="modal-new-status">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="buyerAssignConfirmBtn" onclick="submitBuyerUsername()">Confirm</button>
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
                <button type="button" class="btn btn-danger-custom" id="confirmModalConfirmBtn" style="border-radius:50px; padding:11px 20px; font-weight:600; font-size:14px; border:none; cursor:pointer;">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- edit profile modal -->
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
