<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Tenant;

use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;

readonly class TenantManager
{
    public function __construct(
        private ConfigurationRepositoryInterface $configurationRepository,
    ) {}

    /**
     * @param $tenantId
     * @return array
     */
    public function getMSConfigurationsFromTenants($tenantId): array
    {
        $msConfiguration = $this->configurationRepository->find($tenantId, 'MSConfiguration');

        return $msConfiguration->getArrayValue();
    }
}
