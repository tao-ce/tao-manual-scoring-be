<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Session;

use App\Domain\Entity\SessionToken;
use App\HttpKernel\Exception\SessionInterruptedHttpException;
use App\Repository\SessionTokenRepository;

readonly class SessionInterruptionChecker
{
    public function __construct(
        private SessionTokenRepository $sessionTokenRepository
    ) {
    }

    public function check(string $userId, string $tenantId): SessionToken
    {
        $sessionToken = $this->sessionTokenRepository->findSessionTokenByUserIdAndTenantId($userId, $tenantId);

        if ($sessionToken->isInterrupted()) {
            throw new SessionInterruptedHttpException();
        }

        return $sessionToken;
    }
}
