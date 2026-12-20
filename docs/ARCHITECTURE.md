# FairTPRM architecture guide

How the application is laid out, how a request flows through it, and the rules every change follows.
Read this before adding a page, class, endpoint, schema change or translation.

## Layout

```
web/
  <page>.php                  One file per page. Kept short: access check, load data, include the parts.
  api/                        JSON and file endpoints used by the pages (session auth).
  api-v2/ (in includes/)      The versioned REST API for integrations (token auth).
  cron/                       Scheduled jobs. The schedule itself lives in includes/cron-jobs.php.
  app/
    css/                      Shared styles. css/dark/ is generated (see Dark mode).
    js/                       One script per behavior or page. No inline JavaScript.
    icons/ flags/ fonts/      Bundled assets, served from the app itself (no CDNs).
  includes/
    init.php                  Bootstrap: config, session, security headers, autoloader, helpers.
    classes/                  One class per file, named after the class (autoloaded).
      <Class>/                A large class keeps its parts here (traits), loaded by <Class>.php.
    pages/<page>/             Everything that belongs to one page:
      actions.php             Form posts: CSRF check, call the service, post/redirect/get.
      helpers.php             Functions only this page uses.
      style.php               The page's styles.
      cards/<card>.php        One file per card or section, in the order the page shows them.
    admin/                    Admin settings sections (admin.php?section=...).
    sidebar_nav.php           The left menu's outline. Its setup, menus and script live in sidebar/.
    partials/                 Pieces shared by several pages (command palette, modals).
    i18n/<locale>.php         UI strings (en, es, fr, hi, it, pt, uk, zh-Hans).
  sql_updates/v3.0.1.sql      Schema changes for this release (idempotent).
  init-db/                    Schema for a fresh install.
```

Rule of thumb: business rules live in a class under `includes/classes`, never in a page or card. Pages and cards
only call services and print the result.

## Size and structure limits

- PHP files stay at or under about 560 lines. When a file grows past that, split it:
  a page into `includes/pages/<page>/` parts, a class into traits under `includes/classes/<Class>/`.
- Files that are still over the limit are on a shrink-only list in the test suite. A listed file may not grow,
  and new files may not be added to the list.
- Comments are short and plain: what the code is for and why, not a restatement of the code.
- A split must not change behavior. Compare the page's HTML before and after (ignoring tokens) and run the
  suite.

## A request, start to finish

1. The page includes `includes/init.php`, which sets up the session, security headers (including a per-request
   CSP nonce) and the class autoloader.
2. `requireAuth()` sends anonymous users to the login page. The page then checks the role or the service's
   access rule (for example `ContractService::canView`) and returns 403 or 404 early.
3. On POST, `actions.php` validates the CSRF token, calls the service, stores a flash message and redirects
   back (post/redirect/get), usually to the card the user was working in.
4. On GET, the page loads its data and includes its cards. Output always goes through `e()`.

## Security rules (every change)

- **Escape output:** everything printed into HTML goes through `e()`. User data never reaches a script, a
  style, an event handler attribute or a URL without encoding.
- **No inline JavaScript.** The CSP blocks it. Behavior is wired with `data-*` attributes and a script in
  `app/js/` that adds listeners.
- **CSRF on every state change:** every POST form carries `csrf_token`, and the handler checks it first.
- **Authorize every object, read and write separately:** check that the user may see or change *this* record,
  not just that they have the role. Never trust an id because the UI only offered allowed ones.
- **Re-validate everything** the UI restricts: enums, dates, lengths, file types (by content, not name).
- **SQL is parameterized.** `Database::update()` builds named parameters, so its WHERE clause must use named
  parameters too (`'id = :id'`); positional `?` there fails silently.
- **Uploads:** check size, detect the type from the content, virus scan, store encrypted, serve as an
  attachment with `nosniff`.
- **Secrets** come from configuration, never from code, and are never logged.
- **Audit:** state changes are recorded (the audit log, and for contracts the hash-chained contract log).

## Database and schema changes

- Add schema changes to `sql_updates/v3.0.1.sql`. Every statement is idempotent ("create if missing", "add the
  column if missing") and must run on both MySQL and MariaDB. Running the file twice must be a no-op.
- Statements run in order: a column added to a table must come after that table's `CREATE`.
- A no-op in a prepared-statement block is `DO 0`, not `SELECT 1`.
- Foreign key and index names are global per database: check that a name is not already taken.
- The database stores UTC (`NOW()`); PHP runs in the app's time zone. Convert when displaying.
- Never drop a database or a table in an update. Rename instead if something must go away.

## Translations

- All UI text goes through `t('namespace.key', ...)`. Placeholders use `%s` / `%d` or positional `%1$s`.
- Add every new key to all eight locale files. When the English meaning of a key changes, add a new key
  instead of editing the old one, so other languages are not left saying the old thing.

## Dark mode

Dark-mode styles are generated from the light styles into `app/css/dark/`. After changing any style, regenerate
them; the suite fails when a dark sheet is stale.

## Modules and roles

- Optional modules (CLM, CCPA) are switched on in Admin > Features. Code that belongs to a module checks the
  switch (for example `ContractService::enabled()`) and does nothing when it is off.
- Roles are ACL groups. Check roles through the service's access helpers, not by comparing group names in pages.

## Scheduled jobs

`includes/cron-jobs.php` is the single source of truth for jobs and their schedule. Add a job there and the
crontab and the Scheduler page follow.

## Adding things: checklists

**A page:** `<page>.php` (outline only) plus `includes/pages/<page>/` parts; a sidebar link; access check; CSRF on
posts; strings in all locales; dark sheet regenerated; a browser test if it has forms or `data-*` behavior.

**A class:** `includes/classes/<Class>.php`, one class per file. Add it to the Dockerfile's class copy list and
its verification list. Split into traits under `includes/classes/<Class>/` before it passes the size limit.

**An endpoint:** under `api/`; authenticate, authorize the object, allow only the methods it needs, send
`nosniff` and the right content type. Add it to the lockdown allow list so it works when lockdown is on.

**A schema change:** `sql_updates/v3.0.1.sql`, idempotent, MySQL and MariaDB, run twice to prove it.

## Testing

Every change runs the full test suite before it ships. A bug fix ships with a test that fails on the broken code
and passes on the fix. Anything with a form, a modal or `data-*` behavior is tested in a real browser, because
a hand-built request cannot show that the browser dropped a field.
