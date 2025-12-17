<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Command;

use App\Domain\Message\AbstractTenantAwareMessage;
use App\Domain\ValueObject\Id\ItemAttemptId;
use App\Domain\ValueObject\Id\SessionTokenId;

final class CreateLtiTasksCommand extends AbstractTenantAwareMessage
{

    public function __construct(
        string $tenantId,
        private SessionTokenId $sessionId,
        private bool $isReview,
        private array $itemAttemptIds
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
}
