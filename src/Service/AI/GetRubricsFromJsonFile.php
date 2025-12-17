<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\AI;

use App\Domain\Exception\TaskLongInterpretationException;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class GetRubricsFromJsonFile
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) { }

    public function getLongInterpretationData(OutcomeDeclaration $taskScore): array
    {
        if (!$taskScore->getLongInterpretation()) {
            throw TaskLongInterpretationException::empty($taskScore->getId());
        }
        $response = $this->httpClient->request(
            'GET', 
            sprintf('%s?_=%d', $taskScore->getLongInterpretation(), time())
        );
        return $response->toArray();
    }
}
