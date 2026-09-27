# Changelog — Eckbauer Modern

## 1.0.0 — 2026-09-27

Initial release: a block theme (Full Site Editing) replacing the Twenty Ten child theme.

### Added
- Dark / light / auto colour scheme: `light-dark()` palette tokens in `theme.json`, a toggle block in the
  header (persisted in `localStorage`, applied before first paint), dynamic `theme-color` meta.
- Header after the v3 mockup: 8×8 chessboard logo (CSS gradient) with a white pawn on g7, club name, "Gegründet 1827"; charcoal menu bar below
  that stays pinned while scrolling, current section highlighted in gold. The photo banner is kept as an
  optional pattern.
- New main menu structure (Startseite · Turniere · Archiv · Historie · Verein · Impressum), defined in
  `inc/navigation.php` and created once as the "Hauptmenü" navigation; the header block is pointed at it.
- Parent pages without content list their sub-pages (from the Hauptmenü).
- "Nur für Mitglieder" moved from the sidebar into the Verein menu: "Alte Homepage (Nov 2013)" and a
  login link that switches between Anmelden/Abmelden and returns to the current page.
- Mobile-first layout: core navigation with overlay menu and accordion submenus, content +
  sticky sidebar on desktop (≥ 960 px), stacked on mobile with a "Termine" jump link in the header.
- Post cards in an auto-fill grid with category, excerpt, date and reading time.
- Custom blocks: `eckbauer/theme-toggle`, `eckbauer/breadcrumbs` (with BreadcrumbList JSON-LD),
  `eckbauer/reading-time`.
- TablePress styling: token colours, zebra rows, sticky header row, scroll wrapper with scroll shadows.
- Native `<dialog>` lightbox for classic-editor images; core lightbox for image blocks.
- Print stylesheet, cross-document View Transitions, scroll-driven header shadow and back-to-top button.
- Open Graph / Twitter card meta, web app manifest (`/?eb_manifest=1`).
- Style variations "Klassisch" and "Hoher Kontrast".

### Privacy / performance
- Self-hosted Source Serif 4 (no Google Fonts), emoji CDN script removed, remote block patterns disabled.
- No jQuery from the theme; all scripts deferred.
