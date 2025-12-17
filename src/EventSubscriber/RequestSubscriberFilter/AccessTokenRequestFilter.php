<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber\RequestSubscriberFilter;

class AccessTokenRequestFilter extends AbstractRequestFilter
{
    public function isSatisfiedBy(string $endpoint): bool
    {
        return $endpoint === '/access_token';
    }

    public function processRequest(string $requestBody): string
    {
        $queryParameters = [];

        parse_str($requestBody, $queryParameters);

        if (empty($queryParameters)) {
            return $requestBody;
        }

        if (isset($queryParameters['client_secret'])) {
            $queryParameters['client_secret'] = static::MASK;
        }

        return http_build_query($queryParameters, '', '&', PHP_QUERY_RFC3986);
    }

    public function processResponse(string $requestBody): string
    {
        try {
            $result = $this->maskJsonField($requestBody, ['access_token']);
        } finally {
            return $result ?? $requestBody;
        }
    }
}
