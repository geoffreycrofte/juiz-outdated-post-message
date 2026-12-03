=== Juiz Outdated Post Message ===
Contributors: CreativeJuiz
Donate link: https://www.paypal.com/cgi-bin/webscr?cmd=_donations&business=P39NJPCWVXGDY&lc=FR&item_name=Juiz%20Outdated%20Post%20Message%20%2d%20WP%20Plugin&item_number=%23wp%2djodpm&currency_code=EUR&bn=PP%2dDonationsBF%3abtn_donate_SM%2egif%3aNonHosted
Tags: outdated, old post, notice, message, content age
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

This plugin adds a message before or after your post content when this post is outdated

== Description ==

This plugin adds a message before or after (or both) your post content when this post is outdated.
Your visitors know when a post is a little bit outdated and read the content keeping its age in mind.

**Features**

* Choose the place where the message is displayed (before or after the content, or both)
* Choose which type of posts that are concerned
* Custom delay for each post
* Hide the message for a specific post (directly from the edition page)
* Shortcode and template function
* Lots of hooks (for developers)

**A full documentation is coming.**

**If you find a bug, please, [tell me](https://wordpress.org/support/plugin/juiz-outdated-post-message)!**

Want to translate this plugin? Contribute on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/juiz-outdated-post-message/).


== Installation ==

You can use one of these two methods:

**Installation via your WordPress website**

1. Go to the **admin menu 'Plugins' -> 'Add New Plugin'** and **search** for 'Juiz Outdated'
1. **Click** 'install' and **activate it**
1. (optional) Configure the plugin in **Settings -> Outdated Post Message**

**Manual Installation**

1. **Download** the plugin
1. **Unzip** `juiz-outdated-post-message` folder to the `/wp-content/plugins/` directory
1. **Activate the plugin** through the 'Plugins' menu in WordPress
1. Done!


== Frequently Asked Questions ==

= No question for the moment =


== Screenshots ==

1. The options page
2. The metabox in a post edition (specific options)
3. The message displayed before the content

== Changelog ==

= 1.2.1 =
* **Settings page redesign**: sections as cards, choices as tiles (post types with their icon, message position with a layout sketch), sticky save bar.
* Live preview of the message, updated as you type the message or change the delay.
* Copy button for the `[outdated]` shortcode.
* Revolut donation link next to PayPal.
* Accessibility: native inputs kept visible, visible focus, reflow down to 320px, forced-colors and reduced-motion support.

= 1.2.0 =
* **Block editor**: the per-post options are now a native panel of the sidebar (WordPress 6.6+). The classic editor keeps the metabox.
* Tested up to WordPress 7.1

= 1.1.0 =
* **Security**
 * Nonce and capability checks when saving per-post options
 * Settings are sanitized (message, post types, delay) and every admin output is escaped
 * `manage_options` capability for the settings page
* **Bug fixes**
 * Per-post options were reset when a post was saved without the metabox (scheduled publication, Quick Edit, bulk edit, hidden metabox)
 * Age computed in GMT (no more timezone offset)
 * No PHP 8 warning when the `[outdated]` shortcode is used on a non-outdated post
 * Message only injected in the main content of singular views (no longer in excerpts, feeds or REST responses)
 * No warning when settings are missing (e.g. network activation)
 * Uninstall now also removes per-post options
* **Accessibility (RAWeb / WCAG 2.1 AA)**
 * Grouped settings use fieldset/legend, units and help texts linked to their fields
 * Contrast fixes, decorative icons hidden from assistive technologies, proper heading hierarchy
 * Front message exposed as a note, visible border in forced-colors mode
* **Compatibility**
 * Tested up to WordPress 7.1, requires PHP 7.4+
 * Admin styles moved to an enqueued stylesheet

= 1.0.5 =
* **Some security improvements**
 * Better output escaping
 * Securing file direct access
* Tested on the latest WordPress version

= 1.0.4 =
* **Bug fix / Compatibility**
 * Compatible with PHP8.
 * Tested on the latest WordPress version

= 1.0.3 =
* Compatibility:
 * Tested up to WordPress 4.5 (RC1)
 * Tested up to PHP7
* Engine:
 * Better code readability
 * Some improvements in security (with translations)
 * Information message bug fixed in settings page

= 1.0.2 =
* Tested in WordPress 4.4.1
* Interface:
 * Admin icon post type displayed in settings page
* Improvements:
 * PHP Notice removed
 * Code error with shortcode fixed (`do_shortcode('[outdated]')` should works better)
 * Code design improvement

= 1.0.1 =
* Notice in PHP 5.4 fixed

= 1.0.0 =
* The first stable version, tell me if you find something wrong.

== Upgrade Notice ==

= 1.0.0 =
Try it ;)
