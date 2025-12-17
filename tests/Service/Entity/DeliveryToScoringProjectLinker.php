<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ScoringProject;

class DeliveryToScoringProjectLinker extends AbstractEntityCreator
{
    public function linkDelivery(Delivery $delivery, ScoringProject $scoringProject): Delivery
    {
        $delivery->setScoringProject($scoringProject);
        $this->entityManager->persist($delivery);
        $this->entityManager->flush();

        return $delivery;
    }
}
