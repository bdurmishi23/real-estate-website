<?php
session_start();
//database connection file
require_once 'includes/db.php';

//sees if the user is logged in by verifying the userid,
// if not logged in redirect them to loginpage
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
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

//initialize image path as an empty string.
//check if an image was uploaded and there were no errors in the upload.
$image_path = '';
if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
    // Get the file extension of the uploaded image (e.g., jpg, png).
    $ext = pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION);
    // Generate a unique filename using the current timestamp to avoid file name collisions.
    $filename = 'property_' . time() . '.' . $ext;
    //fefine the directory where images will be saved.
    // if the directory doesn't exist, create it with full permissions(0777).
    $upload_dir = 'uploads/properties/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    //set the full path where the image will be stored.
    //move the uploaded file from temporary location to the desired folder.
    $destination = $upload_dir . $filename;
    move_uploaded_file($_FILES['main_image']['tmp_name'], $destination);
    //save the final path of the image so it can be stored in the database.
    $image_path = $destination;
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
