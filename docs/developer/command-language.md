# Command language

> Status: the parser, the command bus, the log, dry run and undo work. The layout, block and route commands and batch scripts below are still planned.

Campanella is controlled through a small, readable command language (DSL). Each command has a text form for humans and an equivalent JSON form for machines, such as the AI user. Both are validated against the same schema and produce the same command objects.

## Examples

```
layout home region main add-column width=4
block create region=sidebar type=html content="Latest news"
route create /news/{slug} template=article
route bind / show=latest-news limit=10
```

The same command in JSON form:

```json
{
  "command": "block.create",
  "args": { "region": "sidebar", "type": "html", "content": "Latest news" }
}
```

## Syntax

- A command starts with fixed words. Parameters either have a place among them (`config set <name> <value>`) or are given as `name=value`, in any order. A parameter that has a place at the end can be given by name, too.
- A word that contains spaces, or a value that looks like `name=value`, needs quotes.
- Double quotes allow `\"`, `\\`, `\n` and `\t`. Single quotes keep everything as it is.
- `#` at the start of a word begins a comment.
- Types are text, integer and boolean (`true` or `false`).
- Unknown, missing, repeated and wrongly typed arguments are errors. All problems are reported together.

## Available commands

| Command | Purpose | Permission |
|---|---|---|
| `help [<command>]` | list the commands, or explain one | `help.read` |
| `config list` | list the settings of the site | `config.read` |
| `config set <name> <value>` | change a setting (`site.name`, `site.slogan`) | `config.edit` |
| `config reset <name>` | return a setting to its default | `config.edit` |
| `log [limit=<integer>]` | list the latest commands | `log.read` |
| `undo [<id>]` | reverse the last command, or the one with this log id | `log.undo` and that of the original command |
| `redo [<id>]` | repeat the last undone command, or the one with this log id | `log.undo` and that of the original command |

On the server, `bin/campanella exec` runs them:

```
bin/campanella exec config set site.name "Evening Bell"
bin/campanella exec 'config set site.name "Evening Bell"'
bin/campanella exec --json '{"command": "config.set", "args": {"name": "site.name", "value": "Evening Bell"}}'
bin/campanella exec --dry-run undo
```

## Batch scripts

Commands can be collected in `.ccl` (Campanella Command Language) script files:

```
# Set up the front page
set $region = main
layout home region $region add-column width=8
layout home region $region add-column width=4
route bind / show=latest-news limit=10
```

Run a script:

```
bin/campanella run setup.ccl
bin/campanella run setup.ccl --dry-run
```

A script runs as a single transaction.

## Interfaces

- `bin/campanella` on the server
- the web console in the admin area
- the MCP server for the AI user

## Help

`help` is built in; auto-completion is planned. The command reference in this folder will be generated from the command definitions in the code.
