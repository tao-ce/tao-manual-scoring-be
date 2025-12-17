<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber;

use App\EventSubscriber\RequestSubscriberFilter\RequestFilterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class RequestSubscriber implements EventSubscriberInterface
{
    private LoggerInterface $logger;
    private iterable $filters;

    /**
     * @param LoggerInterface $logger
     * @param RequestFilterInterface[] $filters
     */
    public function __construct(LoggerInterface $logger, iterable $filters = [])
    {
        $this->logger = $logger;
        $this->filters = $filters;
    }

    /** @noinspection PhpMissingReturnTypeInspection */
    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::REQUEST => 'logRequest',
            KernelEvents::RESPONSE => 'logResponse',
        ];
    }

    public function logResponse(ResponseEvent $responseEvent): void
    {
        $response = $responseEvent->getResponse();

        $content = $response->getContent();

        if ($filter = $this->getFilter($responseEvent->getRequest()->getPathInfo())) {
            $content = $filter->processResponse($content);
        }

        $this->logger->debug(
            sprintf(
                'HTTP %s: %s',
                $response->getStatusCode(),
                $content
            )
        );
    }

    public function logRequest(RequestEvent $requestEvent): void
    {
        $request = $requestEvent->getRequest();

        $content = $request->getContent();

        if ($filter = $this->getFilter($request->getPathInfo())) {
            $content = $filter->processRequest($content);
        }

        $this->logger->debug(
            sprintf(
                '[%s] %s %s %s',
                $request->getClientIp(),
                $request->getMethod(),
                $request->getUri(),
                $content
            )
        );
    }

    private function getFilter(string $endpoint): ?RequestFilterInterface
    {
        foreach ($this->filters as $filter) {
            if ($filter->isSatisfiedBy($endpoint)) {
                return $filter;
            }
        }

        return null;
    }
}
