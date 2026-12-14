/* Item block editor: choose an item, show it as a card or just the buttons. Rendered on the server. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var useSelect = wp.data.useSelect;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var Placeholder = wp.components.Placeholder;
	var Spinner = wp.components.Spinner;
	var ServerSideRender = wp.serverSideRender;

	function ItemSelect( props ) {
		var items = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'postType', 'bignall_rs_item', {
				per_page: 100,
				status: 'publish',
				orderby: 'title',
				order: 'asc',
				_fields: 'id,title',
			} );
		}, [] );

		if ( ! items ) {
			return el( Spinner );
		}
		var options = [ { value: 0, label: __( '— Choose an item —', 'bignall-recommendation-shelf' ) } ].concat(
			items.map( function ( p ) {
				return { value: p.id, label: ( p.title && p.title.rendered ) || '#' + p.id };
			} )
		);
		return el( SelectControl, {
			label: __( 'Recommendation Shelf', 'bignall-recommendation-shelf' ),
			value: props.value,
			options: options,
			onChange: function ( v ) {
				props.onChange( parseInt( v, 10 ) || 0 );
			},
			__nextHasNoMarginBottom: true,
		} );
	}

	wp.blocks.registerBlockType( 'bignall-recommendation-shelf/item', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps();

			var controls = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Recommendation Shelf', 'bignall-recommendation-shelf' ) },
					el( ItemSelect, { value: a.itemId, onChange: function ( v ) { set( { itemId: v } ); } } ),
					el( SelectControl, {
						label: __( 'Show', 'bignall-recommendation-shelf' ),
						value: a.show,
						options: [
							{ value: 'card', label: __( 'Photo, description and buttons', 'bignall-recommendation-shelf' ) },
							{ value: 'buttons', label: __( 'Just the buttons', 'bignall-recommendation-shelf' ) },
						],
						onChange: function ( v ) { set( { show: v } ); },
						__nextHasNoMarginBottom: true,
					} )
				)
			);

			var body = a.itemId
				? el( ServerSideRender, {
					block: 'bignall-recommendation-shelf/item',
					attributes: a,
					EmptyResponsePlaceholder: function () {
						return el( Placeholder, {
							icon: 'cart',
							label: __( 'Recommendation Shelf', 'bignall-recommendation-shelf' ),
							instructions: __( 'Nothing to show yet: the item isn’t published, or none of its stores has a valid link.', 'bignall-recommendation-shelf' ),
						} );
					},
				} )
				: el(
					Placeholder,
					{ icon: 'cart', label: __( 'Recommendation Shelf', 'bignall-recommendation-shelf' ), instructions: __( 'Choose which item to show.', 'bignall-recommendation-shelf' ) },
					el( ItemSelect, { value: a.itemId, onChange: function ( v ) { set( { itemId: v } ); } } )
				);

			return el( 'div', blockProps, controls, body );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
