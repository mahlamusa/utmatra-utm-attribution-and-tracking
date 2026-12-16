# Changelog

All notable changes to Utmatra - UTM Attribution and Tracking are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - Unreleased

### Added

- WordPress Abilities for every Utmatra feature: 16 abilities in the `utmatra` category, usable by AI agents through `wp-abilities/v1` or the WordPress MCP Adapter.
  - Read (`utmatra_view_reports`, public to MCP): `get-stats`, `list-links`, `list-events`, `list-journeys`, `get-journey`, `export-events`, `get-diagnostics`, `get-settings`.
  - Links and presets (`utmatra_manage_links`): `create-link`, `update-link`, `delete-link`, `create-preset`, `delete-preset`.
  - Settings (`utmatra_manage_settings` plus opt-in): `update-settings`, `send-test-email`, `send-test-webhook`.
- Three capabilities, `utmatra_view_reports`, `utmatra_manage_links` and `utmatra_manage_settings` (each manage capability implies view), granted to administrators on activation (and to every role with `manage_options` on the first update from 1.0.0, see Upgrade notes, or on a site without an Administrator role) and removed from every role on uninstall.
- `utmatra_capability_map` filter to remap a Utmatra capability to another capability.
- "Allow AI agents to change settings" switch on the dashboard settings card (option `utmatra_allow_agent_settings`, off by default), required for the settings, test email and test webhook abilities. The `utmatra_abilities_allow_settings_writes` filter overrides it.
- Guard rails for agents: the webhook URL cannot be changed through an ability; retention set through an ability is 0 or 30 to 3,650 days; `delete-link` and `delete-preset` require `confirm: true`; `export-events` returns at most 2,000 rows with `returned`, `total_rows` and `truncated`; the descriptions of read abilities that return visitor-recorded data mark it as untrusted.
- `utmatra_ability_executed` action, fired after a write ability runs with the ability id, user id and input keys (never the values): after a successful change for links, presets and settings, after every send attempt for the test email and test webhook.
- `utmatra_record_lead` action for forms without a bundled adapter: `do_action( 'utmatra_record_lead', $lead )` records the submission as a lead the same way the adapters do. The lead array takes `source` (required slug), `form_id`, `form_title`, `lead_id` (stored in the event `meta`), `url` and `fields` (never stored; sent to the lead webhook).

### Changed

- The dashboard menu, the admin Dashboard widget and the `utmatra/v1` REST routes check the new capabilities instead of `manage_options`. Administrators keep full access.
- On WooCommerce sites, users who hold a Utmatra capability but not `edit_posts`, `manage_woocommerce` or `view_admin_dashboard` are no longer sent from wp-admin to My Account (the `woocommerce_prevent_admin_access` filter), so a role with only `read` and `utmatra_view_reports` can open the dashboard. No other capability is granted: they see the menus their role gives them (for that role, Dashboard, Profile and Utmatra); users without a Utmatra capability are still redirected.
- REST behaviour changes. The REST handlers were refactored into a service layer shared with the abilities; the list below covers the intentional changes to the `utmatra/v1` routes since 1.0.0. Unless noted, the new errors are returned like the 1.0.0 handler errors, as a `{ "message": "…" }` body with the HTTP status; the matching abilities return the error code named in brackets.
  - `POST /settings` accepts one new optional argument, `allow_agent_settings`, and saves it and `webhook_url` only from the dashboard (a request with a valid `wp_rest` nonce). Without the nonce both are ignored and the other sent settings are saved, so an Application Password or other credential-based request can no longer change the webhook URL or switch on agent settings access. `webhook_secret` was never writable through REST or abilities.
  - `POST /settings` returns the full `webhook_url` only to the dashboard (a request with a valid `wp_rest` nonce). Other requests, such as Application Password requests, get its host only, as the `get-settings` ability returns it, because the path or query of a webhook URL can hold a token.
  - `POST /settings` accepts `custom_params` as a list of names (the shape the settings are read back in) as well as a comma-separated string, with the same validation. A list used to remove every custom parameter silently; an empty list still removes them all, and a list holding anything but strings returns the core 400 `rest_invalid_param` error.
  - `key` and `order` are reserved custom parameter names, so `POST /settings` now rejects `key` with 400 (`order` was already rejected as a WordPress query variable).
  - `POST /links` returns 400 for the slug `0`, or a label that turns into it (`utmatra_invalid_slug` for `create-link`). Such a link never redirected or recorded a click; recreate any existing one under another slug.
  - `POST /links`, `PUT` and `DELETE /links/<id>`, `POST /presets`, `DELETE /presets/<id>` and `POST /settings` return 503 when another change holds the write lock for more than 3 seconds (`utmatra_busy`).
  - `POST /test-email` and `POST /test-webhook` return 429 when the same user sent the same test less than 30 seconds earlier, with a message saying how long to wait (`utmatra_test_send_throttled`); the dashboard shows that message for both buttons. The email and webhook tests are limited separately. A test webhook the settings refuse before any request goes out (no URL saved, no event enabled, the HubSpot preset without leads) does not start the wait; a receiver error or a refused test email does. The wait is checked and claimed under a lock, so of two parallel sends of the same test only one goes out; a check that waits more than 3 seconds for the lock returns 503.
  - `POST /test-webhook` returns 400 with a message naming the `http_request_host_is_external` filter when WordPress refuses the saved webhook URL (`utmatra_webhook_url_refused`); the dashboard shows that message. Nothing is sent and the 30-second wait does not start.
  - Preset ids for names with non-ASCII characters (for example Chinese, Japanese or emoji) keep every percent-encoded byte, with `--` in place of `%`: `日本` is now `--e6--97--a5--e6--9c--ac` (1.0.0 gave `%e6%97%a5%e6%9c%ac`, which `DELETE /presets/<id>` could not accept; pre-release 1.1.0 builds gave `e697a5e69cac`). Ids of ASCII names shorter than 200 characters are unchanged. Existing presets are listed, replaced and deleted under the new id without a migration, so those saved by 1.0.0 can now be deleted, and a preset named with a hex string no longer overwrites or deletes the non-ASCII preset it matched.
  - Preset ids for names long enough to be cut when encoded into an id (200 or more URL-encoded characters, about 23 Japanese characters or 200 ASCII characters) end in `_` and 8 hex characters of a hash of the name, for example `--e3--81--82…--e3--81--82_1a2b3c4d`. Two long names with the same start used to share an id, so saving the second replaced the first; each now keeps its own preset, and re-saving the same name still replaces it. Ids of shorter names are unchanged, and existing long-named presets are listed, replaced and deleted under the new id.
  - `GET /events`, `/journeys`, `/journeys/<visitor>` and `/export` (and the `list-events`, `list-journeys`, `get-journey` and `export-events` abilities and the CSV export) no longer return WooCommerce order keys. The `key` argument is removed from order destinations; any query argument whose name or value holds an order key (`wc_order_...`, also when encoded more than once) is removed from every destination and referrer, for example after a landing on, or a form or link on, an order-received, order-pay or download page, and the rest of the query string is returned exactly as stored (for example `ref.id`, `tags[]` and `%20`); a URL fragment holding one loses those pairs, or is dropped when it is not query-shaped; and a custom parameter value holding one is left out of the event `custom` object and left blank in its export column. Stored rows are unchanged.
  - `GET /events`, `/journeys`, `/journeys/<visitor_id>`, `/export` and `/stats` (and the `list-events`, `list-journeys`, `get-journey`, `export-events` and `get-stats` abilities and the CSV export) also remove WooCommerce order keys from URL path segments, leave out an event `meta` value holding one, and remove them from the `by_landing` labels of `GET /stats`, merging labels that become equal. The CSV export also blanks a custom parameter value that is a list holding one, and writes other list values as JSON instead of `Array`. Order keys are also recognised on sites that filter their `wc_order_` prefix. Stored rows are unchanged.
  - The `clicks_by_day` series in `GET /stats` (and `get-stats`) always has one entry per day of the period, in date order. A click near the start of the period recorded under a different daylight saving offset than today's was added as an extra, out-of-order day after today; it is now left out of the series, as conversions already were.
- The `update-settings` ability runs with POST and a JSON `input` on `/wp-abilities/v1/abilities/utmatra/update-settings/run`, like the other write abilities; DELETE and GET return 405 `rest_ability_invalid_method`.
- Ability input schemas declare their ranges instead of clamping silently: `export-events` `limit` 1 to 2,000, `list-events` `per_page` 1 to 200, `list-journeys` `per_page` 1 to 100, and `page` at least 1 (`get-stats` `period` was already 1 to 365). An out-of-range value, including `page` or `per_page` 0, returns 400 `ability_invalid_input`. The REST routes still clamp.
- The AI agent settings opt-in error and the settings, test email and test webhook ability descriptions now name a user who can manage Utmatra settings instead of an administrator. The untrusted-data note on read abilities also lists the click ids and the custom and meta values, the `get-settings` description says it returns site configuration only, never visitor data, and the date range descriptions explain how `since`, `until` and `period` resolve.
- The `list-events` ability accepts only the known channel slugs (the `label` values in `get-stats` `by_channel`) or an empty string for `channel`; an unknown value such as `Paid Search` is rejected as invalid input instead of returning no events. The REST route is unchanged.
- The `list-journeys` ability returns 10 journeys per page by default instead of 50, since each journey can carry up to 100 touches; `per_page` still accepts up to 100. The REST route default stays 50.
- A logged-in administrator who opens a tracked link (`/go/<slug>/`, `/?utmatra_track=<slug>`, a shortcode link or a QR code) is redirected to the destination instead of seeing the home page. Neither the click nor the tagged visit (to the destination or to any other tagged URL they open, which 1.0.0 recorded) is recorded for the administrator unless the `utmatra_track_logged_in_users` filter returns true.
- A WooCommerce order or form lead placed by a logged-in administrator after they open a tracked or tagged link is still recorded as a conversion (an order with its total), but with no first or last touch: the order gets no attribution meta, the conversion row no campaign, source or visitor id (so it is credited to no campaign), and the conversion and lead webhooks send empty touches and no visitor id. Return true from the `utmatra_track_logged_in_users` filter to attribute them as before.
- The dashboard shows only the controls a user can save. Users who can only view reports no longer get the Add tracked link and onboarding buttons, the row checkboxes or the Edit, Duplicate and Delete row actions (QR code and Copy link stay), so presets are out of reach too, and they see the settings read-only in a disabled form with a notice and no save bar. Users who can manage links keep the link and preset controls while the settings stay read-only.
- The first-run checklist and the Channels card word their prompts for the user's access. Users who cannot manage links are asked to get a tracked link from someone who manages Utmatra links instead of being told to create one, and users who cannot manage settings are asked to have untagged visit tracking turned on instead of being sent to Settings.
- The "Allow AI agents to change settings" switch shows the effective state after the `utmatra_abilities_allow_settings_writes` filter. When the filter forces it, the switch is disabled with an explanation naming the filter, and saving the settings leaves the stored option unchanged.
- Tested up to WordPress 7.2.
- For developers: new public methods `Tracker::should_record_user()` and `EventsService::public_destination()`, and the REST routes are registered by their controllers in `Rest\Controllers` (shared route arguments in `RouteArgs`). Order key stripping is in `Services\Support\OrderKeyStripper` and the export in `EventsExportService`; `EventsService::export()` and `export_sample()` delegate to it.

### Fixed

- Ability input is coerced to its schema types before use, so `false` sent as a query string or a string (WordPress 6.9 and 7.0 run endpoints, direct `execute()` callers) stays false: `export-events` honours `include_visits: false`, `update-settings` no longer switches booleans on, and `send-test-webhook` honours `leads: false`. The input schema of `get-settings`, `send-test-email` and `get-diagnostics` now serialises as a JSON object.
- A user who loads a page on the request that grants the new capabilities (the first request after upgrading, or the first load of a new multisite subsite) now has them on that request, instead of seeing no Utmatra menu or a 403 from the dashboard REST routes and abilities until the next page load.
- Parallel link, preset and settings changes (for example several AI agent calls at once, each sending one setting) no longer lose updates or drop each other's changes, including the order and lead webhook toggles that share one option. Creating, updating and deleting links and presets and saving settings now run one at a time under a database lock, and two creates of the same slug return one 201 and one 409 (see the 503 in REST behaviour changes).
- A custom parameter named `constructor` no longer shows `function Object() { [native code] }` in the Add, Edit and Duplicate link drawer, where it could be saved into the link.

### Security

- Order keys in event reads and the export, and the dashboard-only `webhook_url`, are listed under REST behaviour changes.
- The webhook URL, signing secret, last webhook delivery detail and weekly report recipient (the site admin email) are no longer sent to the dashboard for users who cannot manage settings.
- Conversion and lead webhook payloads no longer contain WooCommerce order keys, for every preset (Generic JSON, Zapier, Make, HubSpot and GoHighLevel): every string value holding one goes through the same stripping as event reads, and a value that still holds one, such as a bare key, is emptied. A free-text field holding an order key keeps only the part before its `?`.
- Webhooks, real and test, are sent with `wp_safe_remote_post()`, so WordPress refuses a receiver URL whose host is internal (localhost, 127.x, 10.x, 172.16-31.x, 192.168.x and other reserved addresses), cannot be resolved, or uses a port other than 80, 443 or 8080, and refuses redirects to such a URL. A refused URL is not sent to and Last delivery says why; a refused redirect shows WordPress's "A valid URL was not provided." A URL on the site's own host name is not checked for an internal address. To use a receiver on your own network, allow its host with the WordPress `http_request_host_is_external` filter (and its port with `http_allowed_safe_ports`).
- The `utmatra_lead_recorded` action no longer passes WooCommerce order keys in the record's `page_url` or `posted` attribution values (the lead webhook already removed them); the submitted `fields` are passed as entered.
- The Recent leads Dashboard widget no longer shows a WooCommerce order key held in a lead's campaign name; the stored lead is unchanged.

### Upgrade notes

- On the first update from 1.0.0, every role that has the `manage_options` capability (not only Administrator) gets `utmatra_view_reports`, `utmatra_manage_links` and `utmatra_manage_settings`, so custom roles keep the Utmatra access they had. New installs, new multisite subsites and later updates grant these capabilities to Administrator only (to every role with `manage_options` on a site without an Administrator role), and capabilities you remove from a role other than Administrator are not added back while the site has an Administrator role. Users given `manage_options` directly rather than through a role are not carried over; grant them a capability or remap one with `utmatra_capability_map`.
- A custom parameter named `key` is no longer tracked, added to link destinations or exported (its CSV column is gone). Choose another name under Settings → Tracking.

## [1.0.0] - 2026-10-23

### Added

- Initial release.
- Cache-proof tracking beacon with a no-JS PHP fallback, bot filtering and click deduplication.
- Ad click-ID capture (`gclid`, `fbclid`, `msclkid`, `ttclid`, `li_fat_id`, `twclid`) alongside UTM tags.
- First/last-touch attribution cookie, gated on the WP Consent API.
- Channel classification, including AI assistants, and untagged landing-visit recording.
- Pretty short links with QR codes, the `[utmatra_link]` shortcode, UTM naming presets and a build-a-URL mode.
- Custom URL parameters captured alongside UTM tags.
- WooCommerce revenue attribution with an attribution metabox on the order screen, and form lead capture for Contact Form 7, Gravity Forms, Ninja Forms, Elementor Pro, WPForms, Fluent Forms, Formidable, Forminator and Bricks.
- Lead and order webhooks for Zapier, Make, HubSpot and GoHighLevel.
- Customer journeys built from a consent-gated visitor id, and a read-only REST API.
- Tabbed Chart.js dashboard with breakdowns by source, campaign, medium, channel, device, landing page, referrer and ad platform, plus a revenue-by-campaign chart.
- Recent leads widget on the WordPress admin Dashboard.
- CSV export, weekly email summary, Tracking Doctor diagnostics and data retention.
- IP addresses stored only as salted SHA-256 hashes, and suggested privacy policy text.
- Background jobs on bundled Action Scheduler, and no external services or CDN calls by default.

[1.1.0]: https://github.com/mahlamusa/utmatra-utm-attribution-and-tracking/releases/tag/v1.1.0
[1.0.0]: https://github.com/mahlamusa/utmatra-utm-attribution-and-tracking/releases/tag/v1.0.0
