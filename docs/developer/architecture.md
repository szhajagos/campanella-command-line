# Architecture

> Status: the command bus, the command log, layouts, routes, articles, tags, menus, users, roles, the web console, the MCP server for AI users, the news sources and charts exist; the rest is planned.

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

- the user who ran it and the permission it needs,
- the time and the source (CLI, web console, MCP, or an approved proposal of an AI user),
- the input, the result and the data needed to undo it.

Read-only commands and dry runs are not logged. Refused attempts (missing permission) and failed commands are.

A command changes the database only through the change recorder, which stores each row as it was before and after. Undo and redo are built on these records, so commands need no undo code of their own (see [ADR 0005](adr/0005-undo-from-recorded-changes.md)).

The rules that protect user 1 and stop people from giving more rights than they have are checked on the same records (`AccessGuard`, see [ADR 0008](adr/0008-users-and-permissions.md)).

The log enables audit, undo/redo, and rebuilding a site by replaying commands.

## Adding a command

1. Implement `Campanella\Command\Command`: `definition()` describes the text form, the parameters and the permission; `execute()` does the work.
2. Write to the database only with `$context->changes`. Throw a `CommandError` for problems the user can fix.
3. Register it in `Campanella\Core\Kernel::commands()`. Parsing, validation, help, permission check, log, dry run and undo then work by themselves.

## Batches and transactions

A batch script (`bin/campanella run`) runs inside one database transaction: either all commands succeed or none are applied. `--dry-run` runs the command inside a transaction, shows the changes and rolls everything back. The log entries of a script share a script id, so that undo and redo treat them as one.

## Technology

- **PHP 8.4.** Property hooks and asymmetric visibility are useful for a clean domain model.
- **Composer** with **Symfony components** (Console, and others as needed).
- **Twig** for templates, in `templates/`. A page template is a `*.html.twig` file directly in that folder.
- **Bootstrap 5.3** (CSS only) for the look of the pages, served from `public/lib/bootstrap` (see [ADR 0006](adr/0006-bootstrap.md)). `public/css/site.css` holds the look of the public pages on top of it, with its colours at the beginning; the fonts are in `public/fonts`.
- **Symfony HtmlSanitizer** for HTML blocks. Pages are also sent with a Content Security Policy that forbids scripts, so that text from outside sources cannot run code in a visitor's browser.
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

The Docker development environment simulates this hosting, and automated tests check the rules (see [Development setup](development-setup.md)).

The front controller, `public/index.php`, asks each `Area` whether an address belongs to it: `AdminController` (`/admin`), `OAuthController` (`/oauth` and the discovery documents), `McpController` (`/mcp`) and `WebhookController` (`/hooks`). Everything else is a page of the site. The start page of the admin area only shows what is there (`Overview`), each part with the permission that its `… list` command needs; its links run a reading command in the console. Passwords, sessions, waiting proposals, the connections of apps, the keys of sources and incoming news are the only data that is changed without a recorded change. Passwords, sessions, connections and keys would give away secrets in the log; news only waits for a decision, which is a command again.

Some first segments, such as `docs`, `admin` and `mcp`, are reserved and cannot be used in routes; `PathPattern` holds the list. `/_status` shows whether the site works, with details in debug mode only.

## Main data model (first draft)

| Area | Entities |
|---|---|
| Layout | layouts, regions, columns, blocks |
| Routing | routes (URL pattern, layout, template, content query) |
| Content | articles, revisions, charts, stories |
| Navigation | menus, menu items |
| Taxonomy | tags |
| Access | users, roles, permissions, passwords, sessions |
| News | sources with their state and keys, incoming news with its state |
| AI | proposals, apps, connections and their tokens |
| System | command log, configuration |

## Background jobs

Feeds, APIs and web pages are fetched by `bin/campanella news:fetch`, which cron starts, never during a page request. `News\Fetcher` visits every source that is due, `News\Inbox` takes in what is new and finds the duplicates. Letters and webhooks go straight to the inbox. See [News sources](news-sources.md).

## Planned repository layout

```
campanella-command-line/
├── bin/campanella
├── src/            Core, Command, Console, Layout, Content, Chart, Navigation, Routing, Access, Ai, OAuth, Mcp, Http, News
├── config/
├── database/migrations/
├── templates/
├── public/index.php
├── tests/
├── docs/
├── README.md, CHANGELOG.md, ROADMAP.md, LICENSE
└── composer.json
```
