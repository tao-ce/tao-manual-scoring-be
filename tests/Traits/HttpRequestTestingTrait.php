<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Traits;

use App\Domain\Entity\User;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

trait HttpRequestTestingTrait
{
    use JwtTestingTrait;

    protected KernelBrowser $client;
    protected string $testTenantId = 'tenant-1';

    public function createPostRequestWithJsonBody(array $body, string $uri = '/uri'): Request
    {
        return Request::create(
            $uri,
            Request::METHOD_POST,
            [], [], [], [],
            json_encode($body)
        );
    }

    protected function sendGetRequest(string $uri, ?User $user = null, ?array $body = null, bool $isAuthenticated = true): JsonResponse
    {
        return $this->sendRequest(Request::METHOD_GET, $uri, $user, $body, $isAuthenticated);
    }

    protected function sendPostRequest(string $uri, ?User $user = null, ?array $body = null, bool $isAuthenticated = true): JsonResponse
    {
        return $this->sendRequest(Request::METHOD_POST, $uri, $user, $body, $isAuthenticated);
    }

    protected function sendPatchRequest(string $uri, ?User $user = null, ?array $body = null, bool $isAuthenticated = true): JsonResponse
    {
        return $this->sendRequest(Request::METHOD_PATCH, $uri, $user, $body, $isAuthenticated);
    }

    protected function sendDeleteRequest(string $uri, ?User $user = null, ?array $body = null, bool $isAuthenticated = true): JsonResponse
    {
        return $this->sendRequest(Request::METHOD_DELETE, $uri, $user, $body, $isAuthenticated);
    }

    protected function sendRequest(
        string $method,
        string $uri,
        ?User $user = null,
        ?array $body = null,
        bool $isAuthenticated = true,
        array $parameters = [],
        array $files = []
    ): JsonResponse {
        $headers = [];

        if ($isAuthenticated) {
            $headers['HTTP_AUTHORIZATION'] = sprintf('Bearer %s', $this->createJwtToken($user, $this->testTenantId));
        }

        $this->client->request(
            $method,
            $uri,
            $parameters,
            $files,
            $headers,
            null !== $body ? json_encode($body) : null
        );

        /** @var JsonResponse $response */
        $response = $this->client->getResponse();

        return $response;
    }
}
