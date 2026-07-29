<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Denormalizer\Command;

use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\ValueObject\Id\ItemAttemptId;
use App\Domain\ValueObject\Id\SessionTokenId;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class CreateLtiTasksCommandDenormalizer implements DenormalizerInterface
{
    public function denormalize(
        $data,
        string $type,
        ?string $format = null,
        array $context = []
    ): CreateLtiTasksCommand {
        return new CreateLtiTasksCommand(
            $data['tenantId'],
            new SessionTokenId($data['sessionId']),
            $data['review'],
            array_map(
                static function (string $itemAttemptId): ItemAttemptId {
                    return new ItemAttemptId($itemAttemptId);
                },
                $data['itemAttemptIds']
            )
        );
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            'array' => true
        ];
    }

    public function supportsDenormalization($data, string $type, ?string $format = null, array $context = []): bool
    {
        if (!is_array($data)) {
            return false;
        }

        return array_key_exists('sessionId', $data)
            && array_key_exists('itemAttemptIds', $data)
            && array_key_exists('review', $data)
            && array_key_exists('tenantId', $data)
            && $type === CreateLtiTasksCommand::class;
    }
}
