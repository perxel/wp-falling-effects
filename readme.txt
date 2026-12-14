=== Perxel Falling Effects ===
Contributors: phucbm
Tags: snow, christmas, falling, tet, webgl
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight WebGL snow, petals and any falling object, with a live on-page tuner and a look of your own.

== Description ==

Falling snow for Christmas, hoa mai and hoa đào petals for Lunar New Year, leaves, confetti, hearts, or any image you choose, drifting over your site. Light enough to leave on, and easy to make your own.

**1. Your snowfall is yours.** The flakes are generated from a seed: six-sided crystal shapes, a mix of sizes, how they drift, how they look with depth. **Generate** picks a new seed and a new look within tasteful ranges, and the seed is saved. Two sites using this plugin never look the same unless they choose to.

**2. Tweak it live on your own page.** Logged in as an administrator, pick **Falling Effects → Open live tuner** in the admin bar on any page (or add `?pxfe-tune` to its address) and a small panel appears over your real design. Every change shows at once, and **Save** stores it. Visitors never load the panel.

**3. Light.** About 7 KB gzipped on the front end: one WebGL draw call, the motion worked out on the graphics card from time and a seed, no jQuery, no three.js, no CSS file, and no image files for the presets (they are drawn in the browser).

**4. Any falling object, free.** Built-in presets plus up to 8 images from your Media Library (PNG, WebP, SVG, JPEG), each with its own weight. Every feature is free; there is no Pro version.

**5. Petals that tumble.** Petals, leaves and confetti turn in 3D as they fall, sway and catch the wind, instead of sliding down flat.

**6. When and where.** A date range in your site's timezone, optionally every year, and all pages, only chosen pages, or all pages except some. A Lunar New Year (Tết) option fills in the dates from a table for 2027 to 2040.

**7. Polite by default.** It pauses when the tab is hidden, respects the visitor's reduced-motion setting, lowers its own count when the frame rate drops, never blocks clicks, and is hidden from screen readers.

= Preview on a live site =

"Who sees it" shows the effect to everyone, to logged-in users only, to administrators only, or to the usernames you list. Visitors who are not included get no extra bytes at all, so you can try a look on a live site before you show it.

= Compared with other snow plugins =

There is no Pro tier: custom images, speed, size and dates are all in the free plugin. The front end is about 7 KB gzipped and draws everything in one WebGL call, with a 2D canvas fallback for old browsers. And because the look comes from a seed you can reroll and fine-tune on your own page, your snowfall is not the same one every other site has.

= Source code =

The readable source of the built scripts is in the plugin's `src/` folder and on GitHub: https://github.com/perxel/wp-falling-effects. Build with `npm install && npm run build`.

= Third-party library =

The live tuner uses lil-gui 0.20.0 (MIT licence, https://lil-gui.georgealways.com), bundled in `assets/vendor/lil-gui/`. It loads only for administrators with `?pxfe-tune`.

== External services ==

This plugin makes no external requests. Everything is bundled.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/perxel-falling-effects`, or install it from the Plugins screen.
2. Activate it. Snow starts falling on every page.
3. Go to **Settings -> Falling Effects** to choose the preset, the dates and the pages, or click **Open live tuner** to adjust the look on your own page.

== Frequently Asked Questions ==

= Will it slow my site down? =

The script is about 7 KB gzipped, loads deferred in the footer and does almost no work on the main thread: the graphics card moves every flake. If the first frames run under 45 fps it halves the number of flakes by itself. Outside the date window and on pages where it doesn't run, nothing is added to the page at all.

= Does it work with caching plugins? =

Yes. The script is excluded from WP Rocket's "Delay JavaScript", combine and defer options automatically, and saving the settings clears the page cache of WP Rocket, W3 Total Cache, WP Super Cache and LiteSpeed Cache. The end date is also checked in the browser, so a cached page stops by itself.

= What about visitors who prefer reduced motion? =

By default the effect is turned off for them. You can choose "fewer and slower" or ignore the setting instead.

= Is it accessible? =

The canvas is hidden from screen readers and never catches clicks or taps. You can add a small corner button that lets visitors turn the effect off; their choice is remembered in their browser.

= How do I get a new look? =

Click **Generate new look** on the settings screen, or **Generate** in the live tuner. Lock the Look or Motion group in the tuner to keep it while the rest changes.

= Which Tết dates does it use? =

The first day of the Lunar New Year in Vietnam (UTC+7) for 2027 to 2040, from 3 days before to 7 days after by default. Both numbers are editable.

= Can I use my own images? =

Yes: choose the Custom images preset and add up to 8 images from the Media Library. PNG and WebP with transparency look best.

= What happens to my data if I delete the plugin? =

Deleting the plugin removes its one settings option. Nothing else is stored.

== Screenshots ==

1. Snow on a page, with the live tuner open.
2. Hoa mai and hoa đào petals for Lunar New Year, tumbling as they fall.
3. The settings screen: when and where the effect runs, and who sees it.
4. Custom images from the Media Library falling.
5. Generate: the same page with two different seeds.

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

= 1.0.0 =
* First release: snow, hoa mai, hoa đào, leaves, confetti, hearts and custom images; seeded looks with Generate; the live tuner; date window with yearly repeat and Tết dates; page targeting; "Who sees it" preview mode; reduced motion, auto-lower and a visitor button.
