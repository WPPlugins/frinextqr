<?php
use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;



if (!defined('ABSPATH'))
    exit;

class Frinext_Scan_Pay_Blocks extends AbstractPaymentMethodType
{

    protected $name = 'frinext_scan_pay';

    public function initialize()
    {
        $this->settings = get_option(
            'woocommerce_frinext_scan_pay_settings',
            []
        );
    }

    public function is_active()
    {
        return isset($this->settings['enabled']) && $this->settings['enabled'] === 'yes';
    }

    public function get_payment_method_script_handles()
    {
        return ['frinext-scan-pay-blocks'];
    }

    public function get_payment_method_data()
    {
        // Sanitize settings before returning to frontend
        return [
            'title' => sanitize_text_field($this->settings['title'] ?? 'Frinext Scan & Pay'),
            'description' => sanitize_textarea_field($this->settings['description'] ?? 'Scan & Pay via UPI (Manual Verification)'),
        ];
    }
}
