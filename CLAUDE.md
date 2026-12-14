# CLAUDE.md

Guidance for working on this repository. This is the **only** agent/maintainer
document (see "Documentation rules" below).

## What this is

`perxel-falling-effects` - a **public** WordPress plugin (repo
`github.com/perxel/wp-falling-effects`, WordPress.org slug `perxel-falling-effects`,
published under the `phucbm` .org account, branded Perxel).

Falling snow, petals (hoa mai, hoa đào), leaves, confetti, hearts or any Media
Library image over a site, drawn with plain WebGL (one instanced draw call, the
motion computed in the vertex shader from time and a per-particle seed; WebGL2,
then WebGL1 + `ANGLE_instanced_arrays`, then a 2D canvas fallback). The look is
generated from a seed (Generate rerolls it), and an admin tunes it live on any
page with `?pxfe-tune` (lil-gui, bundled). A date window (optionally yearly, a
Tết table 2027-2040), page targeting (all / only / except) and "Who sees it"
(everyone / logged-in / admins) decide where the loader is printed.

Scaffolded from
[`perxel/wp-plugin-starter`](https://github.com/perxel/wp-plugin-starter).

**Upstream rule:** the starter is the source of truth for shared process - CI,
release/deploy, WordPress.org compliance rules, `.distignore`, build scripts, and
the "Releasing" and "Compliance" sections of this file. If you improve or fix one of
those while working here, make the same change in the starter too (or tell the
maintainer), so the next plugin inherits it. Plugin-specific code and listing art
stay here.

## Documentation rules

Every Perxel plugin follows these; they are owned by the starter.

- **`README.md` is public-facing only**: what the plugin does, screenshots,
  install, requirements, what data it stores / external services, license. No
  architecture, folder layout, build/lint/release steps, or "how to extend" -
  none of that belongs on the public page.
- **`CLAUDE.md` is the one and only file for developers and agents**:
  architecture, conventions, compliance, releasing. There is **no `AGENTS.md`**
  (and no second "playbook" file) - do not recreate it or duplicate content
  across the two. Claude Code reads `CLAUDE.md`; other agents can be pointed at it.
- `readme.txt` is the WordPress.org listing, `CHANGELOG.md` (optional) the
  changelog. Neither carries developer guidance.
- Master/source art for `.wordpress-org/` lives in `.claude/assets-src/`.
- `.env.local` holds credentials: never commit it (it is in `.gitignore`).
- `bin/*.sh` derive the slug from the main plugin file, so they are byte-identical
  across plugins - never hard-code a slug in them. Per-plugin Plugin Check
  suppressions go in `lint.yml` -> `ignore-codes`.
- `languages/` is optional; `.org` auto-loads translations.

## Layout

```
perxel-falling-effects.php  Main file: header, constants, autoloader, UI-kit loader, boot
uninstall.php               Deletes the option on delete
includes/Plugin.php         boot(): Admin, Frontend, Rest, Tuner
includes/Settings.php       The one option `pxfe_settings`: schema(), defaults(), sanitize(), ranges(); exported to JS
includes/Schedule.php       is_active( now ), window in the site timezone, yearly repeat, Tết table 2027-2040
includes/Targeting.php      matches(): all / only / except page ids; WPML ids mapped via `wpml_object_id` (only here)
includes/Frontend.php       Prints the loader when schedule (± 1 day), targeting and audience match; inline config; cache-plugin exclusions
includes/Tuner.php          `?pxfe-tune` + manage_options: lil-gui + tuner, REST url + nonce
includes/Rest.php           POST /pxfe/v1/settings (manage_options), sanitised via Settings, purges known page caches
includes/Admin.php          Settings -> Falling Effects screen (UI kit), save / generate / import handlers
includes/views/*.php        Dumb admin templates
src/engine/*.js             Engine source (ships in the zip: WordPress.org's source rule)
src/tuner/*.js              Tuner source
assets/js/pxfe.min.js       Built engine + loader (esbuild, committed)
assets/js/pxfe-tuner.min.js Built tuner (esbuild, committed)
assets/js/admin.js          Admin screen JS (media picker, generate)
assets/vendor/lil-gui/      lil-gui UMD build + LICENSE (MIT)
tests/                      demo.html (static engine page), engine.mjs + smoke.mjs (Playwright), php/ (plain-php checks)
vendor/perxel-ui/           Shared admin-UI kit v0.24.0
languages/                  .pot template
readme.txt / README.md      WordPress.org listing / public GitHub page
bin/                        build-zip.sh, update-ui.sh, check-suppressions.sh - identical in every plugin
.wordpress-org/             Listing assets (not shipped); masters in .claude/assets-src/
```

Build the JS with `npm install && npm run build` (esbuild); `npm run size`
prints the gzipped size of the front-end bundle (budget 15 KB, hard cap 20 KB).
The built files are committed; the plugin has no build step on install.

`includes/` is loaded by the `spl_autoload_register` in the main file (not
Composer). `Plugin::instance()->boot()` runs on `plugins_loaded`.

## Architecture

- **`Settings`** - `schema()` is the single source: every field's type, default,
  min/max/options. `sanitize()` walks it (clamps, types, drops unknown keys).
  `ranges()` holds each preset's "tasteful" Generate ranges. Both go to JS in
  the config, so the tuner and the admin screen never redefine them.
- **`Schedule`** - pure functions over a timestamp and the settings; the
  front end also gets the window as UTC timestamps and no-ops outside it, so a
  page cache can't keep it running past the end.
- **`Frontend`** - the only place that decides "print or not". Logged-out
  visitors get zero bytes unless audience is `everyone`.
- **Engine** (`src/engine/`) - `index.js` loader (schedule check, reduced
  motion, visibility, visitor toggle), `gl.js` WebGL2/1 renderer, `canvas2d.js`
  fallback, `atlas.js` sprite atlas drawn at runtime, `particles.js` per-instance
  attributes from a seeded PRNG, `rng.js`. Exposes `window.PXFE` (start/stop/
  update) for the tuner.
- **Tuner** - lil-gui bound to a live copy of the settings; uniform-only fields
  call `PXFE.update()`, sprite/count fields rebuild the atlas or instances.

## Conventions

- **Namespace** `Perxel_Falling_Effects\` - the slug (`perxel-falling-effects`) in
  `Ucfirst_Snake` form, so `WordPress.NamingConventions.PrefixAllGlobals`
  accepts it as the plugin prefix (Plugin Check does not read `phpcs.xml.dist`,
  so a `Vendor\Package`-style namespace would be flagged there). Sub-namespaces
  are fine (`Perxel_Falling_Effects\Admin\Foo` -> `includes/Admin/Foo.php`). Hooks,
  option keys and CSS classes stay `pxfe_` / `pxfe-`; constants `PXFE_`. Product
  name is the constant `PXFE_NAME` (no rebrand option).
- **Text domain** `perxel-falling-effects` (= the slug). JS i18n via `wp.i18n`
  (`wp_set_script_translations`); script deps include `wp-i18n`.
- **Escape at output, no blanket suppressions.** Never `phpcs:disable` a
  `WordPress.Security.*` sniff (EscapeOutput, NonceVerification) for a file or
  block - the WordPress.org review bot flags it as an escaping/nonce failure
  even when every value is escaped. **Escape late**: kit markup is echoed
  through `Admin::kit( \Perxel_UI::rows( ... ) )`, i.e.
  `echo wp_kses( $html, \Perxel_UI::allowed_html() )`; any other built HTML gets
  its own `wp_kses( $html, <narrow allowlist> )`. Never an `EscapeOutput`
  suppression, not even per line - the 2026-09-23 review of perxel-ai-translate
  rejected `echo $html; // phpcs:ignore ... escaped earlier`. No inline `on*`
  handlers in kit markup (kses strips them) - wire them in JS. Read-only
  `$_GET` flags get a per-line `NonceVerification.Recommended` ignore.
  `composer run lint` runs `bin/check-suppressions.sh`, which fails on blanket
  `WordPress.Security` disables and on any `EscapeOutput` suppression.
- Admin screens render inside `Perxel_UI_Layout::open()/close()` via
  `Admin::screen()`, which falls back to a plain notice if the kit is not
  vendored. Use the kit components (`rows()`, `notice()`, `toggle()`, `code()`,
  `meter()`, `progress_bar()`, `checkbox_group()`, `card()`) rather than
  hand-rolled markup. A bare `<input type="checkbox">` renders as a square box;
  the iOS switch is `Perxel_UI::toggle()` / the `.pxui-toggle` class. Figures
  (counts, totals) are a `rows()` group - label left, value as `content` right,
  `sub` for the qualifier, `tone` for good/warn/bad.
- Forms that can lose unsaved edits carry `data-pxui-dirty-guard` (kit >=
  0.20.0).

## The `vendor/perxel-ui/` kit

Standalone repo [`perxel/wp-plugin-ui`](https://github.com/perxel/wp-plugin-ui),
vendored via `bin/update-ui.sh <version>` (curl a tagged tarball into
`vendor/perxel-ui/`, Action Scheduler style - no Composer). Committed;
`.gitignore` keeps it out of the general `vendor/` ignore, `.distignore` strips
only its dev-only `showcase/`. Overwriting it can never change plugin behaviour
- the `loader.php` "highest version wins" negotiation picks the newest copy
across every active plugin, and a second copy is inert.

The version passed to `Perxel_UI_Loader::register()` in the main file **and** the
`vendor/perxel-ui/` contents must match the tag you vendored. Update both when
you run `bin/update-ui.sh`.

We host the kit's component showcase as a hidden maintainer-only screen
(`PERXEL_UI_SHOWCASE_HOSTED` + `Admin::can_see_showcase()`), so its own Tools
page is suppressed.

The starter does not commit the kit itself: a generated plugin vendors it as a
setup step (README step 4), and only when it has an admin screen.

### Plugins without an admin screen

The kit is optional. A plugin with no settings/admin screen (shortcode-,
editor- or front-end-only) does not vendor it, which keeps the zip and the
WordPress.org review smaller. In that case:

- Delete the UI-kit block in the main file (the `PERXEL_UI_SHOWCASE_HOSTED`
  define and the `loader.php` require / `Perxel_UI_Loader::register()` call).
- Delete `includes/Admin.php`, `includes/Settings.php`, `includes/views/`,
  `assets/css/admin.css`, `assets/js/settings.js` and their wiring in
  `Plugin` (`boot()` and the `activate()` defaults); make `uninstall.php` a
  no-op if nothing is stored.
- Keep `bin/update-ui.sh` (`bin/*.sh` stay byte-identical across plugins). The
  `!/vendor/perxel-ui/` line in `.gitignore`, the showcase line in
  `.distignore` and the kit prefixes in `phpcs.xml.dist` are harmless and can
  stay.
- In the plugin's own `CLAUDE.md`, drop this section and note "the kit is not
  vendored - no admin screen needs it", so nobody assumes it was lost.

If an admin screen is added later, run `bin/update-ui.sh` then.

## Before committing

```bash
php -l <changed files>
composer run lint          # phpcs - must stay green
composer run build         # bin/build-zip.sh - installable zip in dist/
```

`phpcs.xml.dist` curates the base `WordPress` standard: a terse-docblock house
style, and `PrefixAllGlobals` is told about both the plugin prefix and the
kit's (`perxel_ui` / `PERXEL_UI` / `Perxel_UI` / `pxui`). CI also runs the
official **Plugin Check** action against the built zip (not the raw checkout).

There are no automated tests and no WP in the lint environment - `phpcs` and
`php -l` verify syntax and style only. Behaviour must be smoke-tested on a real
WordPress site.

## Naming a plugin

Decide the name **before** scaffolding: the slug becomes the folder, main file,
text domain, namespace (`Ucfirst_Snake`), zip and repo, so renaming later touches
everything. Rules from the .org review team (perxel-tinymce-accordion, 2026-09-29):

- Pattern: `Perxel <Distinct Thing> for <Third-party>` - our brand first, the
  third-party trademark/project name last, only after `for` / `with`. Never first
  (`TinyMCE Accordion`), never mid-name (`Perxel TinyMCE Accordion`), never blended
  (`TinyPress`). The slug follows the same order (`perxel-accordion-for-tinymce`).
- "Perxel" is our own mark and the distinguishing term; the reviewer AI still
  lists it as a "potential trademark" - say in the reply that we own it.
- Adding a generic word (Simple, Easy, Advanced, Pro) does not make a name
  distinctive; the brand prefix does. Search the plugin directory + web for the
  name and its parts before submitting.
- The same rule covers `Plugin URI`, repo name, contributor display name and any
  logo or wordmark in the icon/banner - no third-party logos, and never imply
  endorsement.
- If a third-party name appears, add a one-line non-affiliation notice to
  `readme.txt` and `README.md` ("X is a trademark of Y. This plugin is independent
  and not affiliated with or endorsed by Y.").
- A rename is a new slug reservation: reply to the review email asking for it,
  upload a new zip at the "Add your plugin" page, keep the reply short and do not
  list the changes.

## WordPress.org / Plugin Check compliance

Rules that are not obvious and cost real time when re-derived per plugin:

| Rule | Why |
|---|---|
| Namespace root = slug in `Ucfirst_Snake` (`Perxel_Falling_Effects`) | `PrefixAllGlobals` accepts it as the prefix; a `Vendor\Package` namespace is flagged (`NonPrefixedNamespaceFound`) and Plugin Check ignores the `phpcs.xml.dist` prefix list |
| Custom-table names via `%i`, never string-concatenated | `WordPress.DB.PreparedSQL.NotPrepared` is **error-level** and blocks .org (see "Custom tables") |
| Name/slug = `<Our brand> <what it does>`; a third-party name (TinyMCE, WooCommerce, ACF, Elementor...) only at the END after `for` (`Perxel Accordion for TinyMCE`, slug `perxel-accordion-for-tinymce`) - see "Naming a plugin" | perxel-tinymce-accordion review 2026-09-29: "TinyMCE" mid-name with no `for` implies official affiliation |
| No `load_plugin_textdomain()` | .org auto-loads translations (slug == text domain); calling it on `plugins_loaded` is "too early" on WP 6.7+ |
| Prefix any variable you **assign** in a view (`$pxfe_url`); vars passed in via `extract()` are fine | `NonPrefixedVariableFound` fires on template-scope assignments |
| No `phpcs:disable WordPress.Security.*` anywhere in `includes/` or the main file, and no `EscapeOutput` suppression at all: escape late via `Admin::kit()` (`wp_kses` + `Perxel_UI::allowed_html()`) or `wp_kses()` with a narrow allowlist | Reviewers flag file-wide security disables (perxel-image-optimizer, perxel-ai-translate 2026-09-22) and per-line "escaped earlier" echoes (perxel-ai-translate 2026-09-23); `bin/check-suppressions.sh` enforces both |
| `set_time_limit()` etc.: `function_exists()` guard + inline `// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- <reason>` | discouraged-function warning |
| Calling another plugin's hooks (WPML `wpml_*`, WooCommerce): scope a `phpcs.xml.dist` exclude to the wrapper file **and** add the code to `lint.yml` -> `ignore-codes` | `NonPrefixedHooknameFound`; the two tools don't share config |
| No `'suppress_filters' => true` (Plugin Check **error**); `get_posts()` already defaults to it; for WPML use `do_action( 'wpml_switch_language', 'all' )` and restore | error-level `WordPressVIPMinimum...SuppressFilters_suppress_filters` |
| A MySQL `GET_LOCK` result must be checked; skip the guarded work when it isn't `1` | reviewer flagged an ignored lock result as a race condition |

The split that bites: **Plugin Check runs its own ruleset, not `phpcs.xml.dist`.**
Any suppression for a documented false positive goes in *both* places -
`phpcs.xml.dist` (for `composer run lint`) and `lint.yml` -> `ignore-codes`.

## Releasing

1. Bump the version in `perxel-falling-effects.php` (header + `PXFE_VERSION`) and
   `readme.txt` (`Stable tag`); add a changelog entry to both `readme.txt` and
   `CHANGELOG.md`. Merge to `main` first. Tag, plugin `Version:` and `Stable tag`
   must all be equal or the deploy fails before touching SVN.
2. Create the tag on `main` and publish a GitHub Release. `release.yml`'s `zip`
   job attaches `perxel-falling-effects.zip`; the `deploy` job commits trunk +
   `tags/<version>` + `.wordpress-org/` (-> SVN `assets/`) with the SHA-pinned
   10up action. It only runs when the repo variable `DEPLOY_TO_WPORG` is `true`.
3. Verify `https://wordpress.org/plugins/<slug>/` and
   `https://api.wordpress.org/plugins/info/1.0/<slug>.json` show the new version.
   Assets can 404 on `ps.w.org` for a while after the first commit (CDN lag).

### First release of a new plugin (the only manual bit is the review)

1. Upload `dist/<slug>.zip` at <https://wordpress.org/plugins/developers/add/>.
   No SVN repo exists until the review team approves it.
2. Secrets `SVN_USERNAME` / `SVN_PASSWORD`: set once as **org** secrets and grant
   this repo access (org -> Settings -> Secrets -> Repository access). Use an
   SVN-specific password if the wordpress.org profile offers one. Never paste it
   in chat or commit it.
3. Once approved: set the repo variable `DEPLOY_TO_WPORG=true`, run **Actions ->
   Release -> Run workflow** with the tag and `dry_run` on (default) to check the
   staging without committing, then publish the Release. The very first version
   deploys the same way as every later one - no manual SVN commit.
4. If automation ever breaks, plain `svn` works: check out
   `https://plugins.svn.wordpress.org/<slug>`, copy the `.distignore`-filtered
   build into `trunk/`, `.wordpress-org/*` into `assets/`, `svn cp trunk
   tags/<version>`, `svn ci`.

Notes: a large first commit (hundreds of vendored files) sits on "Committing
transaction..." for minutes - normal. The action strips the `v` from a `vX.Y.Z`
tag itself; on a manual run it can't, hence the explicit `VERSION`. Do not bump
versions, tag or publish releases without the maintainer asking.

Build artifacts (`dist/`) are never committed.
