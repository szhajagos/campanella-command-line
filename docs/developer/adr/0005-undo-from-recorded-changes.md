# ADR 0005: Undo from recorded changes

- Status: accepted
- Date: 2026-12-25

## Context

Every command must be reversible. Writing an undo routine for each command is repetitive and easy to get wrong, and a wrong one is only noticed when it is needed.

## Decision

Commands write through a change recorder that stores every affected row before and after the change. Undo writes the earlier rows back, redo the later ones.

Before doing so it compares the current rows with the recorded ones. If they differ, a later command changed the same thing, and the undo is refused instead of overwriting it.

Undo and redo are commands themselves and are logged. They need the permission of the original command, too, so nobody can use them to change what they could not change directly.

## Consequences

- The commands of a batch script are undone and redone together, because a script either applies completely or not at all.
- New commands get undo, redo and a detailed dry run without extra code.
- Only database changes can be undone. Commands with other effects, such as sending an e-mail or storing a file, will need a separate solution.
- After a migration changes a table, older entries that touched it may no longer be undoable; they are refused if the columns differ.
- The log holds earlier content. Removing personal data for good will have to include the log.
