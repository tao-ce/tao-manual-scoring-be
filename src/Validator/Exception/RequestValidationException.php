<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Exception;

use App\HttpKernel\Exception\HttpTranslatableExceptionInterface;
use App\HttpKernel\Exception\HttpTranslatableExceptionTrait;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RequestValidationException extends RuntimeException implements HttpTranslatableExceptionInterface
{
    use HttpTranslatableExceptionTrait;

    public static function fromFormat(string $format, ...$values): self
    {
        $exception = new self(count($values) ? sprintf($format, ...$values) : $format);
        $exception->setTranslationKey($format);
        $exception->setTranslationParams($values);

        throw $exception;
    }

    public static function fromCsvFile(Throwable $throwable): self
    {
        return new self(
            sprintf('%s from CSV file', $throwable->getMessage()),
            $throwable->getCode(),
            $throwable
        );

    }

    public function getStatusCode(): int
    {
        return Response::HTTP_BAD_REQUEST;
    }

    public function getHeaders(): array
    {
        return [];
    }
}
