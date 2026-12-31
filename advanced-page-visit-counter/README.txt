=== Advanced Page Visit Counter ===
Contributors: ankitmaru, freemius
Stable tag: 11.0.1
Tags: page visit counter, analytics, statistics, visitors, woocommerce
Requires at least: 6.9
Requires PHP: 7.4
Tested up to: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Self-hosted visitor analytics for WordPress: page views, visitors, devices and locations, stored in your own database.

== Description ==

Advanced Page Visit Counter counts page views on your site and shows them in a dashboard inside WP Admin. The data stays in your own WordPress database: there is no tracking code to paste and no account to create on another site.

[Homepage](https://pagevisitcounter.com/) | [Documentation](https://pagevisitcounter.com/docs/) | [Premium plans](https://pagevisitcounter.com/pricing/) | [Support forum](https://wordpress.org/support/plugin/advanced-page-visit-counter/)

= Reports =

* Views, visitors, new visitors, visits and pages per visit for any date range
* Compare any range with the period before it, with the change shown on every report
* Top pages, with a detailed report for every post and page
* Traffic sources: search, social, other sites, campaigns and direct visits, with the sites behind each
* Entry and exit pages, with bounce and exit rates
* Authors, categories and tags, each with its most viewed posts
* Countries, regions, cities, devices, operating systems and browsers
* A starting count you can set on any post or page

= Where you see your stats =

* A dashboard in WP Admin, built with the same components as the block editor
* A "Page visits" widget on the WordPress Dashboard
* A "Page visits" panel in the block editor sidebar for each post, with its trend and sources (authors see their own posts)
* A weekly email summary to the site admin, off until you turn it on

= Counters and blocks on your site =

* Blocks for a view counter, popular posts and site stats
* A library of counter templates, added with a shortcode or a widget
* A shortcode generator with colours, sizes, icons and labels
* Today's count, the total count, or both

= Settings =

* Choose which post types to count
* Exclude IP addresses, users, posts and pages
* Choose whether logged-in users are counted
* Common bots and crawlers are skipped
* Keep visit records forever, or delete them after 3 to 36 months
* Choose whether deleting the plugin also deletes its data

= Premium =

The premium version adds:

* Link and download clicks: outbound links, file downloads, and email and phone links
* Goals: count a visit as a conversion when it reaches a page, clicks a link or places a WooCommerce order, and see conversions by source and campaign
* Engagement: time on page and scroll depth for every page
* Real-time stats, campaign URLs with UTM tracking and WooCommerce sales stats
* Monthly email reports, extra recipients and a choice of sections
* CSV export of every view in a date range, with location, device, referrer and campaign columns
* More blocks and counter templates, hiding counters by user role, and skipping views from chosen countries

Clicks and engagement are off until you turn them on. The free version works on its own, with no time limit.

Premium is a one-time payment, with no subscription: $29 for one site, $49 for five sites or $99 for unlimited sites. [See the plans](https://pagevisitcounter.com/pricing/).

= Privacy =

* IP addresses are not stored. Each visitor gets an ID made from a salted hash of the IP address and browser, which cannot be turned back into either.
* The plugin sets no cookies and stores nothing in the visitor's browser.
* In the premium version, clicked links are stored without their query strings, and clicks and reading time are tied to the page view they came from, not to a person.
* Location (country, state, city) is looked up on your own server, in a database file stored in your uploads folder.
* Old records can be deleted automatically after the number of months you choose.
* Suggested text for your privacy policy is added under Settings > Privacy > Policy Guide.
* If your site needs visitor consent for analytics, that is still your call: check what applies where you and your visitors are.

== External services ==

This plugin connects to these services:

= Page Visit Counter location database =

To show where visitors come from, the plugin downloads an IP-to-location database file (`apvc-geo-db.zip`) from `https://pagevisitcounter.com/apvc/db_file/`. This happens once after activation, and again when the file is missing or out of date. The request sends nothing about your visitors: it is a plain file download, which reaches the server like any other download, with your server's IP address and the WordPress user agent. Visitor IP addresses are looked up in the downloaded file on your server and are never sent anywhere.

Provided by Page Visit Counter: [Privacy policy](https://pagevisitcounter.com/privacy-policy/).

= Freemius =

Licensing, updates of the premium version and the optional usage-data opt-in are handled by the Freemius SDK. If you opt in, Freemius receives your site URL, WordPress and PHP versions, plugin version, and the admin's name and email address. If you skip the opt-in, nothing is sent. Buying the premium version also goes through Freemius checkout.

Provided by Freemius: [Terms](https://freemius.com/terms/), [Privacy policy](https://freemius.com/privacy/).

== Installation ==

1. In WP Admin, go to Plugins > Add New and search for "Advanced Page Visit Counter".
2. Install and activate it.
3. Open "APVC Dashboard" in the admin menu. Counting starts on the next page view.

To show a counter on your site, add one of the Page Visit Counter blocks, or pick a template under Counters & Blocks and paste its shortcode into a post, page or widget.

== Frequently Asked Questions ==

= Does this use Google Analytics? =

No. It counts views on your own server and stores them in your WordPress database. You can run it next to Google Analytics if you want both.

= Will it slow down my site? =

Each page view sends one small request to your site's REST API once the page has loaded, so it does not hold up the page itself.

= Are logged-in users and bots counted? =

Common bots are skipped. Whether logged-in users are counted is a setting, and you can also exclude users and IP addresses.

= What happens to my data when I delete the plugin? =

By default it stays, so you can reinstall without losing your stats. To remove everything (tables, settings, exported files and the location database), turn on "Delete all data when the plugin is deleted" under APVC Dashboard > Settings > Data and Privacy before you delete the plugin.

= Does it work with page caching? =

Yes. Views are counted from the browser after the page loads, so cached pages are counted too.

= Which pages are counted? =

Posts, pages and the other post types you choose in Settings. Archives, search results and "not found" pages are not counted.

= I'm upgrading from an earlier version. Is my data kept? =

Yes. Your views, visits and settings stay. Version 11.0 also links each stored view to the page it belongs to, which runs once in the background after the update.

== Screenshots ==

1. Dashboard with period comparison
2. Traffic sources
3. Entry and exit pages
4. Authors and topics
5. Page visits panel in the block editor
6. Email report settings and preview
7. Link and download clicks (premium)
8. Goals and conversions by source (premium)
9. Time on page and scroll depth (premium)

== Changelog ==

= 11.0.1 =
* Fix: the free version showed "Premium" in its plugin name.
* Fix: code tidy-up for the WordPress.org Plugin Check.

= 11.0.0 =
* New: the admin was rebuilt with WordPress components, with a date range picker and comparison with the previous period on every report.
* New: traffic sources (search, social, other sites, campaigns and direct), replacing the referrers list.
* New: entry and exit pages, with bounce and exit rates.
* New: authors, categories and tags reports.
* New: a "Page visits" widget on the WordPress Dashboard.
* New: a "Page visits" panel in the block editor sidebar.
* New: weekly email reports, off by default.
* New: blocks for a view counter, popular posts and site stats.
* New in premium: link and download clicks, goals with conversions by source, and time on page and scroll depth. All off until turned on.
* Fix: each stored view is now linked to its page; earlier versions stored the pagination number. Existing views are converted once after the update.
* Fix: on a multisite network every site shares one location database, so subsites count visits straight away.
* Fix: visitors whose location is unknown no longer add a new location row on every visit.
* Fix: the scheduled location database update no longer fails under WP-Cron.
* Fix: PHP notices for unknown browsers and on not-found pages.
* Removed Bootstrap and jQuery from the admin.
* Security: every database query now uses prepared statements, including the detailed reports.
* Security: all admin pages check a nonce and the user's capability before saving anything.
* Security: the admin REST API now requires the "manage_options" capability (filterable) and a REST nonce.
* Security: the view-tracking request is signed, so it cannot be used to write arbitrary data.
* Security: all output in admin screens and shortcodes is escaped, so stored titles, URLs and referrers cannot inject scripts.
* Security: campaign redirects only go to URLs on your own site.
* Fix: the counter widget no longer removes post content when the widget is turned off.
* Fix: the cached view counts no longer mix up different kinds of page.
* Fix: reports work on MySQL 8 with ONLY_FULL_GROUP_BY.
* Fix: the database tables are created and upgraded with dbDelta, with no data lost when the plugin is reactivated.
* New: a data retention setting that deletes views and visits older than the months you choose.
* New: an option to delete all plugin data when the plugin is deleted.
* New: suggested privacy policy text in the Policy Guide.
* Scheduled jobs now use WP-Cron. The bundled Action Scheduler library is removed, and its old jobs are cancelled.
* Removed the links to download legacy versions from the migration screen.
* Updated the Freemius SDK to 2.13.5.
* Tested with WordPress 7.2. Now requires WordPress 6.9 and PHP 7.4.

= 9.0.0 =
* Major release.

= 8.0.1 =
* Fixes after the 8.0.0 release.

= 8.0.0 =
* Major release.

= 7.0.4 =
* Migration script fixes.

= 7.0.3 =
* Migration added for old count data, and a few shortcode fixes.

= 7.0.2 =
* Shortcodes from versions before 7.0.0 work again.

= 7.0.1 =
* Shortcode generator fix.

= 7.0.0 =
* The plugin was rebuilt.
