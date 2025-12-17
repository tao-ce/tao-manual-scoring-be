<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Delivery;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\Item;
use App\Domain\Entity\OutcomeDeclaration;
use App\Domain\Entity\ScoringProject;
use App\Domain\Entity\User;
use App\Domain\ValueObject\TaskType;
use App\Repository\ItemAttemptRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\LtiUsersFixture;
use App\Tests\Fixtures\User\SystemUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\ErrorResponseTestingTrait;
use App\Tests\Traits\HttpRequestTestingTrait;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class GetDeliveriesLtiActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use HttpRequestTestingTrait;
    use ErrorResponseTestingTrait;

    private DeliveryToScoringProjectLinker $deliveryLinker;
    private ItemAttemptCreator $itemAttemptCreator;
    private ItemCreator $itemCreator;
    private EnrollmentCreator $enrollmentCreator;
    private TaskCreator $taskCreator;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->setUpDatabase(self::$kernel);

        $this->deliveryLinker = self::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->itemCreator = self::getContainer()->get(ItemCreator::class);
        $this->itemAttemptCreator = self::getContainer()->get(ItemAttemptCreator::class);
        $this->enrollmentCreator = self::getContainer()->get(EnrollmentCreator::class);
        $this->taskCreator = self::getContainer()->get(TaskCreator::class);

        $this->addFixture(SystemUsersFixture::class);
        $this->addFixture(LtiUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(DeliveriesFixture::class);
        $this->executeFixtures();
    }

    /**
     * @dataProvider deliveriesDataProvider
     * @throws ReflectionException
     */
    public function testItReturnsAllDeliveries(string $userRef, string $projectRef, array $deliveryRefs): void
    {
        $user = $this->getUserByReference($userRef);
        $scoringProject = $this->getScoringProjectByReference($projectRef);

        $deliveries = $this->prepareDeliveries($scoringProject, $deliveryRefs, $user);

        $response = $this->sendGetDeliveriesLtiRequest($user);
        $this->ensureResponseContainsDeliveries($response, $deliveries, [$this, 'normalizeItem']);
    }

    public function testSystemUserCannotSeeDeliveries(): void
    {
        $systemUser = $this->getUserByReference(SystemUsersFixture::T1_SPM_1_REF);
        $response = $this->sendGetRequest('/api/v1/deliveries-lti', $systemUser);

        $this->assertForbiddenForUserError($response, $systemUser->getUsername());
    }

    public function testUnauthorizedRequestsIsNotAllowed(): void
    {
        $response = $this->sendGetRequest('/api/v1/deliveries-lti');
        $this->assertUnauthorizedError($response);
    }

    public function deliveriesDataProvider(): array
    {
        return [
            'deliveries-of-tenant-1' => [
                LtiUsersFixture::T1_LTI_USER_REF,
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                [
                    DeliveriesFixture::T1_DELIVERY_1_REF,
                    DeliveriesFixture::T1_DELIVERY_2_REF,
                    DeliveriesFixture::T1_DELIVERY_3_REF,
                    DeliveriesFixture::T1_DELIVERY_4_REF,
                    DeliveriesFixture::T1_DELIVERY_5_REF,
                    DeliveriesFixture::T1_DELIVERY_6_REF,
                ]
            ],
            'deliveries-of-tenant-2' => [
                LtiUsersFixture::T2_LTI_USER_REF,
                ScoringProjectsFixture::T2_SCORING_PROJECT_1_REF,
                [
                    DeliveriesFixture::T2_DELIVERY_1_REF,
                ]
            ],
        ];
    }

    private function ensureResponseContainsDeliveries(
        Response $response,
        array $deliveries,
        callable $itemNormalizer
    ): void {
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $payload = json_decode($response->getContent(), true);
        self::assertIsArray($payload['data']);
        $actualDeliveriesData = $payload['data'];

        $expectedDeliveriesData = array_map(
            function (Delivery $delivery) use ($itemNormalizer) {
                $scoringProject = $delivery->getScoringProject();

                return [
                    'id' => $delivery->getId()->asString(),
                    'taoDeliveryId' => $delivery->getTaoDeliveryId(),
                    'testTitle' => $delivery->getTestTitle(),
                    'testQtiIdentifier' => $delivery->getTestQtiIdentifier(),
                    'receivedTime' => $delivery->getReceivedAt()->getTimestamp(),
                    'items' => array_map($itemNormalizer, $delivery->getItems()->toArray()),
                    'scoringProjectId' => $scoringProject ? $scoringProject->getId()->asString() : null,
                    'scoringProjectName' => $scoringProject ? $scoringProject->getName() : null,
                    'numItemAttempts' => $this->countItemAttemptsInDelivery($delivery),
                    'workProgress' => [
                        'scoring' => [
                            'numTasksUnscored' => 1,
                            'numTasksScored' => 0,
                            'numTasksSubmitted' => 0,
                            'numTasksBookmarked' => 0
                        ],
                    ],
                ];
            },
            $deliveries
        );

        self::assertSame(
            $expectedDeliveriesData,
            array_values($actualDeliveriesData)
        );
    }

    /**
     * @throws ReflectionException
     */
    private function prepareDeliveries(ScoringProject $scoringProject, array $deliveryRefs, User $user): array
    {
        $deliveries = array_map([$this, 'getDeliveryByReference'], $deliveryRefs);

        foreach ($deliveries as $i => $delivery) {
            $item = $this->itemCreator->createItem($delivery, "category-$i");
            $itemAttempt = $this->itemAttemptCreator->createItemAttempt($item);
            $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);

            $this->deliveryLinker->linkDelivery($delivery, $scoringProject);
            $this->taskCreator->createTasks(1, $itemAttempt, TaskType::scoring()->asString(), $enrollment);
            $this->entityManager->refresh($delivery);
        }

        return $deliveries;
    }

    private function sendGetDeliveriesLtiRequest(User $user = null): Response
    {
        return $this->sendGetRequest('/api/v1/deliveries-lti', $user);
    }

    private function countItemAttemptsInDelivery(Delivery $delivery)
    {
        $itemAttemptRepository = static::getContainer()->get(ItemAttemptRepository::class);

        return $itemAttemptRepository->countByDelivery($delivery);
    }

    private function normalizeItem(Item $item): array
    {
        return [
            'id' => $item->getQtiIdentifier(),
            'title' => $item->getTitle(),
            'outcomeDeclarations' => array_map(
                static function (OutcomeDeclaration $outcomeDeclaration) {
                    return [
                        'id' => $outcomeDeclaration->getQtiIdentifier(),
                        'interpretation' => $outcomeDeclaration->getInterpretation(),
                        'longInterpretation' => $outcomeDeclaration->getLongInterpretation(),
                        'normalMinimum' => $outcomeDeclaration->getMinimumValue(),
                        'normalMaximum' => $outcomeDeclaration->getMaximumValue(),
                    ];
                },
                $item->getOutcomeDeclarations()->toArray()
            ),
            'category' => $item->getCategory(),
            'hasBookmarked' => false,
            'hasIncomplete' => true,
            'numTasks' => 1
        ];
    }
}
