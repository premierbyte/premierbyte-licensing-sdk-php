<?php

declare(strict_types=1);

namespace Premierbyte\LicensingSdk\Cache;

class FileCache implements CacheInterface
{
    protected string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? sys_get_temp_dir() . '/premierbyte-licensing-cache';
        if (! is_dir($this->directory)) {
            @mkdir($this->directory, 0755, true);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $filePath = $this->getFilePath($key);
        if (! file_exists($filePath)) {
            return $default;
        }

        $content = @file_get_contents($filePath);
        if ($content === false) {
            return $default;
        }

        /** @var array{expires_at: int, value: mixed}|null $data */
        $data = json_decode($content, true);
        if (! is_array($data) || ! isset($data['expires_at'])) {
            return $default;
        }

        if (time() > $data['expires_at']) {
            @unlink($filePath);

            return $default;
        }

        return $data['value'] ?? $default;
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 86400): bool
    {
        $filePath = $this->getFilePath($key);
        $data = [
            'expires_at' => time() + $ttlSeconds,
            'value' => $value,
        ];

        return @file_put_contents($filePath, json_encode($data)) !== false;
    }

    public function delete(string $key): bool
    {
        $filePath = $this->getFilePath($key);
        if (file_exists($filePath)) {
            return @unlink($filePath);
        }

        return true;
    }

    protected function getFilePath(string $key): string
    {
        return $this->directory . '/' . md5($key) . '.cache';
    }
}
