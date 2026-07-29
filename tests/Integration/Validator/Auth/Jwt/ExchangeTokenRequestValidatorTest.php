<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Validator\Auth\Jwt;

use App\Tests\Traits\HttpRequestTestingTrait;
use App\Validator\Auth\Jwt\ExchangeTokenRequestValidator;
use App\Validator\Exception\RequestValidationException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Tests\Traits\SqlCountingTrait;

class ExchangeTokenRequestValidatorTest extends KernelTestCase
{
    use SqlCountingTrait;

    use HttpRequestTestingTrait;

    private ExchangeTokenRequestValidator $validator;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->validator = new ExchangeTokenRequestValidator(
            static::getContainer()->get(ValidatorInterface::class)
        );
    }

    public function testValidationSuccess(): void
    {
        $request = $this->createPostRequestWithJsonBody(['sessionToken' => $sessionToken = 'foo']);
        $this->assertSame($sessionToken, $this->validator->getSessionToken($request));
    }

    public function testItThrowsAnExceptionIfNothingIsInRequestBody(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->validator->getSessionToken($this->createPostRequestWithJsonBody([]));
    }
}
