<?php

namespace Siteinel\LaravelUi\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as Orchestra;
use Siteinel\Laravel\SiteinelServiceProvider;
use Siteinel\LaravelUi\SiteinelUiServiceProvider;

class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [SiteinelServiceProvider::class, SiteinelUiServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32)), 'app.url' => 'https://example.com', 'database.default' => 'testing', 'cache.default' => 'array', 'session.driver' => 'array']);
    }
}
