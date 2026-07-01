# Express Hero

A customizable, cinema-style hero banner for WordPress, powered by
[TMDB](https://www.themoviedb.org/). Pick a handful of movies from wp-admin
and Express Hero builds a full-width banner slider — backdrop image, title,
description, cast, and a call-to-action button — with a clickable poster
row underneath for jumping between movies.

## Features

- **Shortcode or page template** — use `[express_hero]` anywhere, or assign
  the "Express Hero" template to any page from Page Attributes. Either way
  renders the exact same hero.
- **TMDB-powered** — search for a movie by title in wp-admin and Express
  Hero pulls in its title, description, backdrop, poster, and top cast
  automatically.
- **Auto-generated movie pages** — each selected movie gets its own
  WordPress post (under **Movies**) with the TMDB data already filled in.
  The hero's "More Info" button links straight to it. Once created, the
  post is yours to edit freely — Express Hero won't overwrite it.
- **Linked slider navigation** — click a poster in the bottom row and the
  main banner slides to that movie (built on [Swiper](https://swiperjs.com/)).
- **Choice of heading font** — Montserrat by default, plus Playfair
  Display, Poppins, and Cormorant Garamond.
- **Loads only where it's used** — the hero's CSS/JS never load on pages
  that don't have the shortcode or template.
- **API key stays private** — all TMDB requests happen on the server; the
  key is never sent to the browser, and the settings field never displays
  it back once saved.

## Requirements

- WordPress with permalinks enabled (anything other than "Plain")
- A free [TMDB API key](https://developer.themoviedb.org/docs/getting-started)
- Files for [Select2](https://github.com/select2/select2/releases) (any
  4.0.x release) in `assets/libs/select2/`:
  - `select2.min.js` (the `dist/js/select2.full.min.js` build)
  - `select2.min.css` (the `dist/css/select2.min.css` build)

## Setup

1. Activate the plugin.
2. Add your Select2 files (see Requirements above) if they aren't already
   in `assets/libs/select2/`.
3. Go to **Express Hero → Settings** in wp-admin and enter your TMDB API
   key.
4. Under **Hero Movies**, click **+ Add Movie**, search for a title, and
   select it. Repeat for as many movies as you want in the slider.
5. Pick a heading font, then **Save Changes**. This automatically creates a
   post for each new movie under the **Movies** menu.
6. Add the hero to a page, either way:
   - Add a `[express_hero]` shortcode to any page or post's content, or
   - Edit a page, open **Page Attributes**, and set **Template** to
     **Express Hero**.

## Usage

### Shortcode

```
[express_hero]
```

No attributes — the shortcode always renders the movies currently
configured in Express Hero → Settings.

### Page template

Open any page in the editor, find **Page Attributes** in the sidebar, and
choose **Express Hero** from the **Template** dropdown. The hero replaces
the page's normal content area, while your theme's own header, footer, and
navigation still render around it as usual.

## Managing movies

- **Add a movie**: Express Hero → Settings → **+ Add Movie** → search →
  select → **Save Changes**.
- **Remove a movie from the slider**: click **Remove** next to it in
  Settings, then save. This only removes it from the hero — its post under
  **Movies** is left untouched.
- **Edit a movie's description**: go to **Movies**, open the post, and edit
  it like any normal WordPress post. Re-saving Express Hero settings won't
  overwrite your changes.
- **Change the font**: pick a new one from the **Heading Font** dropdown in
  Settings and save.

## Troubleshooting

- **Search returns nothing** — check that a TMDB API key is entered and
  saved under Express Hero → Settings.
- **A movie's page 404s right after creating it** — this can happen the
  very first time the plugin creates its "Movies" content type; visiting
  **Settings → Permalinks** and clicking **Save Changes** once will fix it
  (the plugin also does this automatically on activation for fresh
  installs).
- **The movie search dropdown doesn't open** — make sure
  `assets/libs/select2/select2.min.js` and `.min.css` exist in the plugin
  folder (see Requirements).

## More detail

See [build.md](build.md) for a full write-up of how this plugin was put
together, the design decisions behind it, and the issues found and fixed
during testing.
