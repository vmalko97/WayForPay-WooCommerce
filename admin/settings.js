( () => {
	const root = document.querySelector( '.wfp-settings' );
	if ( ! root ) return;
	const field = key => root.querySelector( '#woocommerce_wfp_checkout_' + key );
	const test = field( 'test_mode' );
	const render = () => {
		root.querySelector( '.wfp-sample strong' ).textContent =
			( field( 'title' ).value || 'WayForPay' ) + ( test.checked ? ' (TEST)' : '' );
		root.querySelector( '.wfp-sample p' ).textContent = field( 'description' ).value;
		root.querySelector( '.wfp-sample' ).dataset.logos = field( 'logos' ).checked ? 'yes' : 'no';
		root.querySelector( '.wfp-off' ).hidden = field( 'enabled' ).checked;
	};
	root.addEventListener( 'input', render );
	test.addEventListener( 'change', () => {
		root.querySelector( '.wfp-access' ).open = ! test.checked;
	} );
	const url = root.querySelector( '#wfp-url' );
	const status = root.querySelector( '[role="status"]' );
	const hint = status.textContent;
	let timer;
	root.querySelector( '.wfp-url button' ).addEventListener( 'click', async () => {
		try {
			if ( navigator.clipboard ) {
				await navigator.clipboard.writeText( url.value );
			} else {
				url.select();
				if ( ! document.execCommand( 'copy' ) ) throw new Error();
			}
			status.textContent = status.dataset.copied;
		} catch {
			url.select();
			status.textContent = status.dataset.select;
		}
		clearTimeout( timer );
		timer = setTimeout( () => { status.textContent = hint; }, 3000 );
	} );
} )();
