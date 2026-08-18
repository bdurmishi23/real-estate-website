<?php

namespace Tests\Integration\Models;

use App\Models\ReviewModel;
use Tests\Integration\DatabaseTestCase;

final class ReviewModelTest extends DatabaseTestCase
{
    public function testCreateAndForSeller(): void
    {
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $buyer = $this->insertUser(['username' => 'buyer_' . uniqid(), 'role' => 'buyer']);

        $model = new ReviewModel(static::$conn);
        $this->assertTrue($model->create($seller, $buyer, 5, 'Great agent!'));

        $reviews = $model->forSeller($seller);
        $this->assertCount(1, $reviews);
        $this->assertSame('Great agent!', $reviews[0]['comment']);
        $this->assertSame(5, (int) $reviews[0]['rating']);
    }

    public function testHasReviewedReflectsExistingReview(): void
    {
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $buyer = $this->insertUser(['username' => 'buyer_' . uniqid(), 'role' => 'buyer']);

        $model = new ReviewModel(static::$conn);
        $this->assertFalse($model->hasReviewed($seller, $buyer));

        $model->create($seller, $buyer, 5, 'Great agent!');
        $this->assertTrue($model->hasReviewed($seller, $buyer));
    }

    public function testDeleteOwnedByBuyerRefusesOtherBuyers(): void
    {
        $seller = $this->insertUser(['username' => 'seller_' . uniqid()]);
        $buyer = $this->insertUser(['username' => 'buyer_' . uniqid(), 'role' => 'buyer']);
        $otherBuyer = $this->insertUser(['username' => 'other_' . uniqid(), 'role' => 'buyer']);

        $model = new ReviewModel(static::$conn);
        $model->create($seller, $buyer, 4, 'Solid experience.');
        $reviewId = (int) $model->forSeller($seller)[0]['id'];

        $this->assertFalse($model->deleteOwnedByBuyer($reviewId, $otherBuyer));
        $this->assertTrue($model->deleteOwnedByBuyer($reviewId, $buyer));
        $this->assertCount(0, $model->forSeller($seller));
    }
}
