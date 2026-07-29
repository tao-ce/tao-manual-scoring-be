<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Event;

final class ActivityLogEvent
{
    public function __construct(
        private readonly string $eventId,
        private readonly string $userId,
        private readonly ?string $userName,
        private readonly string $action,
        private readonly bool $success,
        private readonly ?string $errorDetails,
        private readonly string $component,
        private readonly ?string $entityId,
        private readonly string $entityType,
        private readonly ?string $data,
        private readonly bool $personalData,
        private readonly int $eventTimestamp,
        private readonly string $tenantId
    ) {
    }

    public function getEventId(): string
    {
        return $this->eventId;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getUserName(): ?string
    {
        return $this->userName;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getSuccess(): bool
    {
        return $this->success;
    }

    public function getErrorDetails(): ?string
    {
        return $this->errorDetails;
    }

    public function getComponent(): string
    {
        return $this->component;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): ?string
    {
        return $this->entityId;
    }

    public function getData(): ?string
    {
        return $this->data;
    }

    public function isPersonalData(): bool
    {
        return $this->personalData;
    }

    public function getEventTimestamp(): int
    {
        return $this->eventTimestamp;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }
}
