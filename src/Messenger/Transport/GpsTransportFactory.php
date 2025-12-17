<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Transport;

use Google\Cloud\PubSub\PubSubClient;
use PetitPress\GpsMessengerBundle\Transport\GpsConfigurationResolverInterface;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;
use Symfony\Component\Messenger\Transport\TransportFactoryInterface;
use Symfony\Component\Messenger\Transport\TransportInterface;

class GpsTransportFactory implements TransportFactoryInterface
{
    private PubSubClient $pubSubClient;
    private GpsConfigurationResolverInterface $gpsConfigurationResolver;

    public function __construct(
        PubSubClient $pubSubClient,
        GpsConfigurationResolverInterface $gpsConfigurationResolver
    ) {
        $this->pubSubClient = $pubSubClient;
        $this->gpsConfigurationResolver = $gpsConfigurationResolver;
    }

    public function createTransport(string $dsn, array $options, SerializerInterface $serializer): TransportInterface
    {
        return new GpsTransport(
            $this->pubSubClient,
            $this->gpsConfigurationResolver->resolve($dsn, $options),
            $serializer
        );
    }

    public function supports(string $dsn, array $options): bool
    {
        return str_starts_with($dsn, 'gps://');
    }
}
