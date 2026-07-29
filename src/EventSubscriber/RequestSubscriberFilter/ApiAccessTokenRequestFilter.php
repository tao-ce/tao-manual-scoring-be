<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber\RequestSubscriberFilter;

class ApiAccessTokenRequestFilter extends AbstractRequestFilter
{
    public function isSatisfiedBy(string $endpoint): bool
    {
        return $endpoint === '/api/v1/auth/token/exchange';
    }

    public function processRequest(string $requestBody): string
    {
        try {
            $result = $this->maskJsonField($requestBody, ['password', 'sessionToken']);
        } finally {
            return $result ?? $requestBody;
        }
    }

    public function processResponse(string $requestBody): string
    {
        try {
            $result = $this->maskJsonField($requestBody, ['accessToken', 'refreshToken']);
        } finally {
            return $result ?? $requestBody;
        }
    }
}
