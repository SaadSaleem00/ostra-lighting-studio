( function () {
	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { createElement: h, useState, useEffect } = window.wp.element;
	const data = window.wc.wcSettings.getSetting( 'ostra_demo_data', {} );

	function Fields( { eventRegistration, emitResponse } ) {
		const [ answer, setAnswer ] = useState( 'approve' );
		useEffect( () => eventRegistration.onPaymentSetup( () => ( {
			type: emitResponse.responseTypes.SUCCESS,
			meta: { paymentMethodData: { ostra_demo_result: answer } },
		} ) ), [ answer, eventRegistration.onPaymentSetup, emitResponse.responseTypes.SUCCESS ] );
		const option = ( value, label ) => h( 'label', { className: 'demo-pay-option' },
			h( 'input', { type: 'radio', name: 'ostra_demo_result', value, checked: answer === value, onChange: () => setAnswer( value ) } ), label );
		return h( 'div', { className: 'demo-pay' }, h( 'p', null, data.description ), option( 'approve', 'Approve the payment' ), option( 'decline', 'Decline the payment' ) );
	}

	registerPaymentMethod( {
		name: 'ostra_demo',
		label: h( 'span', null, data.title ),
		ariaLabel: data.title,
		content: h( Fields ),
		edit: h( 'p', null, data.description ),
		canMakePayment: () => true,
		supports: { features: data.supports },
	} );
}() );