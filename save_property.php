<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;
use App\Models\SavedPropertyModel;
use App\Models\UserModel;

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo 'login';
    exit;
}

Csrf::requireValid();

$user_id = (int)$_SESSION['user_id'];
$property_id = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;

if ($property_id <= 0) {
    http_response_code(400);
    echo "Invalid property";
    exit;
}

//check role
$role = (new UserModel($conn))->role($user_id);

if ($role !== 'buyer') {
    http_response_code(403);
    echo "forbidden";
    exit;
}

$savedProperties = new SavedPropertyModel($conn);

//do not allow duplicate entries
if ($savedProperties->isSaved($user_id, $property_id)) {
    echo "already_saved";
    exit;
}

// save
if ($savedProperties->save($user_id, $property_id)) {
    echo "success";
} else {
    echo "error";
}
