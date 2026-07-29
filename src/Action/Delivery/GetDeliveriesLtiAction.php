<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Delivery;

use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\TaskId;
use App\Repository\ItemRepository;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Repository\TestRepository;
use App\Responder\SerializerResponder;
use App\Serializer\Normalizer\ItemCollectionNormalizer;
use App\Serializer\Normalizer\TestCollectionNormalizer;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class GetDeliveriesLtiAction
{

    public function __construct(
        private ItemRepository           $itemRepository,
        private TestRepository           $testRepository,
        private SessionTokenRepository   $sessionTokenRepository,
        private ItemCollectionNormalizer $itemsNormalizer,
        private TestCollectionNormalizer $testsNormalizer,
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

        $isReadOnly = (bool)$request->query->get('isReadOnly', false);

        $sessionToken = $this->sessionTokenRepository->findSessionTokenByUserIdAndTenantId($user->getUsername(), $tenantId);

        $itemsCollection = $this->itemRepository->findByUserAndTenant($user, $tenantId, $sessionToken->isAppeal());
        $testsCollection = $this->testRepository->findByUserAndTenant($user, $tenantId, $sessionToken->isAppeal());

        if ($isReadOnly) {
            $this->itemsNormalizer->addSubmittedToValidTaskStatuses();
        }

        $normalizedItems = $this->itemsNormalizer->normalize(
            $itemsCollection,
            null,
            [ItemCollectionNormalizer::CONTEXT_VIEW => ItemCollectionNormalizer::CONTEXT_VIEW_DELIVERY]
        );

        $testsCollection = $this->testsNormalizer->normalize(
            $testsCollection,
            null,
            [TestCollectionNormalizer::CONTEXT_VIEW => TestCollectionNormalizer::CONTEXT_VIEW_DELIVERY]
        );

        return $this->responder->createJsonResponse(
            [
                'data' => [
                    'items' => $normalizedItems,
                    'tests' => $testsCollection,
                ]
            ]
        );
    }
}
