# Utmatra - UTM Attribution and Tracking

Self-hosted UTM and campaign tracking for WordPress: short links, QR codes, first/last-touch attribution, WooCommerce revenue attribution, form lead capture and a live dashboard. No third-party analytics service involved.

![Requires WordPress 6.9+](https://img.shields.io/badge/WordPress-6.9%2B-21759b)
![Requires PHP 8.0+](https://img.shields.io/badge/PHP-8.0%2B-777bb4)
![License GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

![Dashboard overview](.wordpress.org/screenshot-1.png)

## Features

**Tracking**
- Cache-proof front-end beacon that records the first page of every visit and every UTM-tagged visit, even behind a full-page cache, with a server-side fallback for visitors without JavaScript.
- Channel classification at write time: direct, organic search, paid search, paid social, organic social, email, referral, AI assistant, display and affiliate.
- UTM parameters, ad click IDs (`gclid`, `fbclid`, `msclkid`, `ttclid`, `li_fat_id`, `twclid`) and up to ten custom parameters of your own (coupon, affiliate ID, promo code).
- First- and last-touch attribution cookie, gated on the [WP Consent API](https://github.com/rlankhorst/wp-consent-level-api).
- Bot filtering and click deduplication.

**Links**
- Pretty short links at `/go/{slug}/` that count the click and forward with the UTM parameters appended.
- A QR code per link, generated in the browser.
- `[utmatra_link]` shortcode, UTM naming presets and a build-a-URL-only mode.

**Reporting**
- Chart.js dashboard: clicks over time, source, campaign, medium, device, channel, landing page, referrer and ad platform.
- WooCommerce revenue attribution, with first/last touch on every paid order.
- Customer journeys: every tagged visit that led to an order or form lead.
- CSV export, a weekly email summary and a read-only REST API (`utmatra/v1`).
- WordPress Abilities for AI agents, usable through the Abilities API or the WordPress MCP Adapter (see below).
- Tracking Doctor diagnostics for caching, consent, cookies, form coverage and WooCommerce attribution.

**Forms and integrations**
- Attribution capture for Contact Form 7, Gravity Forms, Ninja Forms, Elementor Pro Forms, WPForms, Fluent Forms, Formidable Forms, Forminator and Bricks, plus any form with a matching hidden field.
- Signed lead and order webhooks for Zapier, Make, HubSpot and GoHighLevel.

**Privacy**
- IP addresses stored only as salted SHA-256 hashes.
- Configurable data retention (180 days by default).
- No outbound requests unless you configure a webhook. Chart.js, the QR library and Action Scheduler are bundled. Webhooks are sent with `wp_safe_remote_post()`, so internal hosts (localhost, 127.x, 10.x, 192.168.x and other reserved addresses) are refused; allow a trusted internal receiver with WordPress core's `http_request_host_is_external` filter (and another port with `http_allowed_safe_ports`).

## AI agents and WordPress Abilities

Utmatra registers its features with the [WordPress Abilities API](https://developer.wordpress.org/apis/abilities-api/) (core since WordPress 6.9), in the `utmatra` category. AI agents reach them over the `wp-abilities/v1` REST namespace or through the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter), which Utmatra does not bundle. Abilities run as the authenticated user, with the same capability checks and sanitising as the dashboard. Core picks the HTTP method of `/wp-abilities/v1/abilities/<id>/run` from the annotations: GET with `input[...]` query arguments for read abilities, and POST with a JSON `input` for the rest, including `utmatra/update-settings`.

| Ability | Capability | Read-only | Destructive | MCP public |
| --- | --- | --- | --- | --- |
| `utmatra/get-stats` | `utmatra_view_reports` | yes | no | yes |
| `utmatra/list-links` | `utmatra_view_reports` | yes | no | yes |
| `utmatra/list-events` | `utmatra_view_reports` | yes | no | yes |
| `utmatra/list-journeys` | `utmatra_view_reports` | yes | no | yes |
| `utmatra/get-journey` | `utmatra_view_reports` | yes | no | yes |
| `utmatra/export-events` | `utmatra_view_reports` | yes | no | yes |
| `utmatra/get-diagnostics` | `utmatra_view_reports` | yes | no | yes |
| `utmatra/get-settings` | `utmatra_view_reports` | yes | no | yes |
| `utmatra/create-link` | `utmatra_manage_links` | no | no | no |
| `utmatra/update-link` | `utmatra_manage_links` | no | no | no |
| `utmatra/delete-link` | `utmatra_manage_links` | no | yes | no |
| `utmatra/create-preset` | `utmatra_manage_links` | no | no | no |
| `utmatra/delete-preset` | `utmatra_manage_links` | no | yes | no |
| `utmatra/update-settings` | `utmatra_manage_settings` + opt-in | no | yes | no |
| `utmatra/send-test-email` | `utmatra_manage_settings` + opt-in | no | no | no |
| `utmatra/send-test-webhook` | `utmatra_manage_settings` + opt-in | no | no | no |

| Capability | Grants |
| --- | --- |
| `utmatra_view_reports` | The dashboard, the admin Dashboard widget, every read REST route and every read ability |
| `utmatra_manage_links` | Create, update and delete links and presets (implies view) |
| `utmatra_manage_settings` | Save settings, send the test email and test webhook (implies view) |

Administrators get all three on activation and on later updates. On the first update from 1.0.0, every role that has `manage_options` gets them too, so custom roles keep their access; users given `manage_options` directly rather than through a role are not carried over, and capabilities you remove from a role other than Administrator are not added back while the site has an Administrator role. A site without an Administrator role (renamed or removed) gives them to every role that has `manage_options` instead, on activation, on a new multisite subsite and on updates, so someone can still open Utmatra. Deleting the `utmatra_capabilities_version` option on a site that already has Utmatra data runs the one-time carry-over again, since that cannot be told apart from an update from 1.0.0: every role with `manage_options` gets them again, including capabilities you removed from it. Grant them to other roles with a role editor, or remap them with the `utmatra_capability_map` filter. Uninstall removes them from every role.

**MCP.** Only the read abilities carry `meta.mcp.public = true`, so the MCP Adapter's default server lists those and not the write abilities.

**Opt-in.** The three settings abilities fail with HTTP 403 (`utmatra_agent_settings_disabled`) until someone who can manage settings switches on **Allow AI agents to change settings** on the dashboard settings card. The switch can only be saved from the dashboard, never through an ability or an Application Password request; the `utmatra_abilities_allow_settings_writes` filter overrides it.

**Guard rails.** The webhook URL is not writable through `update-settings`; retention set by an agent is 0 or 30 to 3,650 days; `delete-link` and `delete-preset` need `confirm: true`; `export-events` returns at most 2,000 rows with a `truncated` flag; `get-settings` returns only the webhook host and never the secret. Out-of-range `page`, `per_page`, `limit` or `period` input returns HTTP 400 (`ability_invalid_input`), and the test email and test webhook can each be sent once every 30 seconds per user (HTTP 429). The opt-in and guard rails apply to abilities only; the `utmatra/v1` write routes the dashboard uses do not need the opt-in, but `POST /settings` saves the webhook URL, and returns it in full, only from the dashboard (a valid `wp_rest` nonce) and the test sends have the same 30-second limit (see [REST API](#rest-api)). Write abilities fire `utmatra_ability_executed` with the ability id, user id and input keys (never the values): link, preset and settings abilities after a successful change, the test email and webhook after every send attempt. Full details are in the AI agents FAQ in [readme.txt](readme.txt).

## Screenshots

**Short links and QR codes.** Every tracked link gets a `/go/` short link and a QR code you can download as a PNG.

![Links tab with a QR code open](.wordpress.org/screenshot-7.png)

**UTM naming presets.** Save a source and medium combination once, and apply it in one click. Values are normalized so `Paid Social` and `paid-social` never split your reports.

![Add tracked link with a preset applied](.wordpress.org/screenshot-8.png)

**Build a URL only.** Get a tagged URL to paste anywhere, without creating a short link.

![Build a tagged URL mode](.wordpress.org/screenshot-9.png)

**Customer journeys.** Every tagged visit that led to an order or form lead.

![Journeys tab](.wordpress.org/screenshot-3.png)

**Tracking Doctor.** Local checks for caching, consent, cookies, form coverage and WooCommerce attribution.

![Tracking Doctor diagnostics](.wordpress.org/screenshot-6.png)

The user documentation (FAQ including AI agents and abilities, external services) is in [readme.txt](readme.txt). The REST API and the filter and action reference are below.

## REST API

Every dataset the dashboard shows is available read-only over the `utmatra/v1` REST namespace. The read routes below are all GET, require the `utmatra_view_reports` capability (administrators have it), and work with [Application Passwords](https://make.wordpress.org/core/2020/11/05/application-passwords-integration-guide/): create one under **Users → Profile → Application Passwords** (needs HTTPS, or `WP_ENVIRONMENT_TYPE=local` on a development site), then authenticate with it as the user:

```bash
curl -u "admin:xxxx xxxx xxxx xxxx xxxx xxxx" "https://example.com/wp-json/utmatra/v1/events?period=30&kind=order&per_page=100"
```

Logged-in users with that capability can also call the routes from the dashboard (cookie plus nonce authentication) — that is how the plugin's own JS loads its data.

**Conventions.** All timestamps are UTC `YYYY-MM-DD HH:MM:SS`. The `custom` and `meta` columns are always JSON objects (`{}` when empty). `ip_hash` and `user_agent` are never returned by any route. Invalid arguments return HTTP 400 with WordPress's standard envelope, e.g. `{ "code": "rest_invalid_param", "message": "Invalid parameter(s): kind", "data": { "status": 400, "params": { "kind": "…" } } }`. Unauthenticated requests get 401; authenticated users without the capability get 403. `visit` rows appear only while "Track the first page of every visit" is on; `channel` values and `custom` parameter keys appear on rows recorded since those features were configured.

**Order keys.** `/events`, `/journeys`, `/journeys/{visitor_id}`, `/export` and `/stats` never return WooCommerce order keys (`wc_order_…`, also on sites that filter that prefix). The `key` argument is removed from order destinations; a query argument or URL path segment holding an order key is removed from every destination and referrer, keeping the rest of the URL as stored; a URL fragment holding one loses those pairs, or is dropped when it is not query-shaped; a `custom` or `meta` value holding one is left out (left blank in the export); and the `by_landing`, `by_source`, `by_campaign`, `by_medium` and `revenue_by_campaign` labels and the `campaigns` list of `/stats` (and the weekly email labels) lose them, merging labels that become equal and leaving out a label the key cannot be split from (such as a key alone, or a key joined to the name without a `?`, `#` or `/`). Stored rows are unchanged.

**`GET /stats`** — args `period` (days, default 30), `campaign`, `since`/`until` (`Y-m-d`, a custom range overriding `period`). Response: `clicks_by_day[]` (`date`, `count`, `conversions`; one entry per day of the period, in date order), `by_source[]`, `by_campaign[]`, `by_medium[]`, `by_device[]`, `by_channel[]`, `by_landing[]`, `by_platform[]`, `by_referrer[]` (each `label` + `count`), `revenue_by_campaign[]` (`label`, `orders`, `revenue`), `total`, `previous_total`, `previous_clicks_by_day[]`, `conversions`, `all_time_total`, `campaigns[]`.

**`GET /links`** — response `links[]` (`id`, `label`, `destination`, `destination_raw`, `redirect_url`, `clicks`, `utm_campaign`, `utm_source`, `utm_medium`, `utm_id`, `utm_term`, `utm_content`, `custom` object), `suggestions` (`sources`, `mediums`, `campaigns`), `presets[]`.

**`GET /export`** — args `period`, `campaign`, `since`, `until`, `include_visits` (bool, default false). Response `rows[]` with the CSV column set listed in the export FAQ in [readme.txt](readme.txt) (plus one key per configured custom parameter), capped at the newest 10,000 rows.

**`GET /diagnostics`** — response `checks[]`: `id`, `label`, `status` (one of pass/warn/fail/skip), `message`, `details`.

**`GET /events`** — args `page` (default 1), `per_page` (default 50, capped at 200), `period`, `campaign`, `since`, `until`, `channel` (matches the stored channel slug only), `kind` (one of click, visit, order, lead), `visitor_id` (UUID format; any version — a non-v4 value simply matches no rows). Response `events[]` (newest first), `total`, `page`, `per_page`, `total_pages`. Each event carries `id`, `link_id`, `visitor_id`, `clicked_at`, `utm_source`, `utm_medium`, `utm_campaign`, `utm_id`, `utm_term`, `utm_content`, `gclid`, `fbclid`, `msclkid`, `ttclid`, `li_fat_id`, `twclid`, `destination`, `referrer`, `is_conversion` (bool), `touch`, `order_total` (number or null), `device`, `channel`, `custom` (object), `meta` (object) and the derived `kind` (click, visit, order or lead — `link_id` `lead` is a form submission, `order` or any legacy conversion row is an order, `visit` is an untagged landing, everything else is a click).

**`GET /journeys`** — args `page` (default 1), `per_page` (default 50, capped at 100), `period`, `since`, `until`. Response `journeys[]` (newest conversion first), `total`, `page`, `per_page`, `total_pages`, `without_visitor` (conversions in range with no visitor id). Each journey: `conversion` (an event object), `visitor_id`, `first_touch` and `last_touch` (event objects or null), `touch_count` (clicks and visits only), `touches[]` (the most recent 100 preceding events, ascending, earlier conversions included as steps) and `touches_truncated`.

**`GET /journeys/{visitor_id}`** — the path parameter is a UUID v4 (anything else misses the route and 404s at the router). Response `visitor_id`, `events[]` (ascending, at most 500), `conversions`, `first_seen`, `last_seen`, `truncated`. An unknown visitor id returns HTTP 404 with `code: utmatra_not_found`.

**Write routes.** The dashboard saves through write routes that need `utmatra_manage_links` (`POST /links`, `PUT` and `DELETE /links/{id}`, `POST /presets`, `DELETE /presets/{id}`) or `utmatra_manage_settings` (`POST /settings`, `POST /test-email`, `POST /test-webhook`). Errors from their handlers carry a `message` and the HTTP status, and they return 503 when another change holds the write lock for more than 3 seconds.

- `POST /settings` changes only the settings sent; `allow_agent_settings` and `webhook_url` are saved only with a valid `wp_rest` nonce (from the dashboard) and are ignored otherwise, so an Application Password request cannot change them. Its response carries the full `webhook_url` only for a request with that nonce, and the webhook host otherwise. `custom_params` is accepted as a comma-separated string or a list of names; `key` and `order` are reserved names and return 400.
- `POST /links` returns 400 for the slug `0`, or a label that turns into it.
- A preset id is its name as a slug (`Paid Social` is `paid-social`), with `--` in place of each `%` of a non-ASCII character (`日本` is `--e6--97--a5--e6--9c--ac`). A name long enough to be cut (200 or more URL-encoded characters) gets `_` and 8 hex characters of a hash of the name appended, so two long names with the same start keep separate presets.
- `POST /test-email` and `POST /test-webhook` return 429 when the same user sent the same test less than 30 seconds earlier. `POST /test-webhook` returns 400 with a message naming the `http_request_host_is_external` filter when WordPress refuses the saved webhook URL; nothing is sent and the 30-second wait does not start.

## Filter and action reference

All filters shipped by the plugin:

- **`utmatra_track_logged_in_users`** *(bool, default `false`)* — return `true` to record clicks and visits from logged-in administrators, including the tagged visit the browser reports when they open a tracked link or a tagged URL, and to attribute their WooCommerce orders and form leads (excluded by default to keep test traffic out of your stats; administrators are still redirected, and their orders and leads are still recorded without attribution).
  ```php
  add_filter( 'utmatra_track_logged_in_users', '__return_true' );
  ```
- **`utmatra_is_bot`** *(bool, receives the user agent string)* — override the bot verdict for a user agent. Bots are redirected but never recorded.
- **`utmatra_client_ip`** *(string)* — the client IP used for hashing, deduplication, and rate limiting. Defaults to `REMOTE_ADDR`; see the reverse proxy FAQ in [readme.txt](readme.txt).
- **`utmatra_dedup_window`** *(int, seconds, default 1800)* — the window within which an identical click from the same visitor is recorded once. Return `0` to disable deduplication.
- **`utmatra_rate_limit`** *(int, requests/minute/IP, default 15)* — the collect endpoint's rate limit. Raise it when many visitors share one IP (see the reverse proxy FAQ in [readme.txt](readme.txt)).
- **`utmatra_retention_days`** *(int, days, default from the settings card / 180)* — the event retention window. `0` keeps events forever.
- **`utmatra_cookie_days`** *(int, days, default 90)* — the lifetime of both attribution cookies (`utmatra_attr`, `utmatra_vid`). Defaults to the Attribution window setting on the dashboard; the filter overrides it.
- **`utmatra_enable_cookie`** *(bool, receives `true`)* — site-wide master switch for both attribution cookies (`utmatra_attr`, `utmatra_vid`); return `false` to never set them. Per-visitor consent is handled separately through the WP Consent API (see the consent FAQ in [readme.txt](readme.txt)).
- **`utmatra_consent_gate_events`** *(bool, default `false`)* — return `true` to also withhold event recording for tagged visits and untagged landing visits (the collect request and the PHP fallback) until the visitor grants the configured consent category.
- **`utmatra_report_recipient`** *(string, default the admin email)* — the recipient address of the weekly summary email.
- **`utmatra_channel`** *(string, receives the computed channel slug and the event row)* — override the channel a visit, click or conversion is filed under; return one of `direct`, `organic_search`, `paid_search`, `paid_social`, `organic_social`, `email`, `referral`, `ai_assistant`, `display`, `affiliate`, `paid_other` or `other` (anything else keeps the computed value).
- **`utmatra_search_engine_hosts`** *(string[])* — the referrer hosts classified as search engines. An entry with a dot matches the host and its subdomains; an entry without a dot (`google`) matches any label of the host.
- **`utmatra_social_network_hosts`** *(string[])* — the referrer hosts classified as social networks, same matching rule.
- **`utmatra_ai_assistant_hosts`** *(string[])* — the referrer hosts classified as AI assistants, same matching rule; checked before the search-engine list.
- **`utmatra_capability_map`**, **`utmatra_abilities_allow_settings_writes`** — see [AI agents and WordPress Abilities](#ai-agents-and-wordpress-abilities).

Actions:

- **`utmatra_lead_recorded`** *(receives the integration slug and the lead record)* — fires after an attributed form submission has been recorded as a lead conversion. The record holds `form_id`, `form_title`, `posted` (the attribution data), `created_at`, `page_url` and `fields` (the cleaned submitted values, which the plugin itself never stores). `page_url` and `posted` never hold a WooCommerce order key. The lead webhook listens on this action.
- **`utmatra_ability_executed`** — see [AI agents and WordPress Abilities](#ai-agents-and-wordpress-abilities).
- **`utmatra_record_lead`** *(call it with `do_action()`, passing one lead array)* — records a submission of a form that has no bundled adapter as a lead, exactly like the adapters do: a lead conversion row built from the visitor's last touch, a recent-leads widget entry and `utmatra_lead_recorded` (and so the lead webhook). Nothing is recorded when the visitor carries no attribution data. Keys: `source` (required, a slug naming your plugin or theme, e.g. `my-theme`; do not reuse a bundled adapter's slug such as `contact-form-7`), `form_id`, `form_title`, `lead_id` (your own id for the submission, up to 64 characters, kept in the event's `meta`), `url` (the page the form is on; defaults to the request referer) and `fields` (submitted values keyed by label; never stored, but sent to the lead webhook, so leave it out for data that must not leave the site). Check `has_action( 'utmatra_record_lead' )` first to support versions without it.
  ```php
  do_action( 'utmatra_record_lead', array( 'source' => 'my-theme', 'form_id' => 'contact', 'lead_id' => $entry_id ) );
  ```

## Requirements

- WordPress 6.9 or later
- PHP 8.0 or later
- WooCommerce is optional and enables revenue attribution

## Installation

Download the latest zip from [Releases](https://github.com/mahlamusa/utmatra-utm-attribution-and-tracking/releases), then upload it under **Plugins → Add New → Upload Plugin** and activate it. The dashboard is under **Utmatra** in the admin sidebar.

## Development

Clone the repository into `wp-content/plugins/utmatra-utm-attribution-and-tracking` and install the Composer dependency (Action Scheduler):

```bash
git clone https://github.com/mahlamusa/utmatra-utm-attribution-and-tracking.git
cd utmatra-utm-attribution-and-tracking
composer install
```

There is no JavaScript or CSS build step. The files in `assets/` ship as written.

Coding standards follow WordPress Core and are checked with PHP_CodeSniffer using `phpcs.xml`:

```bash
phpcs
phpcbf
```

Release scripts (they need `composer` and WP-CLI for the translations template):

| Command | What it does |
| --- | --- |
| `bash bin/build.sh` | Regenerates `languages/utmatra-utm-attribution-and-tracking.pot` |
| `bash bin/release.sh` | Builds the install zip in `releases/` |
| `bash bin/wp-org-publish.sh <version>` | Stages a WordPress.org SVN working copy, without committing |

The shipped plugin is built with `git archive`, so everything marked `export-ignore` in `.gitattributes` (this README, `bin/`, `specs/`, dev manifests) stays out of the zip.

## Bundled libraries

- [Chart.js](https://github.com/chartjs/Chart.js) 4.5.1, MIT
- [QR Code Generator](https://github.com/kazuhikoarase/qrcode-generator) by Kazuhiko Arase, MIT
- [Action Scheduler](https://github.com/woocommerce/action-scheduler), GPL-3.0, installed with Composer

## License

GPL-2.0-or-later. See [LICENSE.md](LICENSE.md).
