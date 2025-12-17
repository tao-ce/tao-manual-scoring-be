<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\ValueObject\Id\ItemId;
use DomainException;

class ItemNotFoundException extends DomainException
{
    public static function fromFindById(ItemId $id): self
    {
        return new self(
            sprintf('Item with ID `%s` does not exist', $id->asString())
        );
    }

    public static function fromFindByTaoId(
        string $taoItemId,
        string $tenantId
    ): self {
        return new self(
            sprintf(
                'Item with TAO ID "%s" does not exist at tenant "%s"',
                $taoItemId,
                $tenantId
            )
        );
    }
}
