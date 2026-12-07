/* Store buttons block editor: a stand-in, since the buttons depend on the item being shown. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var ToggleControl = wp.components.ToggleControl;

	wp.blocks.registerBlockType( 'pickshelf/buttons', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				useBlockProps( { className: 'wtb-box' } ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Show', 'pickshelf' ) },
						el( ToggleControl, {
							label: __( 'Heading', 'pickshelf' ),
							checked: a.showHeading,
							onChange: function ( v ) { props.setAttributes( { showHeading: v } ); },
						} ),
						el( ToggleControl, {
							label: __( 'Disclosure notes', 'pickshelf' ),
							help: __( 'Turn off in lists that show the disclosure once at the top.', 'pickshelf' ),
							checked: a.showNotes,
							onChange: function ( v ) { props.setAttributes( { showNotes: v } ); },
						} )
					)
				),
				a.showHeading ? el( 'p', { className: 'wtb-box__heading' }, __( 'Where to buy', 'pickshelf' ) ) : null,
				el(
					'ul',
					{ className: 'wtb-box__stores' },
					el( 'li', null, el( 'span', { className: 'wtb-store' }, __( 'Store', 'pickshelf' ) ) ),
					el( 'li', null, el( 'span', { className: 'wtb-store' }, __( 'Store', 'pickshelf' ) ) )
				),
				a.showNotes ? el( 'p', { className: 'wtb-box__note' }, __( 'Disclosure notes', 'pickshelf' ) ) : null
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
