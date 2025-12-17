<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\AI;

use App\Domain\Entity\Task;
use App\Gateway\ContentService\ContentServiceAPIGateway;
use App\Gateway\DynamicQuery\DynamicQueryAPIGateway;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class TaskSuggestion
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ContentServiceAPIGateway $contentServiceAPIGateway,
        private readonly DynamicQueryAPIGateway $dynamicQueryAPIGateway,
        private readonly GetRubricsFromJsonFile $getRubricsFromJsonFile,
        private readonly string $aiApiUrl,
    ) { }

    public function createSuggestionRequestFromTask(Task $task, Request $request, string $tenantId): ResponseInterface
    {
        $taskScores = $task->getItem()->getOutcomeDeclarations();
        $rubrics = [];
        foreach ($taskScores as $taskScore) {
            $json = $this->getRubricsFromJsonFile->getLongInterpretationData($taskScore);
            $rubrics[] = $json;
        }
        
        $question = $this->contentServiceAPIGateway->getItemQuestion(
            $request,
            $tenantId,
            $task->getItem()->getTaoDeliveryId(),
            $task->getItemId()
        );

        $answer = $this->dynamicQueryAPIGateway->getItemResponse(
            $request,
            $task->getItem()->getTaoDeliveryId(),
            $task->getItemAttempt()->getTaoTestTakerId(),
            $task->getItemId()
        );

        $content = [
            'question' => $question,
            'answer' => $answer,
            'rubrics' => json_encode($rubrics),
        ];
 
        $targetUrl = $this->aiApiUrl . '/scoring/suggestion';
         // Make the HTTP request
         $response = $this->httpClient->request('POST', $targetUrl, [
             'body' => $content
         ]);

         return $response;
    }

    public function getSuggestion(string $id): array
    {
        $targetUrl = $this->aiApiUrl . '/scoring/suggestion/' . $id;
        // Make the HTTP request
        $response = $this->httpClient->request('GET', $targetUrl);

        $content = $response->toArray();

        $data = [
            'suggestion' => 
                array_merge(
                    $content['doc']['suggestion']['output'] ?? [],
                    ['status' => $content['doc']['suggestion']['status']]
                    )
        ];
        // Return the response
        return $data;
    }
}
