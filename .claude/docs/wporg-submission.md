# WordPress.org submission (Perxel Falling Effects)

Left for the owner after plan 001. Nothing here has been submitted.

1. Build: `composer run build` gives `dist/perxel-falling-effects.zip`; the 1.0.0 copy is `dist/perxel-falling-effects-1.0.0.zip` (dist/ is git-ignored, rebuild if missing).
2. Upload it at <https://wordpress.org/plugins/developers/add/> as `phucbm`. The slug `perxel-falling-effects` was free on 2026-12-14.
3. When the review team replies, answer with the text below (short, no list of changes).
4. After approval: follow `CLAUDE.md` -> Releasing ("First release of a new plugin").

## Reply text for the review team

> Hello, and thank you for the review.
>
> "Perxel" is our own brand (Perxel, perxel.com); we publish our plugins under it.
>
> What sets this plugin apart from the snow plugins already in the directory:
> 1. Each site gets its own look: the flakes are generated from a seed, and Generate rerolls it.
> 2. A live tuner on the site's own page (`?pxfe-tune`, administrators only).
> 3. About 7 KB gzipped on the front end, one WebGL draw call, no libraries.
> 4. Custom images and every setting are free; there is no Pro version.
> 5. Petals tumble in 3D.
> 6. Date windows (yearly, Lunar New Year dates) and page targeting.
> 7. Reduced motion, hidden tabs and slow devices are respected by default.
>
> The tuner uses lil-gui 0.20.0 (MIT), bundled in `assets/vendor/lil-gui/` with its licence. The readable source of the built scripts ships in `src/` and is on GitHub at https://github.com/perxel/wp-falling-effects. The plugin makes no external requests.
