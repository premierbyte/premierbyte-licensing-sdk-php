<?php

declare(strict_types=1);

namespace Premierbyte\LicensingSdk\Cache;

interface CacheInterface
{
    /**
     * Get item from cache.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Put item into cache with TTL in seconds.
     *
     * @param string $key
     * @param mixed $value
     * @param int $ttlSeconds
     * @return bool
     */
    public function set(string $key, mixed $value, int $ttlSeconds = 86400): bool;

    /**
     * Delete item from cache.
     *
     * @param string $key
     * @return bool
     */
    public function delete(string $key): bool;
}
