# ADR 0004: Libraries of the core

- Status: accepted
- Date: 2026-12-25

## Context

The target hosting offers PHP 8.4 at most, and Campanella should stay installable there for years. The database is MariaDB 11.4.

## Decision

- Symfony components at version 7.4, the long-term support release. Newer major versions raise the PHP requirement over time.
- Doctrine DBAL for database access, without an ORM.
- Doctrine Migrations for schema changes, behind Campanella's own `database:migrate` command.
- Composer resolves packages for PHP 8.4 (`config.platform`), whichever PHP version runs Composer.
- Tests run on MariaDB, not on SQLite.

## Consequences

- Schema changes are not wrapped in a transaction, because MariaDB commits implicitly at each one. Migrations should be small, so that a failed one is easy to repair.
- Contributors need Docker, or a local MariaDB, to run the integration tests.
