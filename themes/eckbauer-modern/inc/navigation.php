<?php
/**
 * Main navigation ("Hauptmenü").
 *
 * The menu structure is defined here and created once as a wp_navigation post,
 * so it deploys with the theme zip (no WP-CLI on production). After creation it
 * belongs to the editors: it is edited in Appearance → Editor → Navigation and
 * never overwritten by the theme.
 *
 * @package EckbauerModern
 */

defined( 'ABSPATH' ) || exit;

const ECKBAUER_MODERN_NAV_SLUG = 'eckbauer-hauptmenue';

/**
 * Menu definition. Entries:
 *   [ label, target, children? ]
 * target: page slug, absolute URL, 'home', 'login' (Anmelden/Abmelden),
 *         'upload:<path>' or null (label only).
 */
function eckbauer_modern_menu_definition() {
	return [
		[ 'Startseite', 'home' ],
		[ 'Turniere', null, [
			[ 'Turnierordnung', 'https://bsg-eckbauer.de/Eckbauer-TO.pdf' ],
			[ 'Klubmeisterschaft', 'klubmeisterschaft' ],
			[ 'Pokal 2024/25', 'pokal' ],
			[ 'Blitzturniere 2025', 'blitzturnier' ],
			[ 'Schnellturniere 2025', 'schnellturnier' ],
			[ 'Eckbauer Open', 'eckbauer-open-2' ],
			[ 'BMM', 'bmm', [
				[ '1. Mannschaft – Klasse 1.1', 'https://s1.chess-results.com/tnr1258637.aspx' ],
				[ '2. Mannschaft – Klasse 1.4', 'https://chess-results.com/tnr1258641.aspx' ],
				[ '3. Mannschaft – Klasse 3.4', 'https://s1.chess-results.com/tnr1258651.aspx' ],
				[ '4. Mannschaft – Klasse 3.3', 'https://s2.chess-results.com/tnr1258650.aspx' ],
			] ],
		] ],
		[ 'Archiv', 'archiv', [
			[ 'Vereinszeitung', 'vereinszeitung' ],
			[ 'Ruhmeshalle', 'ruhmeshalle' ],
			[ 'Protokolle (nur Mitglieder)', 'mitgliederversammlungen' ],
			[ 'Pokal', 'pokal' ],
			[ 'Blitzturniere', 'blitzturniere-2' ],
			[ 'Schnellturniere', 'schnellturniere' ],
			[ '960er Turniere', '2012-2' ],
			[ 'sonstige Turniere', 'turniere-2' ],
			[ 'Fernschachpartien von Heinz-Dieter Semmelroth', 'hds' ],
		] ],
		[ 'Historie', 'historie', [
			[ 'Tabellarischer Überblick 1827–1927', 'tabellarischer-ueberblick-ueber-die-vereinsgeschichte-von-1827-1927' ],
			[ 'Abriss der Vereinsgeschichte 1827–1927', 'abriss-der-vereinsgeschichte-1827-1927' ],
			[ 'Historische Bilder', 'historische-dokumente' ],
		] ],
		[ 'Verein', null, [
			[ 'Über uns', 'ueber-uns' ],
			[ 'Vorstand', 'vorstand' ],
			[ 'Vorstände seit 1949', 'vorstaende-seit-1949' ],
			[ 'Mitglieder (schachbund.de)', 'https://www.schachbund.de/verein/30001.html' ],
			[ 'Aufnahmeantrag', 'upload:2017/09/aufnahmeantrag.pdf' ],
			[ 'Mitgliedsbeiträge', 'mitgliedsbeitraege' ],
			[ 'Lageplan', 'reiseroute' ],
			[ 'Alte Homepage (Nov 2013)', 'https://bsg-eckbauer.de/v1.html' ],
			[ 'Anmelden', 'login' ],
		] ],
		[ 'Impressum', 'impressum-2', [
			[ 'Datenschutzerklärung', 'datenschutzerklaerung' ],
		] ],
	];
}

/**
 * Turn one definition entry into block attributes; null if the target page is missing.
 */
function eckbauer_modern_menu_attrs( $label, $target ) {
	$attrs = [ 'label' => $label ];
	if ( null === $target ) {
		return $attrs;
	}
	if ( 'home' === $target ) {
		return $attrs + [ 'type' => 'custom', 'kind' => 'custom', 'url' => home_url( '/' ) ];
	}
	if ( 'login' === $target ) {
		return $attrs + [ 'type' => 'custom', 'kind' => 'custom', 'url' => wp_login_url(), 'className' => 'eb-loginout' ];
	}
	if ( 0 === strpos( $target, 'upload:' ) ) {
		$url = trailingslashit( wp_get_upload_dir()['baseurl'] ) . substr( $target, 7 );
		return $attrs + [ 'type' => 'custom', 'kind' => 'custom', 'url' => $url ];
	}
	if ( preg_match( '#^https?://#', $target ) ) {
		return $attrs + [ 'type' => 'custom', 'kind' => 'custom', 'url' => $target, 'opensInNewTab' => false ];
	}
	$page = get_page_by_path( $target );
	if ( ! $page ) {
		return null;
	}
	return $attrs + [ 'type' => 'page', 'kind' => 'post-type', 'id' => $page->ID, 'url' => get_permalink( $page ) ];
}

/**
 * Build parsed-block arrays from the definition.
 */
function eckbauer_modern_menu_blocks( $entries ) {
	$blocks = [];
	foreach ( $entries as $entry ) {
		$attrs = eckbauer_modern_menu_attrs( $entry[0], $entry[1] );
		if ( null === $attrs ) {
			continue;
		}
		$children = empty( $entry[2] ) ? [] : eckbauer_modern_menu_blocks( $entry[2] );
		$blocks[] = [
			'blockName'    => $children ? 'core/navigation-submenu' : 'core/navigation-link',
			'attrs'        => $attrs,
			'innerBlocks'  => $children,
			'innerHTML'    => '',
			'innerContent' => array_fill( 0, count( $children ), null ),
		];
	}
	return $blocks;
}

function eckbauer_modern_nav_post() {
	$posts = get_posts( [
		'post_type'   => 'wp_navigation',
		'name'        => ECKBAUER_MODERN_NAV_SLUG,
		'post_status' => 'publish',
		'numberposts' => 1,
	] );
	return $posts ? $posts[0] : null;
}

// Create the menu once (admin requests only, so front-end requests never write).
add_action( 'admin_init', function () {
	if ( ! current_user_can( 'edit_theme_options' ) || eckbauer_modern_nav_post() ) {
		return;
	}
	wp_insert_post( [
		'post_type'    => 'wp_navigation',
		'post_name'    => ECKBAUER_MODERN_NAV_SLUG,
		'post_title'   => 'Hauptmenü',
		'post_status'  => 'publish',
		'post_content' => serialize_blocks( eckbauer_modern_menu_blocks( eckbauer_modern_menu_definition() ) ),
	] );
} );

// Point the header's navigation block at the Hauptmenü (IDs differ between sites,
// so the template cannot hard-code a ref).
add_filter( 'render_block_data', function ( $block ) {
	if ( 'core/navigation' !== $block['blockName'] || ! empty( $block['attrs']['ref'] ) || ! empty( $block['innerBlocks'] ) ) {
		return $block;
	}
	$nav = eckbauer_modern_nav_post();
	if ( $nav ) {
		$block['attrs']['ref'] = $nav->ID;
	}
	return $block;
} );

/**
 * Children of the menu entry that links to $page_id: list of [ label, url ].
 */
function eckbauer_modern_menu_children( $page_id ) {
	$nav = eckbauer_modern_nav_post();
	if ( ! $nav ) {
		return [];
	}
	$find = function ( $blocks ) use ( &$find, $page_id ) {
		foreach ( $blocks as $block ) {
			if ( 'core/navigation-submenu' === $block['blockName'] && (int) ( $block['attrs']['id'] ?? 0 ) === (int) $page_id ) {
				return $block['innerBlocks'];
			}
			$found = $find( $block['innerBlocks'] );
			if ( $found ) {
				return $found;
			}
		}
		return [];
	};
	$children = [];
	foreach ( $find( parse_blocks( $nav->post_content ) ) as $child ) {
		if ( ! empty( $child['attrs']['url'] ) ) {
			$children[] = [ $child['attrs']['label'] ?? '', $child['attrs']['url'] ];
		}
	}
	return $children;
}

// The "eb-loginout" menu link becomes Anmelden or Abmelden and returns to the current page.
// (core/loginout is not allowed inside a navigation submenu.) Logged-in pages are not
// page-cached, so the per-user output is safe.
add_filter( 'render_block_core/navigation-link', function ( $html, $block ) {
	if ( false === strpos( $block['attrs']['className'] ?? '', 'eb-loginout' ) ) {
		return $html;
	}
	$here = is_singular() ? get_permalink() : home_url( add_query_arg( [] ) );
	if ( is_user_logged_in() ) {
		$url   = wp_logout_url( $here );
		$label = __( 'Abmelden', 'eckbauer-modern' );
	} else {
		$url   = wp_login_url( $here );
		$label = __( 'Anmelden', 'eckbauer-modern' );
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag( 'a' ) ) {
		$tags->set_attribute( 'href', $url );
		$tags->set_attribute( 'rel', 'nofollow' );
	}
	$html = $tags->get_updated_html();
	return preg_replace(
		'#(<span class="wp-block-navigation-item__label">).*?(</span>)#s',
		'${1}' . esc_html( $label ) . '${2}',
		$html,
		1
	);
}, 10, 2 );
