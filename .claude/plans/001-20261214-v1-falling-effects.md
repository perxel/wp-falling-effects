# 001: Perxel Falling Effects v1 (WebGL snow, petals, any falling object)

Written: 2026-12-14. Status: Done 2026-12-14
Depends on: none
Related: `CLAUDE.md` (starter rules: naming, compliance, releasing), `.wordpress-org/README.md` (listing art sizes). A client install follows in a separate private plan in that client's repo; nothing client-specific belongs in this public repo.

## Goal

A free WordPress plugin, `perxel-falling-effects`, that adds falling snow, petals (yellow apricot / "hoa mai", peach-cherry blossom / "hoa đào"), leaves, confetti or **any image** over a site. It should be the lightest one on WordPress.org and the easiest to make your own. v1 must be ready to install on a client site by about 2026-12-16 for Christmas. The WordPress.org submission comes after the run and is left for the owner.

### What makes it different (the listing must say this; checked against 9 plugins on 2026-12-14)

The other plugins: Weather Effect 5k+, WP Snow Effect 4k+, Snow Storm, Christmas Snow 3D (the only WebGL one, and it has no settings), Festival Snow Effect, Falling Things, DevVN Tết, FestivaAT and Season Particles. Most of them keep custom images, speed and size behind a paid Pro. None lets you tweak the effect live on the real page, and none gives each site its own look.

1. **Your snowfall is yours.** The flakes are generated from a seed: six-sided crystal shapes, a size mix, how they drift and how they look with depth. **Generate** rerolls the seed and the look within tasteful ranges, and the seed is saved. Two sites using the plugin never look the same unless they choose to.
2. **Tweak it live on your own page.** An admin opens any page with `?pxfe-tune` and gets a small lil-gui panel over the real design. Every change shows at once, and **Save** stores it. Visitors never load the panel.
3. **Lightest on the directory.** About 15 KB gzipped on the front end: one WebGL draw call, the motion worked out on the graphics card from time and a seed, no jQuery, no three.js, no CSS file, no image files for the presets (they are drawn at runtime).
4. **Any falling object, free.** Built-in presets plus up to 8 images from the Media Library (PNG, WebP, SVG), with no Pro tier. Every feature is free.
5. **Petals that tumble.** They turn in 3D as they fall, sway and catch the wind, instead of sliding down flat.
6. **When and where.** A date range (optionally repeating every year), and all pages or chosen pages (or all pages except some), set by the admin. A Tết preset fills in Lunar New Year's dates from a table (2027–2040).
7. **Polite by default.** It pauses when the tab is hidden, respects reduced motion, lowers its own count when the frame rate drops, never blocks clicks, and is hidden from screen readers.

## How to run (end to end, new session)

Say **"run plan 001"** in `~/PHUC-LOCAL/perxel/wp-falling-effects`. The run follows every step to the end without asking (perxel-plans: "Every plan runs end to end"). It may also be run as Part A of a client's install plan, from another folder: then every git command targets this repo by absolute path, and the client plan's single caffeinate replaces this plan's own.

## Owner decisions (2026-12-14)

| Topic | Decision |
|---|---|
| Name / slug | **Perxel Falling Effects**, slug `perxel-falling-effects` (free on WordPress.org on 2026-12-14), repo `perxel/wp-falling-effects` (public, made from `perxel/wp-plugin-starter`) |
| Kit | Built on `wp-plugin-starter` and its rules (`CLAUDE.md`): namespace `Perxel_Falling_Effects`, prefixes `PXFE` / `pxfe`. It has an admin screen, so it vendors the `perxel/wp-plugin-ui` kit at **v0.24.0** |
| Price | Free, every feature; no Pro, no upsell, no calls to outside services |
| Tech | Plain WebGL (WebGL2, then WebGL1 with instancing, then a 2D canvas fallback), no three.js. lil-gui (MIT) for the tuner, bundled, never from a CDN |
| Tuner | On the live page, for admins (`manage_options`), opened with `?pxfe-tune`; Save goes through a REST route checked by nonce and capability |
| Unique look | Seeded generation plus a **Generate** button (see the Goal) |
| When / where | Set by the admin in the plugin's settings: a date range (start and end, in the site's timezone; an optional "every year") and where (all pages, only chosen pages, or all except chosen pages) |
| Git | Commit **straight to `main`** and push, one commit per step. No tag, no GitHub Release, no WordPress.org submission (those wait for the owner's go) |
| Client install | Not in this plan. A separate private plan in the client's repo runs after this one |

## Ground rules

- Work in `~/PHUC-LOCAL/perxel/wp-falling-effects` on `main`. Commit per step and stage files by path (never `git add -A`). Push after every commit.
- After each step: `php -l` on the changed PHP, `composer run lint`, and the JS size check from step 3 once it exists. A step whose checks fail is fixed or reverted, never committed red.
- Keep the Mac awake for the whole run (perxel-plans `caffeinate` block, pid file `caffeinate-plan-001.pid`).
- **Time-box every wait.** Every script that loads a page has its own timeouts (about 5 s per wait, never `Promise.all` on events that may not fire) and a hard cap outside (`timeout 600`). A command that hits its cap is killed and recorded in the Run log, then the run goes on. Every subagent brief repeats these two lines.
- Subagents: mechanical work (token replace, art resizing, readme formatting) goes to `mechanical`. Design and code stay in the main session.
- The owner's browser is never used. All browser checks are headless (Playwright's Chromium is installed in `~/Library/Caches/ms-playwright`).
- Shared process (CI, release, compliance) follows the starter. A fix to it found here also goes into `perxel/wp-plugin-starter` as a PR, never pushed to its `main` (starter "Upstream rule").

## Pre-flight (the only point where the run may stop)

1. `git status` is clean and `main` matches `origin/main`. Stop if not.
2. `node -v` ≥ 20, `php -v` ≥ 8.1, `composer -V`, `npx @wp-playground/cli --version` (3.x) work. If Playground fails, record it and use the fallback in the decision rules. Don't stop for it.
3. `gh auth status` can push to `perxel/wp-falling-effects`. Stop if not.

Nothing else stops the run.

## Decision rules

| Situation | Do this |
|---|---|
| The front-end bundle goes over 15 KB gzipped (engine + loader; the tuner doesn't count) | Cut the least-used option (mouse interaction first, then the 2D fallback's extras), record it. Never over 20 KB |
| A Plugin Check or PHPCS finding can't be fixed cleanly | Follow the starter's compliance table. If it's a documented false positive, suppress it in both `phpcs.xml.dist` and `lint.yml` → `ignore-codes` with the reason. Never suppress `WordPress.Security.*` |
| WordPress Playground won't start | Smoke-test the PHP with `php -l` and lint only, test the engine on a static `tests/demo.html` page, and record "not tested in WordPress" in the Run log and the end report |
| A feature grows past about an hour beyond its step | Ship the smaller version, and record the rest under "Next (v1.1)" in the Run log |
| WebGL isn't available in headless Chromium | Use the `--use-angle=swiftshader` / `--enable-unsafe-swiftshader` flags. If it's still unavailable, test the 2D fallback and record that |
| The starter's files disagree with this plan | The starter wins on process (CI, release, compliance, docs rules); this plan wins on the plugin's features |
| Something visitors would see on a client site | Not in this plan (the client plan) |
| Listing art can't match the house style closely | Make the closest version, put a side-by-side with the AI Translate banner in `.claude/assets-src/compare.png`, and record it for the owner |

## Design

### Files (added to the starter's layout)

```
perxel-falling-effects.php     header, constants, autoloader, UI-kit loader, boot
includes/Plugin.php            boot(): Admin, Frontend, Rest, Tuner
includes/Settings.php          the one option `pxfe_settings`: schema(), defaults(), sanitize(), typed accessors; schema is the single source, exported to JS
includes/Schedule.php          is_active( now ), the date window in the site's timezone, yearly repeat, Tết table 2027–2040
includes/Targeting.php         matches( queried object ): all / only / except page IDs; WPML ids mapped through `wpml_object_id` (in this one file; see compliance)
includes/Frontend.php          enqueue the loader only when Schedule ± 1 day, Targeting and Who sees it match; inline config JSON; WP Rocket delay-JS exclusion filter
includes/Tuner.php             when `?pxfe-tune` and current_user_can( manage_options ): enqueue lil-gui + tuner, pass REST url + nonce
includes/Rest.php              POST /pxfe/v1/settings (permission_callback: manage_options), sanitize through Settings, purge page caches it knows (WP Rocket, LiteSpeed, W3TC via their public functions when they exist)
includes/Admin.php + views/    Settings screen with the UI kit (under Settings, not Tools: it's a site feature)
src/engine/*.js                engine source (readable, shipped in the zip for WordPress.org's source rule)
src/tuner/*.js                 tuner source
assets/js/pxfe.min.js          built engine + loader
assets/js/pxfe-tuner.min.js    built tuner
assets/vendor/lil-gui/         lil-gui ESM/UMD build + LICENSE (MIT)
tests/                         smoke.mjs (Playwright), demo.html (static engine page)
```

Build: `npm run build` = esbuild (a dev dependency in `package.json`) → `assets/js/*.min.js`. The built files are committed (the plugin has no build step on install). `src/` ships in the zip. The readme's "Source code" line points to `src/` and the GitHub repo.

### Engine

- **Render:** one full-viewport `<canvas>` (`position: fixed; inset: 0; pointer-events: none; z-index` from the settings, default 9999; `aria-hidden="true"`), with inline styles only. WebGL2 instanced quads, or WebGL1 + `ANGLE_instanced_arrays`, or a 2D canvas drawing the same sprites with a reduced count.
- **Motion on the graphics card:** each instance carries a seed, size, depth (0–1), speed, sway phase and amount, a tumble axis and rate, and a sprite index. The vertex shader works out the position from `uTime`, gravity, wind (with gusts: summed sines), sway, and a wrap-around with `mod` over the viewport plus a margin. The CPU does nothing per particle per frame; it only sets the uniforms.
- **Depth:** depth drives size, speed, alpha and a softer sprite variant (fake blur), so near flakes are big, fast and soft, and far ones small, slow and faint.
- **Tumble (petals, leaves, confetti):** a 3D rotation projected on the quad (the width scales by `cos` of the flip), with shading from the flip angle so the back of the petal reads darker.
- **Sprite atlas:** one texture built at runtime on a 2D canvas (up to 16 cells of 128 px):
  - Snow is generated from the seed: six-sided crystals (branch count, length, side spurs, thickness taken from the seed), plus soft round flakes. A **soft edge / shadow** colour is drawn into the sprite, so white snow reads on light backgrounds (setting, default off; the colour is user-set).
  - Hoa mai (5 rounded yellow petals, orange centre), hoa đào (5 notched pink petals, darker centre), leaves, confetti and hearts are drawn procedurally, with colour variants from the seed.
  - Custom images: up to 8 Media Library attachments (PNG, WebP, SVG, JPEG), loaded same-origin, drawn into atlas cells (keeping their ratio), each with a weight (how often it falls).
- **Count:** density × viewport area (so a phone gets fewer), plus a hard maximum (default 2,000; the tuner allows up to 10,000). DPR capped at 1.5 (setting).
- **Polite:** it pauses on `visibilitychange`. `prefers-reduced-motion` → off (setting: off / fewer and slower / ignore). If the first 90 frames average under 45 fps, it halves the count once, and does it again if needed (to a floor). Resize is debounced and keeps the instance data. An optional small visitor toggle (a corner button, "turn the effect off", stored in localStorage) is off by default.
- **Interaction (optional):** the pointer pushes flakes aside within a radius, done in the shader (setting, default off).
- **Schedule check in the browser too:** the config carries the start and end as UTC timestamps. The loader no-ops outside them, so a page cache can't keep it snowing after the end date. The server only adds the loader from 1 day before the window to 1 day after, so outside the window the site serves zero bytes.

### Settings (one option `pxfe_settings`; the schema lives in `Settings::schema()`, shared with JS)

- **Effect:** enabled; preset (`snow`, `hoa-mai`, `hoa-dao`, `mai-dao` (both), `leaves`, `confetti`, `custom`); seed (int); sprites (the generated kinds on or off); custom images (attachment id plus weight, up to 8).
- **Look:** colours (1–4, with weights), edge colour plus strength, min/max size (px), opacity range, depth spread, soft-near amount.
- **Motion:** density, max count, speed, gravity, wind (direction, strength, gusts), sway (amount, frequency), tumble (amount, speed), spin.
- **Scene:** z-index, interaction (off / push), its radius.
- **When:** start (date and time), end (date and time), repeat yearly (bool), use the Tết dates (bool; fills from 3 days before to 7 days after Lunar New Year, editable).
- **Where:** mode (`all` / `only` / `except`), page ids (pages, posts and the front page, picked with a searchable multi-select); hide on phones (bool) or a phone density multiplier.
- **Performance:** DPR cap, reduced-motion mode, auto-lower on/off.
- **Visitor toggle:** on or off, its corner.
- **Who sees it (preview mode), key `audience`:** `everyone` / `logged-in` (any logged-in user) / `admins` (`manage_options`). Checked on the server before anything is added to the page, so logged-out visitors get zero bytes. Page caches normally serve logged-out visitors from pages built without it; the admin screen's status line says "Preview: only logged-in users see it". Default `everyone` for new installs (owner, 2026-12-14: a client site starts on `logged-in` until the owner approves).

`Generate` (tuner and admin screen) sets a new seed and randomises Look and Motion within each preset's tasteful ranges (defined beside the schema). Locked fields (a lock icon per folder in the tuner) are kept.

### Admin screen (Settings → Falling Effects, UI kit components)

- Status at the top (`rows()`): Active now / Scheduled for … / Off, the preset and where it shows. Buttons: **Open live tuner** (opens the home page, or the first chosen page, with `?pxfe-tune` in a new tab), **Generate new look**.
- The sections: Effect (preset, custom images through `wp.media`), When, Where, Performance, Visitor toggle. Look and Motion are numeric fields too, for people who don't want the tuner. `data-pxui-dirty-guard` on the form.
- Export / Import the settings as JSON (a textarea), to copy a look between sites.

### Tuner (`?pxfe-tune`, admins only)

- lil-gui panel at the top right, with folders: Preset & look, Motion, Interaction, Performance, plus **Generate**, **Save**, **Reset to saved**, **Export JSON**, and **Hide panel** (so the screenshot is clean). Every change updates the running engine at once, through uniforms (no reload); a change to the sprites or count rebuilds the atlas or instances.
- **Save** POSTs the whole settings to `/wp-json/pxfe/v1/settings` with the REST nonce. The server sanitises through `Settings::sanitize()`, saves, purges caches it knows, and answers with the saved settings. The panel shows "Saved", or the error.
- Visitors and non-admins get no panel and no lil-gui: `?pxfe-tune` is ignored for them.

## Steps

1. **Scaffold from the starter.** Replace the six tokens as the starter README says (`Perxel_Falling_Effects`, `Perxel Falling Effects`, `perxel-falling-effects`, `wp-falling-effects`, `PXFE`, `pxfe`), rename the main file and `.pot`, write the one-liner ("Lightweight WebGL snow, petals and any falling object, with a live on-page tuner and a look of your own."), `bin/update-ui.sh 0.24.0` and the same version in `Perxel_UI_Loader::register()`, `composer install`. Fill in the plugin's `CLAUDE.md` ("What this is", Layout and Architecture for the files above) and delete the starter-only sections. Check: `php -l`, `composer run lint`, `composer run build` gives `dist/perxel-falling-effects.zip`, and CI goes green on push.
2. **Settings, Schedule, Targeting (PHP).** `Settings::schema()` / `defaults()` / `sanitize()` (every field clamped and typed, unknown keys dropped), `Schedule` (site timezone, yearly repeat, the Tết table 2027–2040, entered and double-checked against two sources: the Tết dates are well known, e.g. 2027-02-06, 2028-01-26), `Targeting` (all / only / except, front page, WPML mapping). Check: a small `tests/php/schedule-check.php` run with plain `php` covers the window edges, the yearly wrap across Dec→Jan, and the timezone.
3. **Engine.** `src/engine/` → `assets/js/pxfe.min.js`: WebGL2 / WebGL1 / 2D, shaders, the atlas generator (snow crystals from the seed, mai, đào, leaves, confetti, hearts, custom images, edge colour), depth, tumble, wind and gusts, the polite rules, the browser-side schedule. Plus `tests/demo.html`, which runs the engine with a settings JSON and shows the FPS. Check: `npm run build`; a size check script prints the gzip size (≤ 15 KB for the engine + loader); headless Chromium on `demo.html` for 5 s at 1440 × 900 and at 390 × 844 (each preset: no console errors, the canvas draws (a non-empty pixel read), the FPS is logged), screenshots in `tests/out/` (git-ignored).
4. **Frontend (PHP).** Enqueue the loader (`defer`, in the footer) only when the schedule (± 1 day), targeting and "Who sees it" match, inline the config, and add the WP Rocket delay-JS exclusion (`rocket_delay_js_exclusions`), plus a filter so other cache plugins can be added. Check: Playground (step 6's script, run early here) shows the canvas on a page in the window and none outside it.
5. **Admin screen + REST + tuner.** As in the Design section. Check: lint. In Playground: save in the admin screen → the option changes; the tuner loads only for admins with `?pxfe-tune`; Save through REST works with a nonce and fails without one (403); a non-admin gets 403.
6. **Smoke test in WordPress.** `tests/smoke.mjs`: start `npx @wp-playground/cli server --mount=.:/wordpress/wp-content/plugins/perxel-falling-effects --login` (a timeout on start). Activate, set the settings through WP-CLI in the blueprint, then headless: (a) the canvas is drawn on the home page, (b) zero bytes outside the date window, (c) `only` / `except` targeting, (c2) who sees it: `logged-in` → logged out gets no `pxfe` in the HTML, logged in gets the canvas; `admins` → a subscriber gets none, (d) reduced motion → no canvas, (e) the tuner and Save round trip, (f) 0 console errors, (g) Lighthouse-like timing: the loader's total blocking time is about 0 (measure the long tasks over 5 s), (h) the uninstall removes the option. Record the results in the Run log.
7. **Listing art, in the Perxel house style.** Match `perxel/wp-ai-translate` and `perxel/wp-image-optimizer` (their `.wordpress-org/` and `.claude/assets-src/`). **Banner:** the same blue gradient (sample the corner and centre colours from `~/PHUC-LOCAL/perxel/wp-ai-translate/.wordpress-org/banner-1544x500.png`), the white PERXEL wordmark at the top right (`~/PHUC-LOCAL/perxel/perxel-ui/perxel-logo.svg` or `~/PHUC-LOCAL/perxel/perxel/branding/perxel-logo.png`), **FALLING EFFECTS** big, bold and uppercase on the right, the tagline under it ("Lightweight WebGL snow, petals and any falling object."), and on the left the screenshot frame of a page with snow and the lil-gui tuner open. Real snow from the engine falls across the banner (render a frame of the engine over the HTML template). **Icon:** the same gradient rounded square, PERXEL at the top left, **FALLING EFFECTS** bottom left, plus a few of the generated crystals. Build both from an HTML template rendered in headless Chromium at 2× (masters in `.claude/assets-src/`: `banner-master.png`, `icon-master.png`, `template.html`), then export the exact sizes with `sips` (`banner-772x250`, `banner-1544x500`, `icon-128x128`, `icon-256x256`). Font: match the existing banners by eye. Put the side-by-side in `.claude/assets-src/compare.png` and look at it before committing. **Screenshots** (headless, from Playground): 1 snow with the tuner open, 2 hoa mai + hoa đào, 3 the admin screen (When / Where), 4 custom images falling, 5 Generate: the same page with two different seeds side by side.
8. **readme.txt + README.md.** The listing: the short description (≤ 150 characters), the Description leading with the 7 points in the Goal, a short "Compared with other snow plugins" paragraph that names no one ("no Pro tier", "about 15 KB", "WebGL, one draw call", "a look of your own"), FAQ (performance, caching plugins, reduced motion, accessibility, how to get a new look, Tết dates, custom images), Screenshots captions 1–5, the Source code line (`src/` + GitHub), the third-party library line (lil-gui, MIT, bundled), "This plugin makes no external requests", `Tested up to` = the newest WordPress at run time (check `https://api.wordpress.org/core/version-check/1.7/`), `Requires at least: 6.5`, `Requires PHP: 7.4`, `Stable tag: 1.0.0`, Changelog 1.0.0. README.md is public-facing only (the starter's docs rule). Also add `.claude/docs/wporg-submission.md`: the zip path, and the reply text for the review team (we own "Perxel"; the 7 points of difference; that lil-gui is bundled and MIT).
9. **Version 1.0.0 and the final checks.** Set the version in the header, `PXFE_VERSION`, `readme.txt` and `CHANGELOG.md`. Run `composer run lint` and `composer run build`. Run Plugin Check: CI on the push must be green (`gh run watch`, capped at 15 min). Copy the zip to `dist/perxel-falling-effects-1.0.0.zip`. No tag and no release.

## End

Set the Status to `Done 2026-12-xx`, tick the Run log, stop caffeinate, and report:
- the commits (links), the bundle size, the FPS numbers from step 3 and 6, and the screenshots and listing art to look at (paths)
- what's left for the owner: the WordPress.org submission (follow `.claude/docs/wporg-submission.md`), tag and release, the client install plan
- any decisions taken by the rules, and anything cut to "Next (v1.1)"

### Next (v1.1, not in this run)

Several scenes (e.g. Christmas and Tết each with their own dates and look, the first match wins), a Gutenberg block or shortcode for an effect inside one section only, and Lunar New Year dates beyond 2040.

## Run log

- [x] Pre-flight
- [x] 1 Scaffold from the starter
- [x] 2 Settings, Schedule, Targeting
- [x] 3 Engine
- [x] 4 Frontend
- [x] 5 Admin screen + REST + tuner
- [x] 6 Smoke test in WordPress
- [x] 7 Listing art
- [x] 8 readme.txt + README.md
- [x] 9 Version 1.0.0 and the final checks

Results so far (2026-12-14):
- Step 3: bundle 6.71 KB gzipped (engine + loader); every preset draws at 60 fps in headless Chromium (SwiftShader, WebGL2) at 1440 × 900 and 390 × 844, 0 console errors.
- Step 6 (`tests/smoke.mjs`, Playground, all passed): (a) canvas on home; (b) zero bytes 5 days before / 3 days after, loader but nothing drawn inside the 1-day pad; (c) only / except / front page; (c2) logged-in, admins, chosen users; (d) reduced motion off / fewer; (e) tuner for admins only, REST Save 200 with nonce, 401 without, 403 for a subscriber, Generate + Save round trip; (g) 7 ms blocking time over 5 s (117 flakes); (f) 0 console errors; (h) uninstall removes the option; (i) admin screen save + Generate.

Decisions taken by the rules:
- Tết table: Vietnam's dates (UTC+7). 2030 is 2 Feb in Vietnam, 3 Feb in China; checked against Vietnamese lunar calendars (2027, 2030), qppstudio's weekday table (2028-2036) and chinatravel.com / vclock.com.
- Starter fix (upstream rule): readme `Tested up to: 7.1` fails Plugin Check now that WordPress 7.2 is out. Fixed here; PR to the starter: perxel/wp-plugin-starter#10 (not merged).
- Generate lives in PHP (`Settings::generate()`), used by the admin screen and by the tuner through `POST /pxfe/v1/generate`, so there's one implementation.
- Owner, mid-run (2026-12-14): the OGCG install must be visible to `phucbm` only, so "Who sees it" gained a fourth choice, `users` (Chosen users, `audience_users` = usernames).

- Step 7 (redone 2026-12-14 on the owner's word): the banner and icon come from the shared sandbox `perxel/brand-assets` (entry `falling-effects`, PR there), the same template as AI Translate, captured at 4x into `.claude/assets-src/*-master.png`. The first hand-made HTML templates were dropped.
- Step 9: CI green on the 1.0.0 commit (PHPCS + Plugin Check). `dist/perxel-falling-effects-1.0.0.zip` built. No tag, no release.

Skipped (with the reason):
- Per-image weights are a comma-separated text field beside the media picker, not one input per image.

Left for the owner:
- WordPress.org submission (`.claude/docs/wporg-submission.md`), tag and GitHub Release.
- Merge perxel/wp-plugin-starter#10 (readme Tested up to 7.2).
- Merge the `falling-effects` entry PR in perxel/brand-assets.
