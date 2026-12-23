(function (blocks, element, blockEditor, components, serverSideRender) {
	'use strict';

	var el = element.createElement;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;
	var TextControl = components.TextControl;
	var ServerSideRender = serverSideRender;

	var fieldsList = (window.repeaterkitBlockData && window.repeaterkitBlockData.fields)
		? window.repeaterkitBlockData.fields
		: [];

	var fieldOptions = [{ label: '-- Select RepeaterKit Field --', value: '' }].concat(fieldsList);

	blocks.registerBlockType('repeaterkit/repeater-display', {
		title: 'RepeaterKit Repeater',
		icon: 'list-view',
		category: 'widgets',
		description: 'Display RepeaterKit repeater rows from the current post or a specified post ID.',
		attributes: {
			field: { type: 'string', default: '' },
			layout: { type: 'string', default: 'list' },
			post_id: { type: 'number', default: 0 },
			limit: { type: 'number', default: 0 }
		},
		edit: function (props) {
			var attributes = props.attributes;
			var blockProps = useBlockProps();

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'RepeaterKit Settings', initialOpen: true },
						el(SelectControl, {
							label: 'Repeater Field',
							value: attributes.field,
							options: fieldOptions,
							onChange: function (val) {
								props.setAttributes({ field: val });
							}
						}),
						el(SelectControl, {
							label: 'Layout',
							value: attributes.layout,
							options: [
								{ label: 'List (Cards)', value: 'list' },
								{ label: 'Grid', value: 'grid' },
								{ label: 'Accordion', value: 'accordion' },
								{ label: 'Table', value: 'table' }
							],
							onChange: function (val) {
								props.setAttributes({ layout: val });
							}
						}),
						el(TextControl, {
							label: 'Post ID (0 = Current Post)',
							type: 'number',
							value: attributes.post_id,
							onChange: function (val) {
								props.setAttributes({ post_id: parseInt(val, 10) || 0 });
							}
						}),
						el(TextControl, {
							label: 'Row Limit (0 = All Rows)',
							type: 'number',
							value: attributes.limit,
							onChange: function (val) {
								props.setAttributes({ limit: parseInt(val, 10) || 0 });
							}
						})
					)
				),
				!attributes.field
					? el(
						'div',
						{
							style: {
								padding: '20px',
								border: '1px dashed #8c8f94',
								background: '#f6f7f7',
								textAlign: 'center',
								borderRadius: '4px'
							}
						},
						'RepeaterKit Block: Select a Repeater Field in the right sidebar.'
					)
					: el(ServerSideRender, {
						block: 'repeaterkit/repeater-display',
						attributes: attributes
					})
			);
		},
		save: function () {
			return null;
		}
	});
})(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender
);
