<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Auth;

use App\Responder\SerializerResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

readonly class GetTenantUsersAction
{
    private const QUERY_PARAM_USERNAME = 'username';

    public function __construct(
        private SerializerResponder $serializerResponder,
    ) { }

    public function __invoke(Request $request, string $tenantIdentifier): JsonResponse
    {
        if (!$request->query->has(self::QUERY_PARAM_USERNAME)) {
            throw new NotFoundHttpException('Username query parameter is required');
        }

        return $this->serializerResponder->createJsonResponse([
                'id' => $request->query->get(self::QUERY_PARAM_USERNAME),
                'username' => $request->query->get(self::QUERY_PARAM_USERNAME),
                'roles' => ['ROLE_USER_LTI'],
            ]
        );
    }
}
