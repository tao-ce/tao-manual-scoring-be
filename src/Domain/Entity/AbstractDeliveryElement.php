<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Interface\OutcomeDeclarationsAwareEntityInterface;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use DateTime;

abstract class AbstractDeliveryElement extends AbstractEntity implements OutcomeDeclarationsAwareEntityInterface
{
    protected OutcomeDeclarationCollection $outcomeDeclarations;

    public function __construct(
        protected readonly string $taoDeliveryId,
        protected readonly string $testTitle,
        protected readonly string $testQtiIdentifier,
        protected readonly DateTime $receivedAt,
        protected readonly string $tenantId,
        protected readonly ?string $locale
    )
    {
        $this->outcomeDeclarations = new OutcomeDeclarationCollection();
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function getOutcomeDeclarations(): OutcomeDeclarationCollection
    {
        return $this->outcomeDeclarations->sort();
    }

    public function addOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration): self
    {
        $this->outcomeDeclarations->add($outcomeDeclaration);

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
