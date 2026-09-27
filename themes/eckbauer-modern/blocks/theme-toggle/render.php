<?php
/**
 * Theme toggle button. State is applied by view.js and the inline <head> script.
 *
 * @package EckbauerModern
 */

$icons = [
	'auto'  => '<path d="M12 3a9 9 0 1 0 0 18V3z" fill="currentColor"/><circle cx="12" cy="12" r="8.25" fill="none" stroke="currentColor" stroke-width="1.5"/>',
	'light' => '<circle cx="12" cy="12" r="4" fill="currentColor"/><path d="M12 2v2.5M12 19.5V22M4.2 4.2l1.8 1.8M18 18l1.8 1.8M2 12h2.5M19.5 12H22M4.2 19.8 6 18M18 6l1.8-1.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
	'dark'  => '<path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11z" fill="currentColor"/>',
];
?>
<button type="button" <?php echo get_block_wrapper_attributes( [ 'class' => 'eb-theme-toggle', 'data-mode' => 'auto', 'aria-label' => esc_attr__( 'Farbschema: automatisch', 'eckbauer-modern' ) ] ); ?>>
	<?php foreach ( $icons as $mode => $paths ) : ?>
		<svg class="eb-theme-toggle__icon eb-theme-toggle__icon--<?php echo esc_attr( $mode ); ?>" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><?php echo $paths; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></svg>
	<?php endforeach; ?>
</button>
