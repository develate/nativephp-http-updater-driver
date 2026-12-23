<?php

declare(strict_types=1);

namespace Develate\NativePhpHttpUpdaterDriver;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Native\Desktop\Drivers\Electron\Updater\UpdaterManager as NativeUpdaterManager;

final class HttpUpdaterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->extend('nativephp.updater', static function (NativeUpdaterManager $manager, Application $app): NativeUpdaterManager {
            // Leave an app's own updater manager in place.
            return $manager::class === NativeUpdaterManager::class ? new UpdaterManager($app) : $manager;
        });
    }
}