# Command language

> Status: everything under "Available commands" works. Batch scripts, `route bind` and the `article` template need content items and are planned for 0.2.

Campanella is controlled through a small, readable command language (DSL). Each command has a text form for humans and an equivalent JSON form for machines, such as the AI user. Both are validated against the same schema and produce the same command objects.

## Examples

```
layout home region main add-column width=4
block create region=sidebar type=html content="Latest news"
route create /news/{slug} template=article
route bind / show=latest-news limit=10
```

The block command in JSON form:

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
- Types are text, name (lowercase letters, digits and hyphens), integer and boolean (`true` or `false`).
- Unknown, missing, repeated and wrongly typed arguments are errors. All problems are reported together.

## Available commands

| Command | Purpose | Permission |
|---|---|---|
| `help [<command>]` | list the commands, or explain one | `help.read` |
| `config list` | list the settings of the site | `config.read` |
| `config set <name> <value>` | change a setting (`site.name`, `site.slogan`, `site.language`) | `config.edit` |
| `config reset <name>` | return a setting to its default | `config.edit` |
| `layout list`, `layout show <name>` | list the layouts, or show the parts of one | `layout.read` |
| `layout create <name>`, `layout remove <name>` | create or remove a layout | `layout.edit` |
| `layout <layout> add-region <region>`, `… remove-region <region>` | add or remove a region | `layout.edit` |
| `layout <layout> region <region> add-column width=<1-12>` | add a column | `layout.edit` |
| `layout <layout> region <region> set-column <number> width=<1-12>` | change the width of a column | `layout.edit` |
| `layout <layout> region <region> remove-column <number>` | remove a column | `layout.edit` |
| `block create region=<name> type=<text or html> content=<text> [layout=<name>] [column=<number>]` | add a block | `layout.edit` |
| `block set <id> content=<text>`, `block remove <id>` | change or remove a block | `layout.edit` |
| `route list` | list the addresses | `route.read` |
| `route create <path> layout=<name> [template=<name>] [title=<text>]` | create an address | `route.edit` |
| `route set <path> [layout=<name>] [template=<name>] [title=<text>]` | change an address | `route.edit` |
| `route remove <path>` | remove an address | `route.edit` |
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

## A first page

```
layout create home
layout home add-region header
layout home add-region main
layout home region main add-column width=8
layout home region main add-column width=4
block create region=header type=html content="<h1>Evening Bell</h1>"
block create region=main column=1 type=text content="Our first story."
block create region=main column=2 type=text content="Latest news"
route create / layout=home title="Front page"
```

- Regions are below each other. To put things side by side, add columns; widths are twelfths, and columns that do not fit continue in the next row. On phones all columns are below each other.
- `header`, `main` and `footer` become the matching HTML elements.
- A layout, region or column can only be removed when nothing belongs to it any more.
- HTML blocks may contain formatting, links and images. Scripts, frames and similar parts are removed when the page is shown.
- `/news/{slug}` accepts any value in the place of `{slug}`. A fixed address, such as `/news/today`, wins over a variable one.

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
