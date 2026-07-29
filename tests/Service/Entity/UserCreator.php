<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\User;

class UserCreator extends AbstractEntityCreator
{
    public function createUser(string $tenant, string $username, string $password): User
    {
        return new User($username);
    }
}
