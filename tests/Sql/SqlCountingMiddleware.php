<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Sql;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractStatementMiddleware;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement;

final class SqlCountingMiddleware implements Middleware
{
    public function wrap(Driver $driver): Driver
    {
        return new class($driver) extends AbstractDriverMiddleware {
            public function connect(array $params): Driver\Connection
            {
                $connection = parent::connect($params);

                return new class($connection) extends AbstractConnectionMiddleware {
                    public function prepare(string $sql): Statement
                    {
                        $statement = parent::prepare($sql);

                        return new class($statement, $sql) extends AbstractStatementMiddleware {
                            private string $sql;

                            public function __construct(Statement $statement, string $sql)
                            {
                                parent::__construct($statement);
                                $this->sql = $sql;
                            }

                            public function execute($params = null): Result
                            {
                                SqlQueryCollector::addQuery($this->sql);

                                return parent::execute($params);
                            }
                        };
                    }

                    public function query(string $sql): Result
                    {
                        SqlQueryCollector::addQuery($sql);

                        return parent::query($sql);
                    }

                    public function exec(string $sql): int
                    {
                        SqlQueryCollector::addQuery($sql);

                        return parent::exec($sql);
                    }
                };
            }
        };
    }
}
