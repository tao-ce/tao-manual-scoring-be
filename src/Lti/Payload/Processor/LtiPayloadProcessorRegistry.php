<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Payload\Processor;

use App\Domain\Entity\SessionToken;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use InvalidArgumentException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;

final class LtiPayloadProcessorRegistry
{
    /** @var LtiPayloadProcessorInterface[] */
    private array $ltiPayloadProcessors;

    public function __construct(iterable $ltiPayloadProcessors)
    {
        $this->setLtiPayloadProcessors($ltiPayloadProcessors);
    }

    public function process(LtiMessagePayloadInterface $payload, SessionToken $sessionToken): void
    {
        foreach ($this->ltiPayloadProcessors as $processor) {
            try {
                $processor->process($payload, $sessionToken);
            } catch (LtiPayloadProcessorException $exception) {
                // Capture and rethrow the exception.
                $sessionToken->appendError(
                    $exception->isRecoverable(),
                    $exception->getErrorCode(),
                    $exception->getMessage(),
                    $exception->getErrorData(),
                );

                throw $exception;
            }
        }
    }

    private function setLtiPayloadProcessors(iterable $processors): void
    {
        foreach ($processors as $processor) {
            if (!$processor instanceof LtiPayloadProcessorInterface) {
                throw new InvalidArgumentException(
                    sprintf('Unsupported LTI payload processor `%s`', get_class($processor))
                );
            }

            $this->ltiPayloadProcessors[] = $processor;
        }
    }
}
