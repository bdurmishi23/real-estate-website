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

    private function sampleUpdateData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'New Title',
            'description' => 'new desc',
            'property_type' => 'Villa',
            'transaction_type' => 'Sale',
            'address' => '456 New St',
            'city' => 'Newville',
            'state' => 'New State',
            'zip_code' => '11111',
            'price' => 250000.0,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'sq_ft' => 1200,
        ], $overrides);
    }

    public function testUpdateOwnedRefusesNonOwner(): void
    {
        $owner = $this->insertUser(['username' => 'owner_' . uniqid()]);
        $stranger = $this->insertUser(['username' => 'stranger_' . uniqid()]);
        $propertyId = $this->insertProperty($owner, ['title' => 'Original Title']);

        $model = new PropertyModel(static::$conn);
        $model->updateOwned($propertyId, $stranger, $this->sampleUpdateData(['title' => 'Hacked Title']), null);

        $property = $model->find($propertyId);
        $this->assertSame('Original Title', $property['title']);
    }

    public function testUpdateOwnedAppliesForActualOwner(): void
    {
        $owner = $this->insertUser();
        $propertyId = $this->insertProperty($owner, ['title' => 'Original Title']);

        $model = new PropertyModel(static::$conn);
        $result = $model->updateOwned($propertyId, $owner, $this->sampleUpdateData(), null);

        $this->assertTrue($result);
        $updated = $model->find($propertyId);
        $this->assertSame('New Title', $updated['title']);
        $this->assertSame('Villa', $updated['property_type']);
        $this->assertSame(3, (int) $updated['bedrooms']);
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
