=== Advanced Custom Fields: SVG Icon Field ===
Contributors: Xavier Zalawa
Tags: acf, field, svg, symbol, icon
Requires at least: 3.6.0
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 1.2.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Add a new ACF field type: "SVG Icon" which allows you to select icon(s) from a SVG sprite.

== Description ==

…

= Compatibility =

This ACF field type is compatible with:
* ACF PRO 5 (version 5.5.0 or higher)

== Installation ==

1. Copy the `acf-svg-icon` folder into your `wp-content/plugins` folder
2. Activate the SVG Icon plugin via the plugins admin page
3. Create a new field via ACF and select the SVG Icon type
4. Read the description above for usage instructions

== Changelog ==

= 1.2.0 =
* Require PHP 8.0.
* Escape icon markup in acf_sprite_svg() and in the admin picker.
* Read SVG sprites only from the active theme, with a parent-theme fallback.
* Avoid PHP 8.2 dynamic property and filemtime warnings.

= 1.0.1 =
* Add compatibility for ACF Pro 5.7.x
* Introduce SVGO custom task `stripComments`
* Fix mistakes in README

= 1.0.0 =
* Initial Release.
