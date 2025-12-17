<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Collection\DeliveryCollection;
use App\Domain\Entity\Delivery;
use App\Domain\Entity\Item;
use App\Domain\Exception\DeliveryNotFoundException;
use App\Domain\ValueObject\Id\DeliveryId;
use App\Domain\ValueObject\TaskType;
use App\Repository\DeliveryRepository;
use App\Repository\ItemRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\Item\ItemsFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\LtiUsersFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Carbon\Carbon;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Random\RandomException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DeliveryRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private ItemRepository $itemRepository;
    private DeliveryToScoringProjectLinker $deliveryLinker;
    private EnrollmentCreator $enrollmentCreator;
    private TaskCreator $taskCreator;
    private string $tenant1;
    private string $tenant2;
    private DeliveryRepository $subject;

    protected function setUp(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(1230));

        $this->setUpDatabase(self::bootKernel());

        $this->itemRepository = self::getContainer()->get(ItemRepository::class);
        $this->deliveryLinker = self::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->enrollmentCreator = self::getContainer()->get(EnrollmentCreator::class);
        $this->taskCreator = self::getContainer()->get(TaskCreator::class);

        $this->addFixture(LtiUsersFixture::class);
        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();

        $this->tenant1 = 'tenant-1';
        $this->tenant2 = 'tenant-2';

        $this->subject = self::getContainer()->get(DeliveryRepository::class);
    }

    public function testFindAllByIds(): void
    {
        $expectedDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $deliveryCollection = $this->subject->findAllByIds([$expectedDelivery->getId()->asString()], $this->tenant1);

        self::assertTrue($deliveryCollection->contains($expectedDelivery));
    }

    public function testFindDeliveryByItsIdForSuccess(): void
    {
        $expectedDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $foundDelivery = $this->subject->findById($expectedDelivery->getId(), $this->tenant1);
        self::assertSame($expectedDelivery, $foundDelivery);
    }

    public function testFindByIdThrowsExceptionAtInvalidId(): void
    {
        $this->expectException(DeliveryNotFoundException::class);
        $this->subject->findById(new DeliveryId('9999999'), $this->tenant1);
    }

    public function testFindByIdThrowsExceptionAtInvalidTenant(): void
    {
        $this->expectException(DeliveryNotFoundException::class);

        $expectedDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $this->subject->findById($expectedDelivery->getId(), $this->tenant2);
    }

    public function testItCanFindDeliveryByTaoDeliveryId(): void
    {
        $expectedDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $foundDelivery = $this->subject->findByTaoDeliveryId($expectedDelivery->getTaoDeliveryId(), $this->tenant1);
        self::assertSame($expectedDelivery, $foundDelivery);
    }

    public function testItCanFindDeliveryByValidTaoDeliveryId(): void
    {
        $taoDeliveryId = DeliveriesFixture::getTaoDeliveryIdFromReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery = $this->subject->findByTaoDeliveryId($taoDeliveryId, $this->tenant1);
        self::assertEquals($taoDeliveryId, $delivery->getTaoDeliveryId());
    }

    public function testFindByTaoDeliveryThrowsExceptionAtInvalidTaoDeliveryId(): void
    {
        $this->expectException(DeliveryNotFoundException::class);

        $this->subject->findByTaoDeliveryId('some-invalid-delivery-id', $this->tenant1);
    }

    public function testFindByTaoDeliveryThrowsExceptionAtInvalidTenant(): void
    {
        $this->expectException(DeliveryNotFoundException::class);

        $taoDeliveryId = DeliveriesFixture::getTaoDeliveryIdFromReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $this->subject->findByTaoDeliveryId($taoDeliveryId, $this->tenant2);
    }

    public function testFindAllByTaoDeliveryIds(): void
    {
        $expectedDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $deliveryCollection = $this->subject->findAllByTaoDeliveryIds(
            [$expectedDelivery->getTaoDeliveryId()],
            $this->tenant1
        );

        self::assertTrue($deliveryCollection->contains($expectedDelivery));
    }

    public function testFindAllByScoringProject(): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_2_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);
        $deliveries = $this->subject->findAllByScoringProject($scoringProject);

        self::assertSame(1, $deliveries->count());
    }

    /**
     * @dataProvider deliveriesDataProvider
     */
    public function testItCanFindLinkedDeliveries(string $scoringProjectRef, array $deliveryRefs): void
    {
        $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);

        $linkedDeliveryTaoIds = [];
        foreach ($deliveryRefs as $i => $deliveryRef) {
            $delivery = $this->getDeliveryByReference($deliveryRef);
            if ($i % 2) {
                $this->deliveryLinker->linkDelivery($delivery, $scoringProject);
                $linkedDeliveryTaoIds[$delivery->getId()->asString()] = $delivery->getTaoDeliveryId();
            }
        }

        $deliveries = $this->subject->findAllLinkedDeliveries($scoringProject->getTenantId());
        self::assertSame($linkedDeliveryTaoIds, $this->extractTaoDeliveryIds($deliveries));
    }

    /**
     * @dataProvider deliveriesDataProvider
     */
    public function testItCanFindUnlinkedDeliveries(string $scoringProjectRef, array $deliveryRefs): void
    {
        $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);

        $unlinkedDeliveryTaoIds = [];
        foreach ($deliveryRefs as $i => $deliveryRef) {
            $delivery = $this->getDeliveryByReference($deliveryRef);
            if ($i % 2 === 0) {
                $this->deliveryLinker->linkDelivery($delivery, $scoringProject);
                continue;
            }
            $unlinkedDeliveryTaoIds[$delivery->getId()->asString()] = $delivery->getTaoDeliveryId();
        }

        $deliveries = $this->subject->findAllUnlinkedDeliveries($scoringProject->getTenantId());
        self::assertSame($unlinkedDeliveryTaoIds, $this->extractTaoDeliveryIds($deliveries));
    }

    /**
     * @dataProvider deliveriesDataProvider
     */
    public function testItCanFindAllDeliveries(string $scoringProjectRef, array $deliveryRefs): void
    {
        $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);
        $deliveries = $this->subject->findAllDeliveries($scoringProject->getTenantId());

        self::assertSame(
            array_map([DeliveriesFixture::class, 'getTaoDeliveryIdFromReference'], $deliveryRefs),
            array_values($this->extractTaoDeliveryIds($deliveries))
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     * @throws ReflectionException
     * @throws RandomException
     * @dataProvider countByUserAndScoringProjectDataProvider
     */
    public function testCountByUserAndScoringProject(array $itemAttemptRefs, int $expectedNumDeliveries): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);

        $itemAttempts = array_map([$this, 'getItemAttemptByReference'], $itemAttemptRefs);
        foreach ($itemAttempts as $itemAttempt) {
            $this->deliveryLinker->linkDelivery($itemAttempt->getItem()->getDelivery(), $scoringProject);
            $this->taskCreator->createRandomNumberOfScoringTasks($itemAttempt, $enrollment);
        }

        self::assertSame(
            $expectedNumDeliveries,
            $this->subject->countByUserAndScoringProject($user, $scoringProject)
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testFindByUserLti(): void
    {
        $userLti = $this->getUserByReference(LtiUsersFixture::T1_LTI_USER_REF);
        $firstDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $secondDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_6_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($userLti, $scoringProject);
        $firstItemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $secondItemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D6_I1_ITEM_ATTEMPT_1_REF);

        $this->taskCreator->createTasks(1, $firstItemAttempt, TaskType::scoring()->asString(), $enrollment);
        $this->taskCreator->createTasks(1, $secondItemAttempt, TaskType::scoring()->asString(), $enrollment);

        $deliveryCollection = $this->subject->findByUserLti($userLti, $this->tenant1);

        self::assertTrue($deliveryCollection->contains($firstDelivery));
        self::assertTrue($deliveryCollection->contains($secondDelivery));
        self::assertCount(2, $deliveryCollection);
    }

    public function testItemsOrder(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_3_REF);
        $item1 = $this->getItemByReference(ItemsFixture::T1_D3_ITEM_1_REF);
        $item2 = $this->getItemByReference(ItemsFixture::T1_D3_ITEM_2_REF);
        $item3 = $this->getItemByReference(ItemsFixture::T1_D3_ITEM_3_REF);

        foreach ([$item3, $item2, $item1] as $key => $value) {
            $this->entityManager
                ->createQueryBuilder()
                ->update(Item::class, 'i')
                ->set('i.id', $key * 1000)
                ->where('i.id = :id')
                ->getQuery()
                ->execute(['id' => $value->getId()]);
        }

        self::assertSame(
            [
                $item3->getQtiIdentifier(),
                $item2->getQtiIdentifier(),
                $item1->getQtiIdentifier(),
            ],
            array_map(
                function (Item $item): string {
                    return $item->getQtiIdentifier();
                },
                $delivery->getItems()->toArray()
            )
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     * @dataProvider countByTaoDeliveryIdsDataProvider
     */
    public function testCountByTaoDeliveryIds(array $deliveryRefs, int $expectedNumDeliveries) :void
    {
        $taoDeliveryIds = array_map([DeliveriesFixture::class, 'getTaoDeliveryIdFromReference'], $deliveryRefs);

        self::assertSame(
            $expectedNumDeliveries,
            $this->subject->countByTaoDeliveryIds($taoDeliveryIds)
        );
    }
    
    /**
     * @dataProvider findDeliveryIdsByDeliveryExecutionIdsDataProvider
     */
    public function testFindDeliveryIdsByDeliveryExecutionIds(array $deliveryExecutionIds, int $expectedNumDeliveries) :void
    {
        $deliveryIds = $this->subject->findDeliveryIdsByDeliveryExecutionIds($deliveryExecutionIds);
        
        self::assertCount(
            $expectedNumDeliveries,
            $deliveryIds
        );
    }
    
    public function findDeliveryIdsByDeliveryExecutionIdsDataProvider(): array
    {
        return [
            '0-delivery-execution-ids' => [
                [],
                0
            ],
            '1-delivery-execution-id' => [
                [
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF)
                ],
                1
            ],
            '2-delivery-execution-id' => [
                [
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF),
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReference(ItemAttemptsFixture::T1_D2_I2_ITEM_ATTEMPT_1_REF)
                ],
                2
            ],
            '2-delivery-execution-id-duplicate' => [
                [
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF),
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF),
                ],
                1
            ]
        ];
    }

    public function countByUserAndScoringProjectDataProvider(): array
    {
        return [
            '2-deliveries' => [
                [
                    ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF,
                    ItemAttemptsFixture::T1_D2_I3_ITEM_ATTEMPT_1_REF,
                ],
                2,
            ],
            'same-delivery' => [
                [
                    ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF,
                    ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_2_REF,
                ],
                1,
            ],
            '3-deliveries' => [
                [
                    ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF,
                    ItemAttemptsFixture::T1_D3_I1_ITEM_ATTEMPT_1_REF,
                    ItemAttemptsFixture::T1_D4_I1_ITEM_ATTEMPT_1_REF,
                ],
                3,
            ],
        ];
    }

    public function deliveriesDataProvider(): array
    {
        return [
            'tenant-1' => [
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                [
                    DeliveriesFixture::T1_DELIVERY_1_REF,
                    DeliveriesFixture::T1_DELIVERY_2_REF,
                    DeliveriesFixture::T1_DELIVERY_3_REF,
                    DeliveriesFixture::T1_DELIVERY_4_REF,
                    DeliveriesFixture::T1_DELIVERY_5_REF,
                    DeliveriesFixture::T1_DELIVERY_6_REF,
                    DeliveriesFixture::T1_DELIVERY_7_REF,
                    DeliveriesFixture::T1_DELIVERY_8_REF,
                ],
            ],
            'tenant-2' => [
                ScoringProjectsFixture::T2_SCORING_PROJECT_1_REF,
                [
                    DeliveriesFixture::T2_DELIVERY_1_REF,
                ],
            ],
        ];
    }

    public function countByTaoDeliveryIdsDataProvider(): array
    {
        return [
            [
                [],
                0
            ],
            [
                [
                    DeliveriesFixture::T1_DELIVERY_1_REF . 'invalid'
                ],
                0
            ],
            [
                [
                    DeliveriesFixture::T1_DELIVERY_1_REF
                ],
                1
            ],
            [
                [
                    DeliveriesFixture::T1_DELIVERY_1_REF,
                    DeliveriesFixture::T1_DELIVERY_2_REF
                ],
                2
            ],
            [
                [
                    DeliveriesFixture::T1_DELIVERY_1_REF,
                    DeliveriesFixture::T1_DELIVERY_2_REF,
                    DeliveriesFixture::T1_DELIVERY_3_REF . 'invalid'
                ],
                2
            ]
        ];
    }

    /**
     * @return string[]
     */
    private function extractTaoDeliveryIds(DeliveryCollection $deliveries): array
    {
        return array_map(
            static function (Delivery $delivery): string {
                return $delivery->getTaoDeliveryId();
            },
            $deliveries->toArray()
        );
    }
}
