<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Responder\SerializerResponder;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class ErrorHandlerSubscriber implements EventSubscriberInterface
{
    private LoggerInterface $logger;
    private SerializerResponder $responder;

    public function __construct(
        LoggerInterface $logger,
        SerializerResponder $responder
    ) {
        $this->logger = $logger;
        $this->responder = $responder;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => 'onKernelException',
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        if ($event->getResponse()) {
            return;
        }

        $exception = $event->getThrowable();

        $this->logger->error($exception->getMessage(), ['previousException' => $exception->getPrevious()]);

        if ($event->isMainRequest()) {
            $event->setResponse($this->responder->createErrorJsonResponse($exception));
        }
    }
}
