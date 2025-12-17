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
        string $format = null,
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

    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof ItemCollection;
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
        $grouped = [];

        /* @var Item $item */
        foreach ($itemCollection->toArray() as $item) {

            $taoDeliveryId = $item->getTaoDeliveryId();

            if (!isset($grouped[$taoDeliveryId])) {
                $grouped[$taoDeliveryId] = $this->normalizeDeliveryFromItem($item);
            }

            $grouped[$taoDeliveryId]['items'][] = $this->normalizeItem($item);
        }

        return $grouped;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function normalizeDeliveryFromItem(Item $item): array
    {
        /** @var User $user */
        $user = $this->security->getUser();

        return [
            'id'                    => $item->getTaoDeliveryId(),
            'taoDeliveryId'         => $item->getTaoDeliveryId(),
            'testTitle'             => $item->getTestTitle(),
            'testQtiIdentifier'     => $item->getQtiIdentifier(),
            'receivedTime'          => $item->getReceivedAt()->getTimestamp(),
            'items'                 => [],
            'scoringProjectId'      => null,
            'scoringProjectName'    => null,
            'numItemAttempts'       => $this->resolveDeliveryItemAttempts($item->getTaoDeliveryId(),$user),
            'workProgress'          => $this->resolveWorkProgress($item->getTaoDeliveryId(), $user)
        ];
    }


    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function normalizeItem(Item $item): array
    {
        /** @var User $user */
        $user = $this->security->getUser();

        return [
            'id'                    => $item->getQtiIdentifier(),
            'title'                 => $item->getTitle(),
            'outcomeDeclarations'   => $this->normalizeOutcomeDeclarations($item->getOutcomeDeclarations()),
            'category'              => $item->getCategory(),
            'hasBookmarked'         => $this->itemHasTaskBookmarked($item, $user),
            'hasIncomplete'         => $this->itemHasTaskUnscored($item, $user),
            'numTasks'              => $this->resolveNumberOfTasks($item, $user)
        ];
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function itemHasTaskBookmarked(Item $item, User $user): bool
    {
        return 0 !== $this->taskRepository->countByUserItemAndBookmarked($user, $item);
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function itemHasTaskUnscored(Item $item, User $user): bool
    {
        return 0 !== $this->taskRepository->countByUserItemAndUnscored($user, $item);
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
    private function resolveNumberOfTasks(Item $item, User $user): int
    {
        return $this->taskRepository->countByUserAndItem(
            $user,
            $item,
            Task::STATUS_UNSCORED,
            Task::STATUS_SCORED
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function resolveDeliveryItemAttempts(string $deliveryId, User $user): int
    {
        return $this->itemAttemptRepository
            ->countByUserAndDelivery($user, $deliveryId);
    }

    private function resolveWorkProgress(string $deliveryId, User $user): array
    {
        return $this->taskRepository
            ->deliveryProgressByUser($deliveryId, $user)
            ->toArray();
    }
}
