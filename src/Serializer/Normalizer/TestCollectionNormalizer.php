<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Normalizer;

use App\Domain\Collection\TestCollection;
use App\Domain\Entity\Test;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use App\Model\WorkProgressPerTaskType;
use App\Repository\TestAttemptRepository;
use App\Repository\TaskRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use InvalidArgumentException;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class TestCollectionNormalizer implements NormalizerInterface
{
    public const CONTEXT_VIEW = 'view';
    public const CONTEXT_VIEW_DELIVERY = 'delivery';

    public function __construct(
        private readonly Security              $security,
        private readonly TestAttemptRepository $testAttemptRepository,
        private readonly TaskRepository        $taskRepository
    ) {
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function normalize(
        $testCollection,
        ?string $format = null,
        array $context = []
    ): array {

        switch ($context[self::CONTEXT_VIEW] ?? null) {
            case self::CONTEXT_VIEW_DELIVERY:
                return $this->normalizeForDeliveryContext($testCollection);
        }

        throw new InvalidArgumentException('Normalizer context is not specified or not supported');
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            TestCollection::class => true
        ];
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof TestCollection;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function normalizeForDeliveryContext(TestCollection $testCollection): array
    {

        $groupedByDelivery = $this->groupByDelivery($testCollection);

        return array_values($groupedByDelivery);

    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function groupByDelivery(TestCollection $testCollection): array
    {
        /** @var User $user */
        $user = $this->security->getUser();
        $tests = $testCollection->toArray();

        if (empty($tests)) {
            return [];
        }

        $taoDeliveryIds = array_unique(array_map(
            static fn (Test $test): string => $test->getTaoDeliveryId(),
            $tests
        ));
        $taoDeliveryIds = array_values($taoDeliveryIds);

        $numTestAttemptsByDelivery = $this->testAttemptRepository->countByUserAndDeliveries($user, $taoDeliveryIds);
        $workProgressByDelivery = $this->taskRepository->deliveryProgressByUserBatch($user, $taoDeliveryIds);
        $bookmarkedByTest = $this->taskRepository->countByUserAndTests($user, $tests, [], true, true);
        $unscoredByTest = $this->taskRepository->countByUserAndTests($user, $tests, [Task::STATUS_UNSCORED], true);
        $numTasksByTest = $this->taskRepository->countByUserAndTests($user, $tests, [Task::STATUS_UNSCORED, Task::STATUS_SCORED]);

        $grouped = [];

        foreach ($tests as $test) {
            $taoDeliveryId = $test->getTaoDeliveryId();

            if (!isset($grouped[$taoDeliveryId])) {
                $grouped[$taoDeliveryId] = $this->normalizeDeliveryFromTest(
                    $test,
                    $numTestAttemptsByDelivery[$taoDeliveryId] ?? 0,
                    $workProgressByDelivery[$taoDeliveryId] ?? null
                );
            }

            $grouped[$taoDeliveryId]['tests'][] = $this->normalizeTest(
                $test,
                $bookmarkedByTest[$test->getId()->asString()] ?? 0,
                $unscoredByTest[$test->getId()->asString()] ?? 0,
                $numTasksByTest[$test->getId()->asString()] ?? 0
            );
        }

        return $grouped;
    }

    private function normalizeDeliveryFromTest(Test $test, int $numTestAttempts, ?WorkProgressPerTaskType $workProgress): array
    {
        return [
            'id'                    => $test->getTaoDeliveryId(),
            'taoDeliveryId'         => $test->getTaoDeliveryId(),
            'testTitle'             => $test->getTestTitle(),
            'testQtiIdentifier'     => $test->getTestQtiIdentifier(),
            'receivedTime'          => $test->getReceivedAt()->getTimestamp(),
            'tests'                 => [],
            'scoringProjectId'      => null,
            'scoringProjectName'    => null,
            'numTestAttempts'       => $numTestAttempts,
            'workProgress'          => $workProgress !== null ? $workProgress->toArray() : []
        ];
    }

    private function normalizeTest(Test $test, int $bookmarkedCount, int $unscoredCount, int $numTasks): array
    {
        return [
            'id'                    => $test->getTestQtiIdentifier(),
            'title'                 => $test->getTestTitle(),
            'outcomeDeclarations'   => $this->normalizeOutcomeDeclarations($test->getOutcomeDeclarations()),
            'hasBookmarked'         => 0 !== $bookmarkedCount,
            'hasIncomplete'         => 0 !== $unscoredCount,
            'numTasks'              => $numTasks
        ];
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function testHasTaskBookmarked(Test $test, User $user): bool
    {
        return 0 !== $this->taskRepository->countByUserAndTest($user, $test, [], true, true);
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function testHasTaskUnscored(Test $test, User $user): bool
    {
        return 0 !== $this->taskRepository->countByUserAndTest($user, $test, [Task::STATUS_UNSCORED], true);
    }

    private function normalizeOutcomeDeclarations(OutcomeDeclarationCollection $outcomeDeclarations): array
    {
        return array_map(
            [$this, 'normalizeOutcomeDeclaration'],
            $outcomeDeclarations->toArray()
        );
    }

    private function normalizeOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration): array
    {
        return [
            'id' => $outcomeDeclaration->getQtiIdentifier(),
            'interpretation' => $outcomeDeclaration->getInterpretation(),
            'longInterpretation' => $outcomeDeclaration->getLongInterpretation(),
            'normalMinimum' => $outcomeDeclaration->getMinimumValue(),
            'normalMaximum' => $outcomeDeclaration->getMaximumValue(),
        ];
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function resolveNumberOfTasks(Test $test, User $user): int
    {
        return $this->taskRepository->countByUserAndTest(
            $user,
            $test,
            [Task::STATUS_UNSCORED, Task::STATUS_SCORED]
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function resolveDeliveryTestAttempts(string $deliveryId, User $user): int
    {
        return $this->testAttemptRepository
            ->countByUserAndDelivery($user, $deliveryId);
    }

    private function resolveWorkProgress(string $deliveryId, User $user): array
    {
        return $this->taskRepository
            ->deliveryProgressByUser($deliveryId, $user)
            ->toArray();
    }
}
