<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Redis;

use Psr\Cache\CacheItemInterface;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\ResettableInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Decorates a cache adapter and records each operation to RedisCallCollector.
 * Mimics Redis operations that would occur in production.
 */
final class RedisCountingCacheAdapter implements AdapterInterface, CacheInterface, ResettableInterface
{
    public function __construct(
        private readonly AdapterInterface $inner
    ) {
    }

    public function get(string $key, callable $callback, ?float $beta = null, ?array &$metadata = null): mixed
    {
        if (!$this->inner instanceof CacheInterface) {
            throw new \BadMethodCallException(
                sprintf(
                    'Cannot call get(): inner adapter does not implement %s.',
                    CacheInterface::class
                )
            );
        }

        RedisCallCollector::addCall('get', $key);

        return $this->inner->get($key, $callback, $beta, $metadata);
    }

    public function getItem(mixed $key): \Symfony\Component\Cache\CacheItem
    {
        RedisCallCollector::addCall('getItem', is_string($key) ? $key : null);

        return $this->inner->getItem($key);
    }

    public function getItems(array $keys = []): iterable
    {
        RedisCallCollector::addCall('getItems', count($keys) > 0 ? implode(',', array_map('strval', $keys)) : null);

        return $this->inner->getItems($keys);
    }

    public function hasItem(mixed $key): bool
    {
        RedisCallCollector::addCall('hasItem', is_string($key) ? $key : null);

        return $this->inner->hasItem($key);
    }

    public function deleteItem(mixed $key): bool
    {
        RedisCallCollector::addCall('deleteItem', is_string($key) ? $key : null);

        return $this->inner->deleteItem($key);
    }

    public function deleteItems(array $keys): bool
    {
        RedisCallCollector::addCall('deleteItems', implode(',', array_map('strval', $keys)));

        return $this->inner->deleteItems($keys);
    }

    public function save(CacheItemInterface $item): bool
    {
        RedisCallCollector::addCall('save', $item->getKey());

        return $this->inner->save($item);
    }

    public function saveDeferred(CacheItemInterface $item): bool
    {
        RedisCallCollector::addCall('saveDeferred', $item->getKey());

        return $this->inner->saveDeferred($item);
    }

    public function commit(): bool
    {
        RedisCallCollector::addCall('commit', null);

        return $this->inner->commit();
    }

    public function clear(string $prefix = ''): bool
    {
        RedisCallCollector::addCall('clear', $prefix !== '' ? $prefix : null);

        return $this->inner->clear($prefix);
    }

    public function delete(string $key): bool
    {
        RedisCallCollector::addCall('delete', $key);

        return $this->inner->deleteItem($key);
    }

    public function reset(): void
    {
        if ($this->inner instanceof ResettableInterface) {
            $this->inner->reset();
        }
    }
}
