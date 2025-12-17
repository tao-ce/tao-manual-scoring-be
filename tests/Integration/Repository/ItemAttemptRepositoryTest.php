<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Entity\Delivery;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\ScoringProject;
use App\Domain\Entity\User;
use App\Domain\Exception\ItemAttemptNotFoundException;
use App\Repository\ItemAttemptRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Random\RandomException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ItemAttemptRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    /** @var DeliveryToScoringProjectLinker */
    private $deliveryLinker;

    /** @var ItemCreator */
    private $itemCreator;

    /** @var ItemAttemptCreator */
    private $itemAttemptCreator;

    /** @var EnrollmentCreator */
    private $enrollmentCreator;

    /** @var TaskCreator */
    private $taskCreator;

    /** @var ItemAttemptRepository */
    private $subject;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->deliveryLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->itemCreator = static::getContainer()->get(ItemCreator::class);
        $this->itemAttemptCreator = static::getContainer()->get(ItemAttemptCreator::class);
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(DeliveriesFixture::class);
        $this->executeFixtures();

        $this->subject = self::getContainer()->get(ItemAttemptRepository::class);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testFindAllNotUsedForTaskByTenant(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        $expectedNum = $this->createItemAttemptsInDelivery($delivery);
        $this->createItemAttemptsWithTasks($user, $delivery, $scoringProject);

        self::assertCount(
            count($expectedNum),
            $this->subject->findAllNotUsedForTaskByTenant('tenant-1')
        );
    }

    /**
     * @throws NoResultException
     * @throws NonUniqueResultException
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testCountByUserAndDelivery(): void
    {
        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $expectedNum = $this->createItemAttemptsWithTasks($user1, $delivery1, $scoringProject);

        // create additional item attempts which should not affect expected result
        $this->createItemAttemptsWithTasks($user1, $delivery2, $scoringProject);
        $this->createItemAttemptsWithTasks($user2, $delivery1, $scoringProject);
        $this->createItemAttemptsWithTasks($user2, $delivery2, $scoringProject);

        self::assertSame($expectedNum, $this->subject->countByUserAndDelivery($user1, $delivery1));
    }

    /**
     * @throws NoResultException
     * @throws NonUniqueResultException
     * @throws RandomException
     */
    public function testCountByDelivery(): void
    {
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);

        $expectedNum = count($this->createItemAttemptsInDelivery($delivery1));

        // create item attempts in another delivery, it should not affect expected result
        $this->createItemAttemptsInDelivery($delivery2);

        self::assertSame($expectedNum, $this->subject->countByDelivery($delivery1));
    }

    public function testFindAllByDeliveryAndIds(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $item = $this->itemCreator->createItem($delivery);

        $itemAttempts = $this->itemAttemptCreator->createItemAttempts(2, $item, 'foo', 'xxx');
        $firstItemAttemptId = $itemAttempts[0]->getId();
        $secondItemAttemptId = $itemAttempts[1]->getId();

        self::assertCount(
            2,
            $this->subject->findAllByDeliveryAndIds(
                $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF),
                [$firstItemAttemptId, $secondItemAttemptId]
            )
        );
    }

    public function testFindAllByDeliveryAndTestTakerIds(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $item = $this->itemCreator->createItem($delivery);

        $this->itemAttemptCreator->createItemAttempt( $item, 'foo', 'fooxxx');
        $this->itemAttemptCreator->createItemAttempt($item, 'bar', 'barxxx');
        $this->itemAttemptCreator->createItemAttempt( $item, 'baz', 'bazxxx');

        self::assertCount(
            3,
            $this->subject->findAllByDeliveryAndTestTakerIds(
                $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF),
                ['foo', 'bar', 'baz']
            )
        );
    }
    
    public function testFindAllByDeliveryAndTestTakerIdsAndDeliveryExecutionIds(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        
        $item = $this->itemCreator->createItem($delivery);
        
        $this->itemAttemptCreator->createItemAttempt( $item, 'foo', 'xyz');
        $this->itemAttemptCreator->createItemAttempt( $item, 'foo', 'zyx');
        $this->itemAttemptCreator->createItemAttempt( $item, 'foo', 'abc');
        
        self::assertCount(
            2,
            $this->subject->findAllByDeliveryAndTestTakerIdsAndDeliveryExecutionIds(
                $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF),
                ['foo', 'bar'],
                ['xyz', 'zyx']
            )
        );
    }

    public function testFindAllByDeliveryAndTestTakerId(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $item = $this->itemCreator->createItem($delivery);

        $this->itemAttemptCreator->createItemAttempt($item, 'foo', 'fooxxx');
        $this->itemAttemptCreator->createItemAttempt($item, 'bar', 'barxxx');

        self::assertCount(
            1,
            $this->subject->findAllByDeliveryAndTestTakerId(
                $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF),
                'foo'
            )
        );
    }

    public function testItCanFindAllByTaoDeliveryExecutionId(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery);

        $foundItemAttempts = $this->subject->findAllByTaoDeliveryExecutionId($itemAttempt->getTaoDeliveryExecutionId(), 1);

        self::assertIsArray($foundItemAttempts);
        self::assertCount(1, $foundItemAttempts);
        self::assertSame($itemAttempt->getId(), $foundItemAttempts[0]->getId());
    }

    public function testItThrowsExceptionIfNoItemAttemptsWithGivenTaoDeliveryExecutionIdFound(): void
    {
        $nonExistingTaoDeliveryExecutionId = 'non-existing-tao-delivery-execution-id';

        $this->expectException(ItemAttemptNotFoundException::class);
        $this->expectExceptionMessage(
            sprintf(
                'Item Attempts with TAO Delivery Execution ID "%s" attempt number 1 do not exist',
                $nonExistingTaoDeliveryExecutionId
            )
        );

        $this->subject->findAllByTaoDeliveryExecutionId($nonExistingTaoDeliveryExecutionId, 1);
    }
    
    public function testItCanFindAllByTaoDeliveryExecutionIds(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithItemCategory($delivery, 2);
        
        $foundItemAttemptsCollection = $this->subject->findAllByTaoDeliveryExecutionIdsAndTenant(
            array_map(function(ItemAttempt $itemAttempt) {
                return $itemAttempt->getTaoDeliveryExecutionId();
        }, $itemAttempts), 'tenant-1');
        
        self::assertInstanceOf(ItemAttemptCollection::class, $foundItemAttemptsCollection);
        self::assertNotEmpty($foundItemAttemptsCollection);
        self::assertCount(2, $foundItemAttemptsCollection);
        self::assertSame($itemAttempts[0]->getId(), $foundItemAttemptsCollection->first()->getId());
        self::assertSame($itemAttempts[1]->getId(), $foundItemAttemptsCollection->last()->getId());
    }
    
    public function testItThrowsExceptionIfNoItemAttemptsWithGivenTaoDeliveryExecutionIdsFound(): void
    {
        $nonExistingTaoDeliveryExecutionIds = ['non-existing-tao-delivery-execution-id-one', 'non-existing-tao-delivery-execution-id-two'];
        
        $this->expectException(ItemAttemptNotFoundException::class);
        $this->expectExceptionMessage(
            sprintf(
                'Item Attempts with TAO Delivery Execution IDs [%s] do not exist',
                 implode(', ', $nonExistingTaoDeliveryExecutionIds)
            )
        );
        
        $this->subject->findAllByTaoDeliveryExecutionIdsAndTenant(
            $nonExistingTaoDeliveryExecutionIds,
            'tenant-1');
    }

    public function testFindTaoTestTakerGroupIdsInScoringProject(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $testTakerGroupIds = ['foo', 'bar', 'baz'];
        foreach ($testTakerGroupIds as $testTakerGroupId) {
            $this->itemAttemptCreator->createItemAttemptsWithTestTakerGroup(
                $delivery,
                1,
                $testTakerGroupId
            );
        }

        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        self::assertSame(
            $testTakerGroupIds,
            $this->subject->findTaoTestTakerGroupIdsInScoringProject($scoringProject)
        );
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    private function createItemAttemptsWithTasks(User $user, Delivery $delivery, ScoringProject $project): int
    {
        $enrollment = $this->enrollmentCreator->enrollUser($user, $project);

        $itemAttempts = $this->createItemAttemptsInDelivery($delivery);
        foreach ($itemAttempts as $itemAttempt) {
            $this->taskCreator->createRandomNumberOfScoringTasks($itemAttempt, $enrollment);
        }

        return count($itemAttempts);
    }

    /**
     * @return ItemAttempt[]
     * @throws RandomException
     */
    private function createItemAttemptsInDelivery(Delivery $delivery): array
    {
        $this->itemCreator->createItem($delivery);

        return $this->itemAttemptCreator->createItemAttemptsForEachDeliveryItem(random_int(1, 5), $delivery);
    }
}
