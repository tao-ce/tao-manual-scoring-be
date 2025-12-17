<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Normalizer;

use App\Domain\Entity\Item;
use App\Domain\Entity\Task;
use App\Lti\Generator\LtiLinkGeneratorRegistry;
use App\Lti\Generator\SolarLtiLinkGenerator;
use App\Lti\Model\LtiLink;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class TaskNormalizer implements NormalizerInterface
{
    public const CONTEXT_VIEW = 'view';
    public const CONTEXT_VIEW_LIST = 'list';
    public const CONTEXT_VIEW_LINKED_TASK = 'linkedTask';
    public const CONTEXT_VIEW_SINGLE = 'single';
    public const CONTEXT_LTI_CLIENT_ID = 'ltiClientId';
    public const CONTEXT_LTI_LOCALE = 'ltiLocale';

    private Security $security;
    private LtiLinkGeneratorRegistry $ltiLinkFactory;

    public function __construct(
        Security $security,
        LtiLinkGeneratorRegistry $ltiLinkFactory
    ) {
        $this->security = $security;
        $this->ltiLinkFactory = $ltiLinkFactory;
    }

    /** @param Task $task */
    public function normalize(
        $task,
        string $format = null,
        array $context = []
    ): array {

        return match ($context[self::CONTEXT_VIEW]) {
            self::CONTEXT_VIEW_LINKED_TASK => $this->normalizeLinkedTask($task),
            self::CONTEXT_VIEW_LIST => $this->normalizeForContextList($task),
            default => $this->normalizeForDefaultContext($task, $context),
        };
    }

    private function normalizeForContextList(Task $task): array
    {
        $normalizedOutcomeDeclarations = $this->normalizeRichOutcomeDeclarations($task);

        return [
            'id' => $task->getId()->asString(),
            'note' => $task->getNote(),
            'bookmarked' => $task->isBookmarked(),
            'itemId' => $task->getItemId(),
            'outcomeDeclarations' => $normalizedOutcomeDeclarations,
            'totalScore' => $this->normalizeTotalScoreData($normalizedOutcomeDeclarations),
        ];
    }

    private function normalizeForDefaultContext(Task $task, array $context): array
    {
        $normalizedData = [
            'id' => $task->getId()->asString(),
            'status' => $task->getStatus(),
            'note' => $task->getNote(),
            'bookmarked' => $task->isBookmarked(),
            'highlights' => $task->getHighlights(),
            'outcomeDeclarations' => $this->normalizeRichOutcomeDeclarations($task),
            'test' => $this->normalizeTest($task->getItem()),
            'item' => $this->normalizeItem($task->getItem()),
        ];

        if ($task->getUserId()) {
            $normalizedData['ltiItemPreviewerLink'] = $this->normalizeLtiLink(
                $this->getLtiLink(
                    $task,
                    $context[self::CONTEXT_LTI_CLIENT_ID],
                    $context[self::CONTEXT_LTI_LOCALE] ?? null
                )
            );
        }

        return $normalizedData;
    }

    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Task;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            Task::class => true
        ];
    }

    private function getLtiLink(Task $task, string $ltiClientId, string $ltiLocale = null): LtiLink
    {
        $factory = $this->ltiLinkFactory->get('DeliverSolar');

        return $factory->generate(
            $task,
            [
                'resultId' => $task->getItemAttempt()->getTaoDeliveryExecutionId(),
                'itemRef' => $task->getItemId(),
                SolarLtiLinkGenerator::PARAMETER_LTI_CLIENT_ID => $ltiClientId,
                SolarLtiLinkGenerator::PARAMETER_LTI_LOCALE => $ltiLocale,
            ]
        );
    }

    private function normalizeLinkedTask(Task $task): array
    {
        return [
            'id' => $task->getId()->asString(),
            'note' => $task->getNote(),
            'highlights' => $task->getHighlights(),
            'outcomeDeclarations' => $this->normalizeCoreOutcomeDeclarations($task),
            'enrollment' => [
                'userName' => $task->getUserId(),
            ]
        ];
    }

    private function normalizeCoreOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration, Task $task): array
    {
        $taskScore = $task->getScoreByOutcomeDeclaration($outcomeDeclaration);

        return [
            'taskScoreId' => $taskScore?->getId(),
            'outcomeDeclarationId' => $outcomeDeclaration->getId(),
            'qtiIdentifier' => $outcomeDeclaration->getQtiIdentifier(),
            'value' => $taskScore?->getValue(),
        ];
    }

    private function normalizeCoreOutcomeDeclarations(Task $task): array
    {
        return $this->normalizeOutcomeDeclarations(
            $task,
            function (OutcomeDeclaration $outcomeDeclaration) use ($task): array {
                return $this->normalizeCoreOutcomeDeclaration($outcomeDeclaration, $task);
            }
        );
    }

    private function normalizeRichOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration, Task $task): array
    {
        $taskScore = $task->getScoreByOutcomeDeclaration($outcomeDeclaration);

        return [
            'taskScoreId' => $taskScore?->getId(),
            'outcomeDeclarationId' => $outcomeDeclaration->getId(),
            'qtiIdentifier' => $outcomeDeclaration->getQtiIdentifier(),
            'interpretation' => $outcomeDeclaration->getInterpretation() ?: null,
            'longInterpretation' => $outcomeDeclaration->getLongInterpretation() ?: null,
            'minimumValue' => $outcomeDeclaration->getMinimumValue(),
            'maximumValue' => $outcomeDeclaration->getMaximumValue(),
            'value' => $taskScore?->getValue(),
        ];
    }

    private function normalizeRichOutcomeDeclarations(Task $task): array
    {
        return $this->normalizeOutcomeDeclarations(
            $task,
            function (OutcomeDeclaration $outcomeDeclaration) use ($task): array {
                return $this->normalizeRichOutcomeDeclaration($outcomeDeclaration, $task);
            }
        );
    }

    private function normalizeOutcomeDeclarations(Task $task, callable $normalizer): array
    {
        return (new ArrayCollection($task->getItem()->getOutcomeDeclarations()->toArray()))
            ->map($normalizer)
            ->toArray();
    }

    private function normalizeTest(Item $item): array
    {
        return [
            'title' => $item->getTestTitle(),
        ];
    }

    private function normalizeItem(Item $item): array
    {
        return [
            'qtiIdentifier' => $item->getQtiIdentifier(),
            'title' => $item->getTitle(),
            'taoDeliveryId' => $item->getTaoDeliveryId()
        ];
    }

    private function normalizeLtiLink(LtiLink $ltiLink): array
    {
        return [
            'url' => $ltiLink->getUrl(),
            'parameters' => $ltiLink->getParameters(),
        ];
    }

    private function normalizeTotalScoreData(array $normalizedOutcomeDeclarations): array
    {
        return [
            'value' => array_reduce(
                $normalizedOutcomeDeclarations,
                static function (int $carry, array $outcome): int {
                    return $carry + (int)$outcome['value'];
                },
                0
            ),
            'maximumValue' => array_reduce(
                $normalizedOutcomeDeclarations,
                static function (int $carry, array $outcome): int {
                    return $carry + (int)$outcome['maximumValue'];
                },
                0
            ),
        ];
    }
}
