<?php
/**
 * Lightweight .env loader so credentials stay out of version control.
 */
if (!defined('YATRA_ENV_LOADED')) {
    define('YATRA_ENV_LOADED', true);
    $envFile = dirname(__DIR__) . '/.env';
    if (is_file($envFile)) {
        $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                    continue;
                }
                [$key, $val] = explode('=', $trimmed, 2);
                $key = trim($key);
                $val = trim($val);
                if (strlen($val) >= 2 && (
                    ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
                    ($val[0] === "'" && $val[strlen($val) - 1] === "'")
                )) {
                    $val = substr($val, 1, -1);
                }
                if ($key !== '' && getenv($key) === false) {
                    putenv($key . '=' . $val);
                    $_ENV[$key] = $val;
                }
            }
        }
    }
}
