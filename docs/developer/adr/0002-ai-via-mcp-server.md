# ADR 0002: AI integration through an MCP server

- Status: accepted
- Date: 2026-12-25

## Context

The project owner uses a Claude Pro subscription and wants to avoid a paid AI API key. A subscription cannot be used by a server application to call the AI.

## Decision

Campanella exposes an MCP server. The AI assistant connects to it as a custom connector and signs in as the Campanella AI user through OAuth.

## Consequences

- No AI API key or provider SDK in Campanella.
- The site must be reachable over HTTPS from the internet.
- The AI acts when prompted by a person or a scheduled task, not continuously.
- An optional direct API adapter remains possible later.
