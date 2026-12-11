=== BizPro Job Feeds ===
Contributors: bizproweb, slistudios
Tags: jobs, xml feed, job board, careers, recruitment
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Always-fresh XML job feeds for LinkedIn, built live from your jobs. No cron jobs or scheduled exports. Works with any job post type.

== Description ==

BizPro Job Feeds publishes your WordPress jobs as XML feeds that job boards read, starting with LinkedIn.

Most job feed setups export a file on a schedule. When the schedule stops (cron events get deleted, a server is migrated, a staging push overwrites the database), the job board quietly keeps reading an old file.

BizPro Job Feeds works differently: each feed is built **live** from your jobs. Edit, publish, unpublish or delete a job and the feed is updated at that moment. There is no schedule to lose.

= Works with the jobs you already have =

BizPro Job Feeds reads jobs from any public post type, so you can keep the tools you use today:

* **JetEngine, ACF, Pods, Toolset or Meta Box:** map your custom fields and taxonomies to the job board's elements.
* **WP Job Manager:** its job listings and their fields (such as location and company name) show up ready to map.
* **Your own "Jobs" or "Careers" post type**, or one registered in code.

New feeds start with a suggested mapping that matches your custom fields to the job board's elements, and every field shows an example value from a real job as you map it.

= No job post type yet? Use the built-in Jobs post type =

Sites without a job post type can turn on **Built-in Jobs** in Settings. It adds a Jobs menu to the dashboard and creates a Jobs custom post type with:

* A title, description, summary and image
* Standard job fields in the editor sidebar (a Job details box in the classic editor): company, location (city, state or region, country, postal code, workplace), how to apply (URL and email), salary range, employment type, experience level, reference, industry and expiry date
* Optional public job pages at an address you choose (for example /jobs/)

A new LinkedIn feed on Built-in Jobs is mapped for you, with no setup. Jobs past their expiry date are left out of every feed automatically. Built-in Jobs is off until you turn it on. Activating the plugin never creates a post type, and turning it off later never deletes your jobs.

= Features =

* LinkedIn XML job feed format built in
* As many feeds as you need, each with its own address, e.g. one for all jobs and one for a single department
* Filters: include only jobs with a certain custom field value, taxonomy term, or specific post IDs
* A fast, modern admin app: every change is previewed live against your real jobs before you save
* Visual field mapping: pick a post field, custom field, taxonomy, fixed text or a template for each XML element
* Templates with fallbacks, e.g. {meta:apply_url|post:permalink} uses the job page when a job has no apply URL
* Lists the custom fields your jobs actually use, with an example value for each
* Value replacement rules ("Full time => FULL_TIME") and formatting (plain text, clean HTML, dates)
* "Clean HTML" strips the classes, styles and wrapper code that come from pasting out of Workday, Word or Google Docs
* Feed check: flags missing required values, non-standard values and duplicate jobs
* **Keep your existing feed URL:** answers at an old feed address (for example a WP All Export "File URL"), so nothing changes on the job board side
* Optional static .xml copy in your uploads/bizpro-job-feeds/ folder, rewritten automatically when a job changes
* Shows when the job board last requested your feed
* Built-in URL self-test, plus a backup URL for servers that block .xml addresses
* Works with page caches (Hummingbird, WP Rocket, W3 Total Cache, LiteSpeed and others)
* Company name and website settings for feed headers, falling back to your site details
* Import and export of feed settings as JSON
* No tracking, no external requests, no ads

= Privacy =

BizPro Job Feeds makes no requests to other servers and has no tracking. The URL self-test only requests your own site. To show when a job board last read a feed, it keeps the time and the requesting software's name (its user agent) for the last 20 requests per feed. IP addresses are never stored.

BizPro Job Feeds is not affiliated with or endorsed by LinkedIn or any other job board.

= More job boards =

LinkedIn is built in. Support for more job boards is planned, and developers can add their own formats today with the `bizpro_job_feeds_formats` filter.

= For developers =

The admin screen is a React app, and the Built-in Jobs fields in the block editor are a small editor plugin. Their readable source is included in the plugin's `src/` folder (`src/index.js` for the admin app, `src/editor.js` for the editor sidebar); run `npm install` and `npm run build` in the plugin folder to rebuild `build/`.

Filters: `bizpro_job_feeds_formats` (add job board formats), `bizpro_job_feeds_feed_query_args`, `bizpro_job_feeds_item_values`, `bizpro_job_feeds_field_value`, `bizpro_job_feeds_source_types`, `bizpro_job_feeds_custom_source_value`, `bizpro_job_feeds_transforms`, `bizpro_job_feeds_apply_transform`, `bizpro_job_feeds_clean_html_tags`, `bizpro_job_feeds_url_base`, `bizpro_job_feeds_post_types`, `bizpro_job_feeds_internal_meta_prefixes`, `bizpro_job_feeds_job_post_type_args`, `bizpro_job_feeds_job_fields`.

== Installation ==

1. Install the plugin from Plugins → Add New, or upload the `bizpro-job-feeds` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Go to **Job Feeds → Feeds** in the dashboard menu.
4. Click **New feed** and choose the post type that holds your jobs. No job post type yet? Turn on Built-in Jobs under **Job Feeds → Settings** first.
5. Check the suggested field mapping (example values update live), then click **Create feed**.
6. Give your feed URL to the job board.

== Frequently Asked Questions ==

= Does BizPro Job Feeds create a post type when I activate it? =

No. BizPro Job Feeds only reads the jobs you already have. The built-in Jobs post type is created only if you turn on Built-in Jobs under Job Feeds → Settings.

= I turned off Built-in Jobs. Are my jobs gone? =

No. Turning it off hides the Jobs menu and job pages, but every job stays in your database and comes back when you turn it on again.

= I used "Job Board Feeds". How do I upgrade? =

That was this plugin's earlier name. Install and activate BizPro Job Feeds: it imports your feeds automatically, and every feed address keeps working. Then deactivate and delete Job Board Feeds.

= Do I need to set up a cron job? =

No. That is the point of this plugin. The feed is generated when the job board asks for it and refreshed whenever a job changes.

= I am moving from WP All Export. Do I have to change the URL at LinkedIn? =

No. Paste the old File URL into "Also answer at old URLs". Once WP All Export is deactivated, this plugin answers at that address. If the job board reads WP All Export's .xml file directly instead, turn on "Static file copy" and give the job board the new file address shown on the Overview tab.

= The .xml URL shows a 404 page =

Some web server setups (often nginx) serve every address ending in .xml as a file and never pass it to WordPress. Use the address ending in a slash, or the backup URL shown on the settings screen. Both always work.

= Which LinkedIn values are allowed? =

The "Help" section under the field mapping lists the elements and standard values. LinkedIn changes its specification from time to time, so non-standard values are shown as warnings and never blocked.

= What happens to my data if I delete the plugin? =

By default, deleting BizPro Job Feeds from the Plugins screen removes its feeds, settings, cached feeds and the static feed copies in uploads/bizpro-job-feeds/. Jobs are always kept. To keep everything for a later reinstall, turn off "Delete BizPro Job Feeds data when the plugin is deleted" under Job Feeds → Settings.

== Screenshots ==

1. Your feeds at a glance: job count, last request and feed URL.
2. Feed overview with URL self-test and recent requests.
3. Field mapping with live example values from a real job.
4. Feed check and XML preview, including unsaved changes.
5. Settings: Built-in Jobs, company details and data options.
6. Built-in Jobs: standard job fields in the editor sidebar.

== Changelog ==

= 3.0.0 =
* Renamed to BizPro Job Feeds, published by BIZPROWEB.
* Sites running the previous version are upgraded automatically on activation: feeds, settings, built-in jobs and their fields, fetch logs and feed addresses all carry over, and existing static .xml copies keep their address. The previous version is deactivated, and deleting it afterwards leaves your data in place.
* The previous version's backup feed address (?jobrelay_feed=) keeps working, and menu links to built-in jobs carry over.
* Multisite: while the previous version is network-active it keeps serving every site's feeds and nothing is moved. Once it is network-deactivated, each site with BizPro Job Feeds active moves over on its next visit.
* Hooks, options and the built-in post type now use the bizpro_job_feeds_ prefix (post type bizpro_job_feeds_job, REST namespace bizpro-job-feeds/v1).
* LinkedIn feeds show the LinkedIn logo again.

= 2.1.0 =
* New Settings screen, reached from Feeds and Settings tabs in the app and under BizPro Job Feeds in the dashboard menu.
* New: Built-in Jobs, an optional Jobs post type for sites that do not have one. Off until you turn it on in Settings, with public job pages at an address you choose, or feed-only jobs.
* Built-in Jobs has standard job fields (company, location, how to apply, salary, employment type, experience level, reference, industry, expiry date) in the block editor sidebar, with a Job details box for the classic editor.
* New LinkedIn feeds on Built-in Jobs come with a complete mapping. Expired jobs are left out of feeds.
* Templates can list fallbacks ({meta:apply_url|post:permalink}) and use the company details from Settings ({site:company}). Separators left by empty fields are tidied away.
* The "Permalink" post field is empty for post types that have no public pages, instead of a link that does not work.
* Company name and website settings, used in feed headers and the default company mapping. They fall back to your site title and address.
* Choose whether deleting the plugin also deletes its data.
* The plugin's Settings link on the Plugins screen opens the new Settings page.
* Code quality fixes from Plugin Check.
* Security hardening: old feed addresses can no longer reach sign-in or the REST API through trailing slashes, /index.php/ paths or ?rest_route=.
* Security hardening: requests to an uncached feed no longer rewrite its static copy and build record unless the feed changed.
* Security hardening: static feed copies are only written to the plugin's own uploads/bizpro-job-feeds/ folder, and the plugin never changes or deletes files outside it. A copy an earlier version wrote elsewhere in uploads is left as it was and listed on the BizPro Job Feeds screen, so you can give the job board the new address shown on the Overview tab and then delete the old file.
* Security hardening: static copies are deleted when their feed is deleted or the file name changes, and two feeds can no longer share a static file name.
* Security hardening: feeds with an access key no longer get a static copy or answer at old addresses, since neither can check the key. An existing copy is deleted when a key is set.
* Security hardening: feeds can only use public post types (plus Built-in Jobs), so a feed cannot publish content a site keeps private, such as coupons or form entries.
* Security hardening: feeds are always built as a logged-out visitor, so content that only logged-in users see never ends up in a feed.
* Security hardening: a public feed request no longer writes to the database when the static copy cannot be written.
* Security hardening: exported settings files no longer contain the feed's access key, and importing a file keeps the feed's own key.
* Security hardening: the address test only requests this site's own addresses, through WordPress's safe HTTP API.
* Security hardening: feeds with an access key tell browsers and proxies not to store them.
* Stricter checks on settings sent to the admin REST API and on feeds imported from Job Board Feeds.
* The reminder to remove Job Board Feeds only shows on the Dashboard and Plugins screens.
* The LinkedIn logo is replaced by a lettered tile.
* New filters: bizpro_job_feeds_job_post_type_args, bizpro_job_feeds_job_fields.

= 2.0.1 =
* Custom fields whose names start with an underscore (used by WP Job Manager and many other job plugins) now appear in the field picker. WordPress, SEO and page-builder internals stay hidden.
* Suggested mappings now also use taxonomies, such as a job type category.
* Security hardening: old feed addresses can no longer point at sign-in, admin, REST API or other WordPress entry points.
* Security hardening: feeds can only use post types that have an admin screen.
* The feed sends an X-Content-Type-Options: nosniff header.
* The fetch log writes to the database at most once every 10 seconds.
* New filters: bizpro_job_feeds_post_types and bizpro_job_feeds_internal_meta_prefixes.

= 2.0.0 =
* New settings app: a modern, faster admin with a feed list, overview, live preview of unsaved changes, and instant-save switches with toast confirmations.
* Field mapping shows example values from any of the first five jobs, flags custom fields that do not exist on your jobs, and offers missing required elements in one click.
* New feeds start with a suggested mapping based on the custom fields your jobs use.
* Settings import and export by file, drag and drop, or paste.
* Requires WordPress 6.6 or later.

= 1.2.1 =
* Fix: the new-feed screen no longer reports "Required element is empty" errors for the placeholder mapping before the feed is saved.

= 1.2.0 =
* Renamed from "Job Board Feeds". Feeds, settings and feed addresses carry over automatically: activate the new version, then delete the old plugin.

= 1.1.0 =
* Multiple feeds: add, duplicate and delete feeds.
* Filters: include only jobs that match custom field, taxonomy or post ID rules.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 3.0.0 =
New name, BizPro Job Feeds. Install and activate it: feeds, settings, jobs and feed addresses carry over automatically.

= 2.1.0 =
Adds a Settings screen and an optional built-in Jobs post type (off until you turn it on). Feed addresses are unchanged, but static file copies move to uploads/bizpro-job-feeds/: check the new address on the Overview tab.

= 2.0.1 =
Security hardening and better support for WP Job Manager and other job plugins.

= 2.0.0 =
New settings app. Feeds, settings and feed addresses are unchanged. Requires WordPress 6.6 or later.
