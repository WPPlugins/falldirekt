/**
 * Editor des Blocks „FallDirekt“ (ohne Build-Schritt, nur die wp-Globals). Der Editor lädt nichts von FallDirekt; er zeigt eine
 * Karte mit der gewählten Art. Die Website gibt den Platzhalter serverseitig aus (render.php).
 */
( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	const el = element.createElement;
	const __ = i18n.__;
	const sprintf = i18n.sprintf;
	const config = window.falldirektBlock || {
		connected: false,
		firmName: '',
		mode: 'button',
		calculator: 'bussgeld',
		buttonText: '',
		settingsUrl: '',
	};

	const modes = {
		button: __( 'Schaltfläche', 'falldirekt' ),
		inline: __( 'Einstieg in der Seite', 'falldirekt' ),
		rechner: __( 'Rechner', 'falldirekt' ),
	};
	const calculators = {
		bussgeld: __( 'Bußgeldrechner', 'falldirekt' ),
		abfindung: __( 'Abfindungsrechner', 'falldirekt' ),
		kosten: __( 'Kostenrechner', 'falldirekt' ),
	};

	function options( map, standardLabel ) {
		return [ { value: '', label: standardLabel } ].concat(
			Object.keys( map ).map( function ( key ) {
				return { value: key, label: map[ key ] };
			} )
		);
	}

	function Edit( props ) {
		const attributes = props.attributes;
		const setAttributes = props.setAttributes;
		const mode = attributes.art || config.mode;
		const calculator = attributes.rechner || config.calculator;
		const blockProps = blockEditor.useBlockProps( {
			style: {
				border: '1px dashed currentColor',
				borderRadius: '6px',
				padding: '16px',
			},
		} );

		let summary = modes[ mode ] || modes.button;
		if ( mode === 'rechner' ) {
			summary = calculators[ calculator ] || calculators.bussgeld;
		} else if ( mode === 'button' ) {
			summary = sprintf(
				/* translators: %s: Beschriftung der Schaltfläche */
				__( 'Schaltfläche „%s“', 'falldirekt' ),
				attributes.text || config.buttonText
			);
		}

		const inspector = el(
			blockEditor.InspectorControls,
			null,
			el(
				components.PanelBody,
				{ title: __( 'Einstieg', 'falldirekt' ), initialOpen: true },
				el( components.SelectControl, {
					label: __( 'Art', 'falldirekt' ),
					value: attributes.art,
					options: options( modes, __( 'Wie in den Einstellungen', 'falldirekt' ) ),
					onChange: function ( value ) {
						setAttributes( { art: value } );
					},
					__nextHasNoMarginBottom: true,
				} ),
				mode === 'rechner' &&
					el( components.SelectControl, {
						label: __( 'Rechner', 'falldirekt' ),
						value: attributes.rechner,
						options: options( calculators, __( 'Wie in den Einstellungen', 'falldirekt' ) ),
						onChange: function ( value ) {
							setAttributes( { rechner: value } );
						},
						__nextHasNoMarginBottom: true,
					} ),
				mode === 'button' &&
					el( components.TextControl, {
						label: __( 'Text der Schaltfläche', 'falldirekt' ),
						help: __( 'Leer lassen für den Text aus den Einstellungen. Höchstens 32 Zeichen.', 'falldirekt' ),
						value: attributes.text,
						maxLength: 32,
						onChange: function ( value ) {
							setAttributes( { text: value } );
						},
						__nextHasNoMarginBottom: true,
					} )
			)
		);

		const body = config.connected
			? el(
					'p',
					{ style: { margin: 0 } },
					el( 'strong', null, 'FallDirekt: ' ),
					summary,
					config.firmName ? ' · ' + config.firmName : ''
			  )
			: el(
					'p',
					{ style: { margin: 0 } },
					el( 'strong', null, 'FallDirekt: ' ),
					__( 'Noch nicht verbunden. Bis zur Verbindung zeigt dieser Block auf der Website nichts an.', 'falldirekt' ),
					' ',
					config.settingsUrl
						? el( 'a', { href: config.settingsUrl }, __( 'Jetzt verbinden', 'falldirekt' ) )
						: null
			  );

		return el( element.Fragment, null, inspector, el( 'div', blockProps, body ) );
	}

	blocks.registerBlockType( 'falldirekt/einstieg', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
