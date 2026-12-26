# Charts and infographics

A chart is data with a title and a source. Campanella draws it when a page is shown, so it fits the look of the site, stays sharp on every screen and needs no scripts.

```
chart create inflation type=line title="Inflation is rising again" subtitle="Change of consumer prices in a year" unit=% source="KSH https://www.ksh.hu/prices" data="
2026-08: 1.3
2026-09: 1.6
2026-10: 2.0
2026-11: 2.2
"
article set economy charts=inflation
article publish economy
```

## Types

Each line of the data is one `label: value`.

| Type | Shows | Data |
|---|---|---|
| `line` | how a number changes over time | `2026-11: 2.2`, with 2 to 1000 years (`2026`), quarters (`2026-Q3`), months (`2026-11`) or days (`2026-11-30`) |
| `bar` | up to 20 amounts beside each other; `highlight=<label>` makes the others grey | `November: 263` |
| `dots` | 2 or 3 parts of a small whole, one dot for each piece, at most 100 | `Filled: 12` |
| `timeline` | 2 to 12 events in their order | `2026-12-15: The council meets` |
| `figures` | up to 6 large numbers | `5.5%: base rate since August` |

- Numbers are written without unit and thousands separator; the decimal sign is a point or a comma. Visitors see them, and the dates, in the language of the site.
- `unit` stands after the numbers of a line or bar.
- `source` is required: a name, a web address, or both. Visitors see it below the chart.
- On a line, the last, the highest and the lowest number are written out. The rest appear under the mouse and, in articles, in a table below the chart.
- The axis of a line starts at zero, unless all numbers are far from it. Bars always start at zero.

## Places

- `article set <slug> charts="inflation base-rate"`: the first chart stands above the text and beside the title in lists, the others below the text. Charts are part of the revision, so visitors see them after `article publish`.
- `block create region=<name> type=chart chart=inflation` shows a chart anywhere in a layout.

`chart set` changes a chart everywhere at once, such as when a new number comes out. It therefore needs `content.publish`. A chart can be removed when no newest or published revision and no block shows it.
