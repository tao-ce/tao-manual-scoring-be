<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Auth\Jwt;

use App\Validator\AbstractRequestValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Type;

class CreateTokenRequestValidator extends AbstractRequestValidator
{
    private const REQUEST_PARAM_TENANT_ID = 'tenantId';
    private const REQUEST_PARAM_USERNAME = 'username';
    private const REQUEST_PARAM_PASSWORD = 'password';

    private const MIN_USERNAME_LENGTH = 3;
    private const MAX_USERNAME_LENGTH = 32;

    public function getTenantId(Request $request): string
    {
        return (string)$this->getValidatedRequestParameter($request, self::REQUEST_PARAM_TENANT_ID);
    }

    public function getUsername(Request $request): string
    {
        return (string)$this->getValidatedRequestParameter($request, self::REQUEST_PARAM_USERNAME);
    }

    public function getPassword(Request $request): string
    {
        return (string)$this->getValidatedRequestParameter($request, self::REQUEST_PARAM_PASSWORD);
    }

    protected function getRequestData(Request $request): array
    {
        $requestParams = $this->extractRequestJsonContent($request);

        return [
            self::REQUEST_PARAM_TENANT_ID => $requestParams[self::REQUEST_PARAM_TENANT_ID] ?? null,
            self::REQUEST_PARAM_USERNAME => $requestParams[self::REQUEST_PARAM_USERNAME] ?? null,
            self::REQUEST_PARAM_PASSWORD => $requestParams[self::REQUEST_PARAM_PASSWORD] ?? null,
        ];
    }

    protected function getRequestValidationConstraint(): Collection
    {
        return new Collection([
            self::REQUEST_PARAM_TENANT_ID => [
                new NotBlank(),
                new Type(['type' => 'string']),
                new Length(['max' => 255]),
            ],
            self::REQUEST_PARAM_USERNAME => [
                new NotBlank(),
                new Type(['type' => 'string']),
                new Length([
                    'min' => self::MIN_USERNAME_LENGTH,
                    'max' => self::MAX_USERNAME_LENGTH,
                ]),
            ],
            self::REQUEST_PARAM_PASSWORD => [
                new NotBlank(),
                new Type(['type' => 'string']),
            ],
        ]);
    }
}
