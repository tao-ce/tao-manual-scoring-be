<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Delivery;

use App\Domain\Entity\User;
use App\Repository\ItemRepository;
use App\Responder\SerializerResponder;
use App\Serializer\Normalizer\ItemCollectionNormalizer;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class GetDeliveriesLtiAction
{

    public function __construct(
        private ItemRepository           $itemRepository,
        private SerializerResponder      $responder,
        private CancelledTasksMonitor    $cancelledTasksMonitor,
    ) { }

    /**
     * @param User $user
     */
    public function __invoke(UserInterface $user, Request $request, string $tenantId): Response
    {
        if ($cancelledTasks = $this->cancelledTasksMonitor->fromRequest($request)) {
            return $this->responder->createJsonResponse(
                $cancelledTasks
            );
        }

        $itemsCollection = $this->itemRepository->findByUserAndTenant($user, $tenantId);

        return $this->responder->createJsonResponse(
            ['data' => $itemsCollection],
            Response::HTTP_OK,
            [],
            [ItemCollectionNormalizer::CONTEXT_VIEW => ItemCollectionNormalizer::CONTEXT_VIEW_DELIVERY]
        );
    }
}
