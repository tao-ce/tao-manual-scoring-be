<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Auth;

use App\Responder\SerializerResponder;
use Symfony\Component\HttpFoundation\JsonResponse;

readonly class GetTenantUserAction
{
    public function __construct(
        private SerializerResponder $serializerResponder,
    ) { }

    public function __invoke(string $tenantIdentifier, string $userId): JsonResponse
    {
        return $this->serializerResponder->createJsonResponse([
                'id'       => $userId,
                'username' => $userId,
                'roles' => ['ROLE_USER_LTI'],
            ]
        );
    }
}
