<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model\Item;

class ItemReport
{
    private string $login;
    private string $firstName;
    private string $lastName;
    private string $testId;
    private string $testTitle;
    private string $itemId;
    private string $itemTitle;
    private string $role;
    private int $submitted;
    private int $scored;
    private int $unscored;

    public function __construct(
        string $login,
        string $firstName,
        string $lastName,
        string $testId,
        string $testTitle,
        string $itemId,
        string $itemTitle,
        string $role,
        int $submitted,
        int $scored,
        int $unscored
    ) {
        $this->login = $login;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->testId = $testId;
        $this->testTitle = $testTitle;
        $this->itemId = $itemId;
        $this->itemTitle = $itemTitle;
        $this->role = $role;
        $this->submitted = $submitted;
        $this->scored = $scored;
        $this->unscored = $unscored;
    }

    public function getLogin(): string
    {
        return $this->login;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getTestId(): string
    {
        return $this->testId;
    }

    public function getTestTitle(): string
    {
        return $this->testTitle;
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getItemTitle(): string
    {
        return $this->itemTitle;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getSubmitted(): int
    {
        return $this->submitted;
    }

    public function getScored(): int
    {
        return $this->scored;
    }

    public function getUnscored(): int
    {
        return $this->unscored;
    }

    public function addStatusCountFrom(self $itemReport): self
    {
        return new self(
            $this->getLogin(),
            $this->getFirstName(),
            $this->getLastName(),
            $this->getTestId(),
            $this->getTestTitle(),
            $this->getItemId(),
            $this->getItemTitle(),
            $this->getRole(),
            $this->getSubmitted() + $itemReport->getSubmitted(),
            $this->getScored() + $itemReport->getScored(),
            $this->getUnscored() + $itemReport->getUnscored()
        );
    }

    public function toArray(): array
    {
        return [
            'login' => $this->login,
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
            'testId' => $this->testId,
            'testTitle' => $this->testTitle,
            'itemId' => $this->itemId,
            'itemTitle' => $this->itemTitle,
            'role' => $this->role,
            'submitted' => $this->submitted,
            'scored' => $this->scored,
            'unscored' => $this->unscored
        ];
    }
}
