# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Charts and infographics (`chart …` commands): lines over time, bars, dots, timelines and large numbers. They are drawn on the server from data and always name their source.
- `charts` in `article create` and `article set`: the first chart stands above the text and beside the title in lists, the others below the text. Blocks of the type `chart` show one anywhere.
- Lists and articles show the topic of an article, and the menu marks it. A tag links to the address that shows only this tag, too.
- Topic pages have a heading, and lists without articles say so.
- News sources of the type `page` watch ordinary web pages that have no feed. They follow the `robots.txt` of the site.
- `link` in `fields` can be an address with parts of the item in it, such as `link=/news/{slug}`.
- Example script with the news of the Hungarian government and its ministries.

### Changed

- New look of the public pages, with a masthead, a large first article, own fonts and one row for the menu. The regions `header`, `highlight` and `footer` have a coloured band.
- News that names only today's date gets the time when it arrives, not midnight.

### Deprecated

### Removed

### Fixed

- The dates of feeds that write `pubdate` in lower case are read.

### Security

## [0.5.0] - 2026-12-26

### Added

- Overview as the start page of the admin area: waiting proposals, articles with their status, pages and menus. Everyone sees only what their permissions allow.
- News sources (`source …` commands): RSS and Atom feeds, JSON APIs, letters and webhooks. `bin/campanella news:fetch` fetches them from a scheduled task, `news:receive` takes letters from the mail server, and `source:key` sets keys.
- Incoming news (`news …` commands) with a search, and with the news that several sources tell shown once. The overview shows the latest ones and how the sources work.
- `sources` in `article create` and `article set` names the news or the web addresses that an article is based on. Visitors see them as links below the article.
- Articles written or changed by an AI user carry a label for visitors, in English or Hungarian. `ai=<none, assisted or generated>` lets a person change it.
- Setting `news.keep-days`: how long news is kept.
- Guide to news sources and architecture decision record 0010.

### Changed

- This version changes the database schema and has a new dependency; run `composer install` and `bin/campanella database:migrate`.
- `article …` commands from before this version cannot be undone any more.
- Addresses starting with `/hooks` are reserved for the system.
- The web console has moved from `/admin` to `/admin/console`.

### Security

- News is reduced to its visible text, and AI users get it marked as data, so that orders hidden in it are less likely to be followed.
- Keys of sources are never logged and are sent only to the host for which they were set.

## [0.4.0] - 2026-12-26

### Added

- MCP endpoint at `/mcp`, so that an AI assistant such as Claude can use the site through the command language. It has tools for reading, for a dry run and for changes.
- AI users (`ai …` commands) with three modes: every change waits for approval, changes run at once up to a number per hour, or all run at once.
- Proposals: the page `/admin/proposals` and the `proposal …` commands show what an AI user wants to change, and run or reject it.
- OAuth 2.1 sign-in, where a person connects an app to an AI user.
- Example script with an AI user and its role.
- Architecture decision record 0009.

### Changed

- This version changes the database schema; run `composer install` and `bin/campanella database:migrate`.
- `user …` commands from before this version cannot be undone any more.

### Security

- An AI user can never manage users, roles or AI users, or approve its own proposals. `user block` stops it at once.

## [0.3.0] - 2026-12-26

### Added

- Users, roles and permissions (`user …`, `role …` and `permission list` commands). The first user may do everything and cannot be blocked or removed.
- Admin area at `/admin` with sign-in, a page for changing the own password, and a web console that runs the same commands and scripts as the command line, with dry run. The console shows at once that a command is running.
- `bin/campanella user:password` sets the password of a user.
- Example script with three usual roles.
- Architecture decision record 0008.

### Changed

- This version changes the database schema; run `bin/campanella database:migrate`.
- `help` lists only the commands that the user may run.
- The command log also stores the number of the user.
- Addresses starting with `/js` are reserved for the system.

### Security

- Nobody can give more rights than they have, not even through undo, redo or scripts.
- Failed sign-ins are limited, sessions can be ended at any time, and the admin area works over HTTPS only.

## [0.2.0] - 2026-12-25

### Added

- Articles with revisions (`article …` commands). Edits stay invisible to visitors until they are published, and writing and publishing are separate permissions.
- News lists: `route bind` decides what an address shows, `list` blocks show the latest news anywhere, and the `content` block marks the place of the article or list that belongs to the address.
- Tags (`tag …`, `article tag`), tag pages, and news lists limited to a tag.
- Menus (`menu …` commands) and blocks that show them.
- Regions, columns and blocks can be moved.
- Batch scripts with variables: `bin/campanella run <file>` runs all commands in one transaction, with `--dry-run`, and `undo` reverses the script as a whole.
- Example script that builds a small news portal.
- Architecture decision record 0007.
- Settings for the time zone and the date format of the site.

### Changed

- This version changes the database schema; run `bin/campanella database:migrate`. Commands on blocks and routes that ran before it can no longer be undone.

## [0.1.0] - 2026-12-25

### Added

- Project planning documents: README, ROADMAP, CHANGELOG and LICENSE.
- Initial developer documentation: architecture, command language and AI user concepts.
- Architecture decision records 0001–0006.
- Project skeleton with Composer, coding standard, static analysis, tests and continuous integration.
- Docker development environment that simulates shared hosting: the project root is the web root and `.htaccess` is active.
- `bin/campanella` command-line tool with `system:status` and `database:migrate` (with `--dry-run`).
- Configuration from environment variables or a `.env` file.
- MariaDB connection and versioned migrations.
- Deployment guide for shared hosting with SSH; the hosting tests can also check a live site.
- Command language with a text and a JSON form, run with `bin/campanella exec`.
- Command bus with permission check, command log, dry run (`--dry-run`), `undo` and `redo`.
- Commands `help`, `log`, `config list`, `config set` and `config reset`, with settings for the name, slogan and language of the site.
- Layouts with regions, columns and blocks (`layout …` and `block …` commands).
- Routes: addresses, optionally with variables, that show a layout (`route …` commands).
- Page template based on Bootstrap 5.3 with a responsive twelve-column grid, and a status page at `/_status`.

### Fixed

- Requests refused by `.htaccess` or by a security filter of the hosting no longer reach PHP on hosting that sets its own error pages, such as cPanel.

### Security

- `.htaccess` rules make only the contents of `public/` reachable from the web.
- HTML blocks are cleaned of scripts and other unsafe parts, and pages are sent with a Content Security Policy.
