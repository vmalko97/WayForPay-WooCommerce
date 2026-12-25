( function ( wc, wp ) {
	const settings = wc.wcSettings.getPaymentMethodData
		? wc.wcSettings.getPaymentMethodData( 'wfp_checkout', null )
		: wc.wcSettings.getSetting( 'wfp_checkout_data', null );
	if ( ! settings ) return;

	const el = wp.element.createElement;
	const decode = wp.htmlEntities.decodeEntities;
	const title = decode( settings.title || 'WayForPay' );
	const Label = ( { components } ) => el( components.PaymentMethodLabel, { text: title } );
	const Content = () => el( 'div', null, decode( settings.description || '' ) );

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
