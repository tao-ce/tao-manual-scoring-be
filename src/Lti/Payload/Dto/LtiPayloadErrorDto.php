<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Lti\Payload\Dto;

readonly class LtiPayloadErrorDto
{
    public function __construct(private array $data)
    {
    }

    public function getErrorData(): array
    {
        return $this->data;
    }
}
