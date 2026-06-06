<?php
require_once __DIR__ . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $property_id = (int)$_POST['property_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $price = $_POST['price'];


    // handle upload if a new file
    if (!empty($_FILES['main_image']['name'])) {
        $targetDir = "uploads/";
        $filename = basename($_FILES["main_image"]["name"]);
        $targetFilePath = $targetDir . time() . "_" . $filename;
        move_uploaded_file($_FILES["main_image"]["tmp_name"], $targetFilePath);

        //update with image
        $stmt = $conn->prepare("UPDATE properties SET title=?, description=?, price=?, main_image=? WHERE property_id=?");
        $stmt->bind_param("ssdsi", $title, $description, $price, $targetFilePath, $property_id);
    } else {
        //update without changing image
        $stmt = $conn->prepare("UPDATE properties SET title=?, description=?, price=? WHERE property_id=?");
        $stmt->bind_param("ssdi", $title, $description, $price, $property_id);
    }

    if ($stmt->execute()) {
        header("Location: userpage.php");
        exit;
    } else {
        echo "Error updating property: " . $stmt->error;
    }
}
?>
