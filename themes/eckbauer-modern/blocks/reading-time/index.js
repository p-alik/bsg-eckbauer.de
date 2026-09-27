( function ( blocks, element, blockEditor, ServerSideRender ) {
	var el = element.createElement;
	blocks.registerBlockType( 'eckbauer/reading-time', {
		edit: function ( props ) {
			return el(
				'div',
				blockEditor.useBlockProps(),
				el( ServerSideRender, { block: 'eckbauer/reading-time', attributes: props.attributes, urlQueryArgs: { post_id: props.context.postId } } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.serverSideRender );
