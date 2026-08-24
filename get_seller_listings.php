<?php
require_once __DIR__ . '/includes/db.php';

use App\Models\PropertyModel;

if (!isset($_GET['seller_id'])) {
    http_response_code(400);
    echo "Invalid request.";
    exit;
}

$seller_id = (int)$_GET['seller_id'];
$listings = (new PropertyModel($conn))->forSeller($seller_id);

if (count($listings) === 0) {
    echo "<p class='text-center text-muted py-4'>No listings found for this agent.</p>";
    exit;
}
?>
<div class="seller-listing-grid">
    <?php foreach ($listings as $row): ?>
        <div class="seller-listing-card" onclick="openPropertyModal(<?= (int)$row['property_id'] ?>)">
            <div class="seller-listing-image-wrap">
                <img src="<?= htmlspecialchars($row['main_image'] ?? 'assets/images/default-property.jpg') ?>" alt="<?= htmlspecialchars($row['title']) ?>">
                <?php if (!empty($row['status'])): ?>
                    <span class="seller-listing-status status-<?= htmlspecialchars($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span>
                <?php endif; ?>
            </div>
            <div class="seller-listing-body">
                <h6 class="seller-listing-title"><?= htmlspecialchars($row['title']) ?></h6>
                <div class="seller-listing-location">
                    <i class="fas fa-map-marker-alt"></i>
                    <span><?= htmlspecialchars($row['city']) ?>, <?= htmlspecialchars($row['state']) ?></span>
                </div>
                <div class="seller-listing-features">
                    <span class="feature-badge"><i class="fas fa-home"></i> <?= htmlspecialchars($row['property_type']) ?></span>
                    <?php if ((int)$row['bedrooms'] > 0): ?>
                        <span class="feature-badge"><i class="fas fa-bed"></i> <?= (int)$row['bedrooms'] ?> Bed</span>
                    <?php endif; ?>
                    <?php if ((int)$row['bathrooms'] > 0): ?>
                        <span class="feature-badge"><i class="fas fa-bath"></i> <?= (int)$row['bathrooms'] ?> Bath</span>
                    <?php endif; ?>
                    <?php if ((int)$row['sq_ft'] > 0): ?>
                        <span class="feature-badge"><i class="fas fa-ruler-combined"></i> <?= (int)$row['sq_ft'] ?> m²</span>
                    <?php endif; ?>
                </div>
                <div class="seller-listing-price">
                    €<?= number_format((float)$row['price'], 0) ?><?= $row['transaction_type'] === 'Rent' ? '<small class="text-muted fw-normal">/mo</small>' : '' ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
