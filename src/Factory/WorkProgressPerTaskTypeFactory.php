<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Model\WorkProgressPerTaskType;

final class WorkProgressPerTaskTypeFactory
{
    public static function create(array $progressDetails): WorkProgressPerTaskType
    {
        $workProgress = new WorkProgressPerTaskType();

        foreach ($progressDetails as $progressDetail) {
            $workProgress->add(
                $progressDetail['type'],
                WorkProgressFactory::createFromNumberArray($progressDetail)
            );
        }

        return $workProgress;
    }
}
