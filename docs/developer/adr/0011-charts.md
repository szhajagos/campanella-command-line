# ADR 0011: Charts and infographics

- Status: accepted
- Date: 2026-12-26

## Context

Articles about numbers and dates are easier to understand with a picture. The AI user should be able to make charts, too, but the pages allow no scripts and no styles from content, and readers must be able to check the numbers.

## Decision

**Data, not drawings.** A chart is stored as lines of `label: value` with a type, a title and a source. The templates draw it as SVG and HTML on the server. There are five fixed types and no options for colours or sizes, so every chart fits the site and nobody can bring in unsafe SVG. The text form was preferred to JSON because people type it in the console.

**A source is required.** Without one the command fails.

**Charts have no revisions.** Which charts an article shows is part of its revision; the data of a chart is not. A new monthly number then appears in every place with one command. Because visitors see this at once, `chart set` needs `content.publish`, in line with [ADR 0007](0007-articles-and-content-queries.md).

**Two drawings of a line.** Text in an SVG shrinks with it, so a line chart is sent in a wide and a narrow version and the style sheet shows the one that fits. The other types are HTML that adapts by itself.

## Consequences

- An article from last month shows the new number of a chart that was changed since. For a fixed state, create a chart of its own.
- An old revision can name a chart that was removed. It is then left out.
- One line per chart. Several lines may follow when there is a need.
