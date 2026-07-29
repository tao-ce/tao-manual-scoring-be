<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\TaskStatusException;
use App\Domain\ValueObject\Id\TaskId;
use App\Domain\ValueObject\TaskType;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\TaskScore\TaskScore;
use App\Model\TaskScore\TaskScoreCollection;
use Carbon\Carbon;
use DateTimeInterface;

class Task extends AbstractEntity
{
    public const STATUS_UNSCORED = 'unscored';
    public const STATUS_SCORED = 'scored';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_SUBMITTING = 'submitting';
    public const STATUS_CANCELLED = 'cancelled';
    public const SOURCE_SCORING_VIOLATION = 'scoring_violation';

    private string $status = self::STATUS_UNSCORED;
    private readonly string $type;
    private ?string $source = null;
    private DateTimeInterface $createdAt;
    private ?DateTimeInterface $scoredAt = null;
    private ?DateTimeInterface $submittedAt = null;
    private ?string $note = null;
    private bool $bookmarked = false;
    private int $orderNumber = 0;
    private array $highlights = [];
    private ?ItemAttempt $itemAttempt;
    private ?TestAttempt $testAttempt;
    private TaskScoreCollection $taskScores;


    public function __construct(
        private TaskType $taskType,
        private readonly string $userId,
        private ?string $sessionTokenId,
        private readonly bool $appeal = false
    )
    {
        $this->type = $taskType->asString();
        $this->createdAt = Carbon::now();
        $this->taskScores = new TaskScoreCollection();
    }

    public function getId(): TaskId
    {
        return $this->sanitizeId(TaskId::class);
    }

    public function getUserId(): string
    {
        return isset($this->userId) ? $this->userId : '';
    }

    public function getSessionTokenId(): ?string
    {
        return isset($this->sessionTokenId) ? $this->sessionTokenId : null;
    }

    public function setSessionTokenId(?string $sessionTokenId): self
    {
        $this->sessionTokenId = $sessionTokenId;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    /** @throws TaskStatusException */
    public function setStatus(string $status): self
    {
        if (!$this->isStatusValid($status)) {
            throw TaskStatusException::invalidValue($status);
        }

        $this->status = $status;

        return $this;
    }

    public function getType(): TaskType
    {
        return TaskType::fromString($this->type);
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function setSource(?string $source = null): self
    {
        $this->source = $source;

        return $this;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getScoredAt(): ?DateTimeInterface
    {
        return $this->scoredAt;
    }

    public function setScoredAt(?DateTimeInterface $scoredAt): self
    {
        $this->scoredAt = $scoredAt;

        return $this;
    }

    public function getSubmittedAt(): ?DateTimeInterface
    {
        return $this->submittedAt;
    }

    public function setSubmittedAt(?DateTimeInterface $submittedAt): self
    {
        $this->submittedAt = $submittedAt;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note = null): self
    {
        $this->note = $note;

        return $this;
    }

    public function isBookmarked(): bool
    {
        return $this->bookmarked;
    }

    public function isCancelled(): bool
    {
        return $this->status === Task::STATUS_CANCELLED;
    }

    public function setBookmarked(bool $bookmarked): self
    {
        $this->bookmarked = $bookmarked;

        return $this;
    }

    public function getOrderNumber(): int
    {
        return $this->orderNumber;
    }

    public function setOrderNumber(int $orderNumber): self
    {
        $this->orderNumber = $orderNumber;

        return $this;
    }

    public function getHighlights(): array
    {
        return $this->highlights;
    }

    public function setHighlights(array $highlights): self
    {
        $this->highlights = $highlights;

        return $this;
    }

    public function getTaskScores(): TaskScoreCollection
    {
        return $this->taskScores;
    }

    public function setTaskScores(TaskScoreCollection $scores): self
    {
        $this->taskScores = $scores;

        return $this;
    }

    public function getScoreByOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration): ?TaskScore
    {
        return $this->getTaskScores()->getScoreByOutcomeDeclaration($outcomeDeclaration);
    }

    public function areAllOutcomeDeclarationScored(): bool
    {
        return $this->getTaskScores()->areAllOutcomeDeclarationScored();
    }

    public function getItemAttempt(): ?ItemAttempt
    {
        if (!isset($this->itemAttempt)) {
            $this->itemAttempt =  null;
        }

        return $this->itemAttempt;
    }

    public function getItemAttemptId(): ?string
    {
        return $this->getItemAttempt()?->getId()->asString();
    }

    public function setItemAttempt(ItemAttempt $itemAttempt): self
    {
        $this->itemAttempt = $itemAttempt;

        return $this;
    }

    public function getTestAttempt(): ?TestAttempt
    {
        if (!isset($this->testAttempt)) {
            $this->testAttempt = null;
        }

        return $this->testAttempt;
    }

    public function getTestAttemptId(): ?string
    {
        return $this->getTestAttempt()?->getId()->asString();
    }

    public function setTestAttempt(TestAttempt $testAttempt): self
    {
        $this->testAttempt = $testAttempt;

        return $this;
    }

    public function getItem(): ?Item
    {
        return $this->getItemAttempt()?->getItem();
    }

    public function getItemId(): ?string
    {
        return $this->getItemAttempt()?->getItem()->getId()->asString();
    }

    public function getItemQtiId(): ?string
    {
        return $this->getItemAttempt()?->getItem()->getQtiIdentifier();
    }

    public function getTest(): ?Test
    {
        return $this->getTestAttempt()?->getTest();
    }

    public function getTestId(): ?string
    {
        return $this->getTestAttempt()?->getTest()->getId()->asString();
    }

    public function getTestQtiId(): ?string
    {
        return $this->getTestAttempt()?->getTest()->getTestQtiIdentifier();
    }

    public function getTenantId(): string
    {
        return $this->getItemAttempt()?->getItem()->getTenantId() ?? $this->getTestAttempt()->getTest()->getTenantId();
    }

    public function getTaoDeliveryExecutionId(): string
    {
        return $this->getItemAttempt()?->getTaoDeliveryExecutionId() ?? $this->getTestAttempt()->getTaoDeliveryExecutionId();
    }

    public function getTaoDeliveryId(): string
    {
        return $this->getItemAttempt()?->getItem()->getTaoDeliveryId() ?? $this->getTestAttempt()->getTest()->getTaoDeliveryId();
    }

    public function getTaoTestTakerId(): string
    {
        return $this->getItemAttempt()?->getTaoTestTakerId() ?? $this->getTestAttempt()->getTaoTestTakerId();
    }

    public function getAttempt(): int
    {
        return $this->getItemAttempt()?->getAttempt() ?? $this->getTestAttempt()->getAttempt();
    }
    public static function getAvailableStatuses(): array
    {
        return [
            self::STATUS_UNSCORED,
            self::STATUS_SCORED,
            self::STATUS_SUBMITTING,
            self::STATUS_SUBMITTED,
            self::STATUS_CANCELLED
        ];
    }

    public function isScoring(): bool
    {
        return $this->getType()->equalsTo(TaskType::scoring());
    }

    public function isReview(): bool
    {
        return $this->getType()->equalsTo(TaskType::review());
    }

    public function isAppeal(): bool
    {
        return isset($this->appeal) && $this->appeal;
    }

    public function reset(): void
    {
        $this->setHighlights([]);
        $this->setBookmarked(false);
        $this->setNote();
        $this->setStatus(Task::STATUS_UNSCORED);
    }

    private function isStatusValid(string $workflowType): bool
    {
        return in_array($workflowType, self::getAvailableStatuses(), true);
    }
}
