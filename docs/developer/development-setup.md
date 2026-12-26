# Development setup

The only requirement is Docker. PHP, Composer and MariaDB run in containers.

## Start

Run these in the project folder:

```
docker compose run --rm composer install
docker compose up -d --build --wait
docker compose exec web bin/campanella database:migrate
docker compose exec web bin/campanella system:status
```

| Address | What |
|---|---|
| <http://localhost:8110> | the site |
| <http://localhost:8110/admin> | the admin area with an overview of the site and the web console; create a user first, see below |
| <http://localhost:8111> | Adminer, a database browser; start it with `docker compose --profile tools up -d adminer` |

To sign in, create a user:

```
docker compose exec web bin/campanella exec user create anna
docker compose exec web bin/campanella user:password anna
```

In Adminer the server is `db`, and the user, password and database are all `campanella`. To use other ports, set `WEB_PORT` or `ADMINER_PORT` in a `.env` file. The ports are only reachable from your own computer.

Stop with `docker compose down`. Adding `-v` also deletes the development database.

## Hosting simulation

The `web` container behaves like shared hosting with a fixed `public_html`: the project root is the web root and the `.htaccess` files are active. The tests in `tests/Hosting` send real requests to check that internal files are not served.

## Commands

| Command | Purpose |
|---|---|
| `docker compose exec web bin/campanella list` | list the available commands |
| `docker compose exec web bin/campanella exec help` | list the commands of the [command language](command-language.md) |
| `docker compose exec web bin/campanella user:password <user>` | set a password |
| `docker compose exec web bin/campanella database:migrate` | apply pending schema changes; `--dry-run` only lists them |
| `docker compose exec web bin/campanella database:generate-migration` | create an empty migration class (development only) |
| `docker compose exec web composer check` | coding standard, static analysis and tests |
| `docker compose exec web composer cs:fix` | fix coding standard violations |
| `docker compose run --rm composer require <package>` | add a package |

The integration tests use a separate database, `campanella_test`, and empty it before every test.

## Configuration

Settings come from environment variables. A `.env` file in the project root supplies those that are not set; see `.env.example`. In the development environment `compose.yaml` sets them.
