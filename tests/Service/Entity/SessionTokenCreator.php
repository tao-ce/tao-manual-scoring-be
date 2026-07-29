<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\SessionToken;
use App\Domain\Entity\User;

final class SessionTokenCreator extends AbstractEntityCreator
{
    public function create(?User $user, ?array $data): SessionToken
    {
        $sessionToken = new SessionToken();

        if (null !== $user) {
            $sessionToken->setUserId($user->getUsername());
        }

        if (null !== $data) {
            $sessionToken->setData($data);
        }

        $tenantId = $data['tenantId'] ?? null;
        if ($tenantId === null && $user !== null) {
            $tenantId = 'tenant-1';
        }
        $sessionToken->setTenantId($tenantId);

        $this->entityManager->persist($sessionToken);
        $this->entityManager->flush();

        return $sessionToken;
    }
}
