<?php

namespace Tests\Integration\Models;

use App\Models\SavedPropertyModel;
use Tests\Integration\DatabaseTestCase;

final class SavedPropertyModelTest extends DatabaseTestCase
{
    public function testSaveAndIsSaved(): void
    {
        $buyer = $this->insertUser(['role' => 'buyer']);
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $propertyId = $this->insertProperty($seller);

        $model = new SavedPropertyModel(static::$conn);

        $this->assertFalse($model->isSaved($buyer, $propertyId));
        $this->assertTrue($model->save($buyer, $propertyId));
        $this->assertTrue($model->isSaved($buyer, $propertyId));
    }

    public function testRemoveDeletesOnlyThatUsersSave(): void
    {
        $buyer = $this->insertUser(['role' => 'buyer']);
        $otherBuyer = $this->insertUser(['username' => 'other_' . uniqid(), 'role' => 'buyer']);
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $propertyId = $this->insertProperty($seller);

        $model = new SavedPropertyModel(static::$conn);
        $model->save($buyer, $propertyId);
        $model->save($otherBuyer, $propertyId);

        $model->remove($buyer, $propertyId);

        $this->assertFalse($model->isSaved($buyer, $propertyId));
        $this->assertTrue($model->isSaved($otherBuyer, $propertyId));
    }

    public function testSavedPropertyIdsReturnsOnlyThatUsersSaves(): void
    {
        $buyer = $this->insertUser(['role' => 'buyer']);
        $otherBuyer = $this->insertUser(['username' => 'other_' . uniqid(), 'role' => 'buyer']);
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $propertyA = $this->insertProperty($seller);
        $propertyB = $this->insertProperty($seller);
        $propertyC = $this->insertProperty($seller);

        $model = new SavedPropertyModel(static::$conn);
        $model->save($buyer, $propertyA);
        $model->save($buyer, $propertyB);
        $model->save($otherBuyer, $propertyC);

        $ids = $model->savedPropertyIds($buyer);

        $this->assertCount(2, $ids);
        $this->assertContains($propertyA, $ids);
        $this->assertContains($propertyB, $ids);
        $this->assertNotContains($propertyC, $ids);
    }
}
