<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Task;

use App\Domain\Entity\Task;
use App\Validator\AbstractRequestValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Optional;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UpdateTaskRequestValidator extends AbstractRequestValidator
{
    private const PARAM_NOTE = 'note';
    private const PARAM_OUTCOME_DECLARATIONS = 'outcomeDeclarations';
    private const PARAM_BOOKMARKED = 'bookmarked';
    private const PARAM_HIGHLIGHTS = 'highlights';
    private const PARAM_HIGHLIGHTED = 'highlighted';
    private const PARAM_INLINE_RANGES = 'inlineRanges';
    private const PARAM_GROUP_ID = 'groupId';
    private const PARAM_START_OFFSET = 'startOffset';
    private const PARAM_END_OFFSET = 'endOffset';
    private const PARAM_OUTCOME_DECLARATION_VALUE = 'value';
    private const PARAM_COLOR = 'c';
    private const PARAM_OFFSET_BEFORE = 'offsetBefore';
    private const PARAM_TEXT_LENGTH = 'textLength';
    private const PARAM_BEFORE_WAS_SPLIT = 'beforeWasSplit';
    private const PARAM_AFTER_WAS_SPLIT = 'afterWasSplit';
    private const PARAM_PATH = 'path';
    private const PARAM_TASK_SCORE_ID = 'taskScoreId';
    private const PARAM_QTI_IDENTIFIER = 'qtiIdentifier';
    private const PARAM_OUTCOME_DECLARATION_ID = 'outcomeDeclarationId';
    private const PARAM_IS_READ_ONLY = 'isReadOnly';
    private const PARAM_IS_ADMINISTRATIVE = 'isAdministrative';

    public function __construct(
        ValidatorInterface $validator,
        private readonly UpdateTaskOutcomeDeclarationValidator $outcomeDeclarationValidator
    ) {
        parent::__construct($validator);
    }

    public function getNote(Request $request, ?string $default): ?string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_NOTE, $default);
    }

    public function getBookmarked(Request $request): ?bool
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_BOOKMARKED);
    }

    /**
     * @return null|array<array<string, mixed>>
     */
    public function getHighlights(Request $request): ?array
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_HIGHLIGHTS);
    }

    public function isReadOnly(Request $request): bool
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_IS_READ_ONLY, false);
    }

    public function isAdministrative(Request $request): bool
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_IS_ADMINISTRATIVE, false);
    }

    /**
     * @return null|array<string, mixed>
     */
    public function getOutcomeDeclarations(Request $request, Task $task): ?array
    {
        $outcomeDeclarations = $this->getValidatedRequestParameter($request, self::PARAM_OUTCOME_DECLARATIONS);
        if (!$outcomeDeclarations) {
            return null;
        }

        $this->outcomeDeclarationValidator->validateOutcomeDeclarations($outcomeDeclarations, $task);

        return $this->prepareOutcomeDeclarationParameters($outcomeDeclarations);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getRequestData(Request $request): array
    {
        return $this->extractRequestJsonContent($request);
    }

    protected function getRequestValidationConstraint(): array
    {
        return [
            new Count(['min' => 1]),
            new Collection([
                self::PARAM_NOTE => new Optional([
                    new Type('string'),
                    new Length(['max' => 500]),
                ]),
                self::PARAM_BOOKMARKED => new Optional([
                    new Type('bool'),
                ]),
                self::PARAM_IS_READ_ONLY => new Optional([
                    new Type('bool'),
                ]),
                self::PARAM_IS_ADMINISTRATIVE => new Optional([
                    new Type('bool'),
                ]),
                self::PARAM_HIGHLIGHTS => new Optional([
                    new All([
                        new Collection([
                            self::PARAM_HIGHLIGHTED => [
                                new Type('boolean'),
                            ],
                            self::PARAM_GROUP_ID => new Optional([
                                new Type(['string', 'integer']),
                            ]),
                            self::PARAM_COLOR => new Optional([
                                new Type(['string', 'integer']),
                            ]),
                            self::PARAM_OFFSET_BEFORE => new Optional([
                                new Type(['integer']),
                            ]),
                            self::PARAM_TEXT_LENGTH => new Optional([
                                new Type(['integer']),
                            ]),
                            self::PARAM_BEFORE_WAS_SPLIT => new Optional([
                                new Type(['string', 'boolean']),
                            ]),
                            self::PARAM_AFTER_WAS_SPLIT => new Optional([
                                new Type(['string', 'boolean']),
                            ]),
                            self::PARAM_PATH => new Optional([
                                new Type(['array']),
                            ]),
                            self::PARAM_INLINE_RANGES => new Optional([
                                new All([
                                    new Collection([
                                        self::PARAM_COLOR => new Optional([
                                            new Type(['string', 'integer']),
                                        ]),
                                        self::PARAM_GROUP_ID => new Optional([
                                            new Type(['string', 'integer']),
                                        ]),
                                        self::PARAM_START_OFFSET => new Optional([
                                            new Type('integer'),
                                        ]),
                                        self::PARAM_END_OFFSET => new Optional([
                                            new Type('integer'),
                                        ]),
                                    ]),
                                ]),
                            ]),
                        ], null, null, true, true),
                    ]),
                ]),
                self::PARAM_OUTCOME_DECLARATIONS => new Optional([
                    new Count(['min' => 1]),
                    new All([
                        new Collection([
                            self::PARAM_OUTCOME_DECLARATION_VALUE => [
                                new Type('int'),
                            ],
                            self::PARAM_TASK_SCORE_ID => [
                                new NotBlank(),
                                new Type('string'),
                            ],
                            self::PARAM_QTI_IDENTIFIER => [
                                new NotBlank(),
                                new Type('string'),
                            ],
                            self::PARAM_OUTCOME_DECLARATION_ID => [
                                new NotBlank(),
                                new Type('string'),
                            ],
                        ]),
                    ]),
                ]),
            ]),
        ];
    }

    /**
     * @param array<array<string, int|string>> $parameters
     *
     * @return array<string, int>
     */
    private function prepareOutcomeDeclarationParameters(array $parameters): array
    {
        $result = [];

        foreach ($parameters as $parameter) {
            $key = sprintf(
                '%s-%s-%s',
                $parameter[self::PARAM_TASK_SCORE_ID],
                $parameter[self::PARAM_OUTCOME_DECLARATION_ID],
                $parameter[self::PARAM_QTI_IDENTIFIER]
            );

            $result[$key] = $parameter[self::PARAM_OUTCOME_DECLARATION_VALUE];
        }

        return $result;
    }
}
