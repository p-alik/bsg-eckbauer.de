<?php
/**
 * Title: Banner (Startseite)
 * Slug: eckbauer-modern/banner
 * Categories: eckbauer, banner
 * Inserter: true
 *
 * @package EckbauerModern
 */

$src = get_template_directory_uri() . '/assets/images/banner.png';
?>
<!-- wp:image {"sizeSlug":"full","linkDestination":"none","align":"full","className":"eb-hero","lightbox":{"enabled":false}} -->
<figure class="wp-block-image alignfull size-full eb-hero"><img src="<?php echo esc_url( $src ); ?>" alt="<?php esc_attr_e( 'Hand setzt eine schwarze Schachfigur neben einer Reihe schwarzer und weißer Figuren', 'eckbauer-modern' ); ?>"/></figure>
<!-- /wp:image -->
