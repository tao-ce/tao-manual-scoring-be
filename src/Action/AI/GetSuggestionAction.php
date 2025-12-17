<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\AI;

use App\Service\AI\TaskSuggestion;
use Symfony\Component\HttpFoundation\JsonResponse;

readonly class GetSuggestionAction
{
    public function __construct(
        private TaskSuggestion $taskSuggestionService,
    ) { }

    public function __invoke($id): JsonResponse
    {
        $data = $this->taskSuggestionService->getSuggestion($id);
        // Return the response
        return new JsonResponse(['data' => $data]);
    }

}
