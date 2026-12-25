# ADR 0001: Everything is a command

- Status: accepted
- Date: 2026-12-25

## Context

Campanella is controlled from a CLI, a web console and an AI user. Changes must be validated, permission-checked, logged and reversible regardless of where they come from.

## Decision

All changes go through a single command bus. Each change is a command object with a text and a JSON representation. Every executed command is written to the command log.

## Consequences

- One place for validation, permissions, audit, dry run and undo.
- Features are only reachable once they have a command; there is no hidden admin-only path.
