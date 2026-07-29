<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Traits;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

trait ErrorResponseTestingTrait
{
    protected function assertJsonError(
        Response $response,
        int $expectedStatusCode,
        ?string $expectedErrorMsg = null,
        ?string $expectedErrorCode = null,
        ?string $expectedTranslationKey = null,
        ?array $expectedTranslationParams = null
    ): void {
        self::assertEquals(
            $expectedStatusCode,
            $response->getStatusCode(),
            $this->showErrorBody($response)
        );

        $jsonBody = json_decode($response->getContent(), true);

        self::assertArrayHasKey('error', $jsonBody);
        self::assertIsArray($jsonBody['error']);
        self::assertNotEmpty($jsonBody['error']);

        self::assertArrayHasKey('message', $jsonBody['error']);
        self::assertIsString($jsonBody['error']['message']);

        if ($expectedErrorMsg) {
            self::assertStringContainsString($expectedErrorMsg, $jsonBody['error']['message']);
        } else {
            self::assertNotEmpty($jsonBody['error']['message']);
        }

        if ($expectedTranslationKey) {
            self::assertSame($expectedTranslationKey, $jsonBody['error']['translation']['key']);
        }

        if ($expectedTranslationParams) {
            self::assertSame($expectedTranslationParams, $jsonBody['error']['translation']['params']);
        }

        if ($expectedErrorCode) {
            self::assertStringContainsString($expectedErrorCode, $jsonBody['error']['errorCode']);
        }
    }

    protected function assertOAuth2UnauthorizedError(Response $response): void
    {
        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertStringContainsString('Missing Authorization header', $response->getContent());
    }

    protected function assertOauth2InvalidScopeError(Response $response): void
    {
        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertStringContainsString('Invalid scope(s)', $response->getContent());
    }

    protected function assertBadRequestError(Response $response, string $expectedErrorMessage): void
    {
        $this->assertJsonError($response, Response::HTTP_BAD_REQUEST, $expectedErrorMessage);
    }

    protected function assertUnauthorizedError(
        Response $response,
        string $expectedErrorMessage = 'An authentication exception occurred.'
    ): void {
        $this->assertJsonError($response, Response::HTTP_UNAUTHORIZED, $expectedErrorMessage);
    }

    protected function assertForbiddenError(Response $response, string $expectedErrorMessage): void
    {
        $this->assertJsonError($response, Response::HTTP_FORBIDDEN, $expectedErrorMessage);
    }

    protected function assertForbiddenErrorWithTranslation(
        Response $response,
        string $expectedErrorMessage,
        string $expectedTranslationKey,
        array $expectedTranslationParams
    ): void {
        $this->assertJsonError(
            $response,
            Response::HTTP_FORBIDDEN,
            $expectedErrorMessage,
            null,
            $expectedTranslationKey,
            $expectedTranslationParams
        );
    }

    protected function assertForbiddenForUserError(Response $response, string $username): void
    {
        $expectedErrorMessage = 'Access Denied.';
        $this->assertJsonError($response, Response::HTTP_FORBIDDEN, $expectedErrorMessage);
    }

    protected function assertNotFoundError(Response $response, string $errorMessage, ?string $errorCode = null): void
    {
        $this->assertJsonError($response, Response::HTTP_NOT_FOUND, $errorMessage, $errorCode);
    }

    protected function assertConflictError(Response $response, string $expectedErrorMessage): void
    {
        $this->assertJsonError($response, Response::HTTP_CONFLICT, $expectedErrorMessage);
    }

    protected function assertInternalServerError(Response $response, string $expectedErrorMessage): void
    {
        $this->assertJsonError($response, Response::HTTP_INTERNAL_SERVER_ERROR, $expectedErrorMessage);
    }

    protected function showErrorBody(Response $response): string
    {
        $content = $response->getContent();

        if (!($response instanceof JsonResponse)) {
            return $content;
        }

        $array = json_decode($content, true);

        return $array
            ? print_r($array, true)
            : $content;
    }
}
