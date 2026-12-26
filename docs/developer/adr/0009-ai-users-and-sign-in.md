# ADR 0009: AI users, proposals and their sign-in

- Status: accepted
- Date: 2026-12-26

## Context

An AI assistant should use the command language like any other user, but it can misunderstand a request or be misled by a text it reads. It connects from outside through MCP, and MCP clients sign in with OAuth 2.1.

[ADR 0003](0003-reuse-mcp-oauth-from-earlier-project.md) planned to port the code of an earlier project. Since then the MCP specification has changed (version 2026-07-28), so the sign-in was written anew against the current documents, with the same design.

## Decision

**An AI user is a user with a mode.** Roles, blocking and the log work as for people. The mode (`suggest`, `limited`, `full`) decides whether changes run at once. The default is `suggest`.

**Four permissions are out of reach for it**, whatever its roles are: `user.manage`, `role.manage`, `ai.manage` and `proposal.decide`. `Actor` checks this in one place.

**A proposal stores the commands, not their effects.** Approval runs them again, on the site as it is then, with the permissions that both the AI user and the approver have. So nobody can use a proposal to get more than they may do themselves.

**Three tools instead of one for each command.** Reading, previewing and changing are separate, so that an MCP client can ask before changes only. The assistant learns the commands from `help`.

**A person connects an app to an AI user**, not to themselves. They need `ai.manage` and all permissions of the AI user, and the connection lasts only as long as they keep `ai.manage`.

**Apps are identified by their published document** (Client ID Metadata Document). Dynamic registration stays for apps without one. All are public clients with PKCE.

**No scopes.** The roles of the AI user already say what it may do, and they can be changed without connecting again.

## Protection of the sign-in

- The page shows where the answer goes, because anyone can choose the name of an app. It warns when the answer goes to a program on the person's own computer.
- Mistakes in a request are shown on the page and not sent to the app, so that the address cannot be used to lead people elsewhere.
- The document of an app is fetched over HTTPS only, without redirects, never from a private network, and only for a person who is signed in and may connect apps.
- Codes and refresh tokens work once. If one is used again, the connection ends, because one of the two users must have stolen it. The exception is a refresh token within 60 seconds, for an app that has lost the answer.
- Changing a password ends the connections that the person has allowed.

## Consequences

- The server needs outgoing HTTPS connections to read the documents of apps.
- PSR-7 answers of the SDK are turned into Symfony responses, so `laminas-httphandlerrunner` is not needed.
- `mcp/sdk` is not stable yet; updates of its minor version need a look at the changes.
- Undo of `user …` commands from before 0.4 does not work any more, because the table has new columns.
- The limit of the `limited` mode counts commands, not their size.
