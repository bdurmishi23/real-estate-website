<?php
session_start();
//database connection file
require_once 'includes/db.php';

use App\Auth;
use App\Csrf;
use App\Support\Upload;

//sees if the user is logged in by verifying the userid,
// if not logged in redirect them to loginpage
Auth::requireLogin();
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

//this ID links the property to the logged-in user.
$user_id = (int) $_SESSION['user_id'];

//validate and store the uploaded image (extension/MIME whitelist, random filename)
try {
    $uploadedFilename = Upload::storeImage($_FILES['main_image'] ?? [], __DIR__ . '/uploads/properties');
    $image_path = $uploadedFilename !== null ? 'uploads/properties/' . $uploadedFilename : '';
} catch (\RuntimeException $e) {
    http_response_code(422);
    die("Failed to add property: " . $e->getMessage());
}

//SQL statement to insert the property data into the 'properties' table.
//use placeholders (?) to prevent SQL injection.
$stmt = $conn->prepare("
    INSERT INTO properties 
    (title, description, property_type, transaction_type, address, city, state, zip_code, price, bedrooms, bathrooms, sq_ft, main_image, user_id)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

//bind the variables to the prepared SQL statement with their data types:
//s = string, d = double (for price), i = integer (for user ID).
$stmt->bind_param(
    "sssssssddiidsi",
    $title, $description, $property_type, $transaction_type, $address, $city, $state, $zip_code,
    $price, $bedrooms, $bathrooms, $sq_ft, $image_path, $user_id
);
//execute the SQL insert.
//if successful,redirect the user to their dashboard page.
if ($stmt->execute()) {
    header("Location: userpage.php");
    exit;
}
//if there's an error during execution, display the error message from the database connection.
else {
    echo "Failed to add property: " . $conn->error;
}
