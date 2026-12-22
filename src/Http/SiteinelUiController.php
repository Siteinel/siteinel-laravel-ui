<?php

namespace Siteinel\LaravelUi\Http;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View as Views;
use InvalidArgumentException;
use Siteinel\Core\Api\ApiException;
use Siteinel\Core\Country\Countries;
use Siteinel\Laravel\Help;
use Siteinel\Laravel\Preview;
use Siteinel\Laravel\SettingText;
use Siteinel\Laravel\Siteinel;
use Siteinel\Laravel\StatusReport;
use Siteinel\Laravel\Sync;
use Siteinel\Laravel\VisitReport;

final class SiteinelUiController
{
    public function __construct(private Siteinel $site, private Sync $sync) {}

    public function show(Request $request, StatusReport $report, Help $help, VisitReport $visits): View
    {
        return Views::make('siteinel-ui::dashboard', [
            'rows' => $report->rows(),
            'attention' => $report->attention($request),
            'blocks' => $this->site->failedCaptchas()->recent(Carbon::now()->getTimestamp()),
            'help' => $help->parts(),
            'activity' => [7 => $this->site->activity()->totals(7), 30 => $this->site->activity()->totals(30)],
            'days' => $this->site->activity()->days(30),
            'visits' => config('siteinel.count_visits', true) ? $visits->periods() : [],
            'outcomes' => VisitReport::names(),
            'connected' => $this->site->connected(),
            'paid' => $this->site->plan()->hasAppChallenge(),
            'domain' => $this->site->domain(),
            'settings' => $this->site->settings(),
            'paths' => SettingText::paths(),
            'texts' => SettingText::texts(),
            'switches' => SettingText::switches(),
            'countryText' => SettingText::countries(),
            'countries' => Countries::names(app()->getLocale()),
            'hasCountryFile' => $this->site->plan()->hasCountryFile(),
            'robotsLines' => $this->site->missingRobotsLines(),
        ]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $paths = $request->validate(array_map(static fn (): string => 'nullable|string|max:20000', SettingText::paths() + SettingText::texts()));
        $switches = [];
        foreach (array_keys(SettingText::switches()) as $name) {
            $switches[$name] = $request->boolean($name);
        }
        $this->site->saveSettings($paths + $switches + ['blocked_countries' => $request->input('blocked_countries', [])]);

        return $this->back(__('Settings saved.'));
    }

    public function connect(Request $request): RedirectResponse
    {
        $code = Sync::setupCode((string) $request->string('code'));
        if ($code === null) {
            return $this->back(error: __('That is not a setup code. It looks like BCDF-2345.'));
        }

        return $this->attempt(fn () => $this->sync->connect($code), __('Connected to Siteinel.'));
    }

    public function disconnect(): RedirectResponse
    {
        $this->sync->disconnect();

        return $this->back(__('Disconnected. The list that comes with the package is in use.'));
    }

    public function refresh(): RedirectResponse
    {
        $done = $this->sync->refreshAccount() && $this->sync->pullList(true) !== 'error';

        return $done ? $this->back(__('Account and list are up to date.')) : $this->back(error: __('Could not reach Siteinel. Protection goes on with the list this site has.'));
    }

    public function testPush(): RedirectResponse
    {
        return $this->attempt(fn () => $this->sync->testPush(), __('Asked Siteinel for a test push. "Last push" shows when it arrives.'));
    }

    public function resetAddress(Request $request): RedirectResponse
    {
        $ip = (string) $request->string('ip');
        try {
            $this->site->resetAddress($ip, Carbon::now()->getTimestamp());
        } catch (InvalidArgumentException) {
            return $this->back(error: __('That is not an IP address.'));
        }

        return $this->back(__(':ip can visit the site again. The next wrong captchas count from zero.', ['ip' => $ip]));
    }

    public function preview(Request $request, Preview $preview, string $kind): Response
    {
        abort_unless(in_array($kind, Preview::KINDS, true), 404);

        return $preview->respond($request, $kind);
    }

    /** @return list<string> Laravel 12 knows it by the first name, Laravel 13 by the second. */
    public static function csrfMiddleware(): array
    {
        return array_values(array_filter(['Illuminate\Foundation\Http\Middleware\ValidateCsrfToken', PreventRequestForgery::class], class_exists(...)));
    }

    /** @param  callable(): mixed  $call */
    private function attempt(callable $call, string $done): RedirectResponse
    {
        try {
            $call();
        } catch (ApiException $e) {
            return $this->back(error: $e->isUnreachable() ? __('Could not reach Siteinel. Please try again in a moment.') : $e->getMessage());
        }

        return $this->back($done);
    }

    private function back(?string $done = null, ?string $error = null): RedirectResponse
    {
        return redirect()->route('siteinel-ui.show')->with(array_filter(['siteinel.done' => $done, 'siteinel.error' => $error]));
    }
}
