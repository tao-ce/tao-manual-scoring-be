<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Command;

use App\Domain\Message\AbstractTenantAwareMessage;
use App\Domain\ValueObject\Id\ItemAttemptId;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\Id\TestAttemptId;

final class CreateLtiTasksCommand extends AbstractTenantAwareMessage
{
    /* @var ItemAttemptId[] */
    private array $itemAttemptIds = [];

    /* @var TestAttemptId[] */
    private array $testAttemptIds = [];

    public function __construct(
        string                          $tenantId,
        private readonly SessionTokenId $sessionId,
        private readonly bool           $isReview,
        private readonly ?array         $scorersToReview = null
    )
    {
        parent::__construct($tenantId);
    }

    public function getSessionId(): SessionTokenId
    {
        return $this->sessionId;
    }

    public function isReview(): bool
    {
        return $this->isReview;
    }

    /**
     * @return ItemAttemptId[]
     */
    public function getItemAttemptIds(): array
    {
        return $this->itemAttemptIds;
    }

    public function setItemAttemptIds(array $itemAttemptIds): self
    {
        $this->itemAttemptIds = $itemAttemptIds;

        return $this;
    }

    /**
     * @return TestAttemptId[]
     */
    public function getTestAttemptIds(): array
    {
        return $this->testAttemptIds;
    }

    public function setTestAttemptIds(array $testAttemptIds): self
    {
        $this->testAttemptIds = $testAttemptIds;

        return $this;
    }

    public function getScorersToReview(): ?array
    {
        return $this->scorersToReview;
    }
}
