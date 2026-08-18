<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id']) && isset($_SESSION['user_id'])) {
    Csrf::requireValid();

    $property_id = (int)$_POST['property_id'];
    $user_id = (int)$_SESSION['user_id'];

    //check if the user is the owner of the property
    $checkStmt = $conn->prepare("SELECT property_id FROM properties WHERE property_id = ? AND user_id = ?");
    $checkStmt->bind_param("ii", $property_id, $user_id);
    $checkStmt->execute();
    $checkStmt->store_result();

    if ($checkStmt->num_rows > 0) {
        $deleteStmt = $conn->prepare("DELETE FROM properties WHERE property_id = ?");
        $deleteStmt->bind_param("i", $property_id);
        if ($deleteStmt->execute()) {
            echo "success";
        } else {
            echo "error deleting";
        }
        $deleteStmt->close();
    } else {
        echo "unauthorized";
    }

    $checkStmt->close();
    $conn->close();
} else {
    echo "invalid request";
}
