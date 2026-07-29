<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Normalizer;

use App\Domain\Entity\Task;
use App\Response\CancelledTaskResponse;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class CancelledTaskNormalizer implements NormalizerInterface
{

    /** @param CancelledTaskResponse $response */
    public function normalize(
        $response,
        ?string $format = null,
        array $context = []
    ): array {

        return [
            '_meta' => [
               'cancelledTasks' => array_map(
                    [$this, 'normalizeTask'],
                   $response->getCancelledTasks()->getValues()
                )
            ],
            'redirectTask' => $this->normalizeTask($response->getRedirectTask()),
        ];
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            CancelledTaskResponse::class => true
        ];
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof CancelledTaskResponse;
    }
    private function normalizeTask(Task $task): array
    {
        return  [
            'id' => $task->getId()->asString(),
            //TODO: refactor key name together with frontend to be internalItemId instead of deliveryId
            'deliveryId' => $task->getItem() ? $task->getItemId() : $task->getTestId(),
            'status' => $task->getStatus()
        ];
    }
}
