<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\AI\Exception;

use DomainException;

class ItemContentNotFoundException extends DomainException
{
    public static function questionFromItem(string $deliveryId, string $itemId): self
    {
        return new self(
            sprintf(
                'Question for item with ID `%s` not found in delivery `%s`',
                $itemId,
                $deliveryId
            )
        );
    }

    public static function responseFromItem(string $deliveryId, string $itemId, string $userId): self
    {
        return new self(
            sprintf(
                'Response for item with ID `%s` and user `%s` not found in delivery `%s`',
                $itemId,
                $deliveryId
            )
        );
    }

}
