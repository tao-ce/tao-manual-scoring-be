<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Auth\Jwt;

use App\Validator\AbstractRequestValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Type;

class ExchangeTokenRequestValidator extends AbstractRequestValidator
{
    private const REQUEST_PARAM_SESSION_TOKEN = 'sessionToken';

    public function getSessionToken(Request $request): string
    {
        return (string)$this->getValidatedRequestParameter($request, self::REQUEST_PARAM_SESSION_TOKEN);
    }

    protected function getRequestData(Request $request): array
    {
        $requestParams = $this->extractRequestJsonContent($request);

        return [
            self::REQUEST_PARAM_SESSION_TOKEN => $requestParams[self::REQUEST_PARAM_SESSION_TOKEN] ?? null,
        ];
    }

    protected function getRequestValidationConstraint(): Collection
    {
        return new Collection([
            self::REQUEST_PARAM_SESSION_TOKEN => [
                new NotBlank(),
                new Type(['type' => 'string']),
            ],
        ]);
    }
}
