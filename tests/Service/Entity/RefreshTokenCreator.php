<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\RefreshToken;
use App\Domain\Entity\User;
use Carbon\Carbon;
use DateTimeInterface;

class RefreshTokenCreator extends AbstractEntityCreator
{
    public function createRefreshToken(
        User $user,
        string $tokenIdentifier = null,
        DateTimeInterface $expiresAt = null
    ): RefreshToken {
        if (null === $tokenIdentifier) {
            $tokenIdentifier = uniqid($user->getUsername(), true);
        }

        if (null === $expiresAt) {
            $expiresAt = Carbon::now()->addYear();
        }

        $token = new RefreshToken($tokenIdentifier, $user, $expiresAt);

        $this->entityManager->persist($token);
        $this->entityManager->flush();

        return $token;
    }
}
