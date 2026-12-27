# Changelog

Headlines: Added, Changed, Deprecated, Removed, Fixed, Security

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.4.3] - 2026-12-27

### Added

- `pnpm run build:client` script for client-only Vite builds
- `tests/Helpers.php` for auto-loaded Pest test helpers

### Changed

- Split CI into four parallel jobs (`PHP Quality`, `Frontend`, `Tests`, and `Browser Tests`)
- Switched CI coverage from Xdebug to PCOV and rotated PHPStan and Rector cache keys per run
- Enabled ESLint caching and `--concurrency auto`, and moved `ignores` to a global block so vendored `resources/js/components/ui/**` files are no longer linted (still type-checked by `svelte-check`)
- Switched Pest to `LazilyRefreshDatabase`, stubbed Vite in Unit and Feature tests, and excluded Browser tests from coverage in `composer test:all`
- Split two-factor browser tests across three files for faster parallel runs

### Fixed

- Ignored non-PHP files in the test-suffix architecture check so leftover browser screenshots do not fail unit runs

## [2.4.2] - 2026-12-26

### Changed

- Updated dependencies
- Replaced deprecated Svelte `{@const}` tags with reactive declarations
- Switched to Rector's bundled Laravel rules and removed `driftingly/rector-laravel`

### Fixed

- Pinned Playwright to 1.65.2 to keep Pest browser tests working
- Disabled parallel processing in Rector to prevent worker crashes on a cold cache

## [2.4.1] - 2026-12-08

### Changed

- Updated dependencies
- Removed the Playwright process workaround from browser tests in CI

### Removed

- The unused MailDev dependency and its Nodemailer override

## [2.4.0] - 2026-11-21

### Added

- shadcn-svelte as a dev dependency, with its Tailwind variants and utilities imported into `app.css`
- shadcn-svelte `Select.Value` component

### Changed

- Refreshed shadcn-svelte components to the latest nova style
- Scaled every border radius from `--radius` and moved theme tokens to `@theme inline`
- Lightened the dark destructive color so destructive text stays readable
- Scoped two-factor setup state to the security page, which cancels pending requests on leave
- Merged classes with Tailwind Variants instead of `clsx` and `tailwind-merge`
- Installed only the Chromium headless shell in CI
- Updated dependencies

### Removed

- `tailwindcss-animate`, `clsx`, `tailwind-merge`, and the unused Rollup binary
- The `--destructive-foreground` theme token
- Redundant `authorize()` methods from form requests

### Fixed

- Styled component states that depend on shadcn-svelte variants, including checked checkboxes, active tabs and sidebar items, and overlay animations
- Made two-factor setup and recovery codes recover from failed, late, and in-flight requests when the dialog closes or reopens
- Labeled two-factor code inputs and marked them invalid when the code is wrong
- Normalized profile emails before validation
- Preserved request methods on trailing-slash redirects

## [2.3.2] - 2026-10-17

### Changed

- Updated Composer and pnpm dependencies, including MailDev 3

### Fixed

- Made `composer ssr:stop` succeed when the SSR server is already stopped

### Security

- Updated MailDev's Nodemailer dependency to 10.1.2 to fix security vulnerabilities

## [2.3.1] - 2026-09-18

### Changed

- Synced the latest official Laravel starter kit refinements
- Enforced explicit `Model::query()` calls through Larastan
- Excluded agent configuration and vendor directories from Vite's file watcher
- Updated dependencies

### Fixed

- Cancelled pending Inertia form submissions when their components unmount
- Initialized two-factor authentication attributes on new user instances

## [2.3.0] - 2026-08-20

### Changed

- Upgraded Pest and its plugins to version 5, including the agent and PHPStan plugins
- Made Test Impact Analysis opt-in through `composer test:tia` while keeping the default test suite uncached
- Made native parameter, property, and return types the source of truth for application code, with PHPDoc reserved for contracts PHP cannot express
- Kept 100% type coverage and Larastan level 7 while removing redundant annotations that added noise and could become stale
- Moved generated Eloquent metadata outside application source
- Expanded pre-commit PHPStan analysis to cover tests
- Updated dependencies
- Refreshed README

### Removed

- Stale Rector skip rule for adding `#[Override]` attributes

## [2.2.2] - 2026-08-14

### Added

- Laravel Multiplex for tabbed `php artisan dev` process management on macOS and Linux

### Changed

- Updated dependencies

### Removed

- Redundant `composer dev:ssr` workflow now that Inertia's Vite plugin handles development SSR automatically

## [2.2.1] - 2026-08-07

### Changed

- Enabled metric-adjusted font fallbacks to reduce layout shift

### Fixed

- Vite configuration compatibility with the forthcoming native config loader
- Intermittent Pest type-coverage cache corruption in CI
- CI hangs caused by leaked Playwright server processes

## [2.2.0] - 2026-08-07

### Added

- Codex integration for Laravel Boost
- Convention inference support for project-specific agent guidance
- Monthly log rotation channel

### Changed

- Aligned registration and password reset mutations with Fortify's runtime contracts
- Marked Fortify credential payloads as sensitive
- Updated dependencies and GitHub Actions
- Synced the latest official Laravel starter kit refinements

## [2.1.1] - 2026-07-21

### Changed

- Updated dependencies
- Configured pnpm build policies for Git hooks
- Synced the latest official Laravel starter kit refinements
- Made README badges repository-aware

### Fixed

- Playwright version detection in CI after pnpm policy enforcement
- Application branding now respects the configured app name

## [2.1.0] - 2026-07-04

### Added

- Passkey authentication support
- Laravel PAO for improved development workflows
- JSON formatting for stderr logs

### Changed

- Replaced Bun with pnpm as the default package manager
- Updated the default development command to `php artisan dev`
- Refreshed dependencies across the Laravel, Inertia, Svelte, and tooling stack
- Aligned with the latest official Laravel starter kit refinements
- Refreshed shadcn-svelte primitives and polished the application UI
- Improved Svelte, Vite, and SSR tooling alignment with the official starter kit
- Normalized user names consistently across registration, profile updates, and user creation
- Tightened app form requests to reject unexpected fields
- Expanded Larastan coverage to level 7

### Fixed

- Missing login toast after two-factor authentication
- Two-factor setup confirmation feedback
- App layout overscroll background
- pnpm build script in CI
- Keyboard-submitted account deletion

## [2.0.0] - 2026-03-27

### Changed

- Laravel 13
- Inertia 3
- Persisted layouts, instant visits, and more
- Alignment with the latest official starter kits
- DX and UX improvements across the board

## [1.0.0] - 2025-02-20

### Added

- v1.0.0 release 🚀
