<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\ValueObject\Id\ItemId;
use DateTime;
use Doctrine\Common\Collections\Collection;

class Item extends AbstractDeliveryElement
{
    private ?string $category = null;
    private Collection $itemAttempts;

    /** @var string[] */
    private array $discardedCategories = [];

    public function __construct(
        private readonly string $qtiIdentifier,
        private readonly string $title,
        string $taoDeliveryId,
        string $testTitle,
        string $testQtiIdentifier,
        DateTime $receivedAt,
        string $tenantId,
        ?string $locale,
        private int $orderNumber = 0
    )
    {
        parent::__construct(
            $taoDeliveryId,
            $testTitle,
            $testQtiIdentifier,
            $receivedAt,
            $tenantId,
            $locale
        );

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
}
