<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Service\ElasticSearch;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Elastic\Elasticsearch\Exception\AuthenticationException;

readonly class ElasticSearchService
{
    public function __construct(private string $host, private string $port, private ?string $apiKey = null)
    {
    }

    /**
     * @throws AuthenticationException
     */
    public function getClient(): Client
    {
        $client = ClientBuilder::create()->setHosts([sprintf('%s:%s', $this->host, $this->port)]);
        if (!empty($this->apiKey)) {
            $client = $client->setApiKey($this->apiKey);
        }

        return $client->build();
    }
}
