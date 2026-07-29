<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message\DataPolicy;

interface DataPolicyMessageInterface
{
    public const ALLOWED_OWNER_APP = 'scoring';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REMOVED = 'removed';
    public const DEFAULT_STORAGE = 'postgres-sql';

    public function isOwner(): bool;
}
