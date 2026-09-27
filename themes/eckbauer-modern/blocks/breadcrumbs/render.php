<?php
/**
 * Breadcrumbs with BreadcrumbList JSON-LD.
 *
 * @package EckbauerModern
 */

if ( is_front_page() || is_home() ) {
	return;
}

$post_id = $block->context['postId'] ?? get_queried_object_id();
$crumbs  = [ [ __( 'Startseite', 'eckbauer-modern' ), home_url( '/' ) ] ];

if ( is_page() || ( $post_id && 'page' === get_post_type( $post_id ) ) ) {
	foreach ( array_reverse( get_post_ancestors( $post_id ) ) as $ancestor ) {
		$crumbs[] = [ get_the_title( $ancestor ), get_permalink( $ancestor ) ];
	}
	$crumbs[] = [ get_the_title( $post_id ), null ];
} elseif ( is_singular() && $post_id ) {
	$cats = get_the_category( $post_id );
	if ( $cats ) {
		$crumbs[] = [ $cats[0]->name, get_category_link( $cats[0] ) ];
	}
	$crumbs[] = [ get_the_title( $post_id ), null ];
} elseif ( is_category() || is_tag() || is_tax() ) {
	$crumbs[] = [ single_term_title( '', false ), null ];
} elseif ( is_search() ) {
	/* translators: %s: search query. */
	$crumbs[] = [ sprintf( __( 'Suche: %s', 'eckbauer-modern' ), get_search_query() ), null ];
} elseif ( is_archive() ) {
	$crumbs[] = [ wp_strip_all_tags( get_the_archive_title() ), null ];
} elseif ( is_404() ) {
	$crumbs[] = [ __( 'Nicht gefunden', 'eckbauer-modern' ), null ];
} else {
	return;
}

$items = [];
foreach ( $crumbs as $i => $crumb ) {
	$items[] = [
		'@type'    => 'ListItem',
		'position' => $i + 1,
		'name'     => wp_strip_all_tags( $crumb[0] ),
	] + ( $crumb[1] ? [ 'item' => $crumb[1] ] : [] );
}
?>
<nav <?php echo get_block_wrapper_attributes( [ 'class' => 'eb-breadcrumbs', 'aria-label' => esc_attr__( 'Brotkrumen', 'eckbauer-modern' ) ] ); ?>>
	<ol>
		<?php foreach ( $crumbs as $crumb ) : ?>
			<li>
				<?php if ( $crumb[1] ) : ?>
					<a href="<?php echo esc_url( $crumb[1] ); ?>"><?php echo esc_html( wp_strip_all_tags( $crumb[0] ) ); ?></a>
				<?php else : ?>
					<span aria-current="page"><?php echo esc_html( wp_strip_all_tags( $crumb[0] ) ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
	<script type="application/ld+json"><?php echo wp_json_encode( [ '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?></script>
</nav>
