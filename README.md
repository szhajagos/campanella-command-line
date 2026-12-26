# Campanella command-line

**Campanella command-line** is a PHP content management system for building news portals, controlled through a command language instead of click-heavy admin screens.

Every change to a site — adding a column to a layout region, placing a block, creating a URL route, publishing an article — is a **command**. Commands can be issued one at a time or as a batch script, they are validated, logged, and can be previewed with a dry run or undone.

A built-in **AI user** can sign in to the system like any other user. Depending on the permissions granted by the administrator, and with approval if they want it, it can write and publish content, tag related stories, build menus, promote important news to the front page, and create timelines or infographics.

> **Status:** version 0.5, not usable as a complete CMS yet. The command bus with its log, dry run and undo, layouts, blocks and routes work; so do articles with revisions, news lists, tags, menus, batch scripts, users, roles, permissions and the web console. An AI assistant can connect as an [AI user](docs/developer/ai-user.md). [News sources](docs/developer/news-sources.md) bring in news from feeds, APIs, web pages, mail and webhooks, and articles name their sources. Grouping news into stories is next. See [ROADMAP.md](ROADMAP.md).

## Key ideas

- **Everything is a command.** The terminal, the web console and the AI user all go through the same command bus.
- **Audit log, undo and dry run.** Every executed command is recorded with who ran it, when, and under which permission.
- **Batches are transactions.** A script either runs completely or not at all.
- **AI as a first-class user, not a superuser.** The AI has its own account and only the rights the administrator gives it.
- **No AI API key required.** Campanella exposes an [MCP](https://modelcontextprotocol.io/) server. An AI assistant such as Claude connects to it as a connector and acts as the Campanella AI user.

## Example

```
layout home region main add-column width=4
block create region=sidebar type=html content="Latest news"
route create /about layout=home title="About us"
```

## Try the development version

With Docker installed:

```
git clone https://github.com/szhajagos/campanella-command-line.git
cd campanella-command-line
docker compose run --rm composer install
docker compose up -d --build --wait
docker compose exec web bin/campanella database:migrate
docker compose exec web bin/campanella exec config set site.name "Evening Bell"
docker compose exec web bin/campanella exec undo
```

The site is at <http://localhost:8110>. To get a small news portal, run the [example script](docs/examples/news-portal.ccl):

```
docker compose exec web bin/campanella run docs/examples/news-portal.ccl
```

For the admin area with the web console at <http://localhost:8110/admin>, create a user:

```
docker compose exec web bin/campanella exec user create anna
docker compose exec web bin/campanella user:password anna
```

To build a page yourself, follow [A first page](docs/developer/command-language.md#a-first-page). See [Development setup](docs/developer/development-setup.md) for details.

## Requirements

- PHP 8.4
- MariaDB 11.4
- Apache 2.4 with `mod_rewrite`
- Composer
- HTTPS hosting reachable from the internet (for the AI connector)

## Technology

- Symfony components (Console and others) via Composer
- Doctrine DBAL and Doctrine Migrations for the database
- Twig templates, styled with Bootstrap 5.3

## Documentation

Developer documentation lives in [docs/](docs/README.md). A user guide will follow.

## License

Campanella command-line is open source software licensed under the [MIT license](LICENSE).
