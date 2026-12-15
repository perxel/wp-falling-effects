=== Perxel Falling Effects ===
Contributors: phucbm
Tags: snow, christmas, falling, tet, webgl
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight WebGL snow, petals and any falling object, run from the admin bar, with a look of your own.

== Description ==

https://youtu.be/1Er_6toY9oc

Falling snow for Christmas, hoa mai and hoa đào petals for Lunar New Year, leaves, confetti, hearts, or any image you choose, drifting over your site. Light enough to leave on, and easy to make your own.

**1. Run it from the admin bar.** Logged in as an administrator, the ❄ menu at the top of every page picks the effect, what the cursor does, who sees it and when it turns off, and ticks Settle at the bottom, Pause and Hide on phones. One click saves and clears the page cache. The settings screen keeps the rest: start date, repeat, pages, your own images.

**2. Seven kinds of snow.** Still (straight down), light, fresh clumps, fine powder, late wet snow, blizzard and crystals, each with its own flake shapes and wind. Optionally the snow settles along the bottom of the screen in drifts and slowly melts.

**3. Your snowfall is yours.** The flakes are generated from a seed: crystal shapes, a mix of sizes, how they drift. **Generate** picks a new look within tasteful ranges. The fine-tuning panel (from the ❄ menu) changes colour, amount, size, speed, wind and outline over your real design, and **Save** stores it. Visitors never load the panel.

**4. A cursor that follows physics.** Flakes near the mouse can be pushed away and fall on, melt into drops that fall, pop, or swirl in its wake. Off on touch screens.

**5. Light.** About 9 KB gzipped on the front end: one WebGL draw call, the fall worked out on the graphics card from time and a seed, no jQuery, no three.js, no CSS file, no image files for the presets (they are drawn in the browser, in idle time after the page has loaded).

**6. Any falling object, free.** Hoa mai and hoa đào petals that tumble in 3D, leaves, confetti, hearts, and up to 8 images from your Media Library (PNG, WebP, SVG, JPEG), each with its own weight. Every feature is free; there is no Pro version.

**7. When and where.** A date range in your site's timezone, optionally every year, and all pages, only chosen pages, or all pages except some. A Lunar New Year (Tết) option fills in the dates from a table for 2027 to 2040.

**8. Polite by default.** It pauses when the tab is hidden, respects the visitor's reduced-motion setting, lowers its own count when the frame rate drops, never blocks clicks, and is hidden from screen readers.

= Preview on a live site =

"Who sees it" in the ❄ menu shows the effect to everyone, to logged-in users only, to administrators only, or to the users you tick. Visitors who are not included get no extra bytes at all, so you can try a look on a live site before you show it.

= Compared with other snow plugins =

There is no Pro tier: custom images, speed, size and dates are all in the free plugin. The front end is about 9 KB gzipped and draws everything in one WebGL call, with a 2D canvas fallback for old browsers. And because the look comes from a seed you can reroll and fine-tune on your own page, your snowfall is not the same one every other site has.

= Source code =

The readable source of the built scripts is in the plugin's `src/` folder and on GitHub: https://github.com/perxel/wp-falling-effects. Build with `npm install && npm run build`.

= Third-party library =

The fine-tuning panel uses lil-gui 0.20.0 (MIT licence, https://lil-gui.georgealways.com), bundled in `assets/vendor/lil-gui/`. It loads only for administrators who open the panel.

== External services ==

This plugin makes no external requests. Everything is bundled.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/perxel-falling-effects`, or install it from the Plugins screen.
2. Activate it. Snow starts falling on every page.
3. Use the ❄ menu in the admin bar on any page to choose the effect, who sees it and when it turns off, or open the fine-tuning panel to adjust the look. **Settings -> Falling Effects** has the start date, repeat, pages and your own images.

== Frequently Asked Questions ==

= Will it slow my site down? =

The script is about 9 KB gzipped, loads deferred in the footer and does almost no work on the main thread: the graphics card moves every flake, and the flake images are drawn in idle time after the page has loaded. If the first frames run under 45 fps it halves the number of flakes by itself. Outside the date window and on pages where it doesn't run, nothing is added to the page at all.

= Does it work with caching plugins? =

Yes. The script is excluded from WP Rocket's "Delay JavaScript", combine and defer options automatically, and saving the settings clears the page cache of WP Rocket, W3 Total Cache, WP Super Cache and LiteSpeed Cache. The end date is also checked in the browser, so a cached page stops by itself.

= What about visitors who prefer reduced motion? =

By default the effect is turned off for them. You can choose "fewer and slower" or ignore the setting instead.

= Is it accessible? =

The canvas is hidden from screen readers and never catches clicks or taps. You can add a small corner button that lets visitors turn the effect off; their choice is remembered in their browser.

= How do I get a new look? =

Pick another effect in the ❄ menu, or open the fine-tuning panel and click **Generate**, then **Save** when you like it.

= Which Tết dates does it use? =

The first day of the Lunar New Year in Vietnam (UTC+7) for 2027 to 2040, from 3 days before to 7 days after by default. Both numbers are editable on the settings screen.

= Can I use my own images? =

Yes: add up to 8 images from the Media Library on the settings screen, then pick Custom images under Effect in the ❄ menu. PNG and WebP with transparency look best.

= What happens to my data if I delete the plugin? =

Deleting the plugin removes its one settings option. Nothing else is stored.

== Screenshots ==

1. Fresh snow over a full-screen photo.
2. Hoa mai and hoa đào petals for Lunar New Year, tumbling as they fall.
3. The ❄ menu in the admin bar: effect, cursor, who sees it, when it turns off.
4. Snow settling along the bottom of the screen.
5. The settings screen: what the admin bar and the panel have set, then dates, pages and your own images.
6. Custom images from the Media Library falling.

== Changelog ==

= 1.1.0 =
* The admin bar's ❄ menu is the main control: effect (13 presets in groups), cursor, who sees it (everyone, logged-in users, admins or chosen users), when it turns off (a date picker), Settle, Pause and Hide on phones, the fine-tuning panel and the settings. Each change saves at once and clears the page cache.
* Seven snow presets: still, light, fresh, powder, wet, blizzard and crystals, each with its own flake shapes (soft dots, clumps, grains, six-sided crystals) and wind. Hoa mai and hoa đào fall as single petals.
* Settle at the bottom (snow only): flakes pile up along the bottom of the screen in drifts and slowly melt. Pile height and melt speed can be set.
* Streak: fast flakes stretch along their path, for wet snow and blizzards.
* Cursor modes that follow physics: Push away (flakes are shoved and fall on), Melt (they shrink into a drop that falls), Vanish (they pop) and Swirl (a wake behind the mouse).
* The fine-tuning panel is simpler: the main controls first, the rest under Advanced, with hints and an unsaved marker. It stays open from page to page and keeps unsaved changes; it can be hidden without closing.
* The settings page keeps only what isn't in the admin bar or the panel (start date, repeat, pages, your own images, phone density, reduced motion, visitor button, technical) and summarises the rest, so every setting lives in one place. Saving it leaves the other settings as they are. Repeat is one choice: once, every year or every Tết.
* Faster start: the flake images are drawn in idle time after the page has loaded, so the effect no longer blocks the page.
* Fix: a blank strip 150 px tall under the footer on every page while Settle at the bottom is off (the pile's canvas sat in the page instead of pinned to the screen).

= 1.0.0 =
* First release: snow, hoa mai, hoa đào, leaves, confetti, hearts and custom images; seeded looks with Generate; the live tuner; date window with yearly repeat and Tết dates; page targeting; "Who sees it" preview mode; reduced motion, auto-lower and a visitor button.
