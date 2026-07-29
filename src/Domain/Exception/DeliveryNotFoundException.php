<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class DeliveryNotFoundException extends DomainException
{
    public static function fromDeliveryId(string $deliveryId): self
    {
        return new self(sprintf('Delivery with ID `%s` does not exist', $deliveryId));
    }
}
