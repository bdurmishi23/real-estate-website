<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Auth;
use App\Csrf;
use App\Models\PropertyModel;
use App\Support\Upload;

$user_id = Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $property_id = (int)$_POST['property_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $price = (float) $_POST['price'];

    if ($price < 0) {
        http_response_code(422);
        die("Error updating property: price cannot be negative.");
    }

    $properties = new PropertyModel($conn);

    // confirm the logged-in user actually owns this property before changing anything
    if (!$properties->isOwnedBy($property_id, $user_id)) {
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

    try {
        $updated = $properties->updateOwned($property_id, $user_id, $title, $description, $price, $newImagePath);
    } catch (\mysqli_sql_exception $e) {
        http_response_code(422);
        die("Error updating property: please check the values you entered.");
    }

    if ($updated) {
        header("Location: userpage.php");
        exit;
    } else {
        echo "Error updating property.";
    }
}
?>
