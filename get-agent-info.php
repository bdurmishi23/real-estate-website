<?php
require_once __DIR__ . '/includes/db.php';

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('Missing agent ID');
}

$agent_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT first_name, last_name, phone, email FROM users WHERE user_id = ?");
$stmt->bind_param("i", $agent_id);
$stmt->execute();
$agent = $stmt->get_result()->fetch_assoc();

if (!$agent) {
    http_response_code(404);
    exit('Agent not found');
}
?>

<div class="modal-header">
    <h5 class="modal-title">Contact Agent</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <p><strong>Name:</strong> <?= htmlspecialchars($agent['first_name'] . ' ' . $agent['last_name']) ?></p>
    <p><strong>Phone:</strong> <?= htmlspecialchars($agent['phone']) ?></p>
    <?php if (!empty($agent['email'])): ?>
        <p><strong>Email:</strong> <?= htmlspecialchars($agent['email']) ?></p>
    <?php endif; ?>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
</div>
