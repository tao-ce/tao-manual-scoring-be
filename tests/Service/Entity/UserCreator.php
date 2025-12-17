<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserCreator extends AbstractEntityCreator
{
    /** @var EntityManagerInterface */
    private $passwordEncoder;

    public function __construct(
        UserPasswordHasherInterface $passwordEncoder,
        EntityManagerInterface $entityManager
    ) {
        $this->passwordEncoder = $passwordEncoder;
        parent::__construct($entityManager);
    }

    public function createUser(string $tenant, string $username, string $password): User
    {
        $user = new User(
            $tenant,
            $username,
            $this->passwordEncoder->hashPassword(new User($tenant, $username), $password)
        );

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
