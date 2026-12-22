<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Siteinel\Laravel\Help;
use Siteinel\Laravel\SettingText;
use Siteinel\Laravel\Siteinel;

$paths = ['/siteinel' => 'get', '/siteinel/settings' => 'post', '/siteinel/connect' => 'post', '/siteinel/disconnect' => 'post', '/siteinel/refresh' => 'post', '/siteinel/test-push' => 'post', '/siteinel/reset-address' => 'post', '/siteinel/preview/captcha' => 'get'];

test('nobody gets in until the owner says who may', function () use ($paths) {
    foreach ($paths as $path => $method) {
        $this->{$method}($path)->assertForbidden()->assertDontSee('siteinel_l0_token', false);
    }
    Gate::define('viewSiteinel', fn (User $user): bool => $user->getAttribute('id') === 1);
    $this->get('/siteinel')->assertForbidden();
    $this->actingAs((new User)->forceFill(['id' => 2]))->get('/siteinel')->assertForbidden();
    $this->actingAs((new User)->forceFill(['id' => 1]))->get('/siteinel')->assertOk();
});

test('the screen shows the state and every setting', function () {
    Gate::define('viewSiteinel', fn ($user = null): bool => true);
    $page = $this->get('/siteinel')->assertOk()->assertSee('came with the package')->assertSee('name="code"', false);
    $settings = array_keys(array_diff_key(app(Siteinel::class)->settings(), ['blocked_countries' => null])); // Has its own test.
    foreach ($settings as $setting) {
        $page->assertSee('name="'.$setting.'"', false);
    }
    expect(array_keys(SettingText::paths() + SettingText::texts() + SettingText::switches()))->toEqualCanonicalizing($settings);
});

test('settings are saved, and what is not ticked is off', function () {
    Gate::define('viewSiteinel', fn ($user = null): bool => true);
    $this->post('/siteinel/settings', ['ai_disallowed_paths' => "/members/\r\nshop\r\n", 'ai_allowed_paths' => '', 'decoys' => '1', 'llms_txt' => "# Shop\r\n\r\n> Lamps", 'mcp_path' => 'mcp/site'])->assertRedirect('/siteinel');

    expect(app(Siteinel::class)->settings())->toEqual(['ai_disallowed_paths' => ['/members/', '/shop'], 'ai_allowed_paths' => [], 'block_confirmed' => false, 'block_search_engines' => false, 'behavior_check' => false, 'block_failed_captchas' => false, 'blocked_page' => false, 'blocked_countries' => [], 'decoys' => true, 'llms_txt' => "# Shop\n\n> Lamps", 'mcp_path' => '/mcp/site']);
    $this->get('/siteinel')->assertSee('Settings saved.')->assertSee('Disallow: /openapi.json');
});

test('a rule cannot put code on the page', function () {
    Gate::define('viewSiteinel', fn ($user = null): bool => true);
    $this->post('/siteinel/settings', ['ai_disallowed_paths' => '/</textarea><script>alert(1)</script>']);
    $this->get('/siteinel')->assertOk()->assertDontSee('<script>alert(1)', false);
});

test('connecting says what went wrong', function () {
    Gate::define('viewSiteinel', fn ($user = null): bool => true);
    Http::fake(['*' => Http::response(['error' => 'handshake_failed', 'message' => 'This code has expired.'], 422)]);
    $this->followingRedirects()->post('/siteinel/connect', ['code' => 'no'])->assertSee('not a setup code');
    $this->followingRedirects()->post('/siteinel/connect', ['code' => 'BCDF-2345'])->assertSee('This code has expired.');
});

test('the owner can look at the captcha, and is never locked out of the settings', function () {
    Gate::define('viewSiteinel', fn ($user = null): bool => true);
    $this->get('/siteinel/preview/captcha')->assertForbidden()->assertSee('siteinel_l0_token', false);
    $this->post('/siteinel/preview/captcha', ['siteinel_l0_token' => 'x'])->assertForbidden()->assertSee('That was not right');
    $this->get('/siteinel/preview/nothing')->assertNotFound();
    $this->get('/siteinel', ['User-Agent' => 'GPTBot/1.2'])->assertOk();
    $this->get('/elsewhere', ['User-Agent' => 'GPTBot/1.2'])->assertForbidden();
});

test('an address that was blocked for wrong captchas can be reset, and the help is there', function () {
    Gate::define('viewSiteinel', fn ($user = null): bool => true);
    $captchas = app(Siteinel::class)->failedCaptchas();
    foreach (range(1, 5) as $i) {
        $captchas->failed('8.8.8.8', '<b>Firefox</b>', '/login', now()->getTimestamp());
    }
    $this->get('/siteinel')->assertOk()->assertSee('<b>Firefox</b>')->assertSee('value="8.8.8.8"', false)->assertSee('User-agent: GPTBot')->assertSee(Help::EMAIL);
    $this->followingRedirects()->post('/siteinel/reset-address', ['ip' => 'nobody'])->assertSee('not an IP address');
    $this->followingRedirects()->post('/siteinel/reset-address', ['ip' => '8.8.8.8'])->assertSee('can visit the site again')->assertSee('Nobody in the last seven days.');
});

test('countries can be chosen on every plan, and DB-IP is credited', function () {
    Gate::define('viewSiteinel', fn ($user = null): bool => true);
    $site = app(Siteinel::class);
    $this->get('/siteinel')->assertSee('works without a CDN')->assertSee('blocked_countries[]', false)->assertSee('https://db-ip.com', false);

    $site->put(Siteinel::ACCOUNT, ['domain' => 'example.com', 'plan' => 'scout']);
    $this->post('/siteinel/settings', ['blocked_countries' => ['CN', 'XX']])->assertRedirect('/siteinel');
    $site->forgetStored();
    expect($site->settings()['blocked_countries'])->toBe(['CN']);
    $this->get('/siteinel')->assertSee('value="CN" checked', false)->assertSee('Germany')->assertDontSee('works without a CDN');

    $site->put(Siteinel::ACCOUNT, ['domain' => 'example.com', 'plan' => 'free_account']);
    $this->post('/siteinel/settings', ['blocked_countries' => ['DE']]);
    $site->forgetStored();
    expect($site->settings()['blocked_countries'])->toBe(['DE']);
});

test('the screen shows what became of every request', function () {
    Gate::define('viewSiteinel', fn ($user = null): bool => true);
    $this->get('/elsewhere', ['User-Agent' => 'GPTBot/1.2'])->assertForbidden();
    $this->get('/siteinel')->assertOk()->assertSee('What became of every request')->assertSeeInOrder(['Blocked: AI bot by name', '<td>1</td><td>1</td><td>1</td>'], false)->assertSee('<svg role="img"', false);
});
