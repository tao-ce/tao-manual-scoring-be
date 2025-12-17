<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

class User extends NullUser
{
    public const ROLE_LTI_USER = 'ROLE_LTI_USER';
    public const ROLE_WORKFLOW_USER = 'ROLE_WORKFLOW_USER';
    public const ROLE_SYSTEM_USER = 'ROLE_SYSTEM_USER';
    public const ROLE_SCORING_PROJECT_MANAGER = 'ROLE_SPM';
    public function __construct(
        private readonly string $username,
        private array $roles = [],
    ) { }
    public function getRoles(): array
    {
        return $this->roles;
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    public function getUsername(): string
    {
        return $this->username;
    }
}
