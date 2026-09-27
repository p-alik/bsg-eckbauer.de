<?php
/**
 * Title: Footer-Links (Impressum, Datenschutz, Lageplan, ©)
 * Slug: eckbauer-modern/footer-links
 * Categories: eckbauer
 * Inserter: false
 *
 * @package EckbauerModern
 */

$links = [];
foreach ( [ 'impressum-2' => 'Impressum', 'datenschutzerklaerung' => 'Datenschutz', 'reiseroute' => 'Lageplan', 'vorstand' => 'Kontakt' ] as $path => $label ) {
	$page = get_page_by_path( $path );
	if ( $page ) {
		$links[] = sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $page ) ), esc_html( $label ) );
	}
}
?>
<!-- wp:paragraph -->
<p><?php echo implode( ' · ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"color":{"text":"#a9a397"}}} -->
<p class="has-text-color" style="color:#a9a397">© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
<!-- /wp:paragraph -->
