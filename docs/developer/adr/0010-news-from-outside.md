# ADR 0010: News from outside sources

- Status: accepted
- Date: 2026-12-26

## Context

News comes from feeds, APIs, letters and other systems. An AI user reads it and writes articles from it. Whoever writes the news also writes what the AI reads, and may try to give it orders (prompt injection). The hosting has no long-running processes.

## Decision

**Incoming news is not content.** It waits in an inbox that visitors never see. It arrives without a command, because nobody decides anything at that moment, and hundreds of log entries a day would bury the real changes. Everything that people or AI users decide about it is a command: the sources themselves, dismissing, merging, and using it in an article.

**A scheduled task fetches feeds, APIs and web pages** (`bin/campanella news:fetch`). Every source has its own interval, so there is no job queue: a source is due or it is not. A broken source is tried less and less often, at least once a day.

**Web pages are read without a browser.** For a site without a feed, the program looks for links with a title and a date, or for a list in the JSON that the page carries. Nothing is run and no hidden interface of the site is called. The `robots.txt` of the site is obeyed, although it binds nobody by law, and if it cannot be read because of a problem of the site, the page is left alone. When a site changes its design, the source fails visibly instead of bringing nothing.

**Mail comes through a pipe, not through a mailbox.** The mail server starts `news:receive` for every letter. No password of a mailbox has to be kept.

**Keys are set on the server** with `source:key`, never in a command, because commands are logged. A key belongs to the host for which it was set, and requests with a key follow no redirects. So nobody can get it by changing the address of the source.

**Duplicates are marked, not deleted.** Two items tell the same if they have the same link, or if they come from different sources and most words of their titles or most phrases of their texts are the same. Titles count only within 12 hours and with the same numbers in them. This needs no AI and can be explained; `news separate` and `news merge` correct it.

**The sources of an article are part of its revision**, with their names and links. So they go live with the text, and stay when the news itself is removed after `news.keep-days`. The links come from the inbox, not from the text of an AI.

**The share of an AI is part of the revision, too.** It is `generated` for an article that an AI user creates and at least `assisted` for a text that it changes. Visitors see a label above the text and a mark in lists. Only a person can lower it. Article 50(4) of the EU AI Act asks for such a label on texts about matters of public interest, unless a person has really reviewed the text and somebody holds the editorial responsibility. Whether that is so is for people to say, not for the software.

## Protection against orders in the news

1. Texts are reduced to what a reader would see: no markup, no hidden elements, no invisible characters.
2. In the answers for an AI user, news stands between marks with a random number, with the note that it is data. The instructions of the MCP server say the same.
3. No wording is a guarantee. What counts is that an AI user has only the rights of its roles, can never manage users or roles, and in the `suggest` mode changes nothing without a person.

## Consequences

- `article …` commands from before this version cannot be undone any more, because the revisions have new columns.
- The sender of a letter can be forged. The address that receives the letters should be hard to guess.
- Removing a source removes its key, and undo does not bring it back.
- Letters need a parser for MIME; `zbateson/mail-mime-parser` does this without a PHP extension.
