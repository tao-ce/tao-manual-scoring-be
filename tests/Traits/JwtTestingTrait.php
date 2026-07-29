<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Traits;

use App\Domain\Entity\User;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;

trait JwtTestingTrait
{
    protected function createJwtToken(?User $user = null, string $tenantId = 'tenant-1', array $roles = ['ROLE_LTI_USER', 'ROLE_SPM']): string
    {
        $configuration = Configuration::forSymmetricSigner(
            new Sha256(),
            InMemory::base64Encoded('mBC5v1sOKVvbdEitdSBenu59nfNfhwkedkJVNabosTw=')
        );

        $userRoles = $user ? $user->getRoles() : [];
        $effectiveRoles = !empty($userRoles) ? $userRoles : $roles;

        return $configuration->builder()
            ->withClaim('tenant_id', $tenantId)
            ->withClaim('roles', $effectiveRoles)
            ->relatedTo($user ? $user->getUsername() : 'username')
            ->issuedBy('issuer')
            ->getToken($configuration->signer(), $configuration->signingKey())
            ->toString();
    }
}
