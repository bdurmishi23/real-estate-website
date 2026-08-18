<?php
session_start();
//database connection file
require_once 'includes/db.php';

use App\Auth;
use App\Csrf;
use App\Models\PropertyModel;
use App\Support\Upload;

//sees if the user is logged in AND is a seller (buyers don't list properties)
$user_id = Auth::requireRole('seller', 'buyerpage.php');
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
$price = (float) $_POST['price'];
$bedrooms = (int) $_POST['bedrooms'];
$bathrooms = (int) $_POST['bathrooms'];
$sq_ft = (int) $_POST['sq_ft'];

if ($price < 0 || $bedrooms < 0 || $bathrooms < 0 || $sq_ft < 0) {
    http_response_code(422);
    die("Failed to add property: price, bedrooms, bathrooms, and square footage cannot be negative.");
}

//validate and store the uploaded image (extension/MIME whitelist, random filename)
try {
    $uploadedFilename = Upload::storeImage($_FILES['main_image'] ?? [], __DIR__ . '/uploads/properties');
    $image_path = $uploadedFilename !== null ? 'uploads/properties/' . $uploadedFilename : '';
} catch (\RuntimeException $e) {
    http_response_code(422);
    die("Failed to add property: " . $e->getMessage());
}

try {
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
} catch (\mysqli_sql_exception $e) {
    http_response_code(422);
    die("Failed to add property: please check the values you entered.");
}

if ($propertyId) {
    header("Location: userpage.php");
    exit;
} else {
    echo "Failed to add property.";
}
