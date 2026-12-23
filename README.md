# NativePHP HTTP Updater Driver

Use a self-hosted HTTP(S) update feed with NativePHP Desktop. This package registers Electron's `generic` provider with NativePHP's existing updater. It does not host files, upload builds, or add an update UI.

## Install

Requires PHP 8.3+ and `nativephp/desktop` 2.6 or later in the 2.x series.
Install from GitHub by adding this VCS repository in your NativePHP app:

```sh
composer config repositories.nativephp-http-updater-driver vcs https://github.com/develate/nativephp-http-updater-driver.git
composer require develate/nativephp-http-updater-driver:dev-main
```

Laravel discovers the service provider automatically. If you've disabled package discovery, register `Develate\NativePhpHttpUpdaterDriver\HttpUpdaterServiceProvider` in `bootstrap/providers.php`.

## Configure

In `config/nativephp.php`, set `updater.default` and add a `generic` entry under `updater.providers`. Keep any existing providers and the `updater.enabled` setting. The merged updater section should look like this:

```php
'updater' => [
    'enabled' => env('NATIVEPHP_UPDATER_ENABLED', true),
    'default' => env('NATIVEPHP_UPDATER_PROVIDER', 'generic'),
    'providers' => [
        // Keep your other provider definitions here.
        'generic' => [
            'driver' => 'generic',
            'url' => env('NATIVEPHP_UPDATER_URL'),
            'channel' => 'latest',
            'use_multiple_range_request' => false,
        ],
    ],
],
```

Set these values in your build environment. The URL points to a directory, not to an individual manifest. Use HTTPS for production.

```dotenv
NATIVEPHP_UPDATER_ENABLED=true
NATIVEPHP_UPDATER_PROVIDER=generic
NATIVEPHP_UPDATER_URL=https://updates.example.com/my-app/
```

`channel` defaults to `latest`. `use_multiple_range_request` defaults to `false`; leave it off unless your host supports multipart byte-range requests.

If the app already binds its own `nativephp.updater` manager, the package leaves that binding in place. Remove the binding if it only added the generic driver, or extend the package's `UpdaterManager` in your custom manager to keep both.

## Publish a build

1. Build a production installer with your usual `php artisan native:build` command.
2. Upload the generated update artifacts and any blockmaps first, then the platform's YAML manifest. Keep the filenames and paths referenced by the manifest unchanged. With the default channel, manifests may include `latest.yml`, `latest-mac.yml`, or `latest-linux.yml`, depending on the target.
3. Install an older packaged build configured for that same feed and check that it can download and install the new version.

A static HTTPS host or CDN is sufficient. The generic provider does not upload files; publish them in your release pipeline. Keep your platform's normal signing and notarization setup. The feed URL is part of the build configuration, so set it before building the app.

## Development

```sh
composer install
composer test
```

Extracted from the updater driver originally used in develate Code. Released under the [MIT license](LICENSE).