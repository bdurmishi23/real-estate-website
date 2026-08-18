<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;
use App\Models\SavedPropertyModel;

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo "Unauthorized";
    exit;
}

Csrf::requireValid();

$user_id = (int)$_SESSION['user_id'];
$property_id = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;

if ($property_id > 0) {
    if ((new SavedPropertyModel($conn))->remove($user_id, $property_id)) {
        echo "success";
    } else {
        echo "not_found";
    }
} else {
    http_response_code(400);
    echo "Invalid property ID";
}
