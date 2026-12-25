# ADR 0006: Bootstrap for the look of the pages

- Status: accepted
- Date: 2026-12-25

## Context

Pages need a consistent, responsive look. The project owner knows Bootstrap 5 and was open to a better alternative. Layouts are created at run time with commands, and the hosting has no build step.

## Decision

Bootstrap 5.3 (CSS only), as an unmodified copy in `public/lib/bootstrap`.

- Its grid has twelve columns, like the widths in the command language.
- It is finished CSS. Tailwind, the main alternative, generates its CSS from the class names found at build time, which fits poorly with layouts that change at run time.
- Bootstrap 6 is still in alpha.
- The files are served from the site itself, not from a CDN, so no visitor data goes to a third party.

Only the templates know Bootstrap's class names. The database stores names and widths, never classes.

## Consequences

- Bootstrap can be upgraded or replaced by changing the templates.
- To upgrade, replace the files with those from the `dist/css` folder of the npm package `bootstrap`.
- Bootstrap's JavaScript is not included, and the Content Security Policy forbids scripts. Components that need it, such as collapsing menus, require a decision when they are introduced.
