# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Project planning documents: README, ROADMAP, CHANGELOG and LICENSE.
- Initial developer documentation: architecture, command language and AI user concepts.
- Architecture decision records 0001–0004.
- Project skeleton with Composer, coding standard, static analysis, tests and continuous integration.
- Docker development environment that simulates shared hosting: the project root is the web root and `.htaccess` is active.
- `bin/campanella` command-line tool with `system:status` and `database:migrate` (with `--dry-run`).
- Configuration from environment variables or a `.env` file.
- MariaDB connection and versioned migrations.
- Command language with a text and a JSON form, run with `bin/campanella exec`.
- Command bus with permission check, command log, dry run (`--dry-run`), `undo` and `redo`.
- Commands `help`, `log`, `config list`, `config set` and `config reset`; the start page shows the site name and slogan.

### Changed

### Deprecated

### Removed

### Fixed

### Security

- `.htaccess` rules make only the contents of `public/` reachable from the web.
