<p align="center">
  <a href="https://larazeus.com/echoo">
    <img src="https://larazeus.com/images/lara-zeus-echoo.webp?v=1" alt="Lara Zeus Echoo" />
  </a>
</p>

<h3 align="center">A Filament audio recording component for forms, infolists, and tables.</h3>

<p align="center">
  <a href="https://demo.larazeus.com">Live Demo</a>
  ·
  <a href="https://larazeus.com/docs/echoo">Documentation</a>
  ·
  <a href="https://discord.com/channels/883083792112300104/1282746904303894579">Discord</a>
  ·
  <a href="https://github.com/lara-zeus/echoo/issues">Report Issue</a>
</p>

<p align="center">

[![Latest Version on Packagist](https://img.shields.io/packagist/v/lara-zeus/echoo.svg?style=flat-square)](https://packagist.org/packages/lara-zeus/echoo)
[![Tests](https://img.shields.io/github/actions/workflow/status/lara-zeus/echoo/run-tests.yml?label=tests&style=flat-square&branch=1.x)](https://github.com/lara-zeus/echoo/actions?query=workflow%3Arun-tests+branch%3A1.x)
[![Code Style](https://img.shields.io/github/actions/workflow/status/lara-zeus/echoo/fix-php-code-style-issues.yml?label=code-style&style=flat-square&branch=1.x)](https://github.com/lara-zeus/echoo/actions?query=workflow%3Afix-php-code-style-issues+branch%3A1.x)
[![Total Downloads](https://img.shields.io/packagist/dt/lara-zeus/echoo.svg?style=flat-square)](https://packagist.org/packages/lara-zeus/echoo)
[![Total Stars](https://img.shields.io/github/stars/lara-zeus/echoo?style=flat-square)](https://github.com/lara-zeus/echoo)
[![Plumb score](https://plumbphp.dev/badges/lara-zeus/echoo/composite.svg)](https://plumbphp.dev/lara-zeus/echoo)

</p>

<p align="center">
  <em>If you find Echoo useful, please consider giving it a star ⭐</em>
</p>

---

## Table of Contents

- [Overview](#overview)
- [Support Filament](#support-filament)
- [Features](#features)
- [Compatibility & Requirements](#compatibility--requirements)
- [Quick Start](#quick-start)
- [Testing & Quality Checks](#testing--quality-checks)
- [Support & Community](#support--community)
- [Contributing & Security](#contributing--security)
- [Credits & License](#credits--license)

---

## Overview

**Lara Zeus Echoo** is built on the [TALL stack](https://tallstack.dev/) and [Filament](https://filamentphp.com). It provides a browser-based audio recording form field along with matching infolist and table components for playing back recorded audio.

---

## Support Filament

<a href="https://github.com/sponsors/danharrin">
  <img alt="Sponsor Filament" src="https://larazeus.com/images/filament-sponsor-banner.webp" />
</a>

---

## Features

### Recording & Storage
- **Browser Audio Recording** — Record audio directly from the browser with a clean UI.
- **Native Filament Uploads** — Seamlessly store recordings using Filament's native upload handling.
- **Custom Disk & Directory** — Configure the storage disk and directory per component.

### Filament Components
- **Form Field** — `Echoo` component for recording and uploading audio.
- **Infolist Entry** — `EchooEntry` component for audio playback on view pages.
- **Table Column** — `EchooColumn` component for inline play/pause controls in tables.

---

## Compatibility & Requirements

| Echoo Version | Filament Version |
| :--- | :--- |
| `v1.x` | `v5.x` |

- **PHP**: `^8.1`

---

## Quick Start

> [!TIP]
> Want a pre-configured starter project? Check out the [Zeus Starter Kit](https://github.com/lara-zeus/zeus).

### 1. Install via Composer

```bash
composer require lara-zeus/echoo
```

### 2. Add the Component to Your Form, Infolist, or Table

Use `Echoo` in your Filament form schema:

```php
use LaraZeus\Echoo\Forms\Components\Echoo;

Echoo::make('voice_notes')
    ->disk('voices')
    ->directory('voices')
    ->required(),
```

Display recordings in an infolist or table using `EchooEntry` and `EchooColumn`:

```php
use LaraZeus\Echoo\Infolists\Components\EchooEntry;
use LaraZeus\Echoo\Tables\Columns\EchooColumn;

EchooEntry::make('voice_notes')->disk('voices');
EchooColumn::make('voice_notes')->disk('voices');
```

For configuration and customization options, see the **[Full Documentation](https://larazeus.com/docs/echoo)**.

---

## Testing & Quality Checks

To run the test suite, static analysis, and code-style checks locally:

```bash
# Run Pest test suite
composer test

# Run PHPStan / Larastan static analysis
composer analyse

# Check & format code style with Laravel Pint
composer format
```

---

## Support & Community

- **Documentation**: [larazeus.com/docs/echoo](https://larazeus.com/docs/echoo)
- **Live Demo**: [demo.larazeus.com](https://demo.larazeus.com)
- **Discord**: [Join our Discord channel](https://discord.com/channels/883083792112300104/1282746904303894579)
- **GitHub Issues**: [Open an issue](https://github.com/lara-zeus/echoo/issues)
- **Contact**: [larazeus.com/contact-us](https://larazeus.com/contact-us)

---

## Contributing & Security

- **Changelog**: See [CHANGELOG.md](CHANGELOG.md) for recent releases and changes.
- **Contributing**: See [CONTRIBUTING.md](CONTRIBUTING.md) for guidelines on submitting pull requests.
- **Security**: If you discover a security vulnerability, please email `info@larazeus.com` instead of using the public issue tracker.

---

## Credits & License

- [Lara Zeus (Ash)](https://github.com/atmonshi)
- [All Contributors](../../contributors)

Licensed under the **MIT License**. See [LICENSE.md](LICENSE.md) for details.
