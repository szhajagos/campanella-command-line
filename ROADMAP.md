# Roadmap

This document collects the plans for Campanella command-line. Versions follow [Semantic Versioning](https://semver.org/). Plans may change; finished items move to the [CHANGELOG](CHANGELOG.md).

## Decisions so far

| Topic | Decision |
|---|---|
| Language | PHP 8.4 (the maximum available on the target hosting) |
| Database | MariaDB 11.4 |
| Dependencies | Composer, Symfony components, Twig |
| Styling | Bootstrap 5.3, served from the site itself |
| License | MIT |
| AI integration | Campanella exposes an MCP server; the AI connects as a connector. No AI API key needed. |
| Repository | https://github.com/szhajagos/campanella-command-line |
| Test hosting | https://campanella.mcpadventure.com |
| MCP stack | Official PHP MCP SDK (`mcp/sdk`), Streamable HTTP transport, PSR-7 (`nyholm/psr7`), SAPI emitter (`laminas/laminas-httphandlerrunner`) |
| AI sign-in | Own OAuth 2.1 authorization server, ported from the author's earlier MCP project |

## 0.1 — Core and command bus (done, 2026-12-25)

- [x] Project skeleton, Composer setup, coding standards, CI (tests, static analysis)
- [x] Docker development environment with a hosting simulation (project root as web root, `.htaccess` active)
- [x] Deployment to shared hosting with a fixed `public_html`: `.htaccess` blocks `src/`, `vendor/`, `config/`, database files and hidden files, and forwards the `Authorization` header to PHP
- [x] Configuration and database connection, versioned migrations
- [x] Command bus: parse, validate, execute
- [x] Command log (audit trail) with dry run and undo
- [x] `bin/campanella` CLI entry point
- [x] Layouts, regions, columns and blocks
- [x] Routes: URL patterns bound to layouts and templates

## 0.2 — Content and templates (done, 2026-12-25)

- [x] Content items (articles) with revisions
- [x] Content queries for routes and blocks (`route bind / show=latest-news limit=10`)
- [x] Templates for articles and lists
- [x] Moving and reordering blocks and regions
- [x] Menus and taxonomies (tags)
- [x] Batch scripts (`.ccl` files) with variables and comments, run as one transaction

## 0.3 — Users, roles and permissions (done, 2026-12-26)

- [x] User accounts, roles and fine-grained permissions
- [x] User #1 is protected and cannot be demoted
- [x] Web console in the admin area (same command language as the CLI)

## 0.4 — AI user via MCP

- [ ] MCP server endpoint (Streamable HTTP over HTTPS) on top of the command bus, built with the official PHP MCP SDK
- [ ] OAuth 2.1 sign-in mapped to the AI user account: discovery metadata (RFC 8414, RFC 9728), dynamic client registration (RFC 7591) and Client ID Metadata Documents, authorization code with PKCE (S256), rotating refresh tokens. Ported from the author's earlier MCP project and relicensed under MIT.
- [ ] Unauthenticated clients may connect and list tools, but every tool call returns 401, which makes the AI client start the sign-in
- [ ] Tools: run command, dry run, list and read content, list sources
- [ ] AI modes: suggest only (approval queue), limited autonomy (rate limits), full autonomy
- [ ] Hard limits: the AI cannot change its own permissions or manage users; kill switch
- [ ] Test the MCP endpoint and OAuth sign-in on the test subdomain (the same hosting already serves another PHP MCP connector built on the same stack)

## 0.5 — News ingestion and summaries

- [ ] Source channels: RSS/Atom, e-mail, APIs, webhooks
- [ ] Duplicate detection
- [ ] AI summaries with links to the original sources
- [ ] Labelling of AI-generated content (EU AI Act transparency)
- [ ] Feed content is treated as data, never as instructions (prompt injection protection)

## 0.6 — Stories, tagging and front page

- [ ] Grouping related news into stories
- [ ] Automatic tagging and menu suggestions
- [ ] Importance score with time decay; front page promotion

## 0.7 — Timelines and infographics

- [ ] Timelines generated from story items
- [ ] Infographics from structured data (JSON chart specification) rendered to SVG by a fixed chart engine

## Later / ideas

- Optional direct AI provider API adapter (for fully unattended operation)
- Scheduled AI review runs (for example hourly)
- User guide and end-user documentation in `docs/guide/` and `docs/user/`
