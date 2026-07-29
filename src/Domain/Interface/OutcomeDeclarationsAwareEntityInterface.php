<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Domain\Interface;

use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;

interface OutcomeDeclarationsAwareEntityInterface
{
    public function getOutcomeDeclarations(): OutcomeDeclarationCollection;

    public function addOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration): self;
}
