<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Auth;
use App\Csrf;
use App\Models\PropertyModel;
use App\Models\TransactionModel;
use App\Models\UserModel;

$user_id = Auth::id();

if (!$user_id) {
    echo 'unauthorized';
    exit;
}

Csrf::requireValid();

$property_id = (int) ($_POST['property_id'] ?? 0);
$new_status = $_POST['status'] ?? null;
$buyer_username = trim($_POST['buyer_username'] ?? '');
$buyer_name = trim($_POST['buyer_name'] ?? '');

if (!$property_id || !$new_status) {
    echo 'missing data';
    exit;
}

if (!in_array($new_status, ['active', 'sold', 'rented'], true)) {
    http_response_code(422);
    echo 'invalid status';
    exit;
}

$properties = new PropertyModel($conn);
$transactions = new TransactionModel($conn);

// confirm the logged-in user owns this property before changing its status
if (!$properties->isOwnedBy($property_id, $user_id)) {
    http_response_code(403);
    echo 'unauthorized';
    exit;
}

// Resolve/validate everything BEFORE writing anything. Doing the property
// status update first and validating the buyer afterward (as this used to)
// meant a request that failed buyer validation had already changed the
// property's status, leaving it "sold" with no buyer and no transaction.
$buyer_id = null;
$external_buyer_name = null;

if (in_array($new_status, ['sold', 'rented'], true)) {
    if ($buyer_username === '' && $buyer_name === '') {
        echo 'missing buyer';
        exit;
    }

    if ($buyer_username !== '') {
        $buyer = (new UserModel($conn))->findByUsername($buyer_username);
        if (!$buyer || $buyer['role'] !== 'buyer') {
            echo 'buyer not found';
            exit;
        }
        $buyer_id = (int) $buyer['user_id'];
    } else {
        $external_buyer_name = $buyer_name;
    }

    $property = $properties->find($property_id);
    if (!$property) {
        echo 'property not found';
        exit;
    }
}

// update property status
if (!$properties->updateStatusOwned($property_id, $user_id, $new_status)) {
    echo 'update failed';
    exit;
}

// if status is back to active, clear out any assignment the buyer never
// confirmed - but never touch a confirmed transaction, since that's real
// history (a completed sale, or a rental someone actually paid into)
if ($new_status === 'active') {
    $transactions->deleteUnconfirmedForProperty($property_id);
    echo 'success';
    exit;
}

// if sold or rented, associate with the buyer resolved above
$alreadyExists = $buyer_id !== null
    ? $transactions->existsForBuyerAndProperty($buyer_id, $property_id)
    : $transactions->existsForExternalBuyerAndProperty($external_buyer_name, $property_id);

if (!$alreadyExists) {
    $amount = (float) $property['price'];
    $date = date("Y-m-d");

    if ($new_status === 'rented') {
        $due_date = date("Y-m-01", strtotime('+1 month'));
        $inserted = $transactions->createRental($buyer_id, $external_buyer_name, $property_id, $date, $amount, 'pending', $due_date);
    } else {
        $inserted = $transactions->createPurchase($buyer_id, $external_buyer_name, $property_id, $date, $amount, 'completed');
    }

    if (!$inserted) {
        echo 'transaction insert failed';
        exit;
    }
}

echo 'success';
