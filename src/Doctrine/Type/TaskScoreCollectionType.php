<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Doctrine\Type;

use App\Model\TaskScore\TaskScoreCollection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\JsonType;

class TaskScoreCollectionType  extends JsonType
{
    private const TASK_SCORE_COLLECTION_TYPE = 'task_score_collection';

    public function convertToPHPValue($value, AbstractPlatform $platform): mixed
    {
        return TaskScoreCollection::jsonDeserialize($value);
    }

    public function getName(): string
    {
        return self::TASK_SCORE_COLLECTION_TYPE;
    }
}
