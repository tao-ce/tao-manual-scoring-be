<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator;

use App\Validator\Exception\RequestValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validator\ValidatorInterface;

abstract class AbstractRequestValidator
{
    private ValidatorInterface $validator;

    public function __construct(ValidatorInterface $validator)
    {
        $this->validator = $validator;
    }

    public function getValidatedRequestParameter(Request $request, string $parameterName, $defaultValue = null)
    {
        $parameters = $this->getValidatedRequestParameters($request);

        return array_key_exists($parameterName, $parameters) ? $parameters[$parameterName] : $defaultValue;
    }

    public function getValidatedRequestParameters(Request $request): array
    {
        $requestData = $this->getRequestData($request);
        $this->validateRequestData($requestData);

        return $requestData;
    }

    /**
     * Returns an array of data from request which should be validated.
     */
    abstract protected function getRequestData(Request $request): array;

    /** @return Constraint|Constraint[] */
    abstract protected function getRequestValidationConstraint();

    protected function extractRequestJsonContent(Request $request): array
    {
        try {
            return $this->extractJson($request->getContent());
        } catch (InvalidArgumentException $exception) {
            throw new RequestValidationException(sprintf(
                'Invalid JSON request body received. Content: "%s". Error: %s',
                $request->getContent(),
                $exception->getMessage()
            ));
        }
    }

    /**
     * @throw InvalidArgumentException
     */
    protected function extractJson(string $content): array
    {
        $jsonContent = json_decode($content, true);

        if (json_last_error()) {
            throw new InvalidArgumentException(json_last_error_msg());
        }

        return $jsonContent;
    }

    /** @throws RequestValidationException */
    private function validateRequestData(array $requestData): void
    {
        $violations = $this->validator->validate($requestData, $this->getRequestValidationConstraint());

        if ($violations->count() > 0) {
            $messages = [];

            foreach ($violations as $violation) {
                $message = $violation->getMessage();
                $propertyPath = $violation->getPropertyPath();

                if ($propertyPath) {
                    $message = sprintf('%s: %s', $propertyPath, $message);
                }

                $messages[] = $message;
            }

            throw new RequestValidationException(implode(', ', $messages));
        }
    }
}
