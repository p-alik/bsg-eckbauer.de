<?php
/**
 * Estimated reading time, e.g. "≈ 3 Min. Lesezeit".
 *
 * @package EckbauerModern
 */

$post_id = $block->context['postId'] ?? get_the_ID();
if ( ! $post_id ) {
	return;
}
$minutes = eckbauer_modern_reading_time( $post_id );
?>
<span <?php echo get_block_wrapper_attributes( [ 'class' => 'eb-reading-time' ] ); ?>>
	<?php
	/* translators: %d: minutes. */
	echo esc_html( sprintf( __( '≈ %d Min. Lesezeit', 'eckbauer-modern' ), $minutes ) );
	?>
</span>
