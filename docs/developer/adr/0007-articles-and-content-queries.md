# ADR 0007: Articles, revisions and content queries

- Status: accepted
- Date: 2026-12-25

## Context

Articles are edited after they are published, sometimes by the AI user, who may be allowed to write but not to publish. Articles and news lists have to appear in layouts that are built with commands.

## Decision

**Revisions.** Every edit adds a revision; none is ever changed. An article remembers its latest revision and the one that visitors see. Only `article publish` moves the second, so an edit never goes live by itself.

- `content.write` covers everything visitors do not see: creating, editing, restoring, and removing drafts.
- `content.publish` covers everything they do: publishing, hiding and renaming, because the name is part of the address.
- Publishing a correction keeps the time of the first publication, so an old article does not return to the top of the news.

**Content queries.** `route bind <path> show=<query>` decides what an address shows, and the `content` block of its layout decides where. One layout can therefore serve the front page and the articles. `list` blocks show the same lists independently of the address.

There is no separate `article` page template, as earlier plans had it: a page template describes the frame of the page, and the content inside is drawn by the parts in `templates/parts/`.

## Consequences

- A route can only be bound if its layout has a content block, and that block cannot be removed while a route needs it. Undo does not check this; the content is then not shown until the block is back.
- The address of an article comes from the first route bound to `article`. Without one, lists show titles without links.
- After a rename the old address answers with 404. Redirects may follow later.
