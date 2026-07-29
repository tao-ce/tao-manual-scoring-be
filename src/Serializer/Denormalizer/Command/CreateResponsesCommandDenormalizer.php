<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Denormalizer\Command;

use App\Domain\Message\Command\CreateResponsesCommand;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class CreateResponsesCommandDenormalizer implements DenormalizerInterface
{
    public function denormalize(
        $data,
        string $type,
        ?string $format = null,
        array $context = []
    ): CreateResponsesCommand {
        return new CreateResponsesCommand(
            $data['tenantId'],
            $data['taoDeliveryId'],
            $data['taoDeliveryExecutionId'],
            $data['testTakerId'],
            $data['testTakerGroupId'],
            $data['responses']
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

        return array_key_exists('taoDeliveryId', $data)
            && array_key_exists('taoDeliveryExecutionId', $data)
            && array_key_exists('testTakerId', $data)
            && array_key_exists('testTakerGroupId', $data)
            && array_key_exists('tenantId', $data)
            && array_key_exists('responses', $data)
            && $type === CreateResponsesCommand::class;
    }
}
