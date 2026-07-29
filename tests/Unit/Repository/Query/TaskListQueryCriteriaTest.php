<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository\Query;

use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Repository\Query\Exception\QueryCriteriaException;
use App\Repository\Query\Parameter\MixedParameter;
use App\Repository\Query\TaskListQueryCriteria;
use Doctrine\Common\Collections\Criteria;
use PHPUnit\Framework\TestCase;

final class TaskListQueryCriteriaTest extends TestCase
{
    private TaskListQueryCriteria $subject;

    protected function setUp(): void
    {
        $this->subject = new TaskListQueryCriteria('tenant-1', 'item');
    }

    /**
     * @throws QueryCriteriaException
     */
    public function testFilteringParametersCanBeSet(): void
    {
        self::assertArrayNotHasKey('status', $this->subject->getFilteringParameters());

        $this->subject->addFilteringParameter('status', 'scored');

        $filteringParameters = $this->subject->getFilteringParameters();
        /** @var MixedParameter $status */
        $status = $filteringParameters['t.status'];

        self::assertSame(['scored'], $status->getValue());
        self::assertArrayNotHasKey('i.delivery', $filteringParameters);

        $this->subject->addFilteringParameter('deliveryId', 'some-delivery-id');
        $filteringParameters = $this->subject->getFilteringParameters();
    }

    public function testItThrowsExceptionIfFilteringParameterIsNotAllowed(): void
    {
        $this->expectException(QueryCriteriaException::class);
        $this->expectExceptionMessage('"color" is not in the list of allowed parameters');

        $this->subject->addFilteringParameter('color', 'blue');
    }

    /**
     * @throws QueryCriteriaException
     */
    public function testItCanParseParameterWithMultipleValues(): void
    {
        $this->subject->addFilteringParameter('status', 'scored,unscored');

        $filteringParameters = $this->subject->getFilteringParameters();
        /** @var MixedParameter $status */
        $status = $filteringParameters['t.status'];

        self::assertSame(['scored', 'unscored'], $status->getValue());
    }

    public function testItThrowsExceptionIfBooleanFilteringParameterHasInvalidValue(): void
    {
        $this->expectException(QueryCriteriaException::class);
        $this->expectExceptionMessage('Invalid value for parameter "bookmarked": Boolean parameter value allowed to be either "true" or "false" only');

        $this->subject->addFilteringParameter('bookmarked', 'non-boolean');
    }

    /**
     * @throws QueryCriteriaException
     */
    public function testAscOrderingParameterCanBeSet(): void
    {
        self::assertEmpty($this->subject->getOrderingParameters());
        $this->subject->setOrderBy('id');
        self::assertEquals(['t.id' => Criteria::ASC], $this->subject->getOrderingParameters());
    }

    /**
     * @throws QueryCriteriaException
     */
    public function testDescOrderingParameterCanBeSet(): void
    {
        self::assertEmpty($this->subject->getOrderingParameters());
        $this->subject->setOrderBy('-deliveryId');
        self::assertEquals(['i.taoDeliveryId' => Criteria::DESC,], $this->subject->getOrderingParameters());
    }

    public function testItThrowsExceptionIfOrderingParameterIsNotAllowed(): void
    {
        $this->expectException(QueryCriteriaException::class);
        $this->expectExceptionMessage('"color" is not in the list of allowed parameters');
        $this->subject->addOrderingParameter('color');
    }

    /**
     * @throws QueryCriteriaException
     */
    public function testItCanParseMultipleOrderingParameters(): void
    {
        self::assertEmpty($this->subject->getOrderingParameters());
        $this->subject->setOrderBy('id,-deliveryId,itemId,deliveryExecutionId');
        self::assertEquals(
            [
                't.id' => Criteria::ASC,
                'i.qtiIdentifier' => Criteria::ASC,
                'i.taoDeliveryId' => Criteria::DESC,
                'ia.taoDeliveryExecutionId' => Criteria::ASC,
            ],
            $this->subject->getOrderingParameters()
        );
    }

    public function testTargetUserCanBeSet(): void
    {
        $userMock = $this->createMock(User::class);

        self::assertArrayNotHasKey('e.user', $this->subject->getFilteringParameters());

        $this->subject->setTargetUser($userMock);

        $filteringParameters = $this->subject->getFilteringParameters();
    }

    public function testLimitCanBeSet(): void
    {
        self::assertNull($this->subject->getLimit());
        $this->subject->setLimit(10);
        self::assertSame(10, $this->subject->getLimit());
    }

    public function testOffsetCanBeSet(): void
    {
        self::assertSame(0, $this->subject->getOffset());
        $this->subject->setOffset(10);
        self::assertSame(10, $this->subject->getOffset());
    }

    public function testGetSetTask(): void
    {
        self::assertNull($this->subject->getTask());
        $this->subject->setTask($taskStub = $this->createStub(Task::class));
        self::assertSame($taskStub, $this->subject->getTask());
    }
}
