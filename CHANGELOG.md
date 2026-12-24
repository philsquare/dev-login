# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-24

### Changed
- The package description now mentions Filament.
- Removed the migration notes from the README. No code changes.

## [1.0.0] - 2026-12-24

### Added
- A "Log in as …" button on the login page of every Filament panel, one for
  each email in `DEV_LOGIN_EMAIL`.
- The `dev-login::buttons` view, for login pages that aren't Filament.
- The sign-in route, registered only when `APP_ENV` is an allowed environment
  other than production and `DEV_LOGIN_EMAIL` is set. It signs in only as the
  listed emails.
