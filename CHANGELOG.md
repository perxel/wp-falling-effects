# Changelog

All notable changes to this plugin are documented here. This file mirrors the
`== Changelog ==` section of `readme.txt` (keep the two in sync).

## Unreleased

* Fix: a blank strip 150 px tall under the footer on every page while Settle at the bottom is off (the pile's canvas sat in the page instead of pinned to the screen).

## 1.1.0

* The admin bar's ❄ menu is the main control: effect (13 presets in groups), cursor, who sees it (everyone, logged-in users, admins or chosen users), when it turns off (a date picker), Settle, Pause and Hide on phones, the fine-tuning panel and the settings. Each change saves at once and clears the page cache.
* Seven snow presets: still, light, fresh, powder, wet, blizzard and crystals, each with its own flake shapes (soft dots, clumps, grains, six-sided crystals) and wind. Hoa mai and hoa đào fall as single petals.
* Settle at the bottom (snow only): flakes pile up along the bottom of the screen in drifts and slowly melt. Pile height and melt speed can be set.
* Streak: fast flakes stretch along their path, for wet snow and blizzards.
* Cursor modes that follow physics: Push away (flakes are shoved and fall on), Melt (they shrink into a drop that falls), Vanish (they pop) and Swirl (a wake behind the mouse).
* The fine-tuning panel is simpler: the main controls first, the rest under Advanced, with hints and an unsaved marker. It stays open from page to page and keeps unsaved changes; it can be hidden without closing.
* The settings page keeps only what isn't in the admin bar or the panel (start date, repeat, pages, your own images, phone density, reduced motion, visitor button, technical) and summarises the rest, so every setting lives in one place. Saving it leaves the other settings as they are. Repeat is one choice: once, every year or every Tết.
* Faster start: the flake images are drawn in idle time after the page has loaded, so the effect no longer blocks the page.

## 1.0.0

* First release: snow, hoa mai, hoa đào, leaves, confetti, hearts and custom images; seeded looks with Generate; the live tuner; date window with yearly repeat and Tết dates; page targeting; "Who sees it" preview mode; reduced motion, auto-lower and a visitor button.
