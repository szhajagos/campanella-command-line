# ADR 0003: Reuse the MCP and OAuth design of an earlier project

- Status: accepted; the code was written anew in the end, see [ADR 0009](0009-ai-users-and-sign-in.md)
- Date: 2026-12-25

## Context

The project author has an earlier, unpublished PHP project with a working MCP server on the same shared hosting that Campanella will use for testing. It uses the official PHP MCP SDK with the Streamable HTTP transport and has its own OAuth 2.1 authorization server that AI clients such as Claude can sign in to.

## Decision

Campanella reuses this design:

- the official PHP MCP SDK (`mcp/sdk`), `nyholm/psr7` and `laminas/laminas-httphandlerrunner`,
- the OAuth 2.1 authorization server (discovery metadata, dynamic client registration, Client ID Metadata Documents, PKCE, rotating refresh tokens),
- the shared-hosting deployment approach with `.htaccess` protection.

The code is ported, not copied verbatim: it is adapted to Campanella's namespaces, command bus and permission model, and published under the MIT license. The author of the earlier project confirmed on 2026-12-25 that the reused parts may be released under MIT, so anyone may use them. No configuration values or credentials from the earlier project are carried over.

## Consequences

- The riskiest part of the AI integration is already proven on the target hosting.
- The MCP SDK is still pre-1.0; its version must be pinned and upgrades tested.
- Campanella's OAuth tokens are bound to user accounts and their permissions, not to game players.
