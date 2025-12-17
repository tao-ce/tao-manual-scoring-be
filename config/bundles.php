<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

return [
    Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ['all' => true],
    Symfony\Bundle\SecurityBundle\SecurityBundle::class => ['all' => true],
    Doctrine\Bundle\DoctrineBundle\DoctrineBundle::class => ['all' => true],
    Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle::class => ['all' => true],
    DAMA\DoctrineTestBundle\DAMADoctrineTestBundle::class => ['test' => true],
    Symfony\Bundle\MonologBundle\MonologBundle::class => ['all' => true],
    Doctrine\Bundle\FixturesBundle\DoctrineFixturesBundle::class => ['dev' => true, 'test' => true],
    League\FlysystemBundle\FlysystemBundle::class => ['all' => true],
    Nelmio\CorsBundle\NelmioCorsBundle::class => ['all' => true],
    Symfony\Bundle\DebugBundle\DebugBundle::class => ['dev' => true, 'test' => true],
    OAT\Bundle\HealthCheckBundle\HealthCheckBundle::class => ['all' => true],
    OAT\Bundle\CorrelationIdsBundle\CorrelationIdsBundle::class => ['all' => true],
    OAT\Bundle\Lti1p3Bundle\Lti1p3Bundle::class => ['all' => true],
    PetitPress\GpsMessengerBundle\GpsMessengerBundle::class => ['all' => true],
    OAT\Bundle\ScoringEngineBundle\ScoringEngineBundle::class => ['all' => true],
    OAT\Bundle\EnvironmentManagementClientBundle\EnvironmentManagementClientBundle::class => ['all' => true],
    OAT\Bundle\GraderMessengerBridgeBundle\GraderMessengerBridgeBundle::class => ['all' => true],
];
