<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Repository\ItemRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\Item\ItemsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ItemRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    /** @var DeliveryToScoringProjectLinker */
    private $deliveryLinker;

    /** @var ItemRepository */
    private $subject;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(ItemsFixture::class);
        $this->executeFixtures();

        $this->deliveryLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->subject = static::getContainer()->get(ItemRepository::class);
    }

    public function testFindItemCategoriesInScoringProject(): void
    {
        $this->addFixture(ScoringProjectsFixture::class);
        $this->executeFixtures();

        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $this->deliveryLinker->linkDelivery(
            $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF),
            $scoringProject
        );

        self::assertSame(
            [
                ItemsFixture::CATEGORY_2,
                ItemsFixture::CATEGORY_1,
                ItemsFixture::CATEGORY_3,
            ],
            $this->subject->findItemCategoriesInScoringProject($scoringProject)
        );
    }
}
