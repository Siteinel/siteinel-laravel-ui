<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Siteinel</title>
    <style @if ($nonce = \Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ $nonce }}" @endif>
        :root { --ink: #1c474a; --soft: #4b6a6c; --line: #d5e0e0; --back: #f2f6f6; --card: #fff; --act: #1c474a; --on-act: #fff; --good: #1b6b3a; --bad: #a8321a; color-scheme: light dark; }
        @media (prefers-color-scheme: dark) { :root { --ink: #e3efef; --soft: #a3bcbd; --line: #2e4a4c; --back: #0e1f20; --card: #16302f; --act: #f47922; --on-act: #1a0d02; --good: #86d8a4; --bad: #ffa48f; } }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--back); color: var(--ink); font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { max-width: 60rem; margin: 0 auto; padding: 2rem 1rem 4rem; display: grid; gap: 1.25rem; }
        h1 { margin: 0; font-size: 1.75rem; } h2 { margin: 0 0 1rem; font-size: 1.15rem; }
        section { background: var(--card); border: 1px solid var(--line); border-radius: .75rem; padding: 1.25rem; min-width: 0; }
        dl { margin: 0; display: grid; grid-template-columns: minmax(8rem, 13rem) 1fr; gap: .4rem 1rem; } dt { color: var(--soft); } dd { margin: 0; overflow-wrap: anywhere; }
        td svg { display: block; width: 100%; max-width: 9.5rem; margin-left: auto; }
        table { border-collapse: collapse; width: 100%; font-variant-numeric: tabular-nums; } th, td { text-align: right; padding: .4rem 0; border-top: 1px solid var(--line); } tr:first-child > * { border: 0; } th:first-child { text-align: left; } th { font-weight: 500; }
        label { font-weight: 600; } .help { margin: .25rem 0 .5rem; color: var(--soft); font-size: .9rem; } .field { margin-bottom: 1.25rem; } .switch { display: grid; grid-template-columns: auto 1fr; gap: 0 .65rem; } .switch input { width: 1.1rem; height: 1.1rem; margin: .2rem 0 0; } .switch .help { grid-column: 2; }
        textarea, input[type=text] { width: 100%; font: .95rem/1.5 ui-monospace, Menlo, Consolas, monospace; color: inherit; background: var(--back); border: 1px solid var(--line); border-radius: .5rem; padding: .6rem .75rem; }
        button { font: inherit; font-weight: 600; min-height: 2.75rem; padding: .5rem 1.1rem; border-radius: .5rem; border: 1px solid var(--act); background: var(--act); color: var(--on-act); cursor: pointer; } button.plain { background: none; color: inherit; border-color: var(--line); }
        fieldset { border: 0; padding: 0; min-width: 0; } legend { font-weight: 600; padding: 0; } .countries { display: grid; grid-template-columns: repeat(auto-fill, minmax(13rem, 1fr)); gap: .35rem 1rem; max-height: 16rem; overflow: auto; border: 1px solid var(--line); border-radius: .5rem; padding: .6rem .75rem; } .countries label { font-weight: 400; }
        :focus-visible { outline: 3px solid #f47922; outline-offset: 2px; } a { color: inherit; } .row { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; margin-top: 1rem; } .row input { flex: 1 1 14rem; width: auto; }
        .note { margin: 0; border-radius: .5rem; padding: .75rem 1rem; border: 1px solid currentColor; } .done { color: var(--good); } .error { color: var(--bad); } pre { margin: 0; overflow: auto; } pre.copy { max-height: 20rem; white-space: pre-wrap; user-select: all; background: var(--back); border: 1px solid var(--line); border-radius: .5rem; padding: .6rem .75rem; } .scroll { overflow-x: auto; } .blocks :is(th, td) { text-align: left; padding-right: 1rem; vertical-align: top; } .links { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; padding: 0; list-style: none; } form { margin: 0; } form.row { margin-top: 1rem; }
        @media (max-width: 30rem) { dl { grid-template-columns: 1fr; gap: 0; } dd { margin-bottom: .6rem; } }
    </style>
</head>
<body>
<main>
    <h1>Siteinel</h1>

    @if (session('siteinel.done')) <p class="note done" role="status">{{ session('siteinel.done') }}</p> @endif
    @if (session('siteinel.error')) <p class="note error" role="alert">{{ session('siteinel.error') }}</p> @endif
    @foreach ($errors->all() as $message) <p class="note error" role="alert">{{ $message }}</p> @endforeach

    @if ($attention !== [])
        <section aria-labelledby="attention">
            <h2 id="attention">{{ __('Needs attention') }}</h2>
            <ul>@foreach ($attention as $text)<li>{{ $text }}</li>@endforeach</ul>
        </section>
    @endif

    <section aria-labelledby="status">
        <h2 id="status">{{ __('Status') }}</h2>
        <dl>@foreach ($rows as $label => $value)<dt>{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach</dl>
        @if ($connected)
            <div class="row">
                <form method="post" action="{{ route('siteinel-ui.refresh') }}">@csrf <button class="plain">{{ __('Update now') }}</button></form>
                @if ($paid)<form method="post" action="{{ route('siteinel-ui.test-push') }}">@csrf <button class="plain">{{ __('Send a test push') }}</button></form>@endif
            </div>
        @endif
    </section>

    <section aria-labelledby="visits">
        <h2 id="visits">{{ __('AI visits') }}</h2>
        <table>
            <tr><td></td>@foreach ($activity as $period => $counts)<th scope="col">{{ __(':days days', ['days' => $period]) }}</th>@endforeach<th scope="col">{{ __('Per day') }}</th></tr>
            @foreach (['blocked' => __('Blocked'), 'challenged' => __('Got a captcha'), 'suspected' => __('Suspected')] as $kind => $label)
                <tr><th scope="row">{{ $label }}</th>@foreach ($activity as $counts)<td>{{ number_format($counts[$kind]) }}</td>@endforeach<td>{{ \Siteinel\Laravel\VisitReport::bars(array_column($days, $kind), $label.', '.__('Per day')) }}</td></tr>
            @endforeach
        </table>
    </section>

    @if ($visits !== [])
        <section aria-labelledby="all-visits">
            <h2 id="all-visits">{{ __('What became of every request') }}</h2>
            <p class="help">{{ __('Each request is counted once, so the numbers add up to the total.') }}</p>
            <table>
                <tr><td></td>@foreach ($visits as $period => $data)<th scope="col">{{ $period }}</th>@endforeach</tr>
                @foreach ($outcomes as $outcome => $label)
                    <tr><th scope="row">{{ $label }}</th>@foreach ($visits as $data)<td>{{ number_format($data['counts'][$outcome]) }}</td>@endforeach</tr>
                @endforeach
                <tr><th scope="row">{{ __('All requests') }}</th>@foreach ($visits as $data)<td><strong>{{ number_format($data['total']) }}</strong></td>@endforeach</tr>
            </table>
        </section>
    @endif

    <section aria-labelledby="blocks">
        <h2 id="blocks">{{ __('Blocked after five wrong captchas') }}</h2>
        @if ($blocks === [])
            <p class="help">{{ __('Nobody in the last seven days.') }}</p>
        @else
            <p class="help">{{ __('Is it a person who is bad at captchas? Reset the address, and it is treated like any other again.') }}</p>
            <div class="scroll">
                <table class="blocks">
                    <tr><th scope="col">{{ __('IP address') }}</th><th scope="col">{{ __('User agent') }}</th><th scope="col">{{ __('Page') }}</th><th scope="col">{{ __('Until') }}</th><td></td></tr>
                    @foreach ($blocks as $block)
                        <tr>
                            <th scope="row">{{ $block['ip'] }}</th><td>{{ $block['agent'] }}</td><td>{{ $block['path'] }}</td>
                            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($block['until'])->isoFormat('lll') }} @unless ($block['active']) ({{ __('over') }}) @endunless</td>
                            <td>@if ($block['active'])<form method="post" action="{{ route('siteinel-ui.reset-address') }}">@csrf <input type="hidden" name="ip" value="{{ $block['ip'] }}"><button class="plain">{{ __('Reset') }}</button></form>@endif</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </section>

    <section aria-labelledby="protection">
        <h2 id="protection">{{ __('Protection') }}</h2>
        <form method="post" action="{{ route('siteinel-ui.settings') }}">
            @csrf
            @foreach ($paths as $name => $text)
                <div class="field">
                    <label for="{{ $name }}">{{ $text['label'] }}</label>
                    <p class="help" id="{{ $name }}-help">{{ $text['help'] }}</p>
                    <textarea id="{{ $name }}" name="{{ $name }}" rows="4" spellcheck="false" aria-describedby="{{ $name }}-help">{{ old($name, implode("\n", $settings[$name])) }}</textarea>
                </div>
            @endforeach
            @foreach ($texts as $name => $text)
                <div class="field">
                    <label for="{{ $name }}">{{ $text['label'] }}</label>
                    <p class="help" id="{{ $name }}-help">{{ $text['help'] }}</p>
                    @if ($text['lines'] === 1)
                        <input type="text" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $settings[$name]) }}" spellcheck="false" aria-describedby="{{ $name }}-help">
                    @else
                        <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $text['lines'] }}" aria-describedby="{{ $name }}-help">{{ old($name, $settings[$name]) }}</textarea>
                    @endif
                </div>
            @endforeach
            @foreach ($switches as $name => $text)
                <div class="field switch">
                    <input type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" aria-describedby="{{ $name }}-help" @checked($settings[$name])>
                    <label for="{{ $name }}">{{ $text['label'] }}</label>
                    <p class="help" id="{{ $name }}-help">{{ $text['help'] }}</p>
                </div>
            @endforeach
            <fieldset class="field">
                <legend>{{ $countryText['label'] }} @if ($settings['blocked_countries'] !== []) ({{ count($settings['blocked_countries']) }}) @endif</legend>
                <p class="help">{{ $countryText['help'] }} @unless ($hasCountryFile) {{ $countryText['without_file'] }} @endunless</p>
                <div class="countries" tabindex="0" role="group" aria-label="{{ $countryText['label'] }}">
                    @foreach ($countries as $code => $name)
                        <label><input type="checkbox" name="blocked_countries[]" value="{{ $code }}" @checked(in_array($code, $settings['blocked_countries'], true))> {{ $name }}</label>
                    @endforeach
                </div>
                <p class="help"><a href="{{ $countryText['credit_url'] }}" target="_blank" rel="noopener">{{ $countryText['credit'] }}</a></p>
            </fieldset>
            <button>{{ __('Save settings') }}</button>
        </form>
        @if ($robotsLines !== '')
            <div class="row"><p class="help">{{ __('Add these lines to public/robots.txt, so that well-behaved crawlers stay away from the decoys:') }}</p></div>
            <pre>{{ $robotsLines }}</pre>
        @endif
    </section>

    <section aria-labelledby="preview">
        <h2 id="preview">{{ __('See what a suspected visitor sees') }}</h2>
        <p class="help">{{ __('Nothing is recorded, and your own access does not change.') }}</p>
        <div class="row"><a href="{{ route('siteinel-ui.preview', 'captcha') }}" target="_blank" rel="noopener">{{ __('Captcha (opens in a new tab)') }}</a> <a href="{{ route('siteinel-ui.preview', 'block') }}" target="_blank" rel="noopener">{{ __('403 Forbidden (opens in a new tab)') }}</a></div>
    </section>

    <section aria-labelledby="account">
        <h2 id="account">{{ __('Siteinel account') }}</h2>
        <form method="post" action="{{ route('siteinel-ui.connect') }}">
            @csrf
            <label for="code">{{ $connected ? __('New setup code') : __('Setup code') }}</label>
            <p class="help" id="code-help">{{ __('From your Siteinel account, under Domains, for :domain. Such as BCDF-2345.', ['domain' => $domain]) }} @unless ($connected){{ __('Siteinel works without an account, with the list that comes with the package.') }}@endunless</p>
            <div class="row"><input type="text" id="code" name="code" autocomplete="off" required aria-describedby="code-help"> <button>{{ $connected ? __('Reconnect') : __('Connect') }}</button></div>
        </form>
        @if ($connected)
            <form method="post" action="{{ route('siteinel-ui.disconnect') }}" class="row">@csrf <button class="plain">{{ __('Disconnect') }}</button></form>
        @endif
    </section>

    @foreach ($help as $part)
        <section aria-labelledby="help-{{ $part['id'] }}">
            <h2 id="help-{{ $part['id'] }}">{{ $part['title'] }}</h2>
            @foreach ($part['text'] as $text)<p>{{ $text }}</p>@endforeach
            @if ($part['steps'] !== [])<ol>@foreach ($part['steps'] as $step)<li>{{ $step }}</li>@endforeach</ol>@endif
            @foreach ($part['copies'] as $copy)
                <p class="help" id="copy-{{ $part['id'] }}-{{ $loop->index }}">{{ $copy['label'] }}</p>
                <pre class="copy" tabindex="0" role="region" aria-labelledby="copy-{{ $part['id'] }}-{{ $loop->index }}">{{ $copy['text'] }}</pre>
            @endforeach
            @if ($part['links'] !== [])<ul class="links">@foreach ($part['links'] as $link)<li><a href="{{ $link['url'] }}" @unless (str_starts_with($link['url'], 'mailto:')) target="_blank" rel="noopener" @endunless>{{ $link['label'] }}</a></li>@endforeach</ul>@endif
        </section>
    @endforeach
</main>
</body>
</html>
