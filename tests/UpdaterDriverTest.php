<?php

declare(strict_types=1);

namespace Develate\NativePhpHttpUpdaterDriver\Tests;

use Develate\NativePhpHttpUpdaterDriver\GenericUpdaterProvider;
use Develate\NativePhpHttpUpdaterDriver\HttpUpdaterServiceProvider;
use Develate\NativePhpHttpUpdaterDriver\UpdaterManager;
use InvalidArgumentException;
use Native\Desktop\Builder\Builder;
use Native\Desktop\Drivers\Electron\Commands\BuildCommand;
use Native\Desktop\Drivers\Electron\Facades\Updater;
use Native\Desktop\Drivers\Electron\Updater\GitHubProvider;
use Native\Desktop\Drivers\Electron\Updater\UpdaterManager as NativeUpdaterManager;
use Native\Desktop\NativeServiceProvider;
use Orchestra\Testbench\TestCase;
use ReflectionMethod;

final class UpdaterDriverTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [NativeServiceProvider::class, HttpUpdaterServiceProvider::class];
    }

    public function test_nativephp_build_receives_the_generic_feed_options(): void
    {
        $this->configureGeneric([
            'url' => 'https://updates.example.test/releases/',
            'channel' => 'beta',
            'use_multiple_range_request' => true,
        ]);

        self::assertInstanceOf(UpdaterManager::class, app('nativephp.updater'));
        self::assertInstanceOf(GenericUpdaterProvider::class, Updater::provider());

        $builder = $this->createStub(Builder::class);
        $builder->method('sourcePath')->willReturn('/example/source');
        $builder->method('phpBinaryPath')->willReturn('/example/php');

        $method = new ReflectionMethod(BuildCommand::class, 'getEnvironmentVariables');
        $environment = $method->invoke(new BuildCommand($builder));

        self::assertSame([
            'provider' => 'generic',
            'url' => 'https://updates.example.test/releases',
            'channel' => 'beta',
            'useMultipleRangeRequest' => true,
        ], json_decode($environment['NATIVEPHP_UPDATER_CONFIG'], true, flags: JSON_THROW_ON_ERROR));
        self::assertSame(['NATIVEPHP_UPDATER_ENABLED' => 'true'], Updater::environmentVariables());
    }

    public function test_generic_defaults_and_disabled_updater_flag(): void
    {
        $this->configureGeneric(['url' => 'http://localhost:9000/releases']);
        config(['nativephp.updater.enabled' => false]);

        self::assertSame([
            'provider' => 'generic',
            'url' => 'http://localhost:9000/releases',
            'channel' => 'latest',
            'useMultipleRangeRequest' => false,
        ], Updater::builderOptions());
        self::assertSame(['NATIVEPHP_UPDATER_ENABLED' => 'false'], Updater::environmentVariables());
    }

    public function test_missing_feed_url_is_rejected(): void
    {
        $this->configureGeneric(['url' => null]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The NativePHP generic updater requires a valid HTTP(S) feed URL.');
        Updater::builderOptions();
    }

    public function test_non_http_feed_url_is_rejected(): void
    {
        $this->configureGeneric(['url' => 'ftp://updates.example.test/releases']);

        $this->expectException(InvalidArgumentException::class);
        Updater::builderOptions();
    }

    public function test_the_default_provider_is_not_changed(): void
    {
        config([
            'nativephp.updater.default' => 'github',
            'nativephp.updater.providers.github' => ['driver' => 'github'],
        ]);

        self::assertInstanceOf(GitHubProvider::class, Updater::provider());
    }

    public function test_a_custom_manager_binding_is_not_overridden(): void
    {
        $custom = new class($this->app) extends NativeUpdaterManager {};
        $this->app->singleton('nativephp.updater', static fn () => $custom);

        self::assertSame($custom, $this->app->make('nativephp.updater'));
    }

    private function configureGeneric(array $provider): void
    {
        config([
            'nativephp.updater.enabled' => true,
            'nativephp.updater.default' => 'generic',
            'nativephp.updater.providers.generic' => ['driver' => 'generic', ...$provider],
        ]);
    }
}