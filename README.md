# Advanced Plumbing & Drain rebuild (WordPress + SiteOrigin)

Concept rebuild of https://advancedplumbingsf.com as a fast custom WordPress theme. Every page is a SiteOrigin Page Builder layout made from standard SiteOrigin widgets, so the team builds and edits pages exactly the way they do today.

Concept by Abdullahi Afolabi. Not affiliated with Advanced Plumbing & Drain.

Live test site: https://quick-plum-meerkat-93.hostingersite.com (noindex)

## Results

PageSpeed Insights, measured on the live site and on the test site:

- **Live homepage:** 56 on mobile, 45 on desktop.
- **Rebuilt homepage:** 99 on mobile, 100 on desktop.
- **Rebuilt services page:** 88 on mobile, 99 on desktop.
- All 103 URLs from the current site were rebuilt and checked.
- Saving in the editor was tested by hand in wp-admin: edit the hero, press Update, check the front end, then revert.

## What is in the theme

- **A classic theme** (`theme/advanced-plumbing`) with a new header and footer, built for SiteOrigin Page Builder.
- **Custom SiteOrigin widgets** (`widgets/`):
  - Service Cards;
  - Call Card;
  - AP Visit (map and contact details), placed once in a "Before footer" widget area so it appears on every page.
- **Dark rows are tagged automatically**, so the text colour follows the background without manual classes.
- **Inner pages:** alternating full-width sections, split rows, link tiles, and a page title band with a lead line, call and book buttons, and the star rating.
- **Reviews, a contact form, and SEO tags with JSON-LD schema**, in `inc/`.
- **Assets are versioned by file modification time**, so updates reach browsers straight away. HTML caching rules for Hostinger are in `tools/htaccess-cache.conf`.

## Tools

- `tools/convert.py`: turns the crawled pages of the live site into SiteOrigin Page Builder JSON, so the content moves across without retyping.
- `tools/deploy.sh`: syncs the theme to the Hostinger site over SSH. `--seed` also imports pages and posts; use `AP_ONLY=pages,posts` to limit what is imported.

## Lessons recorded in the code

- SiteOrigin multi-value fields (spacing, button rounding) must be strings such as `"25px 25px"`. An array breaks the page or the editor's save.
- A nested `:has()` inside `:has()` is invalid CSS and silently drops the whole rule.

## Branches

`main` holds releases, `develop` integration, and `feature/*` the work in progress.
