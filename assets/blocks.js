(function () {
    'use strict';

    function registerFrinext() {

        if (
            !window.wc ||
            !window.wc.wcBlocksRegistry ||
            !window.wc.wcSettings ||
            !window.wp ||
            !window.wp.element
        ) {
            // Blocks not ready yet → retry
            setTimeout(registerFrinext, 200);
            return;
        }

        const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
        const { createElement } = window.wp.element;
        const { __ } = window.wp.i18n;
        const { getSetting } = window.wc.wcSettings;

        // Get payment method settings from PHP (passed via AbstractPaymentMethodType::get_payment_method_data)
        const settings = getSetting('frinext_scan_pay_data', {});
        const title = settings.title || __('Frinext Scan & Pay', 'frinextqr');
        const description = settings.description || __('Scan & Pay via UPI (Manual Verification)', 'frinextqr');

        registerPaymentMethod({
            name: 'frinext_scan_pay',
            label: title,

            content: createElement(
                'div',
                { className: 'wc-block-components-payment-method-content' },
                description
            ),

            edit: createElement(
                'div',
                { className: 'wc-block-components-payment-method-content' },
                description
            ),

            canMakePayment: function () {
                return true;
            },

            ariaLabel: title,

            supports: {
                features: ['products']
            }
        });
    }

    registerFrinext();

})();
