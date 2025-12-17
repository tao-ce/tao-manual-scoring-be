<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway\ContentService;

use App\Gateway\Exception\ContentServiceAPIGatewayException;
use App\Service\AI\Exception\ItemContentNotFoundException;
use Psr\Http\Client\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpFoundation\Request;

class ContentServiceAPIGateway
{
    private const CONTENT_SERVICE_ITEM_TYPE = 'extendedTextInteraction';
    private const CONTENT_SERVICE_PATH = '/api/v1/content/%s/%s/%s/item.json';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $contentApiUrl
    ) { }

    public function getItemQuestion(Request $request, $tenantId, $deliveryId, $itemId): string
    {
        $contentServicePath = $this->buildContentServicePath($tenantId, $deliveryId, $itemId);
        $contentTargetUrl = $this->contentApiUrl . $contentServicePath;
        try {
            $response = $this->httpClient->request('GET', $contentTargetUrl, [
                'headers' => [
                    'Authorization' => $this->getAuthorizationHeader($request),
                ]
            ]);
            $content = $response->toArray();
            $elements = $content['data']['body']['elements'];
        } catch (ClientExceptionInterface | RedirectionExceptionInterface | ServerExceptionInterface | TransportExceptionInterface $e) {
            throw new ContentServiceAPIGatewayException('Error while fetching item question with next error: ' . $e->getMessage());
        }
        
        foreach ($elements as $element) {
            if ($element['qtiClass'] === self::CONTENT_SERVICE_ITEM_TYPE) {
                return $element['prompt']['body'];
            }
        }

        throw ItemContentNotFoundException::questionFromItem($deliveryId, $itemId); 
    }

    private function getAuthorizationHeader(Request $request): string
    {
        $authorizationHeader = $request->headers->get('Authorization');

        if (!$authorizationHeader) {
            throw new ContentServiceAPIGatewayException('Authorization header is missing');
        }

        return $authorizationHeader;
    }

    private function buildContentServicePath($tenantId, $deliveryId, $itemId): string
    {
        return sprintf(self::CONTENT_SERVICE_PATH, $tenantId, $deliveryId, $itemId);
    }
}
