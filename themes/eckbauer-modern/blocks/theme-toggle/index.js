( function ( blocks, element, blockEditor ) {
	var el = element.createElement;
	blocks.registerBlockType( 'eckbauer/theme-toggle', {
		edit: function () {
			return el(
				'span',
				blockEditor.useBlockProps( { className: 'eb-theme-toggle', 'data-mode': 'auto' } ),
				'◐'
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor );
