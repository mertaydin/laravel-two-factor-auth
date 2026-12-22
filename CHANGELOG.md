## 0.2.2 - 2026-12-22

- Pin GitHub Actions to current immutable releases, including setup-php 2.41.0 and checkout v7.
- Add weekly Dependabot updates for Composer dependencies and GitHub Actions.
- Expand security CI to audit current dependencies, check PHP syntax and formatting, and run the test suite.

# Changelog

All notable changes to this project will be documented in this file.

## 0.2.1

- Fix Markdown code fences and improve the English and Turkish documentation.
- Clarify that the package is a database-agnostic TOTP toolkit and does not manage application login flows or persistence.
- Update the Composer package description and metadata.

## 0.2.0

- Remove the package-owned database table and migration requirement.
- Replace model-coupled operations with stateless TOTP and QR helpers.
- Let applications manage their own 2FA flags, secrets, and recovery codes.
- Add optional secret encryption and recovery-code helpers.
- Simplify installation: no artisan migrate required.
- Update documentation and tests.

## 0.1.0

- Add RFC 6238-compatible TOTP generation and verification.
- Encrypt authenticator secrets using Laravel application encryption.
- Generate SVG QR codes for authenticator app enrollment.
- Add one-time recovery codes stored as password hashes.
- Add the Eloquent model trait and middleware.
- Add Laravel 10, 11, 12, and 13 compatibility.
- Add PHPUnit tests and automated quality/security workflows.
