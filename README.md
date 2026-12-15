# Perxel Falling Effects

Lightweight WebGL snow, petals and any falling object, run from the admin bar, with a look of your own. A free WordPress plugin by [Perxel](https://perxel.com/).

![Perxel Falling Effects](.wordpress-org/banner-1544x500.png)

[![Watch the 1-minute demo on YouTube](.wordpress-org/video-thumb.jpg)](https://youtu.be/1Er_6toY9oc)

**[▶ Watch the 1-minute demo](https://youtu.be/1Er_6toY9oc)**

| | |
|---|---|
| ![Fresh snow](.wordpress-org/gif-snow.gif)<br>**Fresh snow**: big soft clumps on a light breeze | ![Blizzard](.wordpress-org/gif-blizzard.gif)<br>**Blizzard**: strong wind, streaks on the fastest flakes |
| ![Hoa mai and hoa đào](.wordpress-org/gif-petals.gif)<br>**Hoa mai + hoa đào**: petals for Tết, tumbling in 3D | ![Settle at the bottom](.wordpress-org/gif-settle.gif)<br>**Settle at the bottom**: drifts that slowly melt |
| ![Push away](.wordpress-org/gif-cursor.gif)<br>**Cursor: push away**: flakes move out of the way | ![Your own images](.wordpress-org/gif-images.gif)<br>**Your own images**: PNG, WebP or SVG from the Media Library |

## What it does

- **Run it from the admin bar.** Logged in as an administrator, the ❄ menu at the top of every page picks the effect, what the cursor does, who sees it, when it turns off, and ticks Settle, Pause and Hide on phones. One click saves and clears the page cache.
- **Seven kinds of snow.** Still, light, fresh clumps, powder, late wet snow, blizzard and crystals, each with its own flake shapes and wind. Hoa mai and hoa đào fall as single petals that tumble in 3D; leaves, confetti, hearts, or up to 8 of your own images. No Pro version.
- **Snow that settles.** Optionally, flakes pile up along the bottom of the screen in drifts and slowly melt.
- **A cursor that follows physics.** Push flakes away, melt them into falling drops, pop them, or leave a swirl behind the mouse.
- **Your snowfall is yours.** Flakes are generated from a seed. **Generate** rerolls the look within tasteful ranges, and the fine-tuning panel (from the ❄ menu) adjusts colour, amount, size, speed and wind over your real design, then **Save**. Visitors never load the panel.
- **Light.** About 9 KB gzipped, one WebGL draw call, no jQuery or three.js, no image files for the presets, nothing drawn until the page has loaded.
- **When and where.** A start and end date (optionally every year, or the Lunar New Year dates for 2027-2040) and all, only or all-but-chosen pages.
- **Preview on a live site.** Show it only to logged-in users, administrators or chosen users until you pick Everyone.
- **Polite.** Pauses in hidden tabs, respects reduced motion, lowers its own count when slow, never blocks clicks, hidden from screen readers.

## How to use

Everything day to day is in the **❄ menu** in the admin bar, on any page of your site, for administrators. Each click saves at once and clears the page cache.

**Pick the effect.** Seven kinds of snow, Tết petals, leaves, confetti, hearts or your own images. Below it: Settle at the bottom, Pause, Hide on phones.

![The ❄ menu with the Effect list open](.wordpress-org/how-effect.png)

**Choose who sees it.** Everyone, all logged-in users, all admins, or the users you tick, so you can try it on a live site first. **Turns off** sets the last day with a date picker.

![Who sees it, with the list of users](.wordpress-org/how-who.png)

**What the cursor does.** Push away, melt, vanish or swirl, or off.

![The cursor menu](.wordpress-org/how-cursor.png)

**Fine-tune the look.** "Show fine-tuning panel" opens a small panel on the page: colour, amount, size, speed, wind and outline, with **Generate** for a new look and **Save**.

**Settings -> Falling Effects** keeps the rest: a start date, repeat (once, every year or every Tết), which pages, your own images, phones, reduced motion and a visitor button. The top shows what the menu and the panel have set.

![The settings screen](.wordpress-org/how-settings.png)

## Install

Upload the plugin to `/wp-content/plugins/perxel-falling-effects` (or install the zip from the Plugins screen), activate it, and use the ❄ menu in the admin bar on any page. **Settings -> Falling Effects** has the dates, pages and your own images.

## Requirements

WordPress 6.5 or newer, PHP 7.4 or newer. Visitors need a browser with WebGL (every current browser); older ones get a 2D canvas fallback.

## Data and external services

The plugin stores one option (`pxfe_settings`) and removes it when deleted. It makes no external requests; the tuner's lil-gui (MIT) is bundled.

## License

GPL-2.0-or-later.
