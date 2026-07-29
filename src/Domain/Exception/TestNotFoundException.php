<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class TestNotFoundException extends DomainException
{
    public static function fromFindByTaoDeliveryIdTenantAndLocale(string $taoDeliveryExecutionId, $tenant, ?string $locale): self
    {
        return new self(
            sprintf(
                '[T:%s] Test with TAO Delivery Execution ID "%s" and %s locale do not exist',
                $tenant,
                $taoDeliveryExecutionId,
                $locale ?? 'no'
            )
        );
    }
}
