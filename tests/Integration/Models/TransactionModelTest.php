<?php

namespace Tests\Integration\Models;

use App\Models\TransactionModel;
use Tests\Integration\DatabaseTestCase;

final class TransactionModelTest extends DatabaseTestCase
{
    public function testFindOwnedRentalOnlyMatchesOwnerAndType(): void
    {
        $buyer = $this->insertUser(['role' => 'buyer']);
        $stranger = $this->insertUser(['username' => 'stranger_' . uniqid(), 'role' => 'buyer']);
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $propertyId = $this->insertProperty($seller);

        $model = new TransactionModel(static::$conn);
        $model->createRental($buyer, null, $propertyId, '2026-01-01', 500.0);
        $transactionId = (int) static::$conn->insert_id;

        $this->assertNotNull($model->findOwnedRental($transactionId, $buyer));
        $this->assertNull($model->findOwnedRental($transactionId, $stranger));
    }

    public function testMarkCompletedThenExistsForDatePreventsDuplicateNextMonth(): void
    {
        $buyer = $this->insertUser(['role' => 'buyer']);
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $propertyId = $this->insertProperty($seller);

        $model = new TransactionModel(static::$conn);
        $model->createRental($buyer, null, $propertyId, '2026-01-01', 500.0);

        $this->assertFalse($model->existsForDate($buyer, $propertyId, '2026-02-01'));
        $model->createRental($buyer, null, $propertyId, '2026-02-01', 500.0);
        $this->assertTrue($model->existsForDate($buyer, $propertyId, '2026-02-01'));
    }

    public function testExistsForBuyerAndProperty(): void
    {
        $buyer = $this->insertUser(['role' => 'buyer']);
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $propertyId = $this->insertProperty($seller);

        $model = new TransactionModel(static::$conn);
        $this->assertFalse($model->existsForBuyerAndProperty($buyer, $propertyId));

        $model->createPurchase($buyer, null, $propertyId, '2026-01-01', 100000.0);
        $this->assertTrue($model->existsForBuyerAndProperty($buyer, $propertyId));
    }

    public function testExternalBuyerWithoutAnAccountCanBeRecorded(): void
    {
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $propertyId = $this->insertProperty($seller);

        $model = new TransactionModel(static::$conn);
        $this->assertFalse($model->existsForExternalBuyerAndProperty('Jane Off-Platform', $propertyId));

        $this->assertTrue($model->createPurchase(null, 'Jane Off-Platform', $propertyId, '2026-01-01', 100000.0));
        $this->assertTrue($model->existsForExternalBuyerAndProperty('Jane Off-Platform', $propertyId));
    }
}
