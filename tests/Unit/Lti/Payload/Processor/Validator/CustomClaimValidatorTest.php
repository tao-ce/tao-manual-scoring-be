<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Payload\Processor\Validator;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Collection\ItemCollection;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Lti\Payload\Processor\Validator\CustomClaimValidator;
use App\Repository\ItemAttemptRepository;
use App\Repository\ItemRepository;
use App\Repository\TaskRepository;
use App\Repository\TestAttemptRepository;
use App\Repository\TestRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use PHPUnit\Framework\TestCase;

final class CustomClaimValidatorTest extends TestCase
{
    private ItemRepository $itemRepositoryMock;
    private TestRepository $testRepositoryMock;
    private ItemAttemptRepository $itemAttemptRepositoryMock;
    private TestAttemptRepository $testAttemptRepositoryMock;

    private TaskRepository $taskRepositoryMock;
    private CustomClaimValidator $customClaimValidator;
    private ?int $allowedMaximumNumberOfTasks = null;

    protected function setUp(): void
    {
        $this->itemRepositoryMock = $this->createMock(ItemRepository::class);
        $this->testRepositoryMock = $this->createMock(TestRepository::class);
        $this->itemAttemptRepositoryMock = $this->createMock(ItemAttemptRepository::class);
        $this->testAttemptRepositoryMock = $this->createMock(TestAttemptRepository::class);
        $this->taskRepositoryMock = $this->createMock(TaskRepository::class);
        $this->allowedMaximumNumberOfTasks = 100;

        $this->customClaimValidator = new CustomClaimValidator(
            $this->itemRepositoryMock,
            $this->testRepositoryMock,
            $this->itemAttemptRepositoryMock,
            $this->testAttemptRepositoryMock,
            $this->taskRepositoryMock,
            $this->allowedMaximumNumberOfTasks
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     * @dataProvider providerCustomClaimException
     */
    public function testCustomClaimThrowException(array $customClaim, string $exceptionMessage): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage($exceptionMessage);

        if (isset($customClaim['deliveryIds']) && isset($customClaim['testTakerIds'])) {
            $deliveryIdsFiltered = array_filter($customClaim['deliveryIds'], function ($item) { return !str_contains($item, 'no-found'); });
            $takerIdsFiltered = array_filter($customClaim['testTakerIds'], function ($item) { return !str_contains($item, 'no-found'); });
            $this->mockNotFoundItems($customClaim['deliveryIds'], $customClaim['testTakerIds'], $deliveryIdsFiltered, $takerIdsFiltered);
        }

        if (isset($customClaim['deliveryIds']) && is_array($customClaim['deliveryIds'])) {
            $filteredArray = array_filter($customClaim['deliveryIds'], function($item) {
                return !str_contains($item, 'invalid');
            });
            $this->mockItemRepositoryToGetDeliveryIds($filteredArray);
        }

        $this->customClaimValidator->validate($customClaim, 'user_id');
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCustomClaimDeliveryIdsWithoutTasksAssigned(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Delivery and test taker not found');

        $this->mockNotFoundItems(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two']);

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('hasItemAttemptsForDeliveryIdsAndTestTakerIds')
            ->with(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two'])
            ->willReturn(false);

        $this->mockItemRepositoryToGetDeliveryIds(['delivery-id']);

        $this->customClaimValidator->validate(
            [
            'deliveryIds' => ['delivery-id'],
            'testTakerIds' => ['test-taker-id-one', 'test-taker-id-two']
            ], 'user_id'
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCustomClaimDeliveryExecutionIdsWithoutTasksAssigned(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Delivery execution not found');

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('hasItemAttemptsForDeliveryExecutionIds')
            ->with(['delivery-execution-id'])
            ->willReturn(false);

        $this->customClaimValidator->validate(
            [
            'deliveryExecutionIds' => ['delivery-execution-id'],
            ], 'user_id'
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCustomClaimIsReviewWithoutTasksAssigned(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Delivery execution not found');

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('hasItemAttemptsForDeliveryExecutionIds')
            ->with(['delivery-execution-id'])
            ->willReturn(false);

        $this->customClaimValidator->validate(
            [
            'deliveryExecutionIds' => ['delivery-execution-id'],
            'IsReview' => true,
            ], 'user_id'
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCustomClaimDeliveryIdsNoThrowException(): void
    {
        $this->mockItemRepositoryToGetDeliveryIds(['delivery-id']);

        $this->mockNotFoundItems(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two']);

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('hasItemAttemptsForDeliveryIdsAndTestTakerIds')
            ->with(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two'])
            ->willReturn(true);

        $this->customClaimValidator->validate(
            [
            'deliveryIds' => ['delivery-id'],
            'testTakerIds' => ['test-taker-id-one', 'test-taker-id-two']
            ], 'user_id'
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCustomClaimBreadcrumbsNoThrowException(): void
    {
        $this->mockItemRepositoryToGetDeliveryIds(['delivery-id']);

        $this->mockNotFoundItems(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two']);

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('hasItemAttemptsForDeliveryIdsAndTestTakerIds')
            ->with(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two'])
            ->willReturn(true);

        $this->customClaimValidator->validate(
            [
            'deliveryIds' => ['delivery-id'],
            'testTakerIds' => ['test-taker-id-one', 'test-taker-id-two'],
            'breadcrumbs' => [
                ['label' => 'breadcrumb-1'],
                ['label' => 'breadcrumb-2', 'href' => 'example.org'],
                ['label' => 'breadcrumb-3'],
                ['label' => 1 ],
            ]
            ], 'user_id'
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCustomClaimTestTakerNameNoThrowException(): void
    {
        $this->itemAttemptRepositoryMock
            ->expects(self::exactly(2))
            ->method('hasItemAttemptsForDeliveryIdsAndTestTakerIds')
            ->with(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two'])
            ->willReturn(true);

        $this->mockNotFoundItems(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two']);


        $this->mockItemRepositoryToGetDeliveryIds(['delivery-id']);

        $this->customClaimValidator->validate(
            [
            'deliveryIds' => ['delivery-id'],
            'testTakerIds' => ['test-taker-id-one', 'test-taker-id-two'],
            'testTakerName' => 'test-taker-name',
            ], 'user_id'
        );

        $this->customClaimValidator->validate(
            [
                'deliveryIds' => ['delivery-id'],
                'testTakerIds' => ['test-taker-id-one', 'test-taker-id-two'],
                'testTakerName' => 123456,
            ], 'user_id'
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCustomClaimHideNoteBoxNoThrowException(): void
    {
        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('hasItemAttemptsForDeliveryIdsAndTestTakerIds')
            ->with(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two'])
            ->willReturn(true);

        $this->mockNotFoundItems(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two']);

        $this->mockItemRepositoryToGetDeliveryIds(['delivery-id']);

        $this->customClaimValidator->validate(
            [
            'deliveryIds' => ['delivery-id'],
            'testTakerIds' => ['test-taker-id-one', 'test-taker-id-two'],
            'hideNoteBox' => true
            ], 'user_id'
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCustomClaimDeliveryIdsWithPresentationOrder(): void
    {
        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('hasItemAttemptsForDeliveryIdsAndTestTakerIds')
            ->with(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two'])
            ->willReturn(true);

        $this->mockNotFoundItems(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two']);

        $this->mockItemRepositoryToGetDeliveryIds(['delivery-id']);

        $this->customClaimValidator->validate(
            [
            'deliveryIds' => ['delivery-id'],
            'testTakerIds' => ['test-taker-id-one', 'test-taker-id-two'],
            'presentationOrder' => 'item'
            ], 'user_id'
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testTooManyTasksDeliveryIds(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('There are too many tasks in the request');
        $this->mockNotFoundItems(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two']);

        $this->mockItemRepositoryToGetDeliveryIds(['delivery-id']);

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('hasItemAttemptsForDeliveryIdsAndTestTakerIds')
            ->with(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two'])
            ->willReturn(true);

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('countItemAttemptsForDeliveryIdsAndTestTakerIds')
            ->with(['delivery-id'], ['test-taker-id-one', 'test-taker-id-two'])
            ->willReturn($this->allowedMaximumNumberOfTasks + 1);

        $this->customClaimValidator->validate(
            [
            'deliveryIds' => ['delivery-id'],
            'testTakerIds' => ['test-taker-id-one', 'test-taker-id-two']
            ], 'user_id'
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testTooManyTasksDeliveryExecutionIds(): void
    {
        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('There are too many tasks in the request');

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('hasItemAttemptsForDeliveryExecutionIds')
            ->with(['delivery-execution-id-one', 'delivery-execution-id-two'])
            ->willReturn(true);

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('countItemAttemptsForDeliveryExecutionIds')
            ->with(['delivery-execution-id-one', 'delivery-execution-id-two'])
            ->willReturn($this->allowedMaximumNumberOfTasks + 1);

        $this->customClaimValidator->validate(
            [
                'deliveryExecutionIds' => ['delivery-execution-id-one', 'delivery-execution-id-two']
            ], 'user_id'
        );
    }

    public function testValidateScoringCategoryClaimsWithValidScoringCategory(): void
    {
        $customClaim = [
            CustomClaimValidator::DATA_SCORING_CATEGORY => 'validCategory'
        ];

        $this->expectNotToPerformAssertions(); // No exception should be thrown
        $this->customClaimValidator->validateScoringCategoryClaims($customClaim);
    }

    public function testValidateScoringCategoryClaimsWithNonStringScoringCategory(): void
    {
        $customClaim = [
            CustomClaimValidator::DATA_SCORING_CATEGORY => 12345 // Invalid: not a string
        ];

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Invalid scoring category');
        $this->customClaimValidator->validateScoringCategoryClaims($customClaim);
    }

    public function testValidateScoringCategoryClaimsWithEmptyScoringCategory(): void
    {
        $customClaim = [
            CustomClaimValidator::DATA_SCORING_CATEGORY => '   ' // Invalid: empty after trimming
        ];

        $this->expectException(LtiPayloadProcessorException::class);
        $this->expectExceptionMessage('Invalid scoring category');
        $this->customClaimValidator->validateScoringCategoryClaims($customClaim);
    }
    public function providerCustomClaimException(): array
    {
        return [
            'without-required-parameters' => [
                [], 'Missing parameters, claim requires [deliveryExecutionIds] or [deliveryIds,testTakerIds] parameters to be present'
            ],
            'with-invalid-is-review' => [
                [
                    'deliveryExecutionIds' => ['delivery-execution-id'],
                    'isReview' => 'string'
                ],
                'Invalid `isReview` parameter'
            ],
            'with-invalid-unscored-only' => [
                [
                    'deliveryExecutionIds' => ['delivery-execution-id'],
                    'unscoredOnly' => 'string'
                ],
                'Invalid `unscoredOnly` parameter'
            ],
            'with-invalid-external-session-id' => [
                [
                    'deliveryExecutionIds' => ['delivery-execution-id'],
                    'externalSessionId' => 12345
                ],
                'Invalid `externalSessionId` parameter'
            ],
            'with-invalid-scoring-limit' => [
                [
                    'deliveryExecutionIds' => ['delivery-execution-id'],
                    'scoringLimit' => 'string'
                ],
                'Invalid `scoringLimit` parameter'
            ],
            'with-delivery_execution-ids-empty' => [
                [
                    'deliveryExecutionIds' => [],
                ],
                'Invalid delivery execution id'
            ],
            'without-delivery-ids' => [
                [
                    'testTakerIds' => ['tt-id'],
                ],
                'Missing parameters, claim requires [deliveryExecutionIds] or [deliveryIds,testTakerIds] parameters to be present'
            ],
            'without-test-taker-ids' => [
                [
                    'deliveryIds' => ['delivery-id'],
                ],
                'Missing parameters, claim requires [deliveryExecutionIds] or [deliveryIds,testTakerIds] parameters to be present'
            ],
            'with-delivery-ids-empty' => [
                [
                    'deliveryIds' => ['delivery-id', ''],
                    'testTakerIds' => ['tt-id']
                ],
                LtiPayloadProcessorException::EMPTY_DELIVERY_IDS_TEXT,
            ],
            'with-test-taker-ids-empty' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => [''],
                ],
                LtiPayloadProcessorException::EMPTY_TEST_TAKER_IDS_TEXT,
            ],
            'with-delivery-ids-and-test-taker-items-empty' => [
                [
                    'deliveryIds' => [''],
                    'testTakerIds' => ['']
                ],
                LtiPayloadProcessorException::EMPTY_DELIVERY_IDS_AND_TEST_TAKER_IDS_TEXT,
            ],
            'with-delivery-ids-items-empty' => [
                [
                    'deliveryIds' => [''],
                    'testTakerIds' => ['tt-id']
                ],
                LtiPayloadProcessorException::EMPTY_DELIVERY_IDS_TEXT,
            ],
            'with-test-taker-ids-items-empty' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['']
                ],
                LtiPayloadProcessorException::EMPTY_TEST_TAKER_IDS_TEXT,
            ],
            'with-at-least-one-invalid-delivery-id' =>[
                [
                    'deliveryIds' => ['invalid-delivery-id', 'one-delivery-id-found'],
                    'testTakerIds' => ['tt-id']
                ],
                'Invalid delivery id'
            ],
            'with-wrong-presentation-order' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    'presentationOrder' => 'task'
                ],
                'Invalid `presentationOrder` parameter'
            ],
            'with-wrong-breadcrumbs' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    'breadcrumbs' => 'breadcrumbs'
                ],
                'Invalid `breadcrumbs` parameter'
            ],
            'with-wrong-breadcrumbs-missing-label' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    'breadcrumbs' => [['href' => 'www']]
                ],
                'Invalid `breadcrumbs` parameter'
            ],
            'with-wrong-breadcrumbs-empty-label' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    'breadcrumbs' => [['label' => '']]
                ],
                'Invalid `breadcrumbs` parameter'
            ],
            'with-wrong-breadcrumbs-wrong-label' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    'breadcrumbs' => [['label' => true]]
                ],
                'Invalid `breadcrumbs` parameter'
            ],
            'with-wrong-breadcrumbs-wrong-href' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    'breadcrumbs' => [['label' => true, 'href' => false]]
                ],
                'Invalid `breadcrumbs` parameter'
            ],
            'with-wrong-breadcrumbs-empty-href' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    'breadcrumbs' => [['label' => true, 'href' => '']]
                ],
                'Invalid `breadcrumbs` parameter'
            ],
            'with-wrong-test-taker-id' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    'testTakerName' => false
                ],
                'Delivery and test taker not found'
            ],
            'with-wrong-hide-note-box' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    'hideNoteBox' => 'string'
                ],
                'Invalid `hideNoteBox` parameter'
            ],
            'with-wrong-scorer-strategy' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    CustomClaimValidator::DATA_SCORING_STRATEGY => false
                ],
                'Invalid parameter, claim requires [%s] must not be empty and, type [%s].'
            ],
            'with-wrong-scoring-mode' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    CustomClaimValidator::DATA_SCORING_MODE => false
                ],
                'Invalid parameter, claim requires [%s] must not be empty and, type [%s].'
            ],
            'with-correct-scorer-strategy-but-not-scorer-strategy-settings' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    CustomClaimValidator::DATA_SCORING_STRATEGY => 'test-scorer-strategy',
                ],
                'Missing parameter, claim requires [%s] parameter to be present.'
            ],
            'with-wrong-scorer-strategy-settings' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    CustomClaimValidator::DATA_SCORING_STRATEGY_SETTINGS => 123
                ],
                'Invalid parameter, claim requires [%s] must not be empty and, type [%s].'
            ],
            'with-correct-scorer-strategy-settings-but-not-scorer-strategy' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    CustomClaimValidator::DATA_SCORING_STRATEGY_SETTINGS => ['test-scorer-strategy'],
                ],
                'Missing parameter, claim requires [%s] parameter to be present.'
            ],
            'with-wrong-is-read-only-mode-type' => [
                [
                    'deliveryIds' => ['delivery-id'],
                    'testTakerIds' => ['test-taker-id'],
                    CustomClaimValidator::DATA_IS_READ_ONLY => 123,
                ],
                sprintf('Invalid `%s` parameter', CustomClaimValidator::DATA_IS_READ_ONLY)
            ],
        ];
    }

    private function mockNotFoundItems(
        array $deliveryIds,
        array $testTakerIds,
        ?array $expectedDeliveryIds = null,
        ?array $expectedTestTakerIds = null
    ): void {
        if (in_array('one-delivery-id-found', $deliveryIds)) {
            $this->mockItemRepositoryToGetDeliveryIdsWithOneInvalidDeliveryId($deliveryIds, [$deliveryIds[0]]);
        } else {
            $this->mockItemRepositoryToGetDeliveryIds($deliveryIds, $expectedDeliveryIds);
        }

        $itemAttemptCollection = $this
            ->createPartialMock(ItemAttemptCollection::class, ['getTestTakerIds']);

        $itemAttemptCollection
            ->expects(self::any())
            ->method('getTestTakerIds')
            ->willReturn($expectedTestTakerIds ?? $testTakerIds);

        $this->itemAttemptRepositoryMock
            ->expects(self::any())
            ->method('findAllByTaoTestTakerIds')
            ->with($testTakerIds)
            ->willReturn($itemAttemptCollection);
    }

    private function mockItemRepositoryToGetDeliveryIds(array $deliveryIds, ?array $expectedDeliveryIds = null): void
    {
        if (in_array('one-delivery-id-found', $deliveryIds)) {
            return;
        }

        $itemCollection = $this
            ->createPartialMock(ItemCollection::class, ['getTaoDeliveryIds']);

        $itemCollection
            ->expects(self::any())
            ->method('getTaoDeliveryIds')
            ->willReturn($expectedDeliveryIds ?? $deliveryIds);

        $this->itemRepositoryMock
            ->expects(self::any())
            ->method('findAllByTaoDeliveryIds')
            ->with($deliveryIds)
            ->willReturn($itemCollection);
    }

    private function mockItemRepositoryToGetDeliveryIdsWithOneInvalidDeliveryId(array $deliveryIds, array $deliveryIdsDiff): void
    {
        $itemCollection = $this
            ->createPartialMock(ItemCollection::class, ['getTaoDeliveryIds']);

        $itemCollection
            ->expects($this->exactly(2))
            ->method('getTaoDeliveryIds')
            ->will($this->onConsecutiveCalls($deliveryIds, $deliveryIdsDiff));

        $this->itemRepositoryMock
            ->expects($this->exactly(2))
            ->method('findAllByTaoDeliveryIds')
            ->with($deliveryIds)
            ->willReturn($itemCollection);
    }
}
