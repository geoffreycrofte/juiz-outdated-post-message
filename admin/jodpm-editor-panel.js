/**
 * "Outdated message" panel of the block editor (since 1.2.0).
 * Replaces the classic metabox on WP 6.6+. Saved with the post (REST API post meta).
 * No build step: plain ES5 with wp.element.createElement.
 */
( function ( wp, data ) {
	if ( ! wp || ! data || ! wp.editor || ! wp.editor.PluginDocumentSettingPanel || ! wp.plugins ) {
		return;
	}

	var el = wp.element.createElement;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var CheckboxControl = wp.components.CheckboxControl;
	var TextControl = wp.components.TextControl;

	function OutdatedPanel() {
		var meta = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' );
		}, [] );
		var editPost = useDispatch( 'core/editor' ).editPost;

		// Meta not exposed for this post type, or no right to edit it.
		if ( ! meta || ! meta[ data.metaKey ] ) {
			return null;
		}

		var options = meta[ data.metaKey ];

		function update( changes ) {
			var value = Object.assign( {}, options, changes );
			var edit = {};
			edit[ data.metaKey ] = value;
			editPost( { meta: edit } );
		}

		return el(
			wp.editor.PluginDocumentSettingPanel,
			{ name: 'juiz-odpm', title: data.title },
			el( CheckboxControl, {
				__nextHasNoMarginBottom: true,
				label: data.hideLabel,
				checked: 'on' === options.hide,
				onChange: function ( checked ) {
					update( { hide: checked ? 'on' : 'off' } );
				},
			} ),
			el( 'div', { style: { marginTop: '16px' } },
				el( TextControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					type: 'number',
					min: 0,
					step: 1,
					inputMode: 'numeric',
					label: data.delay,
					help: data.delayHelp,
					value: String( options.custom_delay || 0 ),
					onChange: function ( value ) {
						update( { custom_delay: Math.max( 0, parseInt( value, 10 ) || 0 ) } );
					},
				} )
			)
		);
	}

	wp.plugins.registerPlugin( 'juiz-odpm-panel', { render: OutdatedPanel } );
}( window.wp, window.juizOdpmPanel ) );
