<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message\DataPolicy;

use InvalidArgumentException;

final readonly class FullRemovalCheckRequestMessage implements DataPolicyMessageInterface
{
    public function __construct(
        public string $tenantId,
        public string $dataSubjectRawId,
        public string $ownerApp,
        public string $policyId,
        public string $policyVersion,
    ) {
    }

    public function isOwner(): bool
    {
        return $this->ownerApp === self::ALLOWED_OWNER_APP;
    }

    public static function fromArray(array $data): self
    {
        $tenantId = $data['tenantId'] ?? null;
        $dataSubjectRawId = $data['dataSubjectRawId'] ?? null;
        $ownerApp = $data['ownerApp'] ?? null;
        $policyId = $data['policyId'] ?? null;
        $policyVersion = $data['policyVersion'] ?? null;

        if (!is_string($tenantId) || trim($tenantId) === '') {
            throw new InvalidArgumentException('Missing or empty required field "tenantId".');
        }
        if (!is_string($dataSubjectRawId) || trim($dataSubjectRawId) === '') {
            throw new InvalidArgumentException('Missing or empty required field "dataSubjectRawId".');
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

        return new self(
            tenantId: $tenantId,
            dataSubjectRawId: $dataSubjectRawId,
            ownerApp: $ownerApp,
            policyId: $policyId,
            policyVersion: $policyVersion,
        );
    }
}
