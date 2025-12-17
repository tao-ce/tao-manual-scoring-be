<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\HttpKernel\Exception;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * @see \App\Responder\SerializerResponder::createErrorJsonResponse()
 */
class TranslatableAccessDeniedHttpException extends AccessDeniedHttpException implements HttpTranslatableExceptionInterface
{
    use HttpTranslatableExceptionTrait;

    public static function fromMessage(string $message, string $translationKey, array $translationParams): self
    {
        $exception = new self($message);
        $exception->setTranslationKey($translationKey);
        $exception->setTranslationParams($translationParams);

        return $exception;
    }
}
