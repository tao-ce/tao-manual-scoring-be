<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Generator;

class LtiLinkGeneratorRegistry
{
    private iterable $generators;

    public function __construct(iterable $generators)
    {
        $this->generators = $generators;
    }

    public function get(string $tenantType): LtiLinkGeneratorInterface
    {
        foreach ($this->generators as $factory) {
            if ($factory->isSatisfiedBy($tenantType)) {
                return $factory;
            }
        }

        throw new LtiLinkGeneratorFactoryException(
            sprintf('No links generators supporting %s defined', $tenantType)
        );
    }
}
