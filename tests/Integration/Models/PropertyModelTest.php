<?php

namespace Tests\Integration\Models;

use App\Models\PropertyModel;
use Tests\Integration\DatabaseTestCase;

final class PropertyModelTest extends DatabaseTestCase
{
    public function testActiveListingsOnlyReturnsActiveStatus(): void
    {
        $userId = $this->insertUser();
        $this->insertProperty($userId, ['title' => 'Active One', 'status' => 'active']);
        $this->insertProperty($userId, ['title' => 'Sold One', 'status' => 'sold']);

        $model = new PropertyModel(static::$conn);
        $titles = array_column($model->activeListings(), 'title');

        $this->assertContains('Active One', $titles);
        $this->assertNotContains('Sold One', $titles);
    }

    public function testIsOwnedByDistinguishesOwners(): void
    {
        $owner = $this->insertUser(['username' => 'owner_' . uniqid()]);
        $stranger = $this->insertUser(['username' => 'stranger_' . uniqid()]);
        $propertyId = $this->insertProperty($owner);

        $model = new PropertyModel(static::$conn);

        $this->assertTrue($model->isOwnedBy($propertyId, $owner));
        $this->assertFalse($model->isOwnedBy($propertyId, $stranger));
    }

    public function testUpdateOwnedRefusesNonOwner(): void
    {
        $owner = $this->insertUser(['username' => 'owner_' . uniqid()]);
        $stranger = $this->insertUser(['username' => 'stranger_' . uniqid()]);
        $propertyId = $this->insertProperty($owner, ['title' => 'Original Title']);

        $model = new PropertyModel(static::$conn);
        $model->updateOwned($propertyId, $stranger, 'Hacked Title', 'desc', 1.0, null);

        $property = $model->find($propertyId);
        $this->assertSame('Original Title', $property['title']);
    }

    public function testUpdateOwnedAppliesForActualOwner(): void
    {
        $owner = $this->insertUser();
        $propertyId = $this->insertProperty($owner, ['title' => 'Original Title']);

        $model = new PropertyModel(static::$conn);
        $result = $model->updateOwned($propertyId, $owner, 'New Title', 'new desc', 250000.0, null);

        $this->assertTrue($result);
        $this->assertSame('New Title', $model->find($propertyId)['title']);
    }

    public function testDeleteOwnedRefusesNonOwner(): void
    {
        $owner = $this->insertUser(['username' => 'owner_' . uniqid()]);
        $stranger = $this->insertUser(['username' => 'stranger_' . uniqid()]);
        $propertyId = $this->insertProperty($owner);

        $model = new PropertyModel(static::$conn);
        $deleted = $model->deleteOwned($propertyId, $stranger);

        $this->assertFalse($deleted);
        $this->assertNotNull($model->find($propertyId));
    }
}
