<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber;

use App\HttpKernel\Exception\SessionInterruptedHttpException;
use App\Responder\SerializerResponder;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

readonly class SessionInterruptedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private SerializerResponder $responder
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', 10],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if (!$exception instanceof SessionInterruptedHttpException) {
            return;
        }

        $response = $this->responder->createJsonResponse(
            [
                'message' => $exception->getMessage(),
                'interrupted' => true
            ],
            $exception->getStatusCode()
        );

        $event->setResponse($response);
    }
}
