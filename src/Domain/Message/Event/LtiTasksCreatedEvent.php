<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Event;

use App\Domain\ValueObject\Id\SessionTokenId;

final readonly class LtiTasksCreatedEvent
{
    public function __construct(
        private SessionTokenId $sessionTokenId
    )
    { }

    public function getSessionTokenId(): SessionTokenId
    {
        return $this->sessionTokenId;
    }
}
