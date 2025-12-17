<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Tenant;

use App\Service\User\TenantConfigurationProvider;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

readonly class GetTenantConfigurationAction
{
    public function __construct(
        private TenantConfigurationProvider $tenantConfigurationProvider,
    ) {
    }

    public function __invoke(string $tenantId): Response
    {
        return new JsonResponse($this->tenantConfigurationProvider->getConfiguration($tenantId));
    }
}
