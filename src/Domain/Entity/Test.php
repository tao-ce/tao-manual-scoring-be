<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Collection\TestAttemptCollection;
use App\Domain\ValueObject\Id\TestId;
use DateTime;
use Doctrine\Common\Collections\Collection;

class Test extends AbstractDeliveryElement
{
    private Collection $testAttempts;

    public function __construct(
        string $taoDeliveryId,
        string $testTitle,
        string $testQtiIdentifier,
        DateTime $receivedAt,
        string $tenantId,
        ?string $locale,
    ) {
        parent::__construct(
            $taoDeliveryId,
            $testTitle,
            $testQtiIdentifier,
            $receivedAt,
            $tenantId,
            $locale
        );

        $this->testAttempts = new TestAttemptCollection();
    }

    public function getId(): TestId
    {
        return $this->sanitizeId(TestId::class);
    }

    public function getTestAttempts(): TestAttemptCollection
    {
        if (!$this->testAttempts instanceof TestAttemptCollection) {
            $this->testAttempts = new TestAttemptCollection($this->testAttempts->toArray());
        }

        return $this->testAttempts;
    }

    public function addTestAttempt(TestAttempt $testAttempt): self
    {
        $this->getTestAttempts()->add($testAttempt);

        return $this;
    }

    public function getTaoDeliveryId(): string
    {
        return $this->taoDeliveryId;
    }

    public function getTestTitle(): string
    {
        return $this->testTitle;
    }

    public function getTestQtiIdentifier(): string
    {
        return $this->testQtiIdentifier;
    }

    public function getReceivedAt(): DateTime
    {
        return $this->receivedAt;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }
}
