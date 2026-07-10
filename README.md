# Podcast Importer

A WordPress plugin that imports podcast episodes from RSS feeds on a schedule, organizes them by show, and renders them on the front end. Built for a high-traffic newsroom to keep hundreds of podcast episodes in sync automatically; this is a generalized, portfolio version of that work.

> **Note on origin:** This is a cleaned-up, genericized version of a plugin I wrote as a senior developer. All employer- and site-specific identifiers, proprietary theme/CDN integrations, and third-party bundled libraries have been removed so it stands alone as a portable example of my WordPress engineering.

## What it does

- Registers a **Shows** taxonomy and an **Episode** custom post type, with a permalink structure that nests episodes under their show (`/podcast/{show}/{episode}`).
- **Imports episodes from RSS feeds** on a WP-Cron schedule (hourly for all shows; a fast 5-minute lane for a single show flagged for refresh), using SimplePie via `fetch_feed()`.
- **Deduplicates by GUID** so re-running an import never creates duplicate episodes, and side-loads each show's cover art into the media library.
- Exposes a **custom REST API** (`/wp-json/wp/v2/show`, `/audio`) with friendly aliases and CDN surrogate-key headers for cache purging.
- Renders a dependency-free **HTML5 audio player** via the `[podcast_episode]` shortcode, with an optional same-show playlist.
- Uses **Advanced Custom Fields** for episode metadata (audio URL, duration, GUID, hash) and a settings page.

## Architecture

```
podcast-importer.php        Bootstrap: constants, taxonomy, cron, feed fetch, cache purge
includes/
  podcast.php               Episode CPT, RSS import, GUID de-duplication
  podcast_player.php        HTML5 audio player + same-show playlist
  rest_api.php              Custom REST endpoints + surrogate-key cache headers
  acf_menus.php             Registers the ACF options/settings pages
acf/                        ACF field-group definitions (shows, episodes, settings)
templates/                  Theme-agnostic single/archive/landing templates
```

The design separates concerns: the main class owns scheduling and feed orchestration, while each `includes/` class owns one responsibility (import, playback, API). Cache invalidation is decoupled from any specific CDN — the plugin fires a `podcast_importer_purge_cache` action carrying the surrogate keys that changed, so a host can wire it to Fastly, Varnish, Cloudflare, or a page cache without touching the plugin.

## Requirements

- WordPress 5.6+, PHP 7.4+
- [Advanced Custom Fields](https://www.advancedcustomfields.com/) (PRO for the repeater/options features)

## Notable implementation details

- **Idempotent imports.** `isDuplicatePodcast()` checks the feed GUID against post meta with a prepared statement before inserting; imports can run as often as cron fires without creating duplicates.
- **Two-speed cron.** All feeds refresh hourly; a show the editor just saved is flagged and picked up by a 5-minute lane so new episodes appear quickly without hammering every feed.
- **Portable playback.** The original relied on a bundled third-party player; this version emits a standard `<audio>` element and a filterable placeholder cover, so it works in any theme with no bundled assets.
- **CDN-agnostic caching.** Surrogate keys (`p-{id}`, `t-{id}`) are emitted on REST responses and on content changes via an action hook, rather than being coupled to one vendor's API.

## License

GPL-2.0-or-later

---

Santosh Dahal · santosh.dahal@gmail.com · [LinkedIn](https://www.linkedin.com/in/santoshdahal)
