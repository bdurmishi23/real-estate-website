<?php
require_once 'includes/db.php';

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo "<div class='p-4'>Invalid property ID.</div>";
    exit;
}

$property_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM properties WHERE property_id = ?");
$stmt->bind_param("i", $property_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo "<div class='p-4'>Property not found.</div>";
    exit;
}

$p = $result->fetch_assoc();
?>

<div class="modal-header">
    <h5 class="modal-title"><?= htmlspecialchars($p['title']) ?></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <div class="row">
        <div class="col-md-6">
            <img src="<?= htmlspecialchars($p['main_image'] ?? 'assets/images/default-property.jpg') ?>" alt="Property Image" class="img-fluid rounded">
        </div>
        <div class="col-md-6">
            <p><strong>Price:</strong> €<?= number_format($p['price'], 2) ?></p>
            <p><strong>Address:</strong> <?= htmlspecialchars($p['address'] . ', ' . $p['city']) ?></p>
            <p><strong>Type:</strong> <?= htmlspecialchars($p['property_type']) ?></p>
            <p><strong>Transaction:</strong> <?= htmlspecialchars($p['transaction_type']) ?></p>
            <p><strong>Bedrooms:</strong> <?= htmlspecialchars($p['bedrooms']) ?></p>
            <p><strong>Bathrooms:</strong> <?= htmlspecialchars($p['bathrooms']) ?></p>
            <p><strong>Area:</strong> <?= htmlspecialchars($p['sq_ft']) ?> sqft</p>
            <p><strong>Description:</strong><br><?= nl2br(htmlspecialchars($p['description'])) ?></p>
        </div>
    </div>
</div>
