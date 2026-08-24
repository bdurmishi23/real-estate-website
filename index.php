<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Models\PropertyModel;
use App\Models\UserModel;

$agents = (new UserModel($conn))->sellers();
$activeProperties = (new PropertyModel($conn))->activeListings(3);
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
            background-color: var(--white);
        }

        img {
            max-width: 100%;
        }

        /* ===== Navbar ===== */
        .navbar {
            background: linear-gradient(180deg, rgba(11,11,12,0.85) 0%, rgba(11,11,12,0.35) 100%);
            backdrop-filter: blur(6px);
            padding: 18px 0;
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            transition: background 0.3s var(--ease);
        }

        .navbar-brand {
            color: var(--gold);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-size: clamp(1.15rem, 1.5vw, 1.5rem);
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
            min-height: 72vh;
            background:
                linear-gradient(180deg, rgba(11,11,12,0.55) 0%, rgba(11,11,12,0.25) 55%, rgba(11,11,12,0.55) 100%),
                url('assets/images/homepage.jpg');
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 140px 20px 80px;
        }

        .hero-content {
            text-align: center;
            width: min(90%, 780px);
            z-index: 10;
        }

        .hero-title {
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.15;
        }

        .hero-title span {
            display: block;
        }

        .hero-title .regular {
            font-size: clamp(1.6rem, 4vw, 2.5rem);
            color: var(--white);
        }

        .hero-title .highlight {
            font-size: clamp(2.2rem, 6vw, 3.6rem);
            background: linear-gradient(100deg, var(--light-gold), var(--gold) 55%, var(--gold-deep));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin: 8px 0;
        }

        .search-box {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-radius: var(--radius-md);
            padding: 18px;
            margin-top: 36px;
            box-shadow: var(--shadow-lg);
            display: flex;
            gap: 14px;
        }

        .search-input {
            position: relative;
            flex-grow: 1;
        }

        .search-input input {
            width: 100%;
            padding: 15px 20px 15px 45px;
            border-radius: var(--radius-sm);
            border: none;
            background-color: rgba(255, 255, 255, 0.95);
            font-size: 0.95rem;
        }

        .search-input input:focus {
            outline: 2px solid var(--gold);
        }

        .search-input i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        .search-btn {
            background: linear-gradient(120deg, var(--light-gold), var(--gold));
            color: var(--black);
            border: none;
            padding: 15px 32px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            letter-spacing: 0.3px;
            transition: all 0.3s var(--ease);
            white-space: nowrap;
        }

        .search-btn:hover {
            filter: brightness(1.06);
            transform: translateY(-2px);
            box-shadow: var(--shadow-gold);
        }

        /* ===== Category ===== */
        .category-section {
            position: relative;
            background-color: var(--white);
            color: var(--black);
            padding: 120px 0 80px;
            margin-top: -90px;
            z-index: 100;
            border-radius: 40px 40px 0 0;
        }

        .category-title {
            text-align: center;
            margin-bottom: 50px;
            color: var(--black);
        }

        .category-title h2 {
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: clamp(1.5rem, 3vw, 2.1rem);
        }

        .category-title p {
            color: var(--gray);
        }

        .category-tile {
            background-color: var(--white);
            border-radius: var(--radius-md);
            padding: 34px 28px;
            text-align: center;
            box-shadow: var(--shadow-sm);
            transition: transform 0.35s var(--ease), box-shadow 0.35s var(--ease), border-color 0.35s var(--ease);
            height: 100%;
            border: 1px solid var(--line);
        }

        .category-tile:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
            border-color: transparent;
        }

        .category-icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            color: var(--gold-deep);
            background: linear-gradient(135deg, var(--light-gold), rgba(196,177,125,0.15));
            transition: transform 0.35s var(--ease);
        }

        .category-tile:hover .category-icon {
            transform: scale(1.08) rotate(-4deg);
        }

        .category-tile h3 {
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 12px;
            letter-spacing: 1px;
            font-size: 1.05rem;
        }

        .category-tile p {
            color: var(--gray);
            margin-bottom: 0;
            font-size: 0.92rem;
        }

        /* ===== Listings ===== */
        .listed-properties {
            background-color: var(--section-bg);
            padding: 100px 0;
            position: relative;
        }

        .section-header {
            position: relative;
            margin-bottom: 50px;
        }

        .section-title {
            font-weight: 800;
            font-size: clamp(1.6rem, 3.4vw, 2.5rem);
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
            border-radius: 4px;
            background: linear-gradient(180deg, var(--light-gold), var(--gold-deep));
        }

        .section-subtitle {
            color: var(--gray);
            margin-top: 15px;
        }

        .property-card {
            background-color: var(--white);
            border-radius: var(--radius-md);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: transform 0.4s var(--ease), box-shadow 0.4s var(--ease);
            height: 100%;
            border: 1px solid var(--line);
            cursor: pointer;
        }

        .property-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .property-image-wrap {
            position: relative;
            overflow: hidden;
        }

        .property-image {
            height: 220px;
            width: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.6s var(--ease);
        }

        .property-card:hover .property-image {
            transform: scale(1.07);
        }

        .property-type-badge {
            position: absolute;
            top: 16px;
            left: 16px;
            background: rgba(11, 11, 12, 0.72);
            backdrop-filter: blur(4px);
            color: var(--light-gold);
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 6px 14px;
            border-radius: 30px;
        }

        .property-details {
            padding: 24px;
        }

        .property-id {
            color: var(--gold-deep);
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }

        .property-title {
            font-weight: 700;
            font-size: 1.15rem;
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .property-location {
            color: var(--gray);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
        }

        .property-location i {
            margin-right: 8px;
            color: var(--gold-deep);
        }

        .property-features {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }

        .feature-badge {
            background-color: var(--off-white);
            border: 1px solid var(--line);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.78rem;
            display: flex;
            align-items: center;
            font-weight: 500;
        }

        .feature-badge i {
            margin-right: 6px;
            color: var(--gold-deep);
            font-size: 0.72rem;
        }

        .property-price {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed var(--line);
        }

        .price-label {
            color: var(--gray);
            font-size: 0.85rem;
            margin-bottom: 4px;
        }

        .price-value {
            font-weight: 800;
            font-size: 1.35rem;
            color: var(--black);
        }

        .view-count {
            position: absolute;
            top: 16px;
            right: 16px;
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--white);
            background: rgba(11, 11, 12, 0.55);
            backdrop-filter: blur(4px);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.82rem;
        }

        .view-all-btn {
            display: inline-flex;
            align-items: center;
            margin-top: 40px;
            padding: 13px 34px;
            border: 2px solid var(--black);
            border-radius: 30px;
            color: var(--black);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.35s var(--ease);
        }

        .view-all-btn:hover {
            background-color: var(--black);
            color: var(--white);
            box-shadow: var(--shadow-md);
        }

        .view-all-btn i {
            margin-left: 10px;
            transition: transform 0.3s var(--ease);
        }

        .view-all-btn:hover i {
            transform: translateX(5px);
        }

        button.view-all-btn {
            background: none;
            cursor: pointer;
            font-family: inherit;
            font-size: 1rem;
        }

        .agent-card-extra {
            display: none;
        }

        .swiper-pagination-bullet {
            background-color: var(--light-gray);
            opacity: 1;
            width: 9px;
            height: 9px;
            transition: all 0.3s var(--ease);
        }

        .swiper-pagination-bullet-active {
            background-color: var(--gold-deep);
            width: 26px;
            border-radius: 5px;
        }

        /* ===== Agents ===== */
        .agent-card {
            background-color: var(--white);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--line);
            transition: transform 0.4s var(--ease), box-shadow 0.4s var(--ease);
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .agent-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .agent-card-body {
            padding: 36px 28px 28px;
            flex: 1;
            position: relative;
        }

        .agent-top-badge {
            position: absolute;
            top: 14px;
            right: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: linear-gradient(135deg, var(--light-gold), var(--gold-deep));
            color: var(--white);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.3px;
            padding: 5px 11px;
            border-radius: 30px;
            box-shadow: var(--shadow-sm);
        }

        .agent-avatar-wrap {
            width: 128px;
            height: 128px;
            margin: 0 auto 18px;
            border-radius: 50%;
            padding: 4px;
            background: linear-gradient(135deg, var(--light-gold), var(--gold-deep));
        }

        .agent-avatar-wrap img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            display: block;
            border: 3px solid var(--white);
        }

        .agent-card h5 {
            font-weight: 700;
        }

        .agent-contact-line {
            color: var(--gray-dark);
            font-size: 0.9rem;
        }

        .agent-actions {
            display: flex;
            border-top: 1px solid var(--line);
            margin-top: auto;
        }

        .agent-action {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 16px 10px;
            font-weight: 600;
            font-size: 0.8rem;
            letter-spacing: 0.3px;
            color: var(--gray-dark);
            text-decoration: none;
            cursor: pointer;
            transition: background 0.25s var(--ease), color 0.25s var(--ease);
        }

        .agent-action i {
            font-size: 1.05rem;
            color: var(--gold-deep);
            transition: color 0.25s var(--ease);
        }

        .agent-action:hover {
            background: var(--off-white);
            color: var(--black);
            text-decoration: none;
        }

        .agent-action + .agent-action {
            border-left: 1px solid var(--line);
        }

        .agent-action-primary {
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            color: var(--black);
        }

        .agent-action-primary i {
            color: var(--black);
        }

        .agent-action-primary:hover {
            filter: brightness(1.05);
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            color: var(--black);
        }

        /* ===== Modals (reviews / listings) ===== */
        #reviewModal .modal-content,
        #writeReviewModal .modal-content,
        #sellerListingsModal .modal-content,
        #propertyModal .modal-content {
            border: none;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }

        #reviewModal .modal-header,
        #writeReviewModal .modal-header,
        #sellerListingsModal .modal-header {
            border-bottom: 1px solid var(--line);
            padding: 22px 26px;
        }

        #reviewModal .modal-title,
        #writeReviewModal .modal-title,
        #sellerListingsModal .modal-title {
            font-weight: 700;
        }

        #reviewModal .modal-body {
            padding: 0;
        }

        #reviewModal .modal-footer,
        #writeReviewModal .modal-footer {
            border-top: 1px solid var(--line);
            padding: 18px 26px;
        }

        #reviewModal .modal-footer .btn-primary,
        #writeReviewModal .modal-footer .btn-primary {
            background: linear-gradient(135deg, var(--light-gold), var(--gold));
            border: none;
            color: var(--black);
            font-weight: 600;
            border-radius: 30px;
            padding: 9px 24px;
        }

        #reviewModal .modal-footer .btn-primary:hover,
        #writeReviewModal .modal-footer .btn-primary:hover {
            filter: brightness(1.05);
        }

        .review-summary {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 22px 26px;
            background: var(--off-white);
            border-bottom: 1px solid var(--line);
        }

        .review-summary-score {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--black);
            line-height: 1;
        }

        .review-summary-stars {
            color: var(--gold-deep);
            letter-spacing: 2px;
            font-size: 1rem;
        }

        .review-summary-count {
            color: var(--gray);
            font-size: 0.85rem;
            margin-top: 2px;
        }

        .review-list-wrap {
            padding: 10px 26px 22px;
            max-height: 55vh;
            overflow-y: auto;
        }

        .review-item {
            display: flex;
            gap: 14px;
            padding: 16px 0;
            border-bottom: 1px solid var(--line);
            position: relative;
        }

        .review-item:last-child {
            border-bottom: none;
        }

        .review-avatar {
            flex-shrink: 0;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--light-gold), var(--gold-deep));
            color: var(--black);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.95rem;
        }

        .review-body {
            flex: 1;
            min-width: 0;
        }

        .review-item-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 4px;
        }

        .review-item-head strong {
            font-size: 0.95rem;
        }

        .review-stars {
            color: var(--gold-deep);
            font-size: 0.85rem;
            letter-spacing: 1px;
            white-space: nowrap;
        }

        .review-comment {
            color: var(--gray-dark);
            font-size: 0.9rem;
            margin-bottom: 4px;
            line-height: 1.5;
        }

        .review-date {
            color: var(--gray);
            font-size: 0.78rem;
        }

        .review-delete {
            position: absolute;
            top: 16px;
            right: 0;
            background: none;
            border: none;
            color: var(--gray);
            font-size: 0.85rem;
            padding: 4px 6px;
            border-radius: 6px;
            transition: all 0.25s var(--ease);
        }

        .review-delete:hover {
            color: #c0392b;
            background: rgba(192, 57, 43, 0.08);
        }

        .reviews-empty {
            color: var(--gray);
            text-align: center;
            padding: 30px 0;
        }

        .star-picker {
            display: flex;
            gap: 8px;
            font-size: 1.6rem;
            color: var(--line);
        }

        .star-picker i {
            cursor: pointer;
            transition: color 0.2s var(--ease), transform 0.2s var(--ease);
        }

        .star-picker i:hover {
            transform: scale(1.12);
        }

        .star-picker i.active {
            color: var(--gold-deep);
        }

        /* ===== Seller listings modal ===== */
        #sellerListingsModal .modal-body {
            padding: 24px 26px;
            background: var(--section-bg);
        }

        .seller-listing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 20px;
        }

        .seller-listing-card {
            background: var(--white);
            border-radius: var(--radius-md);
            overflow: hidden;
            border: 1px solid var(--line);
            box-shadow: var(--shadow-sm);
            transition: transform 0.35s var(--ease), box-shadow 0.35s var(--ease);
            cursor: pointer;
        }

        .seller-listing-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-md);
        }

        .seller-listing-image-wrap {
            position: relative;
            height: 160px;
            overflow: hidden;
        }

        .seller-listing-image-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .seller-listing-status {
            position: absolute;
            top: 12px;
            left: 12px;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 5px 12px;
            border-radius: 30px;
            color: var(--white);
        }

        .seller-listing-status.status-active {
            background: #2e8b57;
        }

        .seller-listing-status.status-sold {
            background: #555;
        }

        .seller-listing-status.status-rented {
            background: #3d6fb4;
        }

        .seller-listing-body {
            padding: 16px 18px;
        }

        .seller-listing-title {
            font-weight: 700;
            font-size: 0.98rem;
            margin-bottom: 6px;
            line-height: 1.3;
        }

        .seller-listing-location {
            color: var(--gray);
            font-size: 0.82rem;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 10px;
        }

        .seller-listing-location i {
            color: var(--gold-deep);
        }

        .seller-listing-features {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 12px;
        }

        .seller-listing-features .feature-badge {
            font-size: 0.72rem;
            padding: 4px 10px;
        }

        .seller-listing-price {
            font-weight: 800;
            font-size: 1.05rem;
            padding-top: 10px;
            border-top: 1px dashed var(--line);
        }

        /* ===== Footer ===== */
        #about-footer {
            background-color: var(--black);
            color: #fff;
            padding: 70px 0 0;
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
            max-width: 280px;
        }

        .brand-name {
            color: var(--gold);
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
            gap: 12px;
        }

        .social-icon {
            color: var(--gold);
            font-size: 15px;
            width: 38px;
            height: 38px;
            border: 1px solid rgba(196, 177, 125, 0.5);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s var(--ease);
        }

        .social-icon:hover {
            background-color: var(--gold);
            color: var(--black);
            transform: translateY(-3px);
        }

        .footer-column {
            margin-bottom: 30px;
        }

        .footer-title {
            color: var(--gold);
            font-size: 17px;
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
            width: 36px;
            height: 2px;
            background-color: var(--gold);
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
            font-size: 14px;
            transition: all 0.3s var(--ease);
        }

        .footer-links a:hover {
            color: var(--gold);
            padding-left: 5px;
        }

        .newsletter-desc {
            color: #ccc;
            font-size: 14px;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .newsletter-form {
            display: flex;
            border: 1px solid #333;
            border-radius: 30px;
            overflow: hidden;
            background-color: #111;
        }

        .newsletter-form input {
            flex: 1;
            min-width: 0;
            padding: 12px 18px;
            border: none;
            background: transparent;
            color: #fff;
            font-size: 14px;
        }

        .newsletter-form input:focus {
            outline: none;
        }

        .newsletter-form button {
            background-color: var(--gold);
            color: var(--black);
            border: none;
            padding: 0 20px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s var(--ease);
            display: flex;
            align-items: center;
        }

        .newsletter-form button:hover {
            background-color: var(--light-gold);
        }

        .footer-bottom {
            border-top: 1px solid #262626;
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
            color: var(--gold-deep);
        }

        /* ===== Responsive ===== */
        @media (max-width: 1200px) {
            .agent-avatar-wrap {
                width: 112px;
                height: 112px;
            }
        }

        @media (max-width: 992px) {
            .hero-section {
                min-height: 62vh;
            }

            .category-section {
                margin-top: -70px;
            }
        }

        @media (max-width: 768px) {
            .search-box {
                flex-direction: column;
            }

            .search-btn {
                width: 100%;
            }

            .category-section {
                padding: 70px 0 50px;
                border-radius: 28px 28px 0 0;
            }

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

        @media (max-width: 576px) {
            .hero-section {
                padding: 120px 16px 60px;
            }

            .search-box {
                padding: 14px;
            }

            .category-tile,
            .agent-card {
                padding: 26px 20px;
            }

            .property-details {
                padding: 20px;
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
                    <a class="nav-link" href="#agents-section">Sellers</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#about-footer">About</a>
                </li>
                <li class="nav-item">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php
                        $role = (new \App\Models\UserModel($conn))->role((int) $_SESSION['user_id']) ?? 'buyer';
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

        <form class="search-box" action="property-details.php" method="GET">
            <div class="search-input">
                <i class="fas fa-search"></i>
                <input type="text" name="q" placeholder="Search by location, property type...">
            </div>
            <button type="submit" class="search-btn">
                <i class="fas fa-search me-2"></i>Search
            </button>
        </form>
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
                        <div class="property-card" onclick="openPropertyModal(<?= (int)($property['property_id'] ?? 0) ?>)">
                            <div class="property-image-wrap">
                                <img src="<?= htmlspecialchars($property['main_image'] ?? 'assets/images/default-property.jpg') ?>"
                                     alt="<?= htmlspecialchars((string)($property['title'] ?? 'Property')) ?>"
                                     class="property-image">
                                <?php if (!empty($property['transaction_type'])): ?>
                                    <span class="property-type-badge">For <?= htmlspecialchars((string)$property['transaction_type']) ?></span>
                                <?php endif; ?>
                                <div class="view-count">
                                    <i class="fas fa-eye"></i>
                                    <span><?= htmlspecialchars((string)($property['view_count'] ?? rand(1, 15))) ?></span>
                                </div>
                            </div>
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
            <h2 class="section-title">Meet Our Sellers</h2>
            <p class="section-subtitle">Browse listings and connect directly with the people selling them</p>
        </div>
        <div class="row" id="sellersRow">
            <?php foreach ($agents as $i => $agent): ?>
                <div class="col-md-4 mb-4<?= $i >= 3 ? ' agent-card-overflow agent-card-extra' : '' ?>">
                    <div class="agent-card text-center">
                        <div class="agent-card-body">
                            <?php if ($i < 3): ?>
                                <div class="agent-top-badge">
                                    <i class="fas fa-trophy"></i>
                                    <?= (int)$agent['monthly_sales'] > 0 ? 'Top Seller This Month' : 'Top Seller' ?>
                                </div>
                            <?php endif; ?>
                            <div class="agent-avatar-wrap">
                                <img src="<?= htmlspecialchars(!empty($agent['profile_pic']) ? $agent['profile_pic'] : 'assets/images/profilepic.jpg') ?>"
                                     alt="Agent Photo">
                            </div>

                            <h5><?= htmlspecialchars($agent['first_name'] . ' ' . $agent['last_name']) ?></h5>
                            <p class="text-muted mb-1"><?= htmlspecialchars(!empty($agent['bio']) ? $agent['bio'] : 'Property Seller') ?></p>

                            <p class="agent-contact-line mb-2">
                                <?php if (!empty($agent['phone'])): ?>
                                    <i class="fas fa-phone-alt me-2 text-gold"></i><?= htmlspecialchars($agent['phone']) ?><br>
                                <?php endif; ?>
                                <i class="fas fa-envelope me-2 text-gold"></i><?= htmlspecialchars($agent['email']) ?>
                            </p>
                        </div>
                        <div class="agent-actions">
                            <a href="javascript:void(0);"
                               class="agent-action agent-action-primary"
                               data-seller-id="<?= $agent['user_id'] ?>"
                               onclick="openSellerListings(this)">
                                <i class="fas fa-building"></i>
                                <span>Listings</span>
                            </a>
                            <a href="javascript:void(0);"
                               class="agent-action"
                               onclick="loadReviews(<?= $agent['user_id'] ?>)">
                                <i class="fas fa-star"></i>
                                <span>Reviews</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($agents) > 3): ?>
            <div class="text-center">
                <button type="button" class="view-all-btn" id="showAllSellersBtn" onclick="toggleAllSellers()">
                    <span>View All Sellers</span>
                    <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        <?php endif; ?>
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
                <button type="submit"><i class="fas fa-paper-plane"></i></button>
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
    function toggleAllSellers() {
        const btn = document.getElementById('showAllSellersBtn');
        const expanding = btn.dataset.expanded !== 'true';

        document.querySelectorAll('.agent-card-overflow').forEach(el => el.classList.toggle('agent-card-extra', !expanding));

        btn.dataset.expanded = expanding ? 'true' : 'false';
        btn.querySelector('span').textContent = expanding ? 'Show Less' : 'View All Sellers';
        btn.querySelector('i').className = expanding ? 'fas fa-arrow-up' : 'fas fa-arrow-right';

        if (!expanding) {
            document.getElementById('agents-section').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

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

    function openPropertyModal(propertyId) {
        const propertyModalEl = document.getElementById('propertyModal');
        const propertyModal = new bootstrap.Modal(propertyModalEl);
        const content = document.getElementById('property-modal-content');

        function showDetails() {
            content.innerHTML = "<div class='p-5 text-center'>Loading...</div>";
            propertyModal.show();

            fetch('get-property-details.php?id=' + propertyId)
                .then(response => {
                    if (!response.ok) throw new Error('Request failed');
                    return response.text();
                })
                .then(html => {
                    content.innerHTML = html;
                })
                .catch(err => {
                    console.error(err);
                    content.innerHTML = "<div class='p-5 text-center text-danger'>Failed to load property details.</div>";
                });
        }

        // if this was triggered from inside the seller-listings modal, close
        // that one first so we're not stacking two Bootstrap modals at once
        const sellerListingsEl = document.getElementById('sellerListingsModal');
        if (sellerListingsEl.classList.contains('show')) {
            sellerListingsEl.addEventListener('hidden.bs.modal', showDetails, { once: true });
            bootstrap.Modal.getInstance(sellerListingsEl).hide();
        } else {
            showDetails();
        }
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
    function loadReviews(sellerId) {
        const modal = new bootstrap.Modal(document.getElementById('reviewModal'));
        const body = document.getElementById('reviewModalBody');
        const footer = document.getElementById('reviewModalFooter');
        const summary = document.getElementById('reviewSummary');

        body.innerHTML = "<p class='text-center'>Loading reviews...</p>";
        footer.style.display = 'none';
        summary.style.display = 'none';

        fetch('get_reviews.php?seller_id=' + sellerId)
            .then(res => res.json())
            .then(data => {
                body.innerHTML = data.html;

                if (data.reviewCount > 0) {
                    const rounded = Math.round(data.averageRating);
                    document.getElementById('reviewSummaryScore').textContent = data.averageRating.toFixed(1);
                    document.getElementById('reviewSummaryStars').textContent = '★'.repeat(rounded) + '☆'.repeat(5 - rounded);
                    document.getElementById('reviewSummaryCount').textContent =
                        data.reviewCount + (data.reviewCount === 1 ? ' review' : ' reviews');
                    summary.style.display = 'flex';
                }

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

    // star rating picker for the "Write a Review" form
    const starPicker = document.getElementById('starPicker');
    const ratingInput = document.getElementById('rating');
    const stars = Array.from(starPicker.querySelectorAll('i'));

    function paintStars(upTo) {
        stars.forEach(star => {
            star.classList.toggle('active', Number(star.dataset.value) <= upTo);
        });
    }

    stars.forEach(star => {
        star.addEventListener('mouseenter', () => paintStars(Number(star.dataset.value)));
        star.addEventListener('click', () => {
            ratingInput.value = star.dataset.value;
            paintStars(Number(star.dataset.value));
        });
    });

    starPicker.addEventListener('mouseleave', () => paintStars(Number(ratingInput.value) || 0));

    document.getElementById('writeReviewModal').addEventListener('hidden.bs.modal', () => {
        ratingInput.value = '';
        paintStars(0);
        document.getElementById('reviewForm').reset();
    });

    document.getElementById('reviewForm').addEventListener('submit', function (e) {
        e.preventDefault();

        if (!ratingInput.value) {
            alert('Please select a star rating.');
            return;
        }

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
                } else if (result.trim() === 'already_reviewed') {
                    alert("You've already reviewed this agent.");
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

            <div class="modal-body">
                <div class="review-summary" id="reviewSummary" style="display: none;">
                    <div class="review-summary-score" id="reviewSummaryScore">0.0</div>
                    <div>
                        <div class="review-summary-stars" id="reviewSummaryStars"></div>
                        <div class="review-summary-count" id="reviewSummaryCount"></div>
                    </div>
                </div>
                <div class="review-list-wrap" id="reviewModalBody">
                    <p class="text-center">Loading reviews...</p>
                </div>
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
                    <label class="form-label d-block">Rating:</label>
                    <div class="star-picker" id="starPicker">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" data-value="<?= $i ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="rating" id="rating">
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

<!-- Property Details Modal -->
<div class="modal fade" id="propertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" id="property-modal-content">
            <!-- Loaded dynamically -->
        </div>
    </div>
</div>

</body>
</html>
