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
    $data = [
        'title' => $_POST['title'] ?? '',
        'description' => $_POST['description'] ?? '',
        'property_type' => $_POST['property_type'] ?? '',
        'transaction_type' => $_POST['transaction_type'] ?? '',
        'address' => $_POST['address'] ?? '',
        'city' => $_POST['city'] ?? '',
        'state' => $_POST['state'] ?? '',
        'zip_code' => $_POST['zip_code'] ?? '',
        'price' => (float) ($_POST['price'] ?? 0),
        'bedrooms' => (int) ($_POST['bedrooms'] ?? 0),
        'bathrooms' => (int) ($_POST['bathrooms'] ?? 0),
        'sq_ft' => (int) ($_POST['sq_ft'] ?? 0),
    ];

    if ($data['price'] < 0 || $data['bedrooms'] < 0 || $data['bathrooms'] < 0 || $data['sq_ft'] < 0) {
        http_response_code(422);
        die("Error updating property: price, bedrooms, bathrooms, and square footage cannot be negative.");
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
        $updated = $properties->updateOwned($property_id, $user_id, $data, $newImagePath);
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
