<?php
require_once 'includes/db.php';

use App\Models\PropertyModel;

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo "<div class='p-4'>Invalid property ID.</div>";
    exit;
}

$property_id = (int)$_GET['id'];
$p = (new PropertyModel($conn))->find($property_id);

if (!$p) {
    http_response_code(404);
    echo "<div class='p-4'>Property not found.</div>";
    exit;
}
?>
<style>
    .pd-close {
        position: absolute;
        top: 14px;
        right: 14px;
        z-index: 5;
        width: 36px;
        height: 36px;
        border: none;
        border-radius: 50%;
        background: rgba(11, 11, 12, 0.55);
        color: #fff;
        opacity: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
    }

    .pd-close:hover {
        background: rgba(11, 11, 12, 0.8);
    }

    .pd-hero {
        position: relative;
    }

    .pd-hero img {
        width: 100%;
        height: 320px;
        object-fit: cover;
        display: block;
    }

    .pd-badge {
        position: absolute;
        top: 16px;
        left: 16px;
        background: rgba(11, 11, 12, 0.72);
        color: #E3D6AE;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 6px 14px;
        border-radius: 30px;
    }

    .pd-price-tag {
        position: absolute;
        bottom: 16px;
        left: 16px;
        background: rgba(11, 11, 12, 0.78);
        backdrop-filter: blur(4px);
        color: #fff;
        padding: 10px 20px;
        border-radius: 14px;
        font-weight: 800;
        font-size: 1.5rem;
    }

    .pd-price-tag small {
        font-weight: 500;
        font-size: 0.75rem;
        color: #ccc;
    }

    .pd-body {
        padding: 26px 28px 30px;
    }

    .pd-title {
        font-weight: 700;
        font-size: 1.35rem;
        margin-bottom: 8px;
        line-height: 1.3;
    }

    .pd-location {
        color: #6b6b6b;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 20px;
        font-size: 0.92rem;
    }

    .pd-location i {
        color: #a8925a;
    }

    .pd-features {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 24px;
    }

    .pd-feature {
        background: #FAF9F6;
        border: 1px solid rgba(11, 11, 12, 0.08);
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .pd-feature i {
        color: #a8925a;
        font-size: 0.8rem;
    }

    .pd-description-label {
        font-weight: 700;
        margin-bottom: 8px;
        font-size: 0.95rem;
    }

    .pd-description {
        color: #3d3d3d;
        line-height: 1.65;
        font-size: 0.92rem;
    }
</style>

<div class="pd-hero">
    <img src="<?= htmlspecialchars($p['main_image'] ?? 'assets/images/default-property.jpg') ?>" alt="<?= htmlspecialchars($p['title']) ?>">
    <button type="button" class="pd-close" data-bs-dismiss="modal" aria-label="Close"><i class="fas fa-times"></i></button>
    <?php if (!empty($p['transaction_type'])): ?>
        <span class="pd-badge">For <?= htmlspecialchars($p['transaction_type']) ?></span>
    <?php endif; ?>
    <div class="pd-price-tag">
        €<?= number_format((float)$p['price'], 0) ?>
        <?php if ($p['transaction_type'] === 'Rent'): ?>
            <small>/mo</small>
        <?php endif; ?>
    </div>
</div>

<div class="pd-body">
    <h4 class="pd-title"><?= htmlspecialchars($p['title']) ?></h4>
    <div class="pd-location">
        <i class="fas fa-map-marker-alt"></i>
        <span><?= htmlspecialchars($p['address'] . ', ' . $p['city']) ?></span>
    </div>

    <div class="pd-features">
        <span class="pd-feature"><i class="fas fa-home"></i> <?= htmlspecialchars($p['property_type']) ?></span>
        <?php if ((int)$p['bedrooms'] > 0): ?>
            <span class="pd-feature"><i class="fas fa-bed"></i> <?= (int)$p['bedrooms'] ?> Bed</span>
        <?php endif; ?>
        <?php if ((int)$p['bathrooms'] > 0): ?>
            <span class="pd-feature"><i class="fas fa-bath"></i> <?= (int)$p['bathrooms'] ?> Bath</span>
        <?php endif; ?>
        <?php if ((int)$p['sq_ft'] > 0): ?>
            <span class="pd-feature"><i class="fas fa-ruler-combined"></i> <?= (int)$p['sq_ft'] ?> m²</span>
        <?php endif; ?>
    </div>

    <div class="pd-description-label">Description</div>
    <p class="pd-description"><?= nl2br(htmlspecialchars($p['description'])) ?></p>
</div>
