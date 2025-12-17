<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Traits;

trait PayloadMutatorTrait
{
    private function mutatePayload(array $originalPayload, array $propsToReplace = [], array $propsToDelete = []): array
    {
        foreach ($propsToReplace as $key => $value) {
            $originalPayload[$key] = $value;
        }

        foreach ($propsToDelete as $key) {
            unset($originalPayload[$key]);
        }

        return $originalPayload;
    }
}
