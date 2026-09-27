<?php
/**
 * Title: Beitragsraster (Karten)
 * Slug: eckbauer-modern/post-grid
 * Categories: eckbauer, query
 * Block Types: core/query
 * Inserter: true
 *
 * @package EckbauerModern
 */
?>
<!-- wp:query {"queryId":1,"query":{"inherit":true,"perPage":10},"layout":{"type":"default"}} -->
<div class="wp-block-query"><!-- wp:post-template {"layout":{"type":"grid","minimumColumnWidth":"17rem"},"style":{"spacing":{"blockGap":"var:preset|spacing|30"}}} -->
<!-- wp:group {"tagName":"article","className":"eb-card","style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} -->
<article class="wp-block-group eb-card"><!-- wp:post-featured-image {"isLink":false,"aspectRatio":"16/9","sizeSlug":"medium_large"} /-->

<!-- wp:group {"className":"eb-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group eb-card__body"><!-- wp:post-terms {"term":"category","separator":" · "} /-->

<!-- wp:post-title {"level":2,"isLink":true} /-->

<!-- wp:post-excerpt {"excerptLength":28} /-->

<!-- wp:group {"className":"eb-card__meta","layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group eb-card__meta"><!-- wp:post-date /-->

<!-- wp:eckbauer/reading-time /--></div>
<!-- /wp:group --></div>
<!-- /wp:group --></article>
<!-- /wp:group -->
<!-- /wp:post-template -->

<!-- wp:query-no-results -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Keine Beiträge gefunden.', 'eckbauer-modern' ); ?></p>
<!-- /wp:paragraph -->
<!-- /wp:query-no-results -->

<!-- wp:query-pagination {"paginationArrow":"arrow","layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<!-- wp:query-pagination-previous {"label":"Neuere"} /-->

<!-- wp:query-pagination-numbers {"midSize":1} /-->

<!-- wp:query-pagination-next {"label":"Ältere"} /-->
<!-- /wp:query-pagination --></div>
<!-- /wp:query -->
