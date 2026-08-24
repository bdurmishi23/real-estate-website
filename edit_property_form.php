<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Auth;
use App\Csrf;
use App\Models\PropertyModel;

$user_id = Auth::requireLogin();

if (!isset($_GET['id'])) {
    die('Missing property ID');
}

$property_id = (int)$_GET['id'];
$property = (new PropertyModel($conn))->findOwnedBy($property_id, $user_id);

if (!$property) {
    http_response_code(404);
    die("Property not found.");
}
?>

<form method="POST" action="update_property.php" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <input type="hidden" name="property_id" value="<?= $property['property_id'] ?>">
    <div class="modal-header">
        <h5 class="modal-title">Edit Property</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
        <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($property['title']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($property['description']) ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Property Type</label>
            <select class="form-select" name="property_type" required>
                <?php foreach (['Apartment', 'Villa', 'Land'] as $type): ?>
                    <option value="<?= $type ?>" <?= $property['property_type'] === $type ? 'selected' : '' ?>><?= $type ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Transaction Type</label>
            <select class="form-select" name="transaction_type" required>
                <?php foreach (['Sale', 'Rent'] as $type): ?>
                    <option value="<?= $type ?>" <?= $property['transaction_type'] === $type ? 'selected' : '' ?>><?= $type ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Address</label>
            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($property['address']) ?>" required>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">City</label>
                <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($property['city']) ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">State</label>
                <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($property['state']) ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">ZIP Code</label>
            <input type="text" name="zip_code" class="form-control" value="<?= htmlspecialchars($property['zip_code']) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Price (€)</label>
            <input type="number" name="price" class="form-control" step="0.01" min="0" value="<?= $property['price'] ?>" required>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Bedrooms</label>
                <input type="number" name="bedrooms" class="form-control" min="0" value="<?= (int) $property['bedrooms'] ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Bathrooms</label>
                <input type="number" name="bathrooms" class="form-control" min="0" value="<?= (int) $property['bathrooms'] ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Square Feet</label>
            <input type="number" name="sq_ft" class="form-control" min="0" value="<?= (int) $property['sq_ft'] ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Main Image</label>
            <input type="file" name="main_image" class="form-control" accept="image/*" onchange="previewImage(this, 'editImagePreview')">
            <small class="text-muted">Leave blank to keep the existing image.</small>
            <img id="editImagePreview" src="<?= htmlspecialchars($property['main_image'] ?: 'assets/images/default-property.jpg') ?>" alt="Preview" class="img-fluid rounded mt-2" style="max-height: 180px;">
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </div>
</form>
