<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\ScoringViolation;

use App\Domain\Entity\Enrollment;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\ScoringViolation;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\TaskId;
use App\Repository\ScoringViolationRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\ErrorResponseTestingTrait;
use App\Tests\Traits\HttpRequestTestingTrait;
use Carbon\Carbon;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class PostScoringViolationActionTest extends WebTestCase
{
    use HttpRequestTestingTrait;
    use DatabaseTestingTrait;
    use ErrorResponseTestingTrait;

    private TaskCreator $taskCreator;
    private ScoringViolationRepository $scoringViolationRepository;
    private Enrollment $reporteeEnrollment;
    private Enrollment $reporterEnrollment;
    private ItemAttempt $itemAttemptToComplain;
    private ItemAttempt $itemAttemptToExtraReview;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        Carbon::setTestNow('01/01/2021');

        $this->setUpDatabase(static::$kernel);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(DeliveriesFixture::class);
        $this->executeFixtures();

        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->scoringViolationRepository = static::getContainer()->get(ScoringViolationRepository::class);

        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_3_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        static::getContainer()->get(DeliveryToScoringProjectLinker::class)->linkDelivery($delivery, $scoringProject);

        $enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->reporteeEnrollment = $enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            EnrollmentCreator::DEFAULT_CRITERION,
            'scorer'
        );
        $this->reporterEnrollment = $enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF),
            $scoringProject,
            EnrollmentCreator::DEFAULT_CRITERION,
            'reviewer'
        );

        // Two different item attempts related to the same item
        $itemCreator = static::getContainer()->get(ItemCreator::class);
        $itemAttemptCreator = static::getContainer()->get(ItemAttemptCreator::class);
        $item = $itemCreator->createItem($delivery, 'category');
        $this->itemAttemptToComplain = $itemAttemptCreator->createItemAttempt($item, 'foo', 'fooxxx');
        $this->itemAttemptToExtraReview = $itemAttemptCreator->createItemAttempt($item, 'bar', 'barxxx');

        $this->assertNumScoringViolationsInDatabase(0);
    }

    /**
     * @throws ReflectionException
     */
    public function testScoringViolationCreated(): void
    {
        $targetTask = $this->taskCreator->createTask(
            $this->itemAttemptToComplain,
            'scoring',
            $this->reporteeEnrollment,
            'submitted'
        );
        $this->taskCreator->createTask($this->itemAttemptToComplain, 'review', $this->reporterEnrollment);

        // Second item attempt does not have review task yet
        $this->taskCreator->createTask($this->itemAttemptToExtraReview, 'scoring', $this->reporteeEnrollment);

        $this->assertNumReviewTasksInDatabase(1);

        $response = $this->sendCreateScoringViolationRequest(
            $this->reporterEnrollment->getUser(),
            [
                'taskId' => $targetTask->getId()->asString(),
                'description' => 'This guy made a mistake',
            ]
        );
        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), $response->getContent());

        $this->assertNumScoringViolationsInDatabase(1);
        $this->assertNumReviewTasksInDatabase(2); // second review task is created
    }

    /**
     * @throws ReflectionException
     */
    public function testForbiddenErrorIfReporterIsNotReviewerOfLinkedTask(): void
    {
        $targetTask = $this->taskCreator->createTask($this->itemAttemptToComplain, 'scoring', $this->reporteeEnrollment, 'submitted');
        // task created but reporter isn't enrolled
        $this->taskCreator->createTask($this->itemAttemptToComplain, 'review');

        // Second item attempt does not have review task yet
        $this->taskCreator->createTask($this->itemAttemptToExtraReview, 'scoring', $this->reporteeEnrollment);

        $this->assertNumReviewTasksInDatabase(1);

        $response = $this->sendCreateScoringViolationRequest(
            $this->reporterEnrollment->getUser(),
            [
                'taskId' => $targetTask->getId(),
                'description' => 'This guy made a mistake',
            ]
        );
        $this->assertForbiddenError($response, 'You are not allowed to report on this task');

        $this->assertNumScoringViolationsInDatabase(0);
        $this->assertNumReviewTasksInDatabase(1); // second review task is not created
    }

    public function testNotFoundErrorIfTargetTaskDoesNotExist(): void
    {
        $nonExistingTaskId = new TaskId('123');
        $response = $this->sendCreateScoringViolationRequest(
            $this->reporterEnrollment->getUser(),
            ['taskId' => $nonExistingTaskId, 'description' => 'description']
        );
        $this->assertNotFoundError(
            $response,
            sprintf(
                'Task with ID "%s" does not exist at tenant "%s"',
                $nonExistingTaskId->asString(),
                $this->reporterEnrollment->getUser()->getTenantId()
            )
        );
        $this->assertNumScoringViolationsInDatabase(0);
    }

    /**
     * @throws ReflectionException
     */
    public function testConflictErrorIfTargetTaskIsNotOfTypeScoring(): void
    {
        $targetTask = $this->taskCreator->createTask(
            $this->itemAttemptToComplain,
            'review',
            $this->reporteeEnrollment,
            'submitted'
        );
        $this->taskCreator->createTask($this->itemAttemptToComplain, 'review', $this->reporterEnrollment);

        // Second item attempt does not have review task yet
        $this->taskCreator->createTask($this->itemAttemptToExtraReview, 'scoring', $this->reporteeEnrollment);

        $this->assertNumReviewTasksInDatabase(2);

        $response = $this->sendCreateScoringViolationRequest(
            $this->reporterEnrollment->getUser(),
            [
                'taskId' => $targetTask->getId(),
                'description' => 'This guy made a mistake',
            ]
        );
        $this->assertConflictError($response, 'Target task is not of type `scoring`');

        $this->assertNumScoringViolationsInDatabase(0);
        $this->assertNumReviewTasksInDatabase(2);
    }

    /**
     * @throws ReflectionException
     */
    public function testConflictErrorIfTargetTaskIsNotWithStatusSubmitted(): void
    {
        $targetTask = $this->taskCreator->createTask($this->itemAttemptToComplain, 'scoring', $this->reporteeEnrollment, 'scored');
        $this->taskCreator->createTask($this->itemAttemptToComplain, 'review', $this->reporterEnrollment);

        // Second item attempt does not have review task yet
        $this->taskCreator->createTask($this->itemAttemptToExtraReview, 'scoring', $this->reporteeEnrollment);

        $this->assertNumReviewTasksInDatabase(1);

        $response = $this->sendCreateScoringViolationRequest(
            $this->reporterEnrollment->getUser(),
            [
                'taskId' => $targetTask->getId(),
                'description' => 'This guy made a mistake',
            ]
        );
        $this->assertConflictError($response, 'Target task is not in status `submitted`');

        $this->assertNumScoringViolationsInDatabase(0);
        $this->assertNumReviewTasksInDatabase(1);
    }

    /**
     * @throws ReflectionException
     */
    public function testConflictErrorIfTargetTaskIsNotAssigned(): void
    {
        $targetTask = $this->taskCreator->createTask($this->itemAttemptToComplain, 'scoring', null, 'submitted');
        $this->taskCreator->createTask($this->itemAttemptToComplain, 'review', $this->reporterEnrollment);

        // Second item attempt does not have review task yet
        $this->taskCreator->createTask($this->itemAttemptToExtraReview, 'scoring', $this->reporteeEnrollment);

        $this->assertNumReviewTasksInDatabase(1);

        $response = $this->sendCreateScoringViolationRequest(
            $this->reporterEnrollment->getUser(),
            [
                'taskId' => $targetTask->getId(),
                'description' => 'This guy made a mistake',
            ]
        );
        $this->assertConflictError($response, 'Target task is not assigned');

        $this->assertNumScoringViolationsInDatabase(0);
        $this->assertNumReviewTasksInDatabase(1);
    }

    /**
     * @throws ReflectionException
     */
    public function testConflictErrorIfTargetTaskAlreadyContainsScoringViolation(): void
    {
        $targetTask = $this->taskCreator->createTask($this->itemAttemptToComplain, 'scoring', $this->reporteeEnrollment, 'submitted');
        $this->taskCreator->createTask($this->itemAttemptToComplain, 'review', $this->reporterEnrollment);

        // Second item attempt does not have review task yet
        $this->taskCreator->createTask($this->itemAttemptToExtraReview, 'scoring', $this->reporteeEnrollment);

        $scoringViolation = new ScoringViolation(
            $targetTask->getItem(),
            $this->reporteeEnrollment->getUser(),
            $this->reporterEnrollment->getUser(),
            'description',
            Carbon::now()
        );

        $this->scoringViolationRepository->persist($scoringViolation);
        $this->scoringViolationRepository->flush();

        $this->assertNumScoringViolationsInDatabase(1);
        $this->assertNumReviewTasksInDatabase(1);

        $response = $this->sendCreateScoringViolationRequest(
            $this->reporterEnrollment->getUser(),
            [
                'taskId' => $targetTask->getId(),
                'description' => 'This guy made a mistake',
            ]
        );
        $this->assertConflictError($response, 'Scoring violation for target task already exists');

        $this->assertNumScoringViolationsInDatabase(1);
        $this->assertNumReviewTasksInDatabase(1);
    }

    public function testUnauthorizedRequestsAreNotAllowed(): void
    {
        $response = $this->sendCreateScoringViolationRequest();
        $this->assertUnauthorizedError($response);
    }

    /**
     * @dataProvider invalidPayloadDataProvider
     */
    public function testBadRequestOnInvalidPayload(array $payload, string $expectedMessage): void
    {
        $response = $this->sendCreateScoringViolationRequest($this->reporterEnrollment->getUser(), $payload);
        $this->assertBadRequestError($response, $expectedMessage);
        $this->assertNumScoringViolationsInDatabase(0);
    }

    public function invalidPayloadDataProvider(): array
    {
        return [
            'empty-payload' => [[], '[taskId]: This field is missing.'],
            'missing-description' => [['taskId', null], '[description]: This field is missing.'],
            'missing-task-id' => [[null, 'description'], '[taskId]: This field is missing.'],
        ];
    }

    private function assertNumReviewTasksInDatabase(int $number): void
    {
        self::assertSame($number, $this->entityManager->getRepository(Task::class)->count(['type' => 'review']));
    }

    private function assertNumScoringViolationsInDatabase(int $number): void
    {
        self::assertSame($number, $this->scoringViolationRepository->count([]));
    }

    private function sendCreateScoringViolationRequest(User $reporter = null, array $payload = []): Response
    {
        return $this->sendPostRequest('/api/v1/scoring-violations', $reporter, $payload);
    }
}
