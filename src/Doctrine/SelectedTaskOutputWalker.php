<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\Query\AST\ArithmeticExpression;
use Doctrine\ORM\Query\AST\ComparisonExpression;
use Doctrine\ORM\Query\AST\ConditionalExpression;
use Doctrine\ORM\Query\AST\ConditionalPrimary;
use Doctrine\ORM\Query\AST\ConditionalTerm;
use Doctrine\ORM\Query\AST\InputParameter;
use Doctrine\ORM\Query\AST\PathExpression;
use Doctrine\ORM\Query\AST\SelectExpression;
use Doctrine\ORM\Query\AST\SelectStatement;
use Doctrine\ORM\Query\AST\WhereClause;
use Doctrine\ORM\Query\Expr\Comparison;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Tools\Pagination\RowNumberOverFunction;

class SelectedTaskOutputWalker extends SqlWalker
{
    private const PARAMETER_TASK = 'task';
    private const FIELD_ID = 'id';

    public const SELECTED_TASK_HINT = 'selectedTaskOutputWalker.selectedTask';

    /**
     * @throws OptimisticLockException
     * @throws QueryException
     */
    public function walkSelectStatement(SelectStatement $AST): string
    {
        $query = $this->getQuery();

        if (!$query->hasHint(self::SELECTED_TASK_HINT)) {
            return parent::walkSelectStatement($AST);
        }

        [$selectExpressionWithCount, $alias] = $this->getSelectExpressionAndAlias($AST);
        if ($selectExpressionWithCount) {
            $AST->selectClause->selectExpressions = [$selectExpressionWithCount];
        }

        if ($alias) {
            $query->setParameter(self::PARAMETER_TASK, $query->getHint(self::SELECTED_TASK_HINT));
            $AST->whereClause = $this->getWhereConditionalExpression($AST, $alias);
        }

        return parent::walkSelectStatement($AST);
    }

    private function getSelectExpressionAndAlias(SelectStatement $AST): array
    {
        $rowNumberExpression = null;
        $alias = null;
        foreach ($AST->selectClause->selectExpressions as $selectExpression) {
            if (
                $selectExpression instanceof SelectExpression
                && $selectExpression->expression instanceof RowNumberOverFunction
            ) {
                $rowNumberExpression = $selectExpression;
            }

            $aliasFromExpression = $this->getAliasFrom($selectExpression);
            if ($aliasFromExpression) {
                $alias = $aliasFromExpression;
            }
        }

        return [$rowNumberExpression, $alias];
    }

    private function getAliasFrom($expression): ?string
    {
        if (
            !$expression instanceof SelectExpression
            || null !== $expression->fieldIdentificationVariable
        ) {
            return null;
        }

        if ($expression->expression instanceof PathExpression) {
            return $expression->expression->identificationVariable;
        }

        return is_string($expression->expression) ? $expression->expression : null;
    }

    /**
     * @throws QueryException
     */
    private function getWhereConditionalExpression(SelectStatement $AST, string $alias): WhereClause
    {
        $conditionalPrimary = $this->getConditionalPrimary($alias);
        if (null === $AST->whereClause) {
            return new WhereClause($conditionalPrimary);
        }

        if ($AST->whereClause->conditionalExpression instanceof ConditionalTerm) {
            $conditionalFactors = $AST->whereClause->conditionalExpression->conditionalFactors;

            return new WhereClause(
                new ConditionalExpression([
                    new ConditionalTerm(
                        array_merge($conditionalFactors, [$conditionalPrimary])
                    )
                ])
            );
        }

        if ($AST->whereClause->conditionalExpression instanceof ConditionalExpression) {
            $conditionalPrimaryFromExpression = new ConditionalPrimary();
            $conditionalPrimaryFromExpression->conditionalExpression = $AST->whereClause->conditionalExpression;

            return new WhereClause(
                new ConditionalExpression([
                    new ConditionalTerm(
                        [
                            $conditionalPrimaryFromExpression,
                            $conditionalPrimary
                        ]
                    )
                ])
            );
        }

        return new WhereClause(
            new ConditionalExpression([
                new ConditionalTerm([
                    $AST->whereClause->conditionalExpression,
                    $conditionalPrimary
                ])
            ])
        );
    }

    /**
     * @throws QueryException
     */
    private function getConditionalPrimary(string $alias): ConditionalPrimary
    {
        $leftPathExpression = new PathExpression(
            PathExpression::TYPE_STATE_FIELD,
            $alias,
            self::FIELD_ID
        );
        $leftPathExpression->type = PathExpression::TYPE_STATE_FIELD;
        $leftExpression = new ArithmeticExpression();
        $leftExpression->simpleArithmeticExpression = $leftPathExpression;
        $rightExpression = new ArithmeticExpression();
        $rightExpression->simpleArithmeticExpression = new InputParameter(':'.self::PARAMETER_TASK);

        $conditionalPrimary = new ConditionalPrimary();
        $conditionalPrimary->simpleConditionalExpression = new ComparisonExpression(
            $leftExpression,
            Comparison::EQ,
            $rightExpression
        );

        return $conditionalPrimary;
    }
}
