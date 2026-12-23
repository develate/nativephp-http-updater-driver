<?php

declare(strict_types=1);

namespace Develate\NativePhpHttpUpdaterDriver;

use InvalidArgumentException;
use Native\Desktop\Drivers\Electron\Updater\Contracts\Updater;

final readonly class GenericUpdaterProvider implements Updater
{
    /** @param array{url?: string|null, channel?: string, use_multiple_range_request?: bool} $config */
    public function __construct(private array $config) {}

    /** @return array{NATIVEPHP_UPDATER_ENABLED: string} */
    public function environmentVariables(): array
    {
        return [
            'NATIVEPHP_UPDATER_ENABLED' => config('nativephp.updater.enabled') ? 'true' : 'false',
        ];
    }

    /** @return array{provider: string, url: string, channel: string, useMultipleRangeRequest: bool} */
    public function builderOptions(): array
    {
        $url = $this->config['url'] ?? null;

        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false
            || ! in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            throw new InvalidArgumentException('The NativePHP generic updater requires a valid HTTP(S) feed URL.');
        }

        return [
            'provider' => 'generic',
            'url' => rtrim($url, '/'),
            'channel' => $this->config['channel'] ?? 'latest',
            'useMultipleRangeRequest' => $this->config['use_multiple_range_request'] ?? false,
        ];
    }
}