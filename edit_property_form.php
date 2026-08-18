<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Auth;
use App\Csrf;

Auth::requireLogin();

if (!isset($_GET['id'])) {
    die('Missing property ID');
}

$property_id = (int)$_GET['id'];
$stmt = $conn->prepare("SELECT * FROM properties WHERE property_id = ? AND user_id = ?");
$stmt->bind_param("ii", $property_id, $_SESSION['user_id']);
$stmt->execute();
$property = $stmt->get_result()->fetch_assoc();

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
            <label class="form-label">Price (€)</label>
            <input type="number" name="price" class="form-control" step="0.01" value="<?= $property['price'] ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Main Image</label>
            <input type="file" name="main_image" class="form-control" accept="image/*">
            <small class="text-muted">Leave blank to keep existing image.</small>
        </div>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
    </div>
</form>
