<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Validator\Auth\Jwt;

use App\Tests\Traits\HttpRequestTestingTrait;
use App\Validator\Auth\Jwt\CreateTokenRequestValidator;
use App\Validator\Exception\RequestValidationException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Tests\Traits\SqlCountingTrait;

class CreateTokenRequestValidatorTest extends KernelTestCase
{
    use SqlCountingTrait;

    use HttpRequestTestingTrait;

    private const VALID_TENANT_ID = 'someValidTenantId';
    private const VALID_USERNAME = 'someValidUsername';
    private const VALID_PASSWORD = 'someValidPassword';
    private CreateTokenRequestValidator $validator;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->validator = new CreateTokenRequestValidator(
            static::getContainer()->get(ValidatorInterface::class)
        );
    }

    public function testValidationSuccess(): void
    {
        $request = $this->createPostRequestWithJsonBody(
            [
                'tenantId' => self::VALID_TENANT_ID,
                'username' => self::VALID_USERNAME,
                'password' => self::VALID_PASSWORD,
            ]
        );

        $this->assertSame(self::VALID_TENANT_ID, $this->validator->getTenantId($request));
        $this->assertSame(self::VALID_USERNAME, $this->validator->getUsername($request));
        $this->assertSame(self::VALID_PASSWORD, $this->validator->getPassword($request));
    }

    public function testItThrowsAnExceptionIfNothingIsInRequestBody(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->validator->getValidatedRequestParameter($this->createPostRequestWithJsonBody([]), 'username');
    }

    public function testItThrowsExceptionIfTenantIdIsMissingInRequest(): void
    {
        $this->expectException(RequestValidationException::class);
        $request = $this->createPostRequestWithJsonBody(
            [
                'username' => self::VALID_USERNAME,
                'password' => self::VALID_PASSWORD,
            ]
        );
        $this->validator->getTenantId($request);
    }

    public function testItThrowsExceptionIfUsernameIsMissingInRequest(): void
    {
        $this->expectException(RequestValidationException::class);
        $request = $this->createPostRequestWithJsonBody(
            [
                'tenantId' => self::VALID_TENANT_ID,
                'password' => self::VALID_PASSWORD,
            ]
        );
        $this->validator->getUsername($request);
    }

    public function testItThrowsExceptionIfPasswordIsMissingInRequest(): void
    {
        $this->expectException(RequestValidationException::class);
        $request = $this->createPostRequestWithJsonBody(
            [
                'tenantId' => self::VALID_TENANT_ID,
                'username' => self::VALID_USERNAME,
            ]
        );
        $this->validator->getPassword($request);
    }

    /**
     * @dataProvider invalidTenantIdsProvider
     */
    public function testItThrowsExceptionIfTenantIdIsInvalid(string $value, string $message): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage($message);

        $request = $this->createPostRequestWithJsonBody(
            [
                'tenantId' => $value,
                'username' => self::VALID_USERNAME,
                'password' => self::VALID_PASSWORD,
            ]
        );

        $this->validator->getUsername($request);
    }

    /**
     * @dataProvider invalidUserNamesProvider
     */
    public function testItThrowsExceptionIfUsernameIsInvalid(string $value, string $message): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage($message);

        $request = $this->createPostRequestWithJsonBody(
            [
                'tenantId' => self::VALID_TENANT_ID,
                'username' => $value,
                'password' => self::VALID_PASSWORD,
            ]
        );

        $this->validator->getUsername($request);
    }

    /**
     * @dataProvider invalidPasswordsProvider
     */
    public function testItThrowsExceptionIfPasswordIsInvalid(string $value, string $message): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage($message);

        $request = $this->createPostRequestWithJsonBody(
            [
                'tenantId' => self::VALID_TENANT_ID,
                'username' => self::VALID_USERNAME,
                'password' => $value,
            ]
        );

        $this->validator->getPassword($request);
    }

    public function testItThrowsExceptionIfRequestContainsInvalidJson(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('Invalid JSON request body received');

        $request = new Request([], [], [], [], [], [], 'invalid json');
        $this->validator->getValidatedRequestParameter($request, 'someParam');
    }

    public function invalidTenantIdsProvider(): array
    {
        return [
            ['', '[tenantId]: This value should not be blank.'],
        ];
    }

    public function invalidUserNamesProvider(): array
    {
        return [
            ['', '[username]: This value should not be blank.'],
            ['ab', '[username]: This value is too short. It should have 3 characters or more.'],
            [str_repeat('a', 100), '[username]: This value is too long. It should have 32 characters or less.'],
        ];
    }

    public function invalidPasswordsProvider(): array
    {
        return [
            ['', '[password]: This value should not be blank.'],
        ];
    }
}
