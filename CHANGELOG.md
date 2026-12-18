# Changelog

All notable changes to Fotobook. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versions: [SemVer](https://semver.org/). Newest first.

## [Unreleased]
### Fixed
- Deploys create the public storage link in a way the live host allows, so they no longer log an error each time.
### Changed
- CI runs only the test groups named in a `[test: …]` flag in the commit message or pull request title; without a flag, and on release tags, every group runs.

## [0.0.12] - 2026-12-18
### Fixed
- GDPR package v1.0.2: the retention task runs on the live host, plus consent and mail fixes.

## [0.0.11] - 2026-12-18
### Security
- The paid plan and the paying user are taken from the Stripe session, not from the return address, so a payment cannot buy a different plan or be replayed by another user.
- The free-plan picture limit is checked against the pictures really stored.
- Google Drive uploads accept only image data, never a server file path.
- Login is limited to 10 tries a minute per e-mail and address, and sign-up to 5 a minute with its own limit, so sign-ups no longer block password resets.
- Public selections accept at most the gallery's number of distinct pictures.
### Fixed
- A Stripe webhook without a signature is refused cleanly instead of causing an error.
- Google Drive access is no longer refreshed on every call, and refresh or connect failures are logged.
- Image cache failures in the browser are logged instead of hidden.
- Deploys seed the legal policies, so the legal pages exist on the live site.
### Changed
- Order lists and the dashboard load with fewer database queries.
- Coding standard: `.editorconfig`, ESLint, Stylelint (BEM) and Pint through `npm run lint`, enforced in CI.
### Removed
- Unused code, pages and npm packages.

## [0.0.10] - 2026-12-18
### Added
- GDPR through `blazingsun/laravel-gdpr`: cookie banner and consent, privacy area, versioned Terms, Privacy and Cookie policies, and data export and erasure for galleries, pictures, orders, payments and sessions. Payments are kept without the user when an account is deleted.
### Changed
- Upgraded to Laravel 13 on PHP 8.5.
- Tests are split into feature groups that can run alone, locally and in CI; a release can skip the desktop app builds.
- Licensed under PolyForm Noncommercial 1.0.0.

## [0.0.9] - 2026-12-03
### Added
- Outgoing e-mail over SMTP.
### Changed
- A release goes live only after the desktop apps are built, so the site and the apps update together.

## [0.0.8] - 2026-12-02
### Changed
- The selection e-mail shows a table of thumbnails, and the "submitted" message stays on the gallery page.

## [0.0.7] - 2026-12-02
### Added
- Selection e-mail to the photographer, a badge for new orders, and the client's device name on orders.
### Fixed
- An expired session leads to the login page, and public gallery links work again.

## [0.0.6] - 2026-12-02
### Changed
- Documentation only.

## [0.0.5] - 2026-12-02
### Added
- Desktop app downloads for Linux, Windows and macOS.
- Remove a picture from a gallery from the lightbox.
### Changed
- Upload progress survives moving to another page.

## [0.0.3] - 2026-12-02
### Changed
- Faster uploads: 800 px JPEG previews, four at a time.

## [0.0.2] - 2026-12-02
### Fixed
- The first deploy runs the database migrations before clearing caches.

## [0.0.1] - 2026-12-02
### Added
- First release: a photo selection platform where photographers share galleries with clients, collect their selections and process orders. Developed since December 2025.
- Pictures loaded from Google Drive, Stripe payments and a pricing switch.
- Admin portal and e-mail verification.
- Desktop app with a server screen.
- Release tags deploy to fotobook.blazingsun.space after the tests pass.

[Unreleased]: https://github.com/donmilorad87/fotobook/compare/v0.0.12...HEAD
[0.0.12]: https://github.com/donmilorad87/fotobook/compare/v0.0.11...v0.0.12
[0.0.11]: https://github.com/donmilorad87/fotobook/compare/v0.0.10...v0.0.11
[0.0.10]: https://github.com/donmilorad87/fotobook/compare/v0.0.9...v0.0.10
[0.0.9]: https://github.com/donmilorad87/fotobook/compare/v0.0.8...v0.0.9
[0.0.8]: https://github.com/donmilorad87/fotobook/compare/v0.0.7...v0.0.8
[0.0.7]: https://github.com/donmilorad87/fotobook/compare/v0.0.6...v0.0.7
[0.0.6]: https://github.com/donmilorad87/fotobook/compare/v0.0.5...v0.0.6
[0.0.5]: https://github.com/donmilorad87/fotobook/compare/v0.0.3...v0.0.5
[0.0.3]: https://github.com/donmilorad87/fotobook/compare/v0.0.2...v0.0.3
[0.0.2]: https://github.com/donmilorad87/fotobook/compare/v0.0.1...v0.0.2
[0.0.1]: https://github.com/donmilorad87/fotobook/releases/tag/v0.0.1
