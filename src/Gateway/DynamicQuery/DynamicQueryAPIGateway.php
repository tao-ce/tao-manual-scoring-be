<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway\DynamicQuery;

use App\Gateway\Exception\DynamicQueryApiGatewayException;
use App\Service\AI\Exception\ItemContentNotFoundException;
use Psr\Http\Client\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpFoundation\Request;

class DynamicQueryAPIGateway
{
    private const DYNAMIC_QUERY_API_PATH = '/api/v1/deliveries/%s/result/%s/%s';
    private const DYNAMIC_QUERY_API_RESPONSE_ID = 'RESPONSE';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $dynamicQueryApiUrl
    ) { }

    public function getItemResponse(Request $request, $deliveryId, $userId, $itemId): ?string
    {
        $dynamicQueryApiPath = $this->buildDynamicQueryApiPath($deliveryId, $userId, $itemId);
        $responseTargetUrl = $this->dynamicQueryApiUrl . $dynamicQueryApiPath;
        try {
            $response = $this->httpClient->request(
                'GET',
                $responseTargetUrl,
                [
                    'headers' => [
                        'Authorization' => $this->getAuthorizationHeader($request),
                    ]
                ],
            );
        
            // Get the status code
            $statusCode = $response->getStatusCode();
            if ($statusCode !== 200) {
                throw new DynamicQueryApiGatewayException('Error while fetching item response with status code: ' . $statusCode);
            }
            $response = $response->toArray();
            
            foreach($response['attempts'] as $attempt) {
                $responses = $attempt['responses'];
                foreach($responses as $response) {
                    if ($response['responseId'] === self::DYNAMIC_QUERY_API_RESPONSE_ID) {
                        return $response['responseValue'];
                    }
                }
            }
        } catch (ClientExceptionInterface | RedirectionExceptionInterface | ServerExceptionInterface | TransportExceptionInterface $e) {
            throw new DynamicQueryApiGatewayException('Error while fetching item response with next error: ' . $e->getMessage());
        }
        throw ItemContentNotFoundException::responseFromItem($deliveryId, $itemId, $userId); 
    }

    private function getAuthorizationHeader(Request $request): string
    {
        $authorizationHeader = $request->headers->get('Authorization');

        if (!$authorizationHeader) {
            throw new DynamicQueryApiGatewayException('Authorization header is missing');
        }

        return $authorizationHeader;
    }

    private function buildDynamicQueryApiPath($deliveryId, $userId, $itemId): string
    {
        return sprintf(self::DYNAMIC_QUERY_API_PATH, $deliveryId, $userId, $itemId);
    }
}
