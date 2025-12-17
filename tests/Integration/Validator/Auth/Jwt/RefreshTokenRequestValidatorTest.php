<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Validator\Auth\Jwt;

use App\Tests\Traits\HttpRequestTestingTrait;
use App\Validator\Auth\Jwt\RefreshTokenRequestValidator;
use App\Validator\Exception\RequestValidationException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RefreshTokenRequestValidatorTest extends KernelTestCase
{
    use HttpRequestTestingTrait;

    private const VALID_TOKEN = 'someExampleOfValidRefreshToken';

    /** @var RefreshTokenRequestValidator */
    private $subject;

    protected function setUp(): void
    {
        static::bootKernel();

        $validator = static::getContainer()->get(ValidatorInterface::class);
        $this->subject = new RefreshTokenRequestValidator($validator);
    }

    public function testValidationSuccess(): void
    {
        $request = $this->createPostRequestWithJsonBody([
            'refreshToken' => self::VALID_TOKEN,
        ]);

        $this->assertEquals(
            self::VALID_TOKEN,
            $this->subject->getValidatedRequestParameter($request, 'refreshToken')
        );
    }

    public function testItThrowsAnExceptionIfNoRefreshTokenInRequestBody(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->subject->getValidatedRequestParameter($this->createPostRequestWithJsonBody([]), 'refreshToken');
    }

    /**
     * @dataProvider invalidTokensProvider
     */
    public function testValidationFailedIfTokenIsEmpty(string $value, string $message): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage($message);
        $request = $this->createPostRequestWithJsonBody(['refreshToken' => $value]);
        $this->subject->getValidatedRequestParameter($request, 'refreshToken');
    }

    public function invalidTokensProvider(): array
    {
        return [
            ['', '[refreshToken]: This value should not be blank.'],
        ];
    }
}
