<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message\DataPolicy;

final readonly class RemovalConfirmationMessage implements DataPolicyMessageInterface
{
    /**
     * @param array<int, array<string, mixed>> $errors
     */
    public function __construct(
        public string $uniqueId,
        public string $storageType,
        public string $status,
        public array $errors,
        public string $tenantId,
        public string $ownerApp,
        public string $dataSubjectRawId,
        public string $policyId,
        public string $policyVersion,
        public ?string $name = null,
    ) {}

    public function isOwner(): bool
    {
        return $this->ownerApp === self::ALLOWED_OWNER_APP;
    }

    /**
     * @param array<int, array<string, mixed>> $errors
     */
    public static function removed(RemovalRequestMessage $request, array $errors = []): self
    {
        return self::buildFromRequest($request, self::STATUS_REMOVED, $errors);
    }

    /**
     * @param array<int, array<string, mixed>> $errors
     */
    public static function failed(RemovalRequestMessage $request, array $errors): self
    {
        return self::buildFromRequest($request, self::STATUS_FAILED, $errors);
    }

    /**
     * @param array<int, array<string, mixed>> $errors
     */
    private static function buildFromRequest(RemovalRequestMessage $request, string $status, array $errors = []): self
    {
        return new self(
            uniqueId: $request->uniqueId,
            storageType: $request->storageType,
            status: $status,
            errors: $errors,
            tenantId: $request->tenantId,
            ownerApp: $request->ownerApp,
            dataSubjectRawId: $request->dataSubjectRawId,
            policyId: $request->policyId,
            policyVersion: $request->policyVersion,
            name: $request->name ?? null
        );
    }
}
