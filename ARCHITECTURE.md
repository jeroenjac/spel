# Architecture

Technical orientation for AI agents working on this codebase. For collaboration rules, see
`AGENTS.md`. For setup/deployment instructions, see `README.md`. For design rationale and
hosting decisions, see `docs/ONTWERP.md` (Dutch).

## Stack

- PHP 8, no framework, no Composer, no build step.
- MySQL/MariaDB in production; SQLite for local/dev and tests (same code, different `db_dsn`).
- No JavaScript by default. A few small, targeted `<script>` blocks exist (search-as-you-type
  toy/member pickers, client-side image resize before upload, date-picker-on-click) — added only
  for a specific, justified need, not as a general pattern.
- This is deliberate: the whole app must fit comfortably on the smallest shared-hosting plan.
  These constraints are intentional and must be preserved. Do not introduce frameworks, Composer
  dependencies, package managers or build steps without explicit user approval.

## Request flow

Two front controllers, each with its own flat `$routes` map (`'page-key' => 'function_name'`)
and a shared `dispatch()` helper that calls the matching function or renders a 404:

- `public/index.php` — public site (`?p=speelgoed`, `?p=agenda`, …), handlers in `app/site.php`.
- `public/beheer/index.php` — admin area, session-based login gate, handlers in `app/pages.php`
  (`page_*` functions, e.g. `page_toys`, `page_loan_create`).

`url($page, $params)` builds links; `asset($path)` prefixes `ROOT_REL` (different per front
controller, since `beheer/` is one directory deeper).

Lifecycle of a request: the front controller runs first (in `beheer/`, it also checks the login
session before anything else); `dispatch()` then picks the matching handler. That handler either
processes a POST (checking a CSRF token, saving, then redirecting — the post/redirect/get
pattern) or gathers data and calls `render($view, $data, $title)`, which includes the view
template and wraps it in `views/layout.php`.

## Directory structure

```
app/
  bootstrap.php     loads config(), requires the other app/ files
  db.php             DB connection + schema bootstrap + demo seed data
  helpers.php        escaping, forms, dates, uploads/image resize, CSRF, dispatch()/url()
  pages.php          admin page handlers (page_*)
  site.php           public site page handlers (site_*)
  view_helpers.php   small reusable HTML snippets (e.g. loan_actions(), loans_table())
  views/             PHP templates; views/site/ are the public pages
public/
  index.php          public front controller
  beheer/index.php   admin front controller
  assets/            CSS
  uploads/           user-uploaded images (gitignored, except .gitkeep)
database/schema.sql  table definitions
bin/                 CLI scripts (init-db.php, import-wordpress.php, demo-uitleningen.php)
tests/               http_test.php + run.sh (see Testing below)
config.example.php   template for config.php (gitignored)
```

## Configuration

`config()` (in `app/bootstrap.php`) loads `config.php` (or the path in env var
`SPEELOTHEEK_CONFIG`, used by tests to point at a throwaway config) and merges in defaults. Keys:
`db_dsn`, `db_user`, `db_pass`, `password` (admin password, empty disables login), `uploads_path`,
`loan_days`, `site_name`, `tagline`, `email`, `opening_day`, `opening_hours`, `facebook`,
`instagram`. `config.php` and `public/uploads/` are both gitignored — deliberately, so deploying
by `git pull` never overwrites them.

## Data model

Five tables (`database/schema.sql`):

- `members`: registered members.
- `toys`: items available for lending (tracked via a `status`, e.g. available/on loan/in repair).
- `loans`: connects a toy to a member and tracks the lending period and due date.
- `news`: news articles.
- `events`: closures and activities shown on the public agenda.

## Testing

`bash tests/run.sh` starts a throwaway PHP dev server against a temporary SQLite database and
runs `tests/http_test.php`, an end-to-end HTTP test suite (no test framework/dependency). Run
this after any change; all tests must pass before anything reaches `main`.

## Branches

- `main` — the full application.
- AI working branches — temporary branches used for development and experimentation.
- `preview/alleen-assortiment` — a deliberately stripped demo for an early public preview.

Current branch names are best tracked in GitHub itself, not in this document.

See `AGENTS.md` for what may be pushed where, and when.

## Keeping this document accurate

When changing application structure, request flow, configuration, data model or testing
procedures, update this document if the documented behaviour or structure changes.

Do not document planned or hypothetical functionality as if it already exists.
