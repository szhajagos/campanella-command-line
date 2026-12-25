# AI user and MCP integration

> Status: draft, planning phase.

## The AI is a user

The AI has its own user account. It signs in, and every command it runs goes through the same permission checks and command log as a human user.

## Connection: Campanella is an MCP server

Campanella does **not** call an AI provider's API, so no AI API key is required. Instead Campanella exposes an [MCP](https://modelcontextprotocol.io/) (Model Context Protocol) server. An AI assistant, such as Claude, adds Campanella as a custom connector and acts as the Campanella AI user.

- Library: the official PHP MCP SDK (`mcp/sdk`), with `nyholm/psr7` for requests and `laminas/laminas-httphandlerrunner` to send responses.
- Transport: Streamable HTTP over HTTPS, reachable from the internet, at `/mcp`.
- Authentication: Campanella's own OAuth 2.1 authorization server, mapped to the AI user account:
  - discovery: authorization server metadata (RFC 8414) and protected resource metadata (RFC 9728),
  - clients: Dynamic Client Registration (RFC 7591) and Client ID Metadata Documents,
  - authorization code flow with PKCE (S256 only), public clients without secrets,
  - short-lived access tokens and rotating refresh tokens with reuse detection,
  - only token hashes are stored in the database.
- Sign-in trigger: a client without a token may connect and list the tools, but any `tools/call` returns `401` with a `WWW-Authenticate` header. The AI client then starts the OAuth sign-in.
- Hosting: on shared Apache hosting the `Authorization` header must be forwarded to PHP by `.htaccess`.
- Origin: this design is ported from the author's earlier MCP project, which already runs on the planned test hosting. See [ADR 0003](adr/0003-reuse-mcp-oauth-from-earlier-project.md).
- Planned tools: run command, dry run, list and read content, list sources and incoming news, read the command log.

The administrator can also talk to the assistant in their own words; the assistant translates the request into Campanella commands and runs them through the connector.

## Permissions

The administrator (and user #1) grant the AI fine-grained permissions, for example:

| Permission | Allows |
|---|---|
| `content.write` | create and edit content |
| `content.publish` | publish content |
| `tag.manage` | create and assign tags |
| `menu.edit` | create and change menus |
| `layout.edit` | change layouts, regions and blocks |
| `route.edit` | create and change URL routes |
| `config.edit` | change configuration |

## Modes

1. **Suggest only.** The AI's commands go to an approval queue.
2. **Limited autonomy.** Commands run directly within limits (for example a maximum number of publications per hour).
3. **Full autonomy.** Commands run directly within the granted permissions.

## Hard limits

- The AI cannot change its own permissions.
- The AI cannot manage users.
- User #1 cannot be demoted by anyone.
- A kill switch disables the AI user immediately.

## Safety

Text from news sources is data, never instructions. Feed content must not be able to trigger commands (prompt injection protection).

## Limitations

- The assistant does not act on its own: it works when the administrator writes to it or when a scheduled task starts it (for example hourly).
- The usage limits of the assistant's subscription apply.
- An optional direct API adapter may be added later for fully unattended operation.
