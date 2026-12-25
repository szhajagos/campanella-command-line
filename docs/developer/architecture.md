# Architecture

> Status: draft, planning phase.

## Principle: everything is a command

The core of Campanella is a **command bus**. Every change to the system is expressed as a command object. The same commands are produced by:

- the command-line tool (`bin/campanella`),
- the web console in the admin area,
- the AI user, through the MCP server.

Because there is a single path for changes, every feature gets validation, permissions, logging, dry run and undo for free.

```
CLI ─────────┐
Web console ─┼──> Parser / JSON ──> Command objects ──> Permission check ──> Handler ──> Database
MCP (AI) ────┘                                                                  │
                                                                                └──> Command log (audit, undo)
```

## Command log

Each executed command is stored with:

- the user who ran it and the permission that allowed it,
- the time and the source (CLI, web console, MCP),
- the input, the result and the data needed to undo it.

The log enables audit, undo/redo, and rebuilding a site by replaying commands.

## Batches and transactions

A batch script runs inside one database transaction: either all commands succeed or none are applied. `--dry-run` executes validation and shows the planned changes without writing.

## Technology

- **PHP 8.4.** Property hooks and asymmetric visibility are useful for a clean domain model.
- **Composer** with **Symfony components** (Console, and others as needed).
- **Twig** for templates.
- **Doctrine DBAL** for database access.
- **MariaDB 11.4** as the only supported database; the tests run on MariaDB, too.
- **Doctrine Migrations** for versioned schema changes (see [ADR 0004](adr/0004-core-libraries.md)).
- **MCP:** the official PHP MCP SDK with the Streamable HTTP transport (see [AI user](ai-user.md)).

## Deployment

Campanella must run on shared hosting where the web root cannot be changed. The project root is uploaded to `public_html`, and `.htaccess` rules:

- route all requests to `public/`, with `/mcp` going to the MCP endpoint,
- return 404 or 403 for `src/`, `vendor/`, `config/`, database files, hidden files and documentation files,
- disable directory listing,
- forward the `Authorization` header to PHP,
- keep `/.well-known/` reachable (certificates and OAuth discovery).

The Docker development environment simulates this hosting, and automated tests check the rules (see [Development setup](development-setup.md)). `/mcp` is answered by the front controller, `public/index.php`, once the endpoint exists.

The names of the internal folders (`src`, `docs`, `tests` and so on) are reserved and cannot be used as page addresses at the top level.

## Main data model (first draft)

| Area | Entities |
|---|---|
| Layout | layouts, regions, columns, blocks |
| Routing | routes (URL pattern, template, content query) |
| Content | content items, revisions, sources, stories |
| Navigation | menus, menu items |
| Taxonomy | tags |
| Access | users, roles, permissions, access tokens |
| System | command log, configuration, job queue |

## Background jobs

News ingestion and other long-running work run from a job queue triggered by cron, never during a page request.

## Planned repository layout

```
campanella-command-line/
├── bin/campanella
├── src/            Core, Command, Console, Layout, Content, Routing, Auth, Mcp, Ingest
├── config/
├── database/migrations/
├── templates/
├── public/index.php
├── tests/
├── docs/
├── README.md, CHANGELOG.md, ROADMAP.md, LICENSE
└── composer.json
```
