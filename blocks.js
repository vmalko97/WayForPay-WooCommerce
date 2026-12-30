( function ( wc, wp ) {
	const settings = wc.wcSettings.getPaymentMethodData
		? wc.wcSettings.getPaymentMethodData( 'wfp_checkout', null )
		: wc.wcSettings.getSetting( 'wfp_checkout_data', null );
	if ( ! settings ) return;

	const el = wp.element.createElement;
	const decode = wp.htmlEntities.decodeEntities;
	const title = decode( settings.title || 'WayForPay' );
	const { WayForPay: wordmark, ...brands } = settings.logos || {};
	const Label = ( { components } ) => el(
		'span', { className: 'wfp-heading' },
		el( components.PaymentMethodLabel, { text: title } ),
		wordmark && el( 'img', { className: 'wfp-wordmark', src: wordmark, alt: 'WayForPay' } )
	);
	const Content = () => el(
		'div', { className: 'wfp-details' },
		el( 'p', { className: 'wfp-description' }, decode( settings.description || '' ) ),
		el( 'div', { className: 'wfp-methods' },
			Object.keys( brands ).length > 0 && el( 'span', { className: 'wfp-brands' },
				...Object.entries( brands ).map( ( [ alt, src ] ) => el( 'img', { key: alt, alt, src } ) )
			),
			el( 'span', { className: 'wfp-secure' }, decode( settings.secure ) )
		)
	);

	wc.wcBlocksRegistry.registerPaymentMethod( {
		name: 'wfp_checkout',
		label: el( Label ),
		ariaLabel: title,
		content: el( Content ),
		edit: el( Content ),
		canMakePayment: () => true,
		supports: { features: settings.supports },
	} );
} )( window.wc, window.wp );
