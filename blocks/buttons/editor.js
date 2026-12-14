/* Store buttons block editor: a stand-in, since the buttons depend on the item being shown. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var ToggleControl = wp.components.ToggleControl;

	wp.blocks.registerBlockType( 'bignall-recommendation-shelf/buttons', {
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
						{ title: __( 'Show', 'bignall-recommendation-shelf' ) },
						el( ToggleControl, {
							label: __( 'Heading', 'bignall-recommendation-shelf' ),
							checked: a.showHeading,
							onChange: function ( v ) { props.setAttributes( { showHeading: v } ); },
						} ),
						el( ToggleControl, {
							label: __( 'Disclosure notes', 'bignall-recommendation-shelf' ),
							help: __( 'Turn off in lists that show the disclosure once at the top.', 'bignall-recommendation-shelf' ),
							checked: a.showNotes,
							onChange: function ( v ) { props.setAttributes( { showNotes: v } ); },
						} )
					)
				),
				a.showHeading ? el( 'p', { className: 'wtb-box__heading' }, __( 'Where to buy', 'bignall-recommendation-shelf' ) ) : null,
				el(
					'ul',
					{ className: 'wtb-box__stores' },
					el( 'li', null, el( 'span', { className: 'wtb-store' }, __( 'Store', 'bignall-recommendation-shelf' ) ) ),
					el( 'li', null, el( 'span', { className: 'wtb-store' }, __( 'Store', 'bignall-recommendation-shelf' ) ) )
				),
				a.showNotes ? el( 'p', { className: 'wtb-box__note' }, __( 'Disclosure notes', 'bignall-recommendation-shelf' ) ) : null
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
