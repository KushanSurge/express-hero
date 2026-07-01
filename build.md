# Express Hero — Build Log

Technical record of how this plugin was built: the source boilerplate, the
architecture decisions, the implementation, and the bugs found (and fixed)
during verification. Written for future maintainers — this is the "why"
behind the code, not a repeat of what the code already says.

## Contents

1. [Starting Point](#1-starting-point)
2. [Rename Pass](#2-rename-pass)
3. [Cleanup](#3-cleanup)
4. [File Map](#4-file-map)
5. [TMDB Integration](#5-tmdb-integration)
6. [The `expressmovies` CPT](#6-the-expressmovies-cpt)
7. [Admin Settings Page](#7-admin-settings-page)
8. [Frontend: Shortcode + Shared Renderer](#8-frontend-shortcode--shared-renderer)
9. [Page Template + Theme Hook Strategy](#9-page-template--theme-hook-strategy)
10. [Security](#10-security)
11. [Bugs Found During Verification](#11-bugs-found-during-verification)
12. [Verification Method](#12-verification-method)
13. [Outstanding Manual Steps](#13-outstanding-manual-steps)

---

## 1. Starting Point

Cloned `https://github.com/KushanSurge/surgewpbmain` (a modular WP plugin
boilerplate) into a scratchpad temp directory for reference, copied the
parts we needed into this plugin folder, then deleted the clone.

The boilerplate provided the following, kept unmodified in mechanics:

| Piece | What it does |
|---|---|
| **Shortcode auto-discovery**<br>`includes/core/loader.php` | Scans `includes/shortcodes/*/`, requires `<folder>/<folder>.php`, derives a class name (`kebab-case` folder → `Prefix_Pascal_Case` class), instantiates it, and registers the shortcode tag only if `has_shortcode()` finds it in the current post's content (on the `wp` hook). |
| **Per-shortcode asset loading**<br>`includes/core/asset-loader.php` | `Asset_Loader::load($name, $use_ajax, $libs)` enqueues `<name>.css`/`.js` only if the shortcode is actually rendering, de-duplicated per request. |
| **Shared library registry**<br>`includes/core/lib-loader.php` + `includes/libs/libraries.php` | Central place to declare vendored third-party assets (Swiper). Loaded once per page regardless of how many shortcodes request them. |
| **Common JS namespace**<br>`includes/common/exphero-common.js` | `exphero.modules[key]` auto-init pattern via `[data-exphero-module]` attributes, plus an `exphero.ajax()` helper. |

## 2. Rename Pass

Global find-and-replace across every `.php`/`.js`/`.css` file:

```
surgewpb_  → exphero_
Surgewpb_  → Exphero_
surgewpb-  → exphero-
SURGEWPB   → EXPHERO
```

Renamed `surgewpbmain.php` → `express-hero.php` and rewrote the plugin
header (name, description, version), dropping the boilerplate's own GitHub
auto-update headers.

## 3. Cleanup

Removed everything that was boilerplate demo content, not needed for this
plugin:

- Example shortcodes: `helloworld`, `otp-generator`, `post-loop`, `post-slider`.
- The `aos` animation library (only `swiper` is used here).
- The now-orphaned `postLoop` "Load More" handler in `exphero-common.js` —
  its only caller, the `post-loop` shortcode, was deleted.
- Stray comment headers in CSS files, since the client's requirements are
  explicit that CSS must contain **zero comments**.

## 4. File Map

| File | Responsibility |
|---|---|
| `express-hero.php` | Plugin bootstrap, constants, activation/deactivation hooks |
| `includes/tmdb/class-exphero-tmdb-client.php` | All TMDB API calls + caching |
| `includes/post-types/class-exphero-movie-cpt.php` | Registers the `expressmovies` CPT |
| `includes/admin/class-exphero-settings.php` | Settings page, options schema, CPT auto-creation |
| `includes/admin/class-exphero-tmdb-ajax.php` | AJAX search endpoint for the Select2 repeater |
| `includes/admin/admin-settings.js` / `.css` | Select2 init + repeater add/remove rows |
| `includes/shortcodes/express-hero/express-hero.php` | `[express_hero]` shortcode + shared hero renderer |
| `includes/shortcodes/express-hero/express-hero.js` / `.css` | Swiper main + thumbs sliders, hero styling |
| `includes/template/class-exphero-template.php` | Registers + swaps in the page template |
| `templates/template-express-hero.php` | The actual page template markup |

## 5. TMDB Integration

`includes/tmdb/class-exphero-tmdb-client.php` is the only place that talks
to TMDB. All calls run server-side via `wp_remote_get()` — the API key
never reaches the browser.

- **`search_movies($query)`** → `GET /3/search/movie`, transient-cached 12h.
- **`get_movie_details($tmdb_id)`** → `GET /3/movie/{id}?append_to_response=credits`
  (fetches full details + cast in one call), transient-cached 24h.
- **`image_url($path, $size)`** → builds `https://image.tmdb.org/t/p/{size}{path}`.
  The image CDN base is hardcoded rather than calling `/configuration` first,
  since it's a stable, well-documented endpoint — this avoids an extra
  round trip on every single image.
- **Auth**: TMDB v3 API key, passed as a query param, read from
  `get_option('exphero_settings')['api_key']` at request time.

## 6. The `expressmovies` CPT

`includes/post-types/class-exphero-movie-cpt.php` registers it:

- **Public** — so the hero's CTA button can link to a real permalink.
- **Nested under the plugin's own admin menu** (see §11.1 for a gotcha here).
- **Supports** title, editor, thumbnail.
- **Auto-created once** per selected TMDB movie (see §7) and never
  overwritten afterward — editors can safely hand-edit the post content.

## 7. Admin Settings Page

`includes/admin/class-exphero-settings.php`, together with
`admin-settings.js/css` and `class-exphero-tmdb-ajax.php`.

**Data model** — one option, `exphero_settings`:

```php
[
    'api_key' => '...',
    'font'    => 'montserrat',
    'movies'  => [
        [ 'tmdb_id' => 27205, 'post_id' => 42 ],
        // ...
    ],
]
```

**Movie repeater** — each row is a Select2 `<select>` with AJAX search
against `wp_ajax_exphero_tmdb_search`, gated by `check_ajax_referer()` +
`current_user_can('manage_options')`. Clicking "Add Movie" clones a
`<template>` row client-side and re-initializes Select2 on it.

**CPT auto-creation happens inside the sanitize callback.** For each
submitted `tmdb_id`:

1. Look up an existing `expressmovies` post via `meta_query` on
   `_exphero_tmdb_id`.
2. If found → keep its `post_id`. Never refetch or overwrite.
3. If not found → call `get_movie_details()`, sanitize every field,
   `wp_insert_post()`, and store as post meta: `_exphero_tmdb_id`,
   `_exphero_backdrop_path`, `_exphero_poster_path`,
   `_exphero_release_year`, `_exphero_cast` (top 5 cast names).

No media-library image sideloading — backdrop/poster paths are stored as
meta and turned into full URLs at render time, since the CPT post's only
job is to hold TMDB data and provide a permalink.

**Fonts** — Montserrat (default), Playfair Display, Poppins, Cormorant
Garamond — are defined once in `Exphero_Settings::get_font_choices()` and
shared with the frontend renderer, so the selected family and its Google
Fonts stylesheet always stay in sync.

**API key field** — rendered as `type="password"`, always empty on load
(never echoes the stored value back into the page). The sanitize callback
only overwrites `api_key` if the submitted field was non-empty, so saving
the form with it blank keeps the existing key.

## 8. Frontend: Shortcode + Shared Renderer

`includes/shortcodes/express-hero/express-hero.php` defines
`Exphero_Express_Hero`, whose `render_output()` is the single source of
hero markup. It's called from two places:

- **`render($atts)`** — the `[express_hero]` shortcode entry point, gated by
  the boilerplate's `has_shortcode()` check, so assets only load on pages
  that actually use it.
- **The page template** (§9) — calls `render_output()` directly, bypassing
  the shortcode-detection gate entirely, since a template-assigned page
  won't necessarily have the shortcode text in its content.

**Markup**: full-bleed hero, inner content capped at `max-width: 1440px;
width: 90%` per the design spec. One Swiper "main" slider (`effect: fade`)
per selected movie — backdrop background, title, trimmed overview
(`wp_trim_words`), release year, "Starring: …" cast line, and a "More Info"
CTA linking to `get_permalink($movie_post_id)`.

A second Swiper "thumbs" slider of poster images sits below it, wired via
Swiper's native `thumbs` module (`slideToClickedSlide: true` on the thumbs
instance) — no custom click-sync code needed, Swiper handles clicking a
thumb to scroll the main slider on its own.

`express-hero.css` contains zero comments, per the client's CSS requirement.

## 9. Page Template + Theme Hook Strategy

`includes/template/class-exphero-template.php` +
`templates/template-express-hero.php`.

- **`theme_page_templates` filter** registers "Express Hero" in the Page
  Attributes dropdown, even though the file lives in the plugin, not the
  active theme.
- **`template_include` filter** swaps in our template file when a page's
  `_wp_page_template` meta matches our slug.
- **Firing theme hooks correctly**: rather than trying to detect and
  special-case every theme's own hooks, the template file simply calls
  `get_header()` / `get_footer()` around the hero output — exactly like any
  theme's own page template would. Since those functions include the
  active theme's `header.php`/`footer.php`, all standard hooks (`wp_head`,
  `wp_body_open`, `wp_footer`, and anything theme-specific inside those
  files) fire automatically, with zero guessing about the theme's own hook
  names.
- **Asset loading**: enqueued on `wp_enqueue_scripts` (checking
  `get_page_template_slug()`), **not** inside the template file itself.
  This keeps the enqueue happening before `wp_head`, independent of when
  the template body executes, and reuses the exact same
  `Asset_Loader::load()` call the shortcode path uses — so the "only load
  where needed" guarantee holds for both entry points.

## 10. Security

- **AJAX search**: nonce (`check_ajax_referer`) + capability check
  (`current_user_can('manage_options')`) before any TMDB call. The nonce is
  only localized on the Express Hero settings screen, not site-wide.
- **Input/output**: all TMDB response data is sanitized before it touches
  the database (`absint`, `sanitize_text_field`, `sanitize_textarea_field`)
  and escaped again on output (`esc_html`, `esc_url`, `esc_attr`).
- **API key**: `type="password"` field, always rendered empty. A blank
  submission keeps the existing stored key instead of wiping it.

## 11. Bugs Found During Verification

All three were caught by driving the actual site in a connected browser,
after `wp-cli` turned out to be unusable in this environment (see §12).

### 11.1 "Express Hero" menu linked to the wrong page

**Symptom**: clicking the top-level "Express Hero" menu item landed on the
Movies list, not the settings screen.

**Cause**: WordPress core attaches a CPT's own submenu
(`_add_post_type_submenus`, hooked on `admin_menu` at priority 9) *before*
a plugin's own `add_menu_page()` call runs, if that call uses the default
priority 10. Since the top-level menu and the CPT's `show_in_menu` shared
the same slug, the CPT's "Movies" submenu claimed the "first submenu" slot
— and WordPress uses that slot's URL as the top-level link's target.

**Fix**: hooked `register_menu()` at priority 5 (runs before the CPT
attaches its submenu) and explicitly called `add_submenu_page()` with the
same slug, so "Settings" is guaranteed to be the first submenu item.

### 11.2 404 on `/movies/inception/`

**Symptom**: a freshly auto-created movie post's permalink gave a
"Page not found" error.

**Cause**: registering a new CPT doesn't retroactively flush rewrite
rules — WordPress caches them in the `rewrite_rules` option, and nothing
had told it to rebuild that cache.

**Fix**: a manual Permalinks resave fixed it immediately for this session.
For future installs, added `register_activation_hook()` (registers the
CPT, then calls `flush_rewrite_rules()`) and `register_deactivation_hook()`
(`flush_rewrite_rules()`), so this happens automatically.

### 11.3 Swiper "loop mode" console warning

**Symptom**: a harmless warning in the browser console when only one movie
was configured — loop mode needs more slides than are visible to make
sense.

**Fix**: not a real error, but fixed anyway. `express-hero.js` now checks
the slide count at init and disables `loop`/`autoplay` when there's only
one slide.

## 12. Verification Method

`wp-cli` and direct `mysqli`/PDO connections from the shell couldn't reach
this Local by Flywheel site's database — Local sandboxes MySQL to its own
process environment and only accepts connections it manages itself
(confirmed via socket auth failures and refused TCP connections on its
custom port).

What we used instead:

- **`php -l`** on every changed file, to confirm there were no syntax
  errors before ever loading the plugin.
- **A connected Chrome browser** (via the Claude in Chrome extension) to
  drive the real wp-admin and frontend:
  - Read the `#adminmenu` DOM structure to diagnose the menu bug (§11.1).
  - Exercised the Select2 repeater and the AJAX search endpoint directly
    via `fetch()` in the page's own JS context.
  - Published real test pages for both the shortcode and the template
    route and confirmed both rendered identically.
  - Checked enqueued `<link>`/`<script>` tags on an unrelated page to
    confirm hero assets don't load where they shouldn't.

## 13. Outstanding Manual Steps

- **Select2 files** (`assets/libs/select2/select2.min.js` + `.min.css`)
  are vendored locally but were **not** auto-downloaded by tooling in this
  environment — an agent-initiated CDN fetch was blocked as an unapproved
  external download, so the files were supplied manually. Anyone
  re-cloning this plugin without those two files in place will need to add
  them from https://github.com/select2/select2/releases (any 4.0.x
  release's `dist/js/select2.full.min.js` + `dist/css/select2.min.css`).
- **A TMDB v3 API key** must be entered in Express Hero → Settings before
  search will return any results.
