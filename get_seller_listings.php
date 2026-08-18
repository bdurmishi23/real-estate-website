<?php
require_once __DIR__ . '/includes/db.php';

if (!isset($_GET['seller_id'])) {
    http_response_code(400);
    echo "Invalid request.";
    exit;
}

$seller_id = (int)$_GET['seller_id'];

$stmt = $conn->prepare("SELECT property_id, title, price, city, state, main_image FROM properties WHERE user_id = ?");
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p class='text-center text-muted'>No listings found for this agent.</p>";
    exit;
}

while ($row = $result->fetch_assoc()):
    ?>
    <div class="card mb-3 border-0 shadow-sm">
        <div class="row g-0">
            <div class="col-md-4">
                <img src="<?= htmlspecialchars($row['main_image'] ?? 'assets/images/default-property.jpg') ?>" class="img-fluid rounded-start" alt="Property Image" style="height: 100%; object-fit: cover;">
            </div>
            <div class="col-md-8">
                <div class="card-body">
                    <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
                    <p class="card-text">
                        <strong>Location:</strong> <?= htmlspecialchars($row['city']) ?>, <?= htmlspecialchars($row['state']) ?><br>
                        <strong>Price:</strong> $<?= number_format($row['price'], 2) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
<?php endwhile; ?>
