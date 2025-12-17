<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\OutcomeDeclaration\Exception;

use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Exception\ValidatorException;

class OutcomeDeclarationValidatorException extends ValidatorException
{
    private ConstraintViolationListInterface $constraintViolationList;

    private function __construct(
        ConstraintViolationListInterface $constraintViolationList
    ) {
        parent::__construct((string)$constraintViolationList);

        $this->constraintViolationList = $constraintViolationList;
    }

    public static function fromConstraintViolationList(
        ConstraintViolationListInterface $constraintViolationList
    ): self {
        return new self($constraintViolationList);
    }

    public function getConstraintViolationList(): ConstraintViolationListInterface
    {
        return $this->constraintViolationList;
    }
}
