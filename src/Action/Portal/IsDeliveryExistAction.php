<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Portal;

use App\Repository\ItemRepository;
use Symfony\Component\HttpFoundation\JsonResponse;

readonly class IsDeliveryExistAction
{
    public function __construct(
        private ItemRepository $itemRepository,
    ) { }

    public function __invoke(string $tenantId, string $taoDeliveryId): JsonResponse
    {
        $count = $this->itemRepository->count([
            'taoDeliveryId' => $taoDeliveryId
        ]);

        if ($count > 0) {
            return $this->getResponseWith(true);
        }

        return $this->getResponseWith(false);
    }

    private function getResponseWith(bool $isExist): JsonResponse
    {
        return new JsonResponse([
            'result' => $isExist,
        ]);
    }
}
