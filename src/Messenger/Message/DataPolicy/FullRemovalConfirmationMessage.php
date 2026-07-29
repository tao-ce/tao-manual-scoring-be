<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message\DataPolicy;

final readonly class FullRemovalConfirmationMessage implements DataPolicyMessageInterface
{
    public function __construct(
        public string $tenantId,
        public string $ownerApp,
        public string $dataSubjectRawId,
        public string $policyId,
        public string $policyVersion,
    ) {
    }

    public function isOwner(): bool
    {
        return $this->ownerApp === self::ALLOWED_OWNER_APP;
    }

    public static function fromRequest(FullRemovalCheckRequestMessage $request): self
    {
        return new self(
            tenantId: $request->tenantId,
            ownerApp: $request->ownerApp,
            dataSubjectRawId: $request->dataSubjectRawId,
            policyId: $request->policyId,
            policyVersion: $request->policyVersion,
        );
    }
}
