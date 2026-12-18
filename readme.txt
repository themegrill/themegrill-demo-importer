=== Starter Templates & Sites Pack by ThemeGrill ===
Contributors: ThemeGrill
Tags: themegrill, theme demos, demo, importer, one click import
Requires at least: 5.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1.6
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Premium starter sites and website templates by ThemeGrill. Import demo content, widgets, and theme settings with one click.

== Description ==

Discover a vast collection of premium starter sites and website templates. Instantly import complete demo content, widgets, and theme settings with a single click. Ideal for business websites, online courses, portfolios, blogs, and more — giving you a professional, ready-to-launch website in minutes.

= Contribute =

You can contribute to the source code in our [GitHub](https://github.com/themegrill/themegrill-demo-importer/) page.

== Frequently Asked Questions ==

= What is the plugin license? =

* This plugin is released under a GPL license.

= Where can I report bugs or contribute to the project? =

Bugs can be reported either in our support forum or preferably on the [GitHub repository](https://github.com/themegrill/themegrill-demo-importer/issues).

= Starter Templates & Sites Pack by ThemeGrill is awesome! Can I contribute? =

Yes you can! Join in on our [GitHub repository](https://github.com/themegrill/themegrill-demo-importer/) :)

== Changelog ==
= 2.1.7 - TBD =
* Fix - Himalayas slider showing no slides after import because its page IDs were not remapped.

= 2.1.6 - 10-12-2026 =
* Tweak - Updated the ThemeGrill SDK to 1.0.7.
* Tweak - WordPress 7.2 compatibility.
* Fix - Other ThemeGrill plugins' deactivation popups showed Starter Templates' heading and reasons.

= 2.1.5 - 27-11-2026 =
* Tweak - Updated the ThemeGrill SDK to 1.0.6.

= 2.1.4 - 12-10-2026 =
* Fix - Custom logo missing after import because its attachment ID was not remapped.
* Fix - Starter Templates showed no empty state when a filter matched nothing for the chosen builder.
* Fix - Demo images hotlinked from the remote demo site instead of being imported.
* Fix - Spacious template thumbnail showed a placeholder instead of its screenshot.
* Fix - Demo import failed entirely when a required plugin was closed on WordPress.org.
* Fix - Flash, WebShop, Kirana, Gizmo, Skincare, Accelerate, Radiate, eStore, Himalayas, Cenote, and Ample template thumbnails not loading in the Starter Templates gallery.
* Fix - Transparent header logo and other theme mod images not imported with the demo.
* Fix - Elementor images left pointing at the demo server after import.
* Fix - Custom menu links to external sites (e.g. social profile URLs) rewritten to the site's own homepage after import.
* Fix - Demo layouts and Masteriyo course styles not applied after importing Zakra demos.
* Fix - Demo's own Sample Page and Privacy Policy duplicating WordPress's default pages.
* Fix - SiteOrigin demo widgets showing the wrong category or background image after import.
* Fix - Edited and scaled demo images imported as the uncropped original.
* Fix - Malformed import requests caused a fatal error instead of a clear error response.
* Tweak - Sanitize the demo permalink structure before applying it to the site.

= 2.1.3 - 21-08-2026 =
* Fix - SSRF and arbitrary option update via demo_config (schema validation, safe remote requests, option key restrictions).
* Fix - Install Companion Elementor from ThemeGrill GitHub ZIP; skip when already active.
* Fix - Remap Everest Forms shortcodes after import so Contact forms render.
* Fix - User-friendly import errors, progress bar over 100%, and HTML in plugin feature descriptions.
* Fix - User Registration & Membership pages and options configured after import.
* Fix - Prevent a fatal error when another active plugin uses a newer psr/log version than Demo Importer.
* Fix - WooCommerce product categories import issue.
* Tweak - Run post-import hooks only when the demo requires them.

= 2.1.2 - 31-07-2026 =
* Feature - Automatically set up a curated AllFeedback NPS survey after importing a demo (where AllFeedback is active).
* Fix - Formbricks JavaScript Errors in Browser Console.
* Fix - ColorMag category colors not applying correctly after import due to unmapped category IDs.
* Fix - Menu items, post parent/author, and attachment URLs left unresolved when content import ran across multiple batches.
* Fix - CSS custom property values (e.g. var(--...)) corrupted in imported pages containing Everest Forms blocks.

= 2.1.1 - 09-07-2026 =
* Dev - Updated PHP compatibility to support PHP v7.4 as per WordPress standards.
* Fix - Images not loading properly in the import area.

= 2.1.0 - 30-06-2026 =
* Enhance - Batch media import to prevent server timeouts,
* Dev - Added data validation to prevent PHP warnings during content import.
* Dev - Improved widget import to handle missing plugin data.
* Fix - Demo thumbnails not displaying correctly in Zakra theme.
* Fix - Zakra Pro Dynamic CSS not generating during demo import.
* Fix - ColorMag Pro Gossip Demo Import Fails with HTTP 524 Timeout Error.
* Fix - Added proper array validation checks in WXRImporter and ImportHooks.
* Fix - Elementor CSS files return 404 after import due to unresolved asset URLs.
* Fix - Duplicate Menu Items(Demo Importer & Starter Templates) Under Appearance.
* Fix - PHP Warnings Generated When Importing Demo Content Due to Invalid XML Parsing.
* Fix - Demo Importer connectivity issue due to client's site url being blocked by server.

= 2.0.0.7 - 30-03-2026 =
* Fix - REST API permission-related vulnerability.

= 2.0.0.6 - 13-11-2025 =
* Fix - Elementor color and typography settings not applying correctly.
* Fix - Site content file opening issue during import.
* Fix - Minor bug fixes.

= 2.0.0.5 - 26-09-2025 =
* Tweak   - Minor fix.

= 2.0.0.4 - 26-09-2025 =
* Fix   - Issue with customized color palette import.
* Fix   - Issue with Everest form block import.
* Fix 	- Minor bug fixes.

= 2.0.0.3 - 23-09-2025 =
* Tweak   - Minor fixes.

= 2.0.0.2 - 23-09-2025 =
* Tweak   - Update WordPress tested upto version to 6.8.

= 2.0.0.1 - 23-09-2025 =
* Tweak - Minor fixes

= 2.0.0 - 23-09-2025 =
* Enhance - Complete design revamp of importer interface with modern amd intuitive layout.
* Enhance - Enhanced import flow with step-by-step guidance and visual feedback.
* Feature - New import progress tracking with import updates and completion indicators.

= 1.9.14 - 01-08-2025 =
* Fix   - PHP 8.0+ compatibility issue with deprecated libxml_disable_entity_loader() function

= 1.9.13 - 30-06-2025 =
* Fix   - Spacious widget import issue

= 1.9.12 - 13-05-2025 =
* Fix   - Colormag Footer builder menu 1 component import issue

= 1.9.11 - 13-05-2025 =
* Tweak   - Update WordPress tested upto version to 6.8.

= 1.9.10 - 13-05-2025 =
* Fix - Compatibility with magazine blocks.

= 1.9.9 - 21-11-2024 =
* Fix - Footer widget menu import issue.

= 1.9.8 - 16-10-2024 =
* Tweak - Update readme file.

= 1.9.7 - 29-05-2024 =
* Tweak - Remove compulsory companion elementor in Zakra premium demo.

= 1.9.6 - 16-05-2024 =
* Fix - Elementor kit import issue.

= 1.9.5 - 19-03-2024 =
* Tweak - Minor fixes.

= 1.9.4.4 - 15-01-2023 =
* Support - Support for theme dashboard enhancement.

= 1.9.4.3 - 04-12-2023 =
* Fix - Ornate Decor slug.

= 1.9.4.2 - 04-12-2023 =
* Fix - Ornate Decor config name.

= 1.9.4.1 - 03-12-2023 =
* Support – Support for Ornate Decor.
* Tweak   - Update WordPress tested upto version to 6.4.

= 1.9.4 - 23-08-2023 =
* Fix – Import fail message issue.

= 1.9.3 - 18-08-2023 =
* Support – Support for YITH Wishlist default settings when importing demo.
* Tweak   - Replace deprecated function get_page_by_title with WP_Query.

= 1.9.2.2 - 16-08-2023 =
* Support – Support for Kirana.
* Tweak - Update WordPress tested upto version to 6.3.

= 1.9.2.1 - 03-04-2023 =
* Fix – Support for Blissful.

= 1.9.2 - 03-04-2023 =
* Support – Support for Blissful.

= 1.9.1 - 15-02-2023 =
* Update - Stable tag.

= 1.9.0 - 15-02-2023 =
* Tweak – Update review notice message.
* Tweak - Updated WordPress tested upto version to 6.1.
* Tweak – Update popup information message.

= 1.8.9 - 14-12-2022 =
* Support – Support for Vastra.

= 1.8.8.2 - 07-11-2022 =
* Fix – Support for Gizmo.

= 1.8.8.1 - 07-11-2022 =
* Update – Stable tag.

= 1.8.8 - 07-11-2022 =
* Support – Support for Gizmo.

= 1.8.7 - 10-10-2022 =
* Update – Stable tag.

= 1.8.6 - 10-10-2022 =
* Remove  - Support for eStory Pro.

= 1.8.5 - 19-09-2022 =
* Fix - Compatibility with Masteriyo Pro.

= 1.8.4 - 31-08-2022 =
* Support - MagazineX theme.

= 1.8.3 - 14-07-2022 =
* Support - Libreria theme.

= 1.8.2 - 01-07-2022 =
* Support - eStory theme.

= 1.8.1 - 01-07-2022 =
- Fix    - Masteriyo page duplication.
- Update – Header field Tested up to.

= 1.8.0 - 08-03-2022 =
* Support - Skincare theme.
* Remove  - Support for Luza theme.

= 1.7.9 - 16-02-2022 =
* Tweak - Update static demo content url.

= 1.7.8 - 10-02-2022 =
* Support - Luza theme.

= 1.7.7 - 12-01-2022 =
* Support - BlockArt Blocks plugin.
* Support - Online Education theme.
* Fix     - PHP warning while importing widget.

= 1.7.6.1 - 31-12-2021 =
* Tweak - Update stable tag.

[See changelog for all versions](https://raw.githubusercontent.com/themegrill/themegrill-demo-importer/master/CHANGELOG.txt).
