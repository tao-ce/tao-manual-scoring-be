<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\SessionTokenId;
use DomainException;

class SessionTokenNotFoundException extends DomainException
{
    public static function fromFindById(SessionTokenId $id): self
    {
        return new self(sprintf('Session Token with ID `%s` does not exist', $id->asString()));
    }

    public static function fromFindByUser(string $userId): self
    {
        return new self(sprintf('Session Token for User with name `%s` does not exist', $userId));
    }
}
