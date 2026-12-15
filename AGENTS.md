# AGENTS.md

Instructions for AI coding assistants working in this WordPress Site Starter repo. This file applies to every task.

**Building or changing a block?** Read [`blocks/AGENTS.md`](wp-content/themes/wp-starter/blocks/AGENTS.md) in the theme first. It has the file layout, templates and conventions for blocks.

---

## Project orientation

- Single active theme under `wp-content/themes/<theme-slug>/`. There is exactly one theme directory; treat whatever is there as **the active theme**. The slug, text domain, function prefix, and namespace are renamed at project bootstrap (see [bin/composer-scripts/ProjectEvents/PostCreateProjectScript.php](bin/composer-scripts/ProjectEvents/PostCreateProjectScript.php)), so never hardcode `wp-starter` / `WPStarter`.
- Front-end stack: Vite, Tailwind v4, Alpine.js (`alpinejs`, `@alpinejs/focus`, `@alpinejs/persist`).
- Templating: Timber/Twig is the default render layer. **Twig is optional**. At project setup the developer may opt out, in which case all `*.twig` files are removed and blocks render via PHP only.
- ACF Pro is included as a plugin and is the source of all custom fields and block registration.
- Local development runs on DDEV.

### Detecting project conventions

Derive these values from the repo before generating code:

| Variable | How to detect |
|---|---|
| `<theme-slug>` | The single directory under `wp-content/themes/` |
| `<text-domain>` | `Text Domain:` line in `wp-content/themes/<theme-slug>/style.css` (usually equals the slug) |
| `<function-prefix>` | The prefix on Twig function names registered in `blocks/*/block.php` (`wpstarter_` in the starter). Projects choose it at bootstrap; the default is the slug with dashes as underscores. |
| `<Namespace>` | The PHP namespace root in existing block files (`@package` and `namespace` declarations in any `blocks/*/render.php` or `blocks/*/block.php`). Typically PascalCase of the slug. |
| `<twig-enabled>` | True if any `wp-content/themes/<theme-slug>/blocks/**/render.twig` exists |

When in doubt, read existing code in the active theme and mirror it. The live code is the standard when it differs from this file.

---

## Commands

Everything runs through DDEV. Run theme commands from `wp-content/themes/<theme-slug>/`.

| Task | Command |
|---|---|
| Build CSS, JS and `theme.json` | `ddev npm run build` |
| Check JS/CSS formatting | `ddev npx prettier --check <files>` |
| Lint PHP | `ddev exec -d /var/www/html/wp-content/themes/<theme-slug> vendor/bin/phpcs <files>` |
| Composer script tests (starter repo only) | `ddev composer test`, from the repo root |

Run the build after changing CSS, JS, `block.json` or anything in `src/theme-json/`. The editor loads the built CSS, so styles don't show there until it runs.

Check and lint only the files you changed. Some existing files don't pass Prettier yet, so `npm run format` reports unrelated files.

---

## Scope

Custom ACF blocks are the main unit of work here and have their own guide (see the top of this file).

Custom post types, taxonomies, block patterns, template parts and ACF options pages have no guide yet. For those, look at existing examples in the repo, cite current WordPress / ACF documentation (see "Sourcing"), and ask the developer when the approach isn't clear.

---

## Accessibility

Accessibility is a top priority for anything shipped from this starter.

- **Use semantic HTML first** (`<section>`, `<article>`, `<nav>`, `<header>`, `<footer>`, `<button>`, `<a>`, headings in order). Reach for ARIA only when semantics aren't enough.
- **Buttons vs. links**: actions are `<button>`, navigation is `<a>`. A styled `<div>` or `<span>` is invisible to assistive tech as a control.
- **Heading hierarchy**: components can't assume an `h1` is available. Default headings to `h2` or expose a `level` attribute.
- **Keyboard support**: every interactive element is keyboard reachable with a visible focus state.
- **Names and labels**: icon-only controls get an `aria-label`. Use `__()` / `esc_attr__()` for translatable strings.
- **Images**: every `<img>` needs `alt`. ACF image fields return `alt` when `return_format` is `array`. Decorative images get `alt=""`.
- **Color contrast**: text and background defaults pass WCAG AA. Tell the developer when a result depends on them choosing accessible colors.
- **Motion**: respect `prefers-reduced-motion` for any animation.
- **Focus management**: dismissible and expandable widgets manage focus, using `@alpinejs/focus` when needed.

Cite [WCAG 2.2](https://www.w3.org/TR/WCAG22/) or the [WAI-ARIA Authoring Practices](https://www.w3.org/WAI/ARIA/apg/) when recommending non-obvious patterns.

---

## Interactivity

Alpine.js is the interactivity layer. Plugins available: `@alpinejs/focus` (focus management) and `@alpinejs/persist` (`$persist()` for localStorage-backed state). Use vanilla JS only where Alpine doesn't fit, like heavy SDKs or third-party widgets. For Alpine APIs not used in the theme yet, cite the [Alpine.js docs](https://alpinejs.dev/start-here).

---

## Sourcing

When you use something that isn't already in this repo (a rare ACF field type, a `block.json` key, a WP API, an Alpine plugin), check the current official documentation and cite it in your reply or PR description. Keep doc links out of code comments.

- [WordPress Block Editor Handbook](https://developer.wordpress.org/block-editor/)
- [`block.json` reference](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-metadata/) and [block schema](https://github.com/WordPress/gutenberg/blob/trunk/schemas/json/block.json)
- [WordPress code reference](https://developer.wordpress.org/reference/)
- [ACF documentation](https://www.advancedcustomfields.com/resources/) and [ACF field type reference](https://www.advancedcustomfields.com/resources/#field-types)
- [Timber documentation](https://timber.github.io/docs/)
- [Alpine.js documentation](https://alpinejs.dev/)
- [WCAG 2.2](https://www.w3.org/TR/WCAG22/)

If you can't confirm an API exists, fetch the docs or ask the developer.

---

## Gotchas

- Never edit `theme.json` directly. It's generated from `src/theme-json/` by the build.
- The theme's version stays at `0.1.0` in `style.css`, `readme.txt` and `package.json`. It's the starting version for a generated project, not a bug. Starter releases are tracked in `packages.json` and `CHANGELOG.md` only.
- The theme's `acf-json/` folder auto-syncs ACF field groups. Put field group JSON there (or in a block's folder, for block-scoped fields) instead of asking for a manual import.
- PHP files use `// phpcs:ignore` on lines that intentionally break PHPCS rules, like inline array assignments in `render.php`.
