=== Perxel Falling Effects ===
Contributors: phucbm
Tags: tag-one, tag-two
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight WebGL snow, petals and any falling object, with a live on-page tuner and a look of your own.

== Description ==

A longer description of what the plugin does and who it is for. Explain the
problem it solves and how it works in two or three short paragraphs.

**Key features**

* Feature one
* Feature two
* Feature three

== External services ==

<!--
Delete this whole section if the plugin does not contact any third-party
service. If it does, WordPress.org requires you to list every service, what
data is sent, when, and links to that service's terms and privacy policy.
-->

This plugin does not connect to any external services.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/perxel-falling-effects`, or install it from the Plugins screen.
2. Activate it.
3. Go to **Tools -> Perxel Falling Effects** to configure it.

== Frequently Asked Questions ==

= A question people actually ask? =

The answer.

= What happens to my data if I delete the plugin? =

Deleting the plugin removes its settings option. Content it created in your
posts or media library is left untouched.

== Screenshots ==

1. The Settings screen.

== Changelog ==

= 0.0.3 =
* Docs: the shared admin-UI kit is optional. Plugins without an admin screen skip vendoring it; `CLAUDE.md` -> "Plugins without an admin screen" lists what to remove.

= 0.0.2 =
* Admin output is escaped late: `Admin::kit()` echoes through `wp_kses()` with the shared UI kit's `Perxel_UI::allowed_html()` (kit 0.23.0+). `bin/check-suppressions.sh` also fails on any `EscapeOutput` suppression.

= 0.0.1 =
* First release.
