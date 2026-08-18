<?php
session_start();
//database connection file
require_once 'includes/db.php';

use App\Auth;
use App\Csrf;
use App\Models\PropertyModel;
use App\Support\Upload;

//sees if the user is logged in by verifying the userid,
// if not logged in redirect them to loginpage
$user_id = Auth::requireLogin();
Csrf::requireValid();

//get all property details submitted from the form (filled by user) using POST method.
$title = $_POST['title'];
$description = $_POST['description'];
$property_type = $_POST['property_type'];
$transaction_type = $_POST['transaction_type'];
$address = $_POST['address'];
$city = $_POST['city'];
$state = $_POST['state'];
$zip_code = $_POST['zip_code'];
$price = $_POST['price'];
$bedrooms = $_POST['bedrooms'];
$bathrooms = $_POST['bathrooms'];
$sq_ft = $_POST['sq_ft'];

//validate and store the uploaded image (extension/MIME whitelist, random filename)
try {
    $uploadedFilename = Upload::storeImage($_FILES['main_image'] ?? [], __DIR__ . '/uploads/properties');
    $image_path = $uploadedFilename !== null ? 'uploads/properties/' . $uploadedFilename : '';
} catch (\RuntimeException $e) {
    http_response_code(422);
    die("Failed to add property: " . $e->getMessage());
}

$propertyId = (new PropertyModel($conn))->create([
    'title' => $title,
    'description' => $description,
    'property_type' => $property_type,
    'transaction_type' => $transaction_type,
    'address' => $address,
    'city' => $city,
    'state' => $state,
    'zip_code' => $zip_code,
    'price' => $price,
    'bedrooms' => $bedrooms,
    'bathrooms' => $bathrooms,
    'sq_ft' => $sq_ft,
    'main_image' => $image_path,
    'user_id' => $user_id,
]);

if ($propertyId) {
    header("Location: userpage.php");
    exit;
} else {
    echo "Failed to add property.";
}
