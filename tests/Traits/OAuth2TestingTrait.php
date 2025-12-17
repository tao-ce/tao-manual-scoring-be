<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Traits;

use Carbon\Carbon;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

trait OAuth2TestingTrait
{
    /** @var KernelBrowser */
    protected $client;

    protected function createOAuth2Token(string $tenantId, array $scopes, int $ttl = 600): string
    {
        Carbon::setTestNow();

        $configuration = Configuration::forSymmetricSigner(
            new Sha256(),
            InMemory::base64Encoded('mBC5v1sOKVvbdEitdSBenu59nfNfhwkedkJVNabosTw=')
        );

        return $configuration->builder()
            ->withClaim('tenant_id', $tenantId)
            ->withClaim('scopes', implode(' ', $scopes))
            ->expiresAt(Carbon::now()->addSeconds($ttl)->toDateTimeImmutable())
            ->getToken($configuration->signer(), $configuration->signingKey())
            ->toString();
    }

    protected function sendRequest(
        string $method,
        string $uri,
        string $tenantId = null,
        array $scopes = [],
        array $body = null
    ): Response {
        $headers = [];

        if ($tenantId) {
            $headers['HTTP_AUTHORIZATION'] = sprintf('Bearer %s', $this->createOAuth2Token($tenantId, $scopes));
        }

        $this->client->request(
            $method,
            $uri,
            [],
            [],
            $headers,
            $body ? json_encode($body) : null
        );

        $response = $this->client->getResponse();
        self::assertInstanceOf(JsonResponse::class, $response);

        return $response;
    }
}
