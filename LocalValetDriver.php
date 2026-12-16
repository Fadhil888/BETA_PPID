<?php

class LocalValetDriver extends Valet\Drivers\BasicValetDriver
{
    public function serves(string $sitePath, string $siteName, string $uri): bool
    {
        return true;
    }

    public function isStaticFile(string $sitePath, string $siteName, string $uri): string|false
    {
        $sitePath = rtrim($sitePath, '/');
        $cleanUri = strtok($uri, '?');
        $filePath = $sitePath . $cleanUri;

        if (is_file($filePath)) {
            return $filePath;
        }

        return false;
    }

    public function frontControllerPath(string $sitePath, string $siteName, string $uri): ?string
    {
        $sitePath = rtrim($sitePath, '/');
        $cleanUri = strtok($uri, '?');
        $target = $sitePath . $cleanUri;

        if (is_file($target)) {
            return $target;
        }

        if (is_dir($target) && is_file($target . '/index.php')) {
            return $target . '/index.php';
        }

        if (is_file($target . '.php')) {
            return $target . '.php';
        }

        return $sitePath . '/index.php';
    }
}
