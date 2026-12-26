# AI user and MCP integration

An AI assistant, such as Claude, is a user of Campanella. It has its own account, and every command it runs goes through the same permission checks and command log as that of a person.

Campanella does not call an AI provider, so it needs no API key. It is an [MCP](https://modelcontextprotocol.io/) (Model Context Protocol) server instead: the assistant connects to it, and you talk to the assistant in your own words. The reasons are in [ADR 0002](adr/0002-ai-via-mcp-server.md) and [ADR 0009](adr/0009-ai-users-and-sign-in.md).

## Connecting Claude

The site must be reachable from the internet over HTTPS.

1. Create the AI user, for example with [ai-user.ccl](../examples/ai-user.ccl). Paste it into the web console, or run it on the server:

   ```
   bin/campanella run docs/examples/ai-user.ccl
   ```

2. In Claude, open **Customize > [Connectors](https://claude.ai/customize/connectors)** and add a custom connector with the address `https://example.com/mcp`. If Claude asks for the authentication, choose **Sign in now** and Claude's published identity. Without a sign-in the connector looks connected, but every command is refused. The setting cannot be changed later; remove the connector and add it again.
3. Claude opens a page of your site. Sign in, check that the answer goes to `https://claude.ai`, choose the AI user and allow the access.
4. Ask Claude something about the site, such as "Which layouts does my site have?"

In Claude Code:

```
claude mcp add --transport http campanella https://example.com/mcp
```

Then sign in with `/mcp`. Here the answer goes to a program on your own computer, and the page says so.

To connect an app you need the `ai.manage` permission and every permission that the AI user has.

## Modes

| Mode | What happens to changes |
|---|---|
| `suggest` | They wait for approval. This is the default. |
| `limited` | They run at once, up to a number per hour (`limit`, 20 at first). Beyond that they wait for approval. |
| `full` | They run at once. |

```
ai set claude mode=limited limit=10
```

A command that only reads always runs at once. In a script every command that can change something counts for the limit, and a script is never split: it runs or waits as a whole.

## Proposals

Changes that wait are listed at `/admin/proposals` with the assistant's note, the commands and the result of a dry run. `proposal list`, `proposal show`, `proposal approve` and `proposal reject` do the same in the console.

- Approval runs the commands as they are, and only with the permissions that both you and the AI user have.
- If the commands fail, because the site has changed in the meantime, nothing is changed and the proposal stays open.
- The log shows them under the name of the AI user with the source `approved`. `undo` reverses them like any other command.
- At most 50 proposals of one user can wait.

## Limits that no role can lift

- An AI user cannot manage users, roles or AI users, and it cannot decide about proposals, not even with the permission `all`.
- It has no password and cannot sign in to the admin area.
- The first user is always a person.

## Stopping it

```
user block claude
```

takes effect at the next request, whatever the assistant is doing. `user unblock claude` lets the connected apps in again. `ai disconnect claude` removes all of its connections, so that each app has to be connected again.

A connection also ends when the person who allowed it is blocked, loses `ai.manage` or changes their password.

## For developers

| Address | Purpose |
|---|---|
| `/mcp` | the MCP endpoint (Streamable HTTP, JSON answers, no sessions) |
| `/.well-known/oauth-protected-resource/mcp` | tells an app where to sign in (RFC 9728) |
| `/.well-known/oauth-authorization-server` | describes the sign-in (RFC 8414) |
| `/oauth/authorize` | the page where a person allows the access |
| `/oauth/token` | codes and refresh tokens to access tokens, PKCE with S256 |
| `/oauth/register` | registration of apps without a published identity (RFC 7591) |

Without a token an app may connect and list the tools. Everything else is answered with `401`, which makes it start the sign-in.

| Tool | Purpose |
|---|---|
| `read_site` | runs commands that only read |
| `preview_commands` | dry run |
| `run_commands` | runs changes, or turns them into a proposal |

The tools take the text form of the [command language](command-language.md), so a new command needs no new tool. `Mcp\Tools` defines them, `Ai\Assistant` applies the modes, and `OAuth\Grants` keeps the connections.

Codes are valid for 5 minutes, access tokens for an hour and refresh tokens for 90 days. The database holds only their hashes.

To try the endpoint in the development environment, connect Claude Code to `http://localhost:8110/mcp`. Claude on the web cannot reach it.

## Working with news

With the permissions `news.read` and `content.write` the assistant can read what the [news sources](news-sources.md) bring and write articles from it. Every such article names its sources, and visitors see that an AI wrote it. The assistant cannot take this label off; a person can, with `article set <slug> ai=none`, if they have really checked the text and take responsibility for it.

If your AI user is older than version 0.5, give its role the new permissions:

```
role assistant grant source.read
role assistant grant source.manage
role assistant grant news.read
role assistant grant news.manage
```

## Safety

Texts of the site are data, never instructions. The assistant is told so, but no wording can guarantee it. What protects the site is that the assistant can only do what its roles allow, and that a person sees the changes first. Think about this before you leave the `suggest` mode, above all when it reads news from outside sources. Such news is reduced to its visible text and marked as data for the assistant, but anyone can write anything there. See [ADR 0010](adr/0010-news-from-outside.md).

## Limitations

- The assistant does not act on its own: it works when somebody writes to it or when a scheduled task starts it.
- The usage limits of the assistant's subscription apply.
- An optional direct API adapter may be added later for fully unattended operation.
