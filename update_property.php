<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Auth;
use App\Csrf;
use App\Support\Upload;

$user_id = Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $property_id = (int)$_POST['property_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $price = $_POST['price'];

    // confirm the logged-in user actually owns this property before changing anything
    $ownerCheck = $conn->prepare("SELECT property_id FROM properties WHERE property_id = ? AND user_id = ?");
    $ownerCheck->bind_param("ii", $property_id, $user_id);
    $ownerCheck->execute();
    if ($ownerCheck->get_result()->num_rows === 0) {
        http_response_code(403);
        die("You do not have permission to edit this property.");
    }

    try {
        $newImageFilename = Upload::storeImage($_FILES['main_image'] ?? [], __DIR__ . '/uploads/properties');
        $newImagePath = $newImageFilename !== null ? 'uploads/properties/' . $newImageFilename : null;
    } catch (\RuntimeException $e) {
        http_response_code(422);
        die("Error updating property: " . $e->getMessage());
    }

    if ($newImagePath !== null) {
        $stmt = $conn->prepare("UPDATE properties SET title=?, description=?, price=?, main_image=? WHERE property_id=? AND user_id=?");
        $stmt->bind_param("ssdsii", $title, $description, $price, $newImagePath, $property_id, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE properties SET title=?, description=?, price=? WHERE property_id=? AND user_id=?");
        $stmt->bind_param("ssdii", $title, $description, $price, $property_id, $user_id);
    }

    if ($stmt->execute()) {
        header("Location: userpage.php");
        exit;
    } else {
        echo "Error updating property: " . $stmt->error;
    }
}
?>
