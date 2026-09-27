<?php
/**
 * Title: Vereinskopf (Schachbrett-Logo, Name, Gründungsjahr)
 * Slug: eckbauer-modern/brand
 * Categories: eckbauer, header
 * Inserter: false
 *
 * @package EckbauerModern
 */
?>
<!-- wp:group {"className":"eb-brand__inner","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
<div class="wp-block-group eb-brand__inner"><!-- wp:group {"className":"eb-brand__logo","style":{"spacing":{"blockGap":"1rem"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"center"}} -->
<div class="wp-block-group eb-brand__logo"><!-- wp:html -->
<a class="eb-board" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-hidden="true" tabindex="-1"><?php echo str_repeat( '<span></span>', 16 ); ?></a>
<!-- /wp:html -->

<!-- wp:group {"style":{"spacing":{"blockGap":"0.2rem"}},"layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"eb-brand__title"} -->
<p class="eb-brand__title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">Berliner Schachgesellschaft<br>Eckbauer e.V.</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"eb-brand__tagline"} -->
<p class="eb-brand__tagline">Ältester Schachverein Deutschlands · Berlin</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:paragraph {"className":"eb-brand__year"} -->
<p class="eb-brand__year"><span>Gegründet</span> 1827</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
