<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo 'login';
    exit;
}

Csrf::requireValid();

$user_id = (int)$_SESSION['user_id'];
$property_id = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;

if ($property_id <= 0) {
    http_response_code(400);
    echo "Invalid property";
    exit;
}

//check role
$stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || $user['role'] !== 'buyer') {
    http_response_code(403);
    echo "forbidden";
    exit;
}

//do not allow duplicate entries
$stmt = $conn->prepare("SELECT 1 FROM saved_properties WHERE user_id = ? AND property_id = ?");
$stmt->bind_param("ii", $user_id, $property_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "already_saved";
    exit;
}

// save
$stmt = $conn->prepare("INSERT INTO saved_properties (user_id, property_id, saved_at) VALUES (?, ?, NOW())");
$stmt->bind_param("ii", $user_id, $property_id);
if ($stmt->execute()) {
    echo "success";
} else {
    echo "error";
}
