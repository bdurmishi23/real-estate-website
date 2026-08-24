<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;
use App\Models\PropertyModel;
use App\Models\TransactionModel;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id']) && isset($_SESSION['user_id'])) {
    Csrf::requireValid();

    $property_id = (int)$_POST['property_id'];
    $user_id = (int)$_SESSION['user_id'];

    $properties = new PropertyModel($conn);

    if (!$properties->isOwnedBy($property_id, $user_id)) {
        echo "unauthorized";
        exit;
    }

    // a property that's ever had a sale/rental transaction can't be hard
    // deleted - the FK is ON DELETE CASCADE, so deleting it would silently
    // wipe that transaction history too, including any buyer's payment record
    if ((new TransactionModel($conn))->hasAnyForProperty($property_id)) {
        echo "has_history";
        exit;
    }

    if ($properties->deleteOwned($property_id, $user_id)) {
        echo "success";
    } else {
        echo "unauthorized";
    }
} else {
    echo "invalid request";
}
