# bsg-eckbauer.de

Website of **[Berliner Schachgesellschaft 1827 Eckbauer e.V.](https://bsg-eckbauer.de/)**

## Repository layout

```
themes/
├── eckbauer-modern/  ← Block theme (FSE) "Eckbauer Modern" — successor, dark/light mode
└── eckbauer/         ← Child theme of Twenty Ten (currently live)
plugins/
└── eckbauer-comments/ ← Members-only comments (used by both themes)
flake.nix        ← Nix flake: local WordPress dev environment
flake.lock
```

## Local development

[Nix](https://nixos.org/) is required (flakes must be enabled).

```bash
nix run
```

That single command:

1. Downloads WordPress core (German locale) into `.wordpress/`
2. Starts a private MariaDB instance in `.mysql/` on port 3307
3. Creates the `wordpress` database and user
4. Symlinks every `themes/*/` and `plugins/*/` directory into `.wordpress/wp-content/`
5. Activates the `eckbauer-comments` plugin and the theme `$WP_THEME`, sets `/%postname%/` permalinks
6. Starts PHP's built-in web server

WordPress is then available at **<http://localhost:8080>**.
Admin panel: **<http://localhost:8080/wp-admin>** — credentials `admin` / `admin`.

Press `Ctrl-C` to stop; MariaDB shuts down cleanly.

Subsequent runs skip the download/install steps and start the server directly.

### Environment variables

| Variable | Default | Purpose |
|---|---|---|
| `WP_DIR` | `.wordpress` | WordPress installation directory |
| `MYSQL_DIR` | `.mysql` | MariaDB data directory |
| `WP_PORT` | `8080` | Port for the PHP built-in server |
| `WP_THEME` | `eckbauer` | Theme activated on start (e.g. `eckbauer-modern`) |

```bash
WP_PORT=9090 nix run
```

### Package themes and plugins for production

Only WP admin access is available on the live server, so themes and plugins are deployed
by uploading a zip (**Appearance → Themes → Add New → Upload Theme** /
**Plugins → Add New → Upload Plugin**):

```bash
nix run .#theme-zip                    # → eckbauer.zip
nix run .#theme-zip -- eckbauer-modern # → eckbauer-modern.zip
nix run .#plugin-zip                   # → eckbauer-comments.zip
```

### Dev shell

For direct access to `php`, `mysql`, and `wp` (WP-CLI):

```bash
nix develop
```

## Importing an UpdraftPlus backup

UpdraftPlus splits a backup into several zip files:

```
backup_YYYY-MM-DD-HHMM_<hash>_db.gz          ← database
backup_YYYY-MM-DD-HHMM_<hash>_uploads.zip    ← wp-content/uploads
backup_YYYY-MM-DD-HHMM_<hash>_plugins.zip    ← wp-content/plugins  (optional)
backup_YYYY-MM-DD-HHMM_<hash>_themes.zip     ← wp-content/themes
backup_YYYY-MM-DD-HHMM_<hash>_others.zip     ← everything else
```

### Quick path

Bootstrap WordPress first (the DB must exist before import):

```bash
nix run    # bootstraps .wordpress/ and .mysql/, then Ctrl-C to stop
```

Place the backup files in any directory, then run:

```bash
nix run .#import-backup /path/to/backup/files
```

The directory argument defaults to the current directory.
The script will list the files it found and ask for confirmation before touching the database.

When done, `nix run` again to start the server and verify at <http://localhost:8080>.

### What the script does

| Step | Action |
|------|--------|
| 1 | Extracts `themes.zip` → `.wordpress/wp-content/` |
| 2 | Decompresses and imports the DB, then rewrites `https://bsg-eckbauer.de/v2` → `http://localhost:8080` in all tables |
| 3 | Extracts `uploads.zip` → `.wordpress/wp-content/` |
| 4 | Extracts `plugins.zip` if present, skips otherwise |
| 5 | Deactivates `better-wp-security` (prevents https redirect loop), resets `siteurl`/`home` |
| 6 | Flushes rewrite rules |
| 7 | Sets `header_image` on the `eckbauer` theme mods (the child theme has its own `theme_mods` entry separate from parent `twentyten`; without this Twenty Ten falls back to its bundled `path.jpg`), then clears the WP-Optimize page cache |

### Switch to the new theme (development)

```bash
WP_THEME=eckbauer-modern nix run
```

The newest set is used when the directory holds several backups; themes and plugins
symlinked from this repo are never overwritten.

## Staging site over SSH

`nix run .#deploy-staging` copies the newest production backup and the repo's
`eckbauer-modern` theme to a staging WordPress (installed with the hosting package)
over SSH. Target settings go into the untracked `.deploy.env`:

```bash
REMOTE=user@ssh-host
REMOTE_DIR=path/to/wordpress     # relative to the SSH home
SITE_URL=http://staging.example
BACKUP_DIR=~/Downloads           # optional
```

```bash
nix run .#deploy-staging -- full    # first time: auth, DB, uploads, plugins, themes, theme
nix run .#deploy-staging -- theme   # after theme changes: shows the diff, then syncs
nix run .#deploy-staging -- auth    # change the HTTP basic-auth login
```

Run it in a terminal: the SSH password and the basic-auth login are prompted
(the SSH password once per run). `full` locks the site with HTTP basic auth before any
data arrives, saves the old staging DB to `~/bsg-import/` on the server, switches the
table prefix to the backup's `wp_`, rewrites the production URL, deactivates
`better-wp-security` and `updraftplus` (so staging never uploads backups to production
storage) and hides the site from search engines. Users and passwords stay those of the
backup. Without HTTPS, basic auth keeps out visitors and crawlers but the password
crosses the network unencrypted.

---

## Theme — Eckbauer (child of Twenty Ten)

A child theme that extends the built-in Twenty Ten theme with BSG Eckbauer design
customisations. Only the overrides live in this repo; the parent theme ships with
WordPress and requires no special setup.

### File structure

```
themes/eckbauer/
├── style.css            ← Child theme header + CSS overrides
├── functions.php        ← Theme logic (see features below)
├── header.php           ← Custom site header
├── sidebar.php          ← Injects mobile sidebar toggle before #primary widget area
└── CHANGELOG.md         ← Version history
```

### Features

#### Mobile sidebar toggle

On viewports ≤ 768 px the `#primary` widget area (right sidebar) is hidden behind a
full-width **"Seitenleiste"** button that appears directly below the navigation bar.
Tapping the button expands the sidebar above the article list. A `+` / `−` icon
indicates the open/closed state.

The button is injected by `sidebar.php`; the toggle behaviour is wired up via JS in
`functions.php`; CSS `flexbox order` is used to pull the button visually above the
`#container` even though `get_sidebar()` is called after it in the template.

#### Members-only comments

Since 1.3.0 provided by the **Eckbauer Kommentare** plugin (see below) — install and
activate the plugin *before* uploading child theme ≥ 1.3.0.

### Deployment

```bash
nix run .#theme-zip   # → eckbauer.zip
```

Upload `eckbauer.zip` via **WP Admin → Appearance → Themes → Add New → Upload Theme**.
When WordPress asks *"A newer version is already installed. Replace current with uploaded?"*,
click **Replace current with uploaded** — the upload confirmation screen alone does not
overwrite the live files.

---

## Theme — Eckbauer Modern (block theme)

Full Site Editing theme, successor of the Twenty Ten child theme.

### Features

- **Dark / light / auto** — palette tokens in `theme.json` use CSS `light-dark()`; the
  header toggle (`eckbauer/theme-toggle`) cycles *Auto → Hell → Dunkel*, stores the choice
  in `localStorage` and an inline `<head>` script applies it before first paint.
- **Header** — club brand (8×8 chessboard logo, name, "Gegründet 1827") above a charcoal
  menu bar that stays pinned while scrolling; the current section is highlighted in gold.
- **Mobile first** — the core Navigation block collapses into an overlay
  below 900 px with accordion submenus; content + sidebar side by side from 960 px,
  stacked below (a calendar icon in the header jumps to the *Termine* box).
- **Post cards** in an auto-fill grid with category, excerpt, date and reading time.
- **Main menu** (*Startseite · Turniere · Archiv · Historie · Verein · Impressum*) is
  defined in `inc/navigation.php` and created once as the navigation "Hauptmenü" on the
  first admin page load after activation (page links are resolved by slug, so it works on
  production without WP-CLI). From then on it is edited in *Appearance → Editor →
  Navigation*; the theme never overwrites it. To regenerate it from the file, delete the
  "Hauptmenü" navigation and open any admin page. The classic "Menu 1" stays untouched
  for the old theme.
  The *Verein* menu ends with a login link (CSS class `eb-loginout`) that shows
  *Anmelden* or *Abmelden* depending on the visitor.
- **Parent pages** without content of their own (e.g. *BMM*, *Archiv*) list their
  sub-pages, taken from the Hauptmenü.
- **Custom blocks** (no build step, plain JS): `eckbauer/theme-toggle`,
  `eckbauer/breadcrumbs` (+ BreadcrumbList JSON-LD), `eckbauer/reading-time`.
- **TablePress** — theme colours in both modes, zebra rows, horizontal scroll with
  scroll shadows.
- **Lightbox** — native `<dialog>` for linked images in classic-editor content.
- **Privacy / performance** — self-hosted Source Serif 4, no Google Fonts, no emoji CDN,
  no remote block patterns, no jQuery from the theme, deferred scripts.
- **Extras** — print stylesheet, cross-document View Transitions, scroll-driven header
  shadow and back-to-top button, Open Graph meta, web app manifest (`/?eb_manifest=1`,
  icons from *Settings → General → Site Icon*).
- **Style variations** — *Klassisch* and *Hoher Kontrast* under Appearance → Editor → Styles.

### File structure

```
themes/eckbauer-modern/
├── theme.json          ← Design tokens (colours, fonts, spacing), block styles
├── style.css           ← Theme header + layout/component CSS
├── functions.php       ← Assets, <head> output (scheme script, OG, manifest), helpers
├── inc/navigation.php  ← Hauptmenü definition + one-time creation
├── templates/          ← home, index, single, page, page-sidebar, archive, search, 404
├── parts/              ← header (brand), navbar (sticky menu), footer, sidebar
├── patterns/           ← brand, post-grid, footer-links, banner (optional hero)
├── styles/             ← Style variations
├── blocks/             ← theme-toggle, breadcrumbs, reading-time
└── assets/             ← css/, js/, fonts/, images/
```

### Site Editor caveat

Templates and template parts edited in **Appearance → Editor** are stored in the database
and from then on **override the files in this repo** — later zip uploads will not change
them. The repo is the source of truth for layout; the *Seitenleiste* part (Termine, links)
is meant to be edited in the Site Editor. To pick up repo changes for an edited template,
use *Reset* in the Site Editor; to bring Site-Editor changes back into the repo, use
*Editor → ⋮ → Export* and commit the files.

(The old *Appearance → Widgets* screen is no longer used; its content was migrated into
`parts/sidebar.html`.)

### Rollout

1. Upload + activate the **eckbauer-comments** plugin, then upload child theme 1.3.0.
2. Upload `eckbauer-modern.zip`, check it via **Live Preview** before activating.
3. Activate, then open any admin page once — this creates the "Hauptmenü".
4. Rollback: activate **Eckbauer** again — menu, widgets and comment plugin are untouched.

---

## Plugin — Eckbauer Kommentare

`plugins/eckbauer-comments/` — members-only comments, independent of the active theme
(classic templates via `comments_template`/`comments_array`, block themes via
`render_block_core/comments`).

### Members-only comments (post level)

A metabox "Kommentare" in the post editor lets editors hide **all** comments on a post
from guests. Guests see `comments-hidden.php` ("Kommentare sind nur für angemeldete
Benutzer sichtbar") instead of the comment section.

### Per-comment visibility (comment level)

Individual comments can be hidden from guests without hiding the whole thread:

- **Existing comment** — open `WP Admin → Comments → Edit` and check
  **"Für Gäste ausblenden"** in the *Sichtbarkeit* metabox, then save.
- **New comment** — check **"Für Gäste ausblenden"** in the *Kommentar hinzufügen*
  form at the bottom of the post editor before submitting.

Guests see the comment author and date but the body is replaced with
*"Dieser Kommentar ist nur für angemeldete Vereinsmitglieder sichtbar"*.
Logged-in members see the full text with a gray left border as indicator.
The post's WP-Optimize page cache is purged automatically on save.

