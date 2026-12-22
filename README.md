# Siteinel settings screen for Laravel (beta)

> **Not released yet.** The code comes with the first release, and the commands below work from then on.

[![Tests](https://github.com/Siteinel/siteinel-laravel-ui/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/Siteinel/siteinel-laravel-ui/actions/workflows/tests.yml)
[![Release](https://img.shields.io/github/v/release/Siteinel/siteinel-laravel-ui?include_prereleases)](https://github.com/Siteinel/siteinel-laravel-ui/releases)
[![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE.txt)

Shows how [siteinel/laravel](https://github.com/Siteinel/siteinel-laravel) protects a site, and changes its settings: status, AI visits, addresses blocked after five wrong captchas, all settings, previews, the connection to your Siteinel account, and help with robots.txt, llms.txt and the sitemap. It needs no build step and no JavaScript.

## Install

```bash
composer require siteinel/laravel-ui:^0.1@beta siteinel/laravel:^0.1@beta
```

The screen is at `/siteinel`. On a local site everybody may open it, elsewhere nobody, until you say who may, in a service provider:

```php
Gate::define('viewSiteinel', fn (User $user): bool => $user->is_admin);
```

`php artisan vendor:publish --tag=siteinel-ui-config` lets you change the path and the middleware, `--tag=siteinel-ui-views` the page itself.

## Support

- Help with your site or account: [help@siteinel.app](mailto:help@siteinel.app)
- A bug or an idea: [open an issue](https://github.com/Siteinel/siteinel-laravel-ui/issues). Leave out IP addresses, keys and setup codes.
- **A security problem, or a way past the protection:** please [report it privately](https://github.com/Siteinel/siteinel-laravel-ui/security/advisories/new), or write to [help@siteinel.app](mailto:help@siteinel.app) with "Security" in the subject.

## Contribute

Make a `bug/…` or `feature/…` branch from **`dev`** in your fork, and open a pull request into `dev`. Setup and rules: [CONTRIBUTING.md](.github/CONTRIBUTING.md).

## License

[GPL-2.0-or-later](LICENSE.txt). A service by [Excellent InGenuity LLC](https://excellentingenuity.com).
