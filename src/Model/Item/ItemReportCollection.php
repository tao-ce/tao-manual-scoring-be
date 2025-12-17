<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model\Item;

class ItemReportCollection
{
    /** @var ItemReport[] */
    private array $itemReports = [];

    public function __construct(ItemReport ...$itemReports)
    {
        $this->add(...$itemReports);
    }

    public function add(ItemReport ...$itemReports): void
    {
        foreach ($itemReports as $itemReport) {
            $this->addItemReport($itemReport);
        }
    }

    private function addItemReport(ItemReport $itemReport): void
    {
        $itemReportKey = $this->getKey($itemReport);
        $currentItemReport = $this->itemReports[$itemReportKey] ?? null;
        if ($currentItemReport) {
            $this->itemReports[$itemReportKey] = $currentItemReport->addStatusCountFrom($itemReport);
            return;
        }

        $this->itemReports[$itemReportKey] = $itemReport;
    }

    private function getKey(ItemReport $itemReport): string
    {
        return sprintf('%s-%s', $itemReport->getTestId(), $itemReport->getItemId());
    }

    public function toArray(): array
    {
        $itemReportsToArray = [];
        foreach ($this->itemReports as $itemReport) {
            $itemReportsToArray[] = $itemReport->toArray();
        }

        return $itemReportsToArray;
    }
}
