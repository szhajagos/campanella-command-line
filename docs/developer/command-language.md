# Command language

> Status: draft, planning phase. Syntax is not final.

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

`help` and auto-completion are built in. The command reference in this folder will be generated from the command definitions in the code.
