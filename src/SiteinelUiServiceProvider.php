<?php

namespace Siteinel\LaravelUi;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Siteinel\Laravel\Siteinel;
use Siteinel\LaravelUi\Http\Authorize;
use Siteinel\LaravelUi\Http\SiteinelUiController;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class SiteinelUiServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package->name('siteinel-ui')->hasConfigFile()->hasViews();
    }

    public function packageBooted(): void
    {
        if (! Gate::has('viewSiteinel')) {
            Gate::define('viewSiteinel', static fn (mixed $user = null): bool => app()->environment('local'));
        }
        $path = trim((string) config('siteinel-ui.path', 'siteinel'), '/');
        // The owner must reach the settings whatever they say, so the check skips them.
        Siteinel::leaveAlone($path, ...array_map(static fn (string $page): string => $path.'/'.$page, ['settings', 'connect', 'disconnect', 'refresh', 'test-push', 'reset-address', 'preview/*']));
        if ($this->app->routesAreCached()) {
            return;
        }
        Route::middleware([...(array) config('siteinel-ui.middleware', ['web']), Authorize::class])->prefix($path)->as('siteinel-ui.')->controller(SiteinelUiController::class)->group(static function (): void {
            Route::get('/', 'show')->name('show');
            Route::post('settings', 'saveSettings')->name('settings');
            Route::post('connect', 'connect')->name('connect');
            Route::post('disconnect', 'disconnect')->name('disconnect');
            Route::post('refresh', 'refresh')->name('refresh');
            Route::post('test-push', 'testPush')->name('test-push');
            Route::post('reset-address', 'resetAddress')->name('reset-address');
            // The captcha posts to it and knows no form token. It changes nothing.
            Route::match(['get', 'post'], 'preview/{kind}', 'preview')->name('preview')->withoutMiddleware(SiteinelUiController::csrfMiddleware());
        });
    }
}
