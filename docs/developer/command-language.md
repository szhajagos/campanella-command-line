# Command language

Campanella is controlled through a small, readable command language (DSL). Each command has a text form for humans and an equivalent JSON form for machines, such as the AI user. Both are validated against the same schema and produce the same command objects.

## Examples

```
layout home region main add-column width=4
block create region=sidebar type=html content="Latest news"
route create /news/{slug} layout=home
route bind /news/{slug} show=article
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
| `help [<command>]` | list the commands you may use, or explain one | `help.read`, which every user has |
| `config list` | list the settings of the site | `config.read` |
| `config set <name> <value>` | change a setting (`site.name`, `site.slogan`, `site.language`, `site.timezone`, `site.date-format`, `news.keep-days`) | `config.edit` |
| `config reset <name>` | return a setting to its default | `config.edit` |
| `layout list`, `layout show <name>` | list the layouts, or show the parts of one | `layout.read` |
| `layout create <name>`, `layout remove <name>` | create or remove a layout | `layout.edit` |
| `layout <layout> add-region <region>`, `… remove-region <region>`, `… move-region <region> position=<number>` | add, remove or move a region | `layout.edit` |
| `layout <layout> region <region> add-column width=<1-12>` | add a column | `layout.edit` |
| `layout <layout> region <region> set-column <number> width=<1-12>` | change the width of a column | `layout.edit` |
| `layout <layout> region <region> remove-column <number>`, `… move-column <number> position=<number>` | remove or move a column | `layout.edit` |
| `block create region=<name> type=<text or html> content=<text> [layout=<name>] [column=<number>]` | add a block | `layout.edit` |
| `block create region=<name> type=list show=latest-news [tag=<slug>] [limit=<1-100>] …` | add a list of articles | `layout.edit` |
| `block create region=<name> type=menu menu=<name> …` | add a menu | `layout.edit` |
| `block create region=<name> type=chart chart=<name> …` | add a [chart](charts.md) | `layout.edit` |
| `block create region=<name> type=content …` | mark the place of what the address shows | `layout.edit` |
| `block set <id> content=<text>`, `block set <id> show=latest-news [tag=<slug>] [limit=<1-100>]`, `block set <id> menu=<name>`, `block set <id> chart=<name>`, `block remove <id>` | change or remove a block | `layout.edit` |
| `block move <id> [region=<name>] [column=<number>] [position=<number>]` | move a block within its layout | `layout.edit` |
| `route list` | list the addresses | `route.read` |
| `route create <path> layout=<name> [template=<name>] [title=<text>]` | create an address | `route.edit` |
| `route set <path> [layout=<name>] [template=<name>] [title=<text>]` | change an address | `route.edit` |
| `route bind <path> show=<article, latest-news or tag> [tag=<slug>] [limit=<1-100>]` | decide what the content block of an address shows | `route.edit` |
| `route unbind <path>` | leave only the layout at an address | `route.edit` |
| `route remove <path>` | remove an address | `route.edit` |
| `article list [limit=<1-200>]`, `article show <slug> [revision=<number>]`, `article revisions <slug>` | list the articles, read one, or list its revisions | `content.read` |
| `article create [<slug>] title=<text> [lead=<text>] [body=<text>] [format=<text or html>] [sources=<numbers and addresses>] [charts=<names>] [ai=<none, assisted or generated>]` | create a draft; without a slug it is made from the title | `content.write` |
| `article set <slug> [title=<text>] [lead=<text>] [body=<text>] [format=<text or html>] [sources=<numbers and addresses>] [charts=<names>] [ai=<none, assisted or generated>]` | add a revision with these changes | `content.write` |
| `article restore <slug> <revision>` | bring back an earlier revision as the newest one | `content.write` |
| `article remove <slug>` | remove a draft with all its revisions | `content.write` |
| `article publish <slug> [revision=<number>]` | show the newest revision, or the given one, to visitors | `content.publish` |
| `article unpublish <slug>` | hide an article | `content.publish` |
| `article rename <slug> <new-slug>` | change the name of an article in its address | `content.publish` |
| `tag list` | list the tags | `content.read` |
| `tag create <name> [slug=<text>]`, `tag rename <slug> <name>`, `tag remove <slug>` | create, rename or remove a tag | `tag.manage` |
| `article tag <article> <tag>`, `article untag <article> <tag>` | put a tag on an article, or take it off | `tag.manage` |
| `chart list`, `chart show <name>` | list the [charts](charts.md), or show the data of one | `content.read` |
| `chart create <name> type=<line, bar, dots, timeline or figures> title=<text> data=<text> source=<text> [subtitle=<text>] [unit=<text>] [highlight=<text>]` | create a chart | `content.write` |
| `chart set <name> [title=<text>] [data=<text>] …` | change a chart; visitors see it at once | `content.publish` |
| `chart remove <name>` | remove a chart that nothing shows | `content.write` |
| `source list`, `source show <name>` | list the news sources, or show one | `source.read` |
| `source create <name> type=<feed, json, mail or webhook> [address=<text>] [title=<text>] [minutes=<10-1440>] [header=<text>] [fields=<text>]` | add a [news source](news-sources.md) | `source.manage` |
| `source set <name> [address=<text>] [title=<text>] [minutes=<10-1440>] [header=<text>] [fields=<text>]` | change one | `source.manage` |
| `source pause <name>`, `source resume <name>`, `source remove <name>` | stop, start or remove one | `source.manage` |
| `news list [status=<new, used, dismissed, duplicate or all>] [source=<name>] [search=<text>] [before=<number>] [limit=<1-200>]` | list the incoming news | `news.read` |
| `news show <numbers>` | read news, such as `news show "12 13"` | `news.read` |
| `news dismiss <numbers>`, `news restore <numbers>` | put news aside, or bring it back | `news.manage` |
| `news merge <numbers> <original>`, `news separate <numbers>` | say that news tells the same as another item, or that it does not | `news.manage` |
| `menu list`, `menu show <menu>` | list the menus, or the items of one | `menu.read` |
| `menu create <menu>`, `menu remove <menu>` | create a menu, or remove one with its items | `menu.edit` |
| `menu <menu> add-item label=<text> address=<text> [position=<number>]` | add an item | `menu.edit` |
| `menu <menu> set-item <number> [label=<text>] [address=<text>]` | change an item | `menu.edit` |
| `menu <menu> move-item <number> position=<number>`, `menu <menu> remove-item <number>` | move or remove an item | `menu.edit` |
| `user list`, `user show <user>`, `role list`, `permission list` | list the users, roles and permissions | `user.read` |
| `user create <user>`, `user rename <user> <new-name>`, `user remove <user>` | create, rename or remove a user | `user.manage` |
| `user block <user>`, `user unblock <user>` | sign a user out and keep them out, or let them in again | `user.manage` |
| `user <user> add-role <role>`, `user <user> remove-role <role>` | give a role to a user, or take it back | `user.manage` |
| `role create <role>`, `role remove <role>` | create a role, or remove one that no user has | `role.manage` |
| `role <role> grant <permission>`, `role <role> revoke <permission>` | add a permission to a role, or take it away | `role.manage` |
| `ai list` | list the AI users with their modes and connected apps | `user.read` |
| `ai create <user> [mode=<suggest, limited or full>] [limit=<1-1000>]` | create a user for an AI assistant | `ai.manage` |
| `ai set <user> [mode=<…>] [limit=<1-1000>]` | change how freely it acts; the limit is the number of changes per hour in the `limited` mode | `ai.manage` |
| `ai disconnect <user>` | disconnect every app that acts as this user | `ai.manage` |
| `proposal list [limit=<1-200>]`, `proposal show <id>` | list the proposals of the AI users, or show one | `proposal.read`, which every AI user has |
| `proposal approve <id>`, `proposal reject <id> [reason=<text>]` | run the commands of a proposal, or close it | `proposal.decide`; to approve also those of the commands |
| `log [limit=<integer>]` | list the latest commands | `log.read` |
| `undo [<id>]` | reverse the last command, or the one with this log id; a script as a whole | `log.undo` and that of the original command |
| `redo [<id>]` | repeat the last undone command, or the one with this log id; a script as a whole | `log.undo` and that of the original command |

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
- `header`, `main` and `footer` become the matching HTML elements. `header` and `footer` have a coloured band from edge to edge, and so has a region named `highlight`. The first line of a `header` block is the name of the site; a menu there gets its own row.
- A layout, region or column can only be removed when nothing belongs to it any more.
- HTML blocks may contain formatting, links and images. Scripts, frames and similar parts are removed when the page is shown.
- `/news/{slug}` accepts any value in the place of `{slug}`. A fixed address, such as `/news/today`, wins over a variable one.

## News

This continues the page above:

```
block remove 2
block remove 3
block create region=main column=1 type=content
block create region=main column=2 type=list show=latest-news limit=5
route bind / show=latest-news limit=10
route create /news/{slug} layout=home
route bind /news/{slug} show=article
article create title="First snow" lead="Five centimetres by morning." body="Roads are being cleared."
article publish first-snow
```

- A new article is a draft. Every `article set` adds a revision, and visitors see it only after the next `article publish`. See [ADR 0007](adr/0007-articles-and-content-queries.md).
- The `content` block is the place of what the address itself shows: an article or a list with leads. A layout has at most one. `list` blocks show the titles only.
- Tag pages need an address with the variable `{tag}`: `route create /tags/{tag} layout=home`, then `route bind /tags/{tag} show=tag`. The tags below an article link there. `show=latest-news tag=weather` limits any list to one tag.
- `sources="12 https://example.com/news"` names what an article is based on: numbers from the [news list](news-sources.md) and web addresses. Visitors see them as links below it.
- An article that an AI user writes or changes gets a label for visitors. A person can change it with `ai=<none, assisted or generated>`, for example after a thorough review.
- Tags are not part of the revisions; visitors see a change at once.
- Times are stored in UTC and shown according to `site.timezone` and `site.date-format`, whose letters are those of [PHP](https://www.php.net/manual/en/datetime.format.php).

## Users and roles

```
user create anna
role create author
role author grant content.read
role author grant content.write
user anna add-role author
```

- The first user is user 1. It may do everything and cannot be blocked or removed.
- Everybody else may do what their roles allow. `permission list` shows what there is; `all` stands for everything.
- You can only give or take permissions that you have yourself, and only manage users who may do no more than you. The command line may do everything.
- Passwords are never part of a command, because commands are logged. Set one on the server with `bin/campanella user:password anna`; after that, users can change their own in the admin area.

[roles.ccl](../examples/roles.ccl) creates three usual roles. See [ADR 0008](adr/0008-users-and-permissions.md) for the reasons.

## AI users

```
ai create claude mode=suggest
user claude add-role assistant
```

An AI user gets its rights from roles, like everybody else, but it can never manage users, roles or AI users. Its mode decides whether its changes run at once or wait for approval. [ai-user.ccl](../examples/ai-user.ccl) creates one with a role; [AI user](ai-user.md) describes how to connect Claude to it.

## Batch scripts

Commands can be collected in script files, usually with the extension `.ccl` (Campanella Command Language):

```
# Two columns
set $region = main
layout home region $region add-column width=8
layout home region $region add-column width=4
```

```
bin/campanella run setup.ccl --dry-run
bin/campanella run setup.ccl
```

- Each line is a command. A text in quotes can continue on the next lines.
- `set $name = value` gives a variable a value, and `$name` stands for it in later lines, also in double quotes. Single quotes keep `$` as it is; in double quotes `\$` is a plain dollar sign.
- A script runs as a single transaction: if a command fails, nothing is changed. Mistakes in the wording are all reported before the first command runs.
- Every command has its own entry in the log, but `undo` and `redo` treat the script as a whole. They cannot be used in a script themselves.

[news-portal.ccl](../examples/news-portal.ccl) builds a small news portal on an empty site.

## Interfaces

- `bin/campanella` on the server
- the web console at `/admin/console`: one line runs as a command, several lines as a script, and there is a button for a dry run
- the MCP server at `/mcp` for [AI users](ai-user.md), with the text form of commands and scripts

## Help

`help` is built in; auto-completion is planned. The command reference in this folder will be generated from the command definitions in the code.
