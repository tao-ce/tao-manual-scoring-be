<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message\DataPolicy;

use InvalidArgumentException;

final readonly class RemovalRequestMessage implements DataPolicyMessageInterface
{
    public function __construct(
        public string $tenantId,
        public string $dataSubjectRawId,
        public string $uniqueId,
        public string $ownerApp,
        public string $storageType,
        /** @var array{deliveryExecutions?: string[]} */
        public array $metadata,
        public string $policyId,
        public string $policyVersion,
        public ?string $name = null,
    ) {}

    public function isOwner(): bool
    {
        return $this->ownerApp === self::ALLOWED_OWNER_APP;
    }

    public static function fromArray(array $data): self
    {
        $tenantId = $data['tenantId'] ?? null;
        $dataSubjectId = $data['dataSubjectRawId'] ?? null;
        $uniqueId = $data['uniqueId'] ?? null;
        $ownerApp = $data['ownerApp'] ?? null;
        $policyId = $data['policyId'] ?? null;
        $policyVersion = $data['policyVersion'] ?? null;
        $name = $data['name'] ?? null;

        if (!is_string($tenantId) || trim($tenantId) === '') {
            throw new InvalidArgumentException('Missing or empty required field "tenantId".');
        }
        if (!is_string($dataSubjectId) || trim($dataSubjectId) === '') {
            throw new InvalidArgumentException('Missing or empty required field "dataSubjectRawId".');
        }
        if (!is_string($uniqueId) || trim($uniqueId) === '') {
            throw new InvalidArgumentException('Missing or empty required field "uniqueId".');
        }
        if (!is_string($ownerApp) || trim($ownerApp) === '') {
            throw new InvalidArgumentException('Missing or empty required field "ownerApp".');
        }
        if (!is_string($policyId) || trim($policyId) === '') {
            throw new InvalidArgumentException('Missing or empty required field "policyId".');
        }
        if (!is_string($policyVersion) || trim($policyVersion) === '') {
            throw new InvalidArgumentException('Missing or empty required field "policyVersion".');
        }

        $storageType = (string) ($data['storageType'] ?? self::DEFAULT_STORAGE);
        return new self(
            tenantId: $tenantId,
            dataSubjectRawId: $dataSubjectId,
            uniqueId: $uniqueId,
            ownerApp: $ownerApp,
            storageType: $storageType,
            metadata: is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
            policyId: $policyId,
            policyVersion: $policyVersion,
            name: $name
        );
    }

    /** @return string[] */
    public function deliveryExecutions(): array
    {
        $des = $this->metadata['deliveryExecutions'] ?? [];
        return is_array($des) ? array_values(array_filter($des, 'is_string')) : [];
    }
}
