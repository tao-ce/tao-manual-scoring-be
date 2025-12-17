<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\OutcomeDeclaration;

use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use App\Validator\OutcomeDeclaration\Exception\OutcomeDeclarationValidatorException;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class OutcomeDeclarationValidator
{
    private ValidatorInterface $validator;

    public function __construct(ValidatorInterface $validator)
    {
        $this->validator = $validator;
    }

    public function validateOutcomeDeclarations(OutcomeDeclarationCollection $outcomeDeclarations): ConstraintViolationListInterface
    {
        /** @var ConstraintViolationListInterface[] $constraintViolationLists */
        $constraintViolationLists = (new ArrayCollection($outcomeDeclarations->toArray()))
            ->map(
                function (OutcomeDeclaration $outcomeDeclaration): ?ConstraintViolationListInterface {
                    try {
                        $this->validateOutcomeDeclaration($outcomeDeclaration);
                    } catch (OutcomeDeclarationValidatorException $exception) {
                        return $exception->getConstraintViolationList();
                    }

                    return null;
                }
            )
            ->filter(
                static function (?ConstraintViolationListInterface $constraintViolationList): bool {
                    return (null !== ($constraintViolationList));
                }
            )
            ->toArray();

        return $this->mergeConstraintViolationLists($constraintViolationLists);
    }

    private function validateOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration): void
    {
        /** @var ConstraintViolationList $validationConstraints */
        $validationConstraints = $this->validator->validate(
            [
                'normalMinimum' => $outcomeDeclaration->getMinimumValue(),
                'normalMaximum' => $outcomeDeclaration->getMaximumValue(),
            ],
            $this->getConstraint()
        );

        if (0 < $validationConstraints->count()) {
            throw OutcomeDeclarationValidatorException::fromConstraintViolationList($validationConstraints);
        }
    }

    private function getConstraint(): array
    {
        return [
            new Collection([
                'normalMinimum' => [
                    new NotNull(),
                    new Type('integer'),
                ],
                'normalMaximum' => [
                    new NotNull(),
                    new Type('integer'),
                    new GreaterThanOrEqual(0),
                ],
            ]),
            new Callback(function ($object, ExecutionContextInterface $context): void {
                switch (true) {
                    case ($object['normalMinimum'] > $object['normalMaximum']):
                        $context
                            ->buildViolation('Maximum has to be greater than minimum.')
                            ->addViolation();
                        break;
                    case ($object['normalMinimum'] == $object['normalMaximum']):
                        $context
                            ->buildViolation('Minimum and maximum can\'t be equal.')
                            ->addViolation();
                        break;
                }
            }),
        ];
    }

    private function mergeConstraintViolationLists(array $constraintViolationLists): ConstraintViolationListInterface
    {
        $mergedConstraintViolationList = new ConstraintViolationList();

        foreach ($constraintViolationLists as $constraintViolationList) {
            foreach ($constraintViolationList as $violation) {
                $mergedConstraintViolationList->add($violation);
            }
        }

        return $mergedConstraintViolationList;
    }
}
