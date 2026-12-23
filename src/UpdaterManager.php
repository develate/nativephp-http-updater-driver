<?php

declare(strict_types=1);

namespace Develate\NativePhpHttpUpdaterDriver;

use Native\Desktop\Drivers\Electron\Updater\Contracts\Updater;
use Native\Desktop\Drivers\Electron\Updater\UpdaterManager as NativeUpdaterManager;

class UpdaterManager extends NativeUpdaterManager
{
    /** @param array{url?: string|null, channel?: string, use_multiple_range_request?: bool} $config */
    protected function createGenericDriver(array $config): Updater
    {
        return new GenericUpdaterProvider($config);
    }
}