<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Normalizer;

use App\Domain\Collection\ItemCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use App\Model\WorkProgressPerTaskType;
use App\Repository\ItemAttemptRepository;
use App\Repository\TaskRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use InvalidArgumentException;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class ItemCollectionNormalizer implements NormalizerInterface
{
    public const CONTEXT_VIEW = 'view';
    public const CONTEXT_VIEW_DELIVERY = 'delivery';

    private array $validStatusesForTasks = [Task::STATUS_UNSCORED, Task::STATUS_SCORED];

    public function __construct(
        private readonly Security              $security,
        private readonly ItemAttemptRepository $itemAttemptRepository,
        private readonly TaskRepository        $taskRepository
    ) {
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function normalize(
        $itemCollection,
        ?string $format = null,
        array $context = []
    ): array {

        switch ($context[self::CONTEXT_VIEW] ?? null) {
            case self::CONTEXT_VIEW_DELIVERY:
                return $this->normalizeForDeliveryContext($itemCollection);
        }

        throw new InvalidArgumentException('Normalizer context is not specified or not supported');
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            ItemCollection::class => true
        ];
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof ItemCollection;
    }

    public function addSubmittedToValidTaskStatuses(): void
    {
        $this->validStatusesForTasks[] = Task::STATUS_SUBMITTED;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function normalizeForDeliveryContext(ItemCollection $itemCollection): array
    {

        $groupedByDelivery = $this->groupByDelivery($itemCollection);

        return array_values($groupedByDelivery);

    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function groupByDelivery(ItemCollection $itemCollection): array
    {
        /** @var User $user */
        $user = $this->security->getUser();
        $items = $itemCollection->toArray();

        if (empty($items)) {
            return [];
        }

        $taoDeliveryIds = array_unique(array_map(
            static fn (Item $item): string => $item->getTaoDeliveryId(),
            $items
        ));
        $taoDeliveryIds = array_values($taoDeliveryIds);

        $numItemAttemptsByDelivery = $this->itemAttemptRepository->countByUserAndDeliveries($user, $taoDeliveryIds);
        $workProgressByDelivery = $this->taskRepository->deliveryProgressByUserBatch($user, $taoDeliveryIds);
        $bookmarkedByItem = $this->taskRepository->countByUserAndItems($user, $items, [], true, true);
        $unscoredByItem = $this->taskRepository->countByUserAndItems($user, $items, [Task::STATUS_UNSCORED], true);
        $numTasksByItem = $this->taskRepository->countByUserAndItems($user, $items, $this->validStatusesForTasks);

        $grouped = [];

        foreach ($items as $item) {
            $taoDeliveryId = $item->getTaoDeliveryId();

            if (!isset($grouped[$taoDeliveryId])) {
                $grouped[$taoDeliveryId] = $this->normalizeDeliveryFromItem(
                    $item,
                    $numItemAttemptsByDelivery[$taoDeliveryId] ?? 0,
                    $workProgressByDelivery[$taoDeliveryId] ?? null
                );
            }

            $grouped[$taoDeliveryId]['items'][] = $this->normalizeItem(
                $item,
                $bookmarkedByItem[$item->getId()->asString()] ?? 0,
                $unscoredByItem[$item->getId()->asString()] ?? 0,
                $numTasksByItem[$item->getId()->asString()] ?? 0
            );
        }

        return $grouped;
    }

    private function normalizeDeliveryFromItem(Item $item, int $numItemAttempts, ?WorkProgressPerTaskType $workProgress): array
    {
        return [
            'id'                    => $item->getTaoDeliveryId(),
            'taoDeliveryId'         => $item->getTaoDeliveryId(),
            'testTitle'             => $item->getTestTitle(),
            'testQtiIdentifier'     => $item->getQtiIdentifier(),
            'receivedTime'          => $item->getReceivedAt()->getTimestamp(),
            'items'                 => [],
            'scoringProjectId'      => null,
            'scoringProjectName'    => null,
            'numItemAttempts'       => $numItemAttempts,
            'workProgress'          => $workProgress !== null ? $workProgress->toArray() : []
        ];
    }

    private function normalizeItem(Item $item, int $bookmarkedCount, int $unscoredCount, int $numTasks): array
    {
        return [
            'id'                    => $item->getQtiIdentifier(),
            'title'                 => $item->getTitle(),
            'outcomeDeclarations'   => $this->normalizeOutcomeDeclarations($item->getOutcomeDeclarations()),
            'category'              => $item->getCategory(),
            'hasBookmarked'         => 0 !== $bookmarkedCount,
            'hasIncomplete'         => 0 !== $unscoredCount,
            'numTasks'              => $numTasks
        ];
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
}
