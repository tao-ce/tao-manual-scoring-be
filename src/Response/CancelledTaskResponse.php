<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Response;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;

class CancelledTaskResponse
{
    public function __construct(
        private readonly TaskCollection $cancelledTasks,
        private ?Task                   $redirectTask,
    ) { }
    public  function getCancelledTasks(): TaskCollection
    {
        return $this->cancelledTasks;
    }
    public  function getRedirectTask(): ?Task
    {
        return $this->redirectTask;
    }
    public  function setRedirectTask(?Task $redirectTask):void
    {
        $this->redirectTask = $redirectTask;
    }
}
