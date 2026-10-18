/* global wp */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;

	wp.blocks.registerBlockType( 'stocknotify/notify-form', {
		edit: function ( props ) {
			var productId = props.attributes.productId;
			var blockProps = useBlockProps( {
				style: { padding: '12px', border: '1px dashed #949494', borderRadius: '4px' }
			} );

			return el(
				wp.element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Product', 'stocknotify' ), initialOpen: true },
						el( TextControl, {
							type: 'number',
							min: 0,
							label: __( 'Product ID', 'stocknotify' ),
							help: __( 'Leave at 0 to use the current product (for example inside a single product template).', 'stocknotify' ),
							value: productId,
							onChange: function ( value ) {
								props.setAttributes( { productId: Math.max( 0, parseInt( value, 10 ) || 0 ) } );
							}
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( 'strong', null, __( 'Back in Stock Notify', 'stocknotify' ) ),
					el(
						'p',
						{ style: { margin: '4px 0 0' } },
						__( 'Customers see the email form here when the product is out of stock.', 'stocknotify' )
					)
				)
			);
		},
		save: function () {
			// Rendered on the server.
			return null;
		}
	} );
} )( window.wp );
