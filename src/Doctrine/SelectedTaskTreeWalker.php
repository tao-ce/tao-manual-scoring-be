<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\ORM\Query\AST\SelectExpression;
use Doctrine\ORM\Query\AST\SelectStatement;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Tools\Pagination\RowNumberOverFunction;

/**
 * Extend the select statement with ROW_NUMBER and add it to result set mapping for further processing.
 */
class SelectedTaskTreeWalker extends SqlWalker
{
    private ResultSetMapping $resultSetMapping;

    public function __construct($query, $parserResult, array $queryComponents)
    {
        $this->resultSetMapping = $parserResult->getResultSetMapping();

        parent::__construct($query, $parserResult, $queryComponents);
    }

    public function walkSelectStatement(SelectStatement $AST): void
    {
        if (!$AST->orderByClause) {
            return;
        }

        $func = new RowNumberOverFunction('dctrn_rownum');
        $func->orderByClause = $AST->orderByClause;

        $AST->selectClause->selectExpressions[] = new SelectExpression($func, 'dctrn_rownum', false);
        $AST->orderByClause = null;

        $this->resultSetMapping->addScalarResult('dctrn_rownum', 'dctrn_rownum', 'integer');
    }
}
