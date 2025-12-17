<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\ValueObject\Id\ItemId;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use DateTime;
use Doctrine\Common\Collections\Collection;

class Item extends AbstractEntity
{
    private ?string $category = null;
    private OutcomeDeclarationCollection $outcomeDeclarations;
    private Collection $itemAttempts;

    /** @var string[] */
    private array $discardedCategories = [];

    public function __construct(
        private readonly string $qtiIdentifier,
        private readonly string $title,
        private readonly string $taoDeliveryId,
        private readonly string $testTitle,
        private readonly string $testQtiIdentifier,
        private readonly DateTime $receivedAt,
        private readonly string $tenantId,
        private readonly ?string $locale,
        private int $orderNumber = 0
    )
    {
        $this->outcomeDeclarations = new OutcomeDeclarationCollection();
        $this->itemAttempts = new ItemAttemptCollection();
    }

    public function getId(): ItemId
    {
        return $this->sanitizeId(ItemId::class);
    }

    public function getQtiIdentifier(): string
    {
        return $this->qtiIdentifier;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setCategory(?string $category): self
    {
        $this->category = $category;

        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    /**
     * @return string[]
     */
    public function getDiscardedCategories(): array
    {
        return $this->discardedCategories;
    }

    /** @param string[] $categories */
    public function setDiscardedCategories(array $categories): self
    {
        $this->discardedCategories = $categories;

        return $this;
    }

    public function setOrderNumber(int $orderNumber): void
    {
        $this->orderNumber = $orderNumber;
    }

    public function getOrderNumber(): int
    {
        return $this->orderNumber;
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

    public function getItemAttempts(): ItemAttemptCollection
    {
        if (!$this->itemAttempts instanceof ItemAttemptCollection) {
            $this->itemAttempts = new ItemAttemptCollection($this->itemAttempts->toArray());
        }

        return $this->itemAttempts;
    }

    public function addItemAttempt(ItemAttempt $itemAttempt): self
    {
        $this->getItemAttempts()->add($itemAttempt);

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
