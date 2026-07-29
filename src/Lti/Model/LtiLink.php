<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Model;

class LtiLink
{
    private string $url;
    private array $parameters;
    private string $scorerId;
    private bool $isReadOnly;

    public function __construct(string $url, array $parameters, string $scorerId, bool $isReadOnly)
    {
        $this->url = $url;
        $this->parameters = $parameters;
        $this->scorerId = $scorerId;
        $this->isReadOnly = $isReadOnly;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getParameters(): array
    {
        return $this->parameters;
    }

    public function getScorerId(): string
    {
        return $this->scorerId;
    }

    public function isReadOnly(): bool
    {
        return $this->isReadOnly;
    }
}
