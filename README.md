# Perxel Falling Effects

Lightweight WebGL snow, petals and any falling object, with a live on-page tuner and a look of your own. A free WordPress plugin by [Perxel](https://perxel.com/).

![Perxel Falling Effects](.wordpress-org/banner-1544x500.png)

## What it does

- **Your snowfall is yours.** Flakes are generated from a seed: six-sided crystals, a mix of sizes, how they drift. **Generate** rerolls the look within tasteful ranges.
- **Tweak it live.** As an administrator, pick **Falling Effects → Open live tuner** in the admin bar (or add `?pxfe-tune` to any page) to adjust the effect over your real design, then **Save**. Visitors never load the panel.
- **Light.** About 7 KB gzipped, one WebGL draw call, no jQuery or three.js, no image files for the presets.
- **Any falling object, free.** Snow, hoa mai, hoa đào, leaves, confetti, hearts, or up to 8 of your own images. No Pro version.
- **Petals that tumble** in 3D as they fall.
- **When and where.** A date range (optionally every year, or the Lunar New Year dates for 2027-2040) and all, only or all-but-chosen pages.
- **Polite.** Pauses in hidden tabs, respects reduced motion, lowers its own count when slow, never blocks clicks, hidden from screen readers.
- **Preview on a live site.** Show it only to logged-in users, administrators or chosen usernames until you are ready.

| | |
|---|---|
| ![Snow with the live tuner](.wordpress-org/screenshot-1.png) | ![Hoa mai and hoa đào](.wordpress-org/screenshot-2.png) |
| ![Settings](.wordpress-org/screenshot-3.png) | ![Two seeds](.wordpress-org/screenshot-5.png) |

## Install

Upload the plugin to `/wp-content/plugins/perxel-falling-effects` (or install the zip from the Plugins screen), activate it, then go to **Settings -> Falling Effects**.

## Requirements

WordPress 6.5 or newer, PHP 7.4 or newer. Visitors need a browser with WebGL (every current browser); older ones get a 2D canvas fallback.

## Data and external services

The plugin stores one option (`pxfe_settings`) and removes it when deleted. It makes no external requests; the tuner's lil-gui (MIT) is bundled.

## License

GPL-2.0-or-later.
