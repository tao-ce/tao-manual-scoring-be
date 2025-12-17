<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber\RequestSubscriberFilter;

use RuntimeException;

abstract class AbstractRequestFilter implements RequestFilterInterface
{
    protected const MASK = '~hidden~';

    public function processRequest(string $requestBody): string
    {
        return $requestBody;
    }

    public function processResponse(string $requestBody): string
    {
        return $requestBody;
    }

    protected function maskJsonField(string $requestBody, array $fieldNames, $mask = self::MASK): string
    {
        $data = json_decode($requestBody, true);

        if ($data === null) {
            throw new RuntimeException('Cannot decode JSON');
        }

        foreach ($fieldNames as $fieldName) {
            if (isset($data[$fieldName])) {
                $data[$fieldName] = $mask;
            }
        }

        return json_encode($data);
    }
}
