<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;
use App\Models\PropertyModel;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id']) && isset($_SESSION['user_id'])) {
    Csrf::requireValid();

    $property_id = (int)$_POST['property_id'];
    $user_id = (int)$_SESSION['user_id'];

    if ((new PropertyModel($conn))->deleteOwned($property_id, $user_id)) {
        echo "success";
    } else {
        echo "unauthorized";
    }
} else {
    echo "invalid request";
}
