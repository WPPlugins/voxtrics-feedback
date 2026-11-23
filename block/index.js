( function ( blocks, element, blockEditor, components, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;
	// Same check as wp_is_uuid(), which decides on the server whether the block renders at all.
	var SURVEY_ID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/;

	blocks.registerBlockType( 'voxtrics-feedback/survey', {
		edit: function ( props ) {
			var surveyId = props.attributes.surveyId;
			var isValid = SURVEY_ID.test( surveyId );

			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					components.Placeholder,
					{
						icon: 'feedback',
						label: __( 'Voxtrics survey', 'voxtrics-feedback' ),
						instructions: isValid
							? __( 'The survey shows here on the site: an inline form in this place, a popup or chat survey over the page.', 'voxtrics-feedback' )
							: __( 'Paste the formId from the survey\'s embed code in Voxtrics Feedback.', 'voxtrics-feedback' ),
					},
					el(
						components.FlexBlock,
						null,
						el( components.TextControl, {
							label: __( 'Survey ID', 'voxtrics-feedback' ),
							value: surveyId,
							onChange: function ( value ) {
								props.setAttributes( { surveyId: value.trim() } );
							},
							help: surveyId && ! isValid ? __( 'That is not a survey ID.', 'voxtrics-feedback' ) : undefined,
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} )
					)
				)
			);
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
