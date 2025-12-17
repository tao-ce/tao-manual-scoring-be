<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Security\Authenticator;

use App\Domain\Entity\NullUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class EnvironmentManagementAuthenticator extends AbstractEnvironmentManagementAuthenticator
{
    public function authenticate(Request $request): Passport
    {
        if (!$request->headers->has('Authorization')) {
            throw new AuthenticationException('Authorization header is missing');
        }

        return new SelfValidatingPassport(
            new UserBadge('', function () {
                return new NullUser();
            }),
        );
    }
}
