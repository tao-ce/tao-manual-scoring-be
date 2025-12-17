<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventListener\Doctrine;

use App\Domain\Entity\AbstractEntity;
use App\Domain\ValueObject\Id\EntityId;
use Doctrine\ORM\Event\PreUpdateEventArgs;

class PreventIdUpdateEventListener
{
    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        
        if(
            $entity instanceof AbstractEntity &&
            $args->hasChangedField('id') &&
            count($args->getEntityChangeSet()) === 1 &&
            !$this->idHasChanged($args)
        )
        {
            $args->getEntityManager()->getUnitOfWork()->clearEntityChangeSet(spl_object_id($entity));
        }
    }
    
    private function idHasChanged(PreUpdateEventArgs $args): bool
    {
        if (!is_string($args->getOldValue('id')) || !$args->getNewValue('id') instanceof EntityId) {
            return true;
        }
        /** @var EntityId $entityId */
        $entityId = $args->getNewValue('id');
        
        return $args->getOldValue('id') !== $entityId->asString();
    }
}
