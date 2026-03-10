<?php
/**
 * Plugin Name: FrinextQR - Scan & Pay for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/frinextqr
 * Description: Manual UPI Scan & Pay payment gateway for WooCommerce with QR code and payment proof upload.
 * Version: 1.1.2
 * Author: Frinext
 * Author URI: https://frinext.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: frinextqr
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 6.9
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * WC tested up to: 8.8
 *
 * @package Frinext_Scan_Pay
 */

if (!defined('ABSPATH')) {
    exit;
}

// Include helper functions
require_once plugin_dir_path(__FILE__) . 'includes/qr-generator.php';

/**
 * -------------------------
 * ASSET HELPERS
 * -------------------------
 */

/**
 * Register and enqueue frontend assets.
 * We register via wp_enqueue_scripts but also provide a helper to force enqueue
 * when rendering full HTML documents (template_redirect + exit).
 */
add_action('wp_enqueue_scripts', function () {

    wp_register_style(
        'frinext-scan-pay',
        plugins_url('assets/payment.css', __FILE__),
        [],
        '1.1.2'
    );

    wp_register_script(
        'frinext-scan-pay',
        plugins_url('assets/payment.js', __FILE__),
        [],
        '1.1.2',
        true
    );

    // We don't force enqueue on every page here, keep registration ready.
});

/**
 * Enqueue admin styles.
 */
add_action('admin_enqueue_scripts', function () {
    $screen = get_current_screen();

    // Enqueue on settings page and order edit page
    if ($screen && (strpos($screen->id, 'woocommerce_page_wc-settings') !== false || $screen->id === 'shop_order' || $screen->id === 'woocommerce_page_wc-orders')) {
        wp_enqueue_style(
            'frinext-scan-pay-admin',
            plugins_url('assets/admin.css', __FILE__),
            [],
            '1.1.2'
        );
    }
});

/**
 * Force enqueue (call this inside custom-render functions so scripts/styles are printed).
 */
function frinext_force_assets()
{
    if (!wp_style_is('frinext-scan-pay', 'enqueued')) {
        wp_enqueue_style('frinext-scan-pay');
    }
    if (!wp_script_is('frinext-scan-pay', 'enqueued')) {
        wp_enqueue_script('frinext-scan-pay');
    }
}

/**
 * -------------------------
 * CLASSIC GATEWAY (WC_Payment_Gateway)
 * -------------------------
 */
add_action('plugins_loaded', function () {

    if (!class_exists('WC_Payment_Gateway')) {
        return;
    }

    class WC_Gateway_Frinext_Scan_Pay extends WC_Payment_Gateway
    {

        public function __construct()
        {
            $this->id = 'frinext_scan_pay';
            $this->method_title = 'Frinext Scan & Pay';
            $this->method_description = 'Manual UPI Scan & Pay (separate payment page)';
            $this->has_fields = false;
            $this->supports = ['products'];

            $this->init_form_fields();
            $this->init_settings();

            $this->title = $this->get_option('title', 'Frinext Scan & Pay');
            $this->description = $this->get_option('description', 'Scan & Pay via UPI (Manual Verification)');
            $this->enabled = $this->get_option('enabled', 'yes');

            add_action(
                'woocommerce_update_options_payment_gateways_' . $this->id,
                [$this, 'process_admin_options']
            );
        }

        public function init_form_fields()
        {

            $this->form_fields = [

                'enabled' => [
                    'title' => __('Enable / Disable', 'frinextqr'),
                    'type' => 'checkbox',
                    'label' => __('Enable Frinext Scan & Pay', 'frinextqr'),
                    'default' => 'yes',
                ],

                'title' => [
                    'title' => __('Title', 'frinextqr'),
                    'type' => 'text',
                    'default' => __('Frinext Scan & Pay', 'frinextqr'),
                ],

                'description' => [
                    'title' => __('Description', 'frinextqr'),
                    'type' => 'textarea',
                    'default' => __('Scan & Pay via UPI. Manual verification.', 'frinextqr'),
                ],

                'upi_id' => [
                    'title' => __('UPI ID', 'frinextqr'),
                    'type' => 'text',
                    'description' => __('Example: user123@paytm or user123@ybl', 'frinextqr'),
                    'default' => '',
                    'custom_attributes' => [
                        'pattern' => '[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}',
                        'required' => 'required',
                    ],
                ],

                'brand_name' => [
                    'title' => __('Brand Name', 'frinextqr'),
                    'type' => 'text',
                    'default' => __('Frinext Scan & Pay', 'frinextqr'),
                    'description' => __('Shown on QR payment page', 'frinextqr'),
                ],

                'brand_logo' => [
                    'title' => __('Brand Logo URL', 'frinextqr'),
                    'type' => 'text',
                    'description' => __('Paste image URL (PNG/JPG)', 'frinextqr'),
                    'placeholder' => 'https://your-site.com/logo.png',
                ],

                'upgrade_pro' => [
                    'title' => __('Pro Version Available', 'frinextqr'),
                    'type' => 'title',
                    'description' => wp_kses_post('
<div class="frinext-pro-notice">
    <div class="frinext-pro-title">
        ' . esc_html__('Pro Version Features', 'frinextqr') . '
    </div>

    <div class="frinext-pro-content">
        ' . esc_html__('• Automatic payment verification', 'frinextqr') . '<br>
        ' . esc_html__('• Instant order confirmation', 'frinextqr') . '<br>
        ' . esc_html__('• Reduced manual processing', 'frinextqr') . '
    </div>

    <p><a href="https://frinext.com/" target="_blank" rel="noopener noreferrer">
        ' . esc_html__('Learn more about Pro version', 'frinextqr') . '
    </a></p>
</div>
'),
                ],

            ];
        }


        public function is_available()
        {
            return ($this->enabled === 'yes');
        }

        /**
         * Redirect to separate full-page payment screen (not order-received).
         *
         * @param int $order_id
         * @return array
         */
        public function process_payment($order_id)
        {
            $order = wc_get_order($order_id);
            if (!$order) {
                return ['result' => 'fail'];
            }

            // Put order on-hold
            $order->update_status(
                'on-hold',
                __('Awaiting manual UPI payment (Frinext)', 'frinextqr')
            );


            // Build secure redirect URL to plugin payment page
            $payment_url = add_query_arg(
                [
                    'frinext_pay' => '1',
                    'order_id' => $order_id,
                    'key' => $order->get_order_key(),
                ],
                home_url('/')
            );

            return [
                'result' => 'success',
                'redirect' => esc_url_raw($payment_url),
            ];
        }
    } // <-- closes class WC_Gateway_Frinext_Scan_Pay

    add_filter('woocommerce_payment_gateways', function ($methods) {
        $methods[] = 'WC_Gateway_Frinext_Scan_Pay';
        return $methods;
    });

});

/**
 * -------------------------
 * BLOCKS SUPPORT (required for Block Checkout)
 * -------------------------
 */
add_action('woocommerce_blocks_loaded', function () {

    if (!class_exists('Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')) {
        return;
    }

    // register minimal script handle (blocks.js must exist)
    add_action('enqueue_block_assets', function () {
        wp_enqueue_script(
            'frinext-scan-pay-blocks',
            plugins_url('assets/blocks.js', __FILE__),
            ['wc-blocks-registry', 'wp-element', 'wp-i18n'],
            '1.1.2',
            true
        );
    });

    // load block integration class if present
    if (file_exists(__DIR__ . '/checkout-block.php')) {
        require_once __DIR__ . '/checkout-block.php';
        add_action('woocommerce_blocks_payment_method_type_registration', function ($registry) {
            $registry->register(new Frinext_Scan_Pay_Blocks);
        });
    }
});

/**
 * -------------------------
 * TEMPLATE REDIRECT: Render the SEPARATE PAYMENT PAGE
 * - URL format: https://your.site/?frinext_pay=1&order_id=123&key=abcdef
 * -------------------------
 */
add_action('template_redirect', function () {

    // Sanitize as early as possible with most restrictive function
    $frinext_pay = isset($_GET['frinext_pay']) ? absint($_GET['frinext_pay']) : 0;
    if (!$frinext_pay) {
        return;
    }

    // Sanitize inputs immediately upon receipt
    $order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
    $key = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';

    if (!$order_id || empty($key)) {
        wp_die(esc_html__('Invalid payment request.', 'frinextqr'));

    }

    $order = wc_get_order($order_id);
    if (!$order || $order->get_order_key() !== $key) {
        wp_die(esc_html__('Invalid order or key.', 'frinextqr'));

    }

    // Now handle POST upload directly on this page
    // Sanitize REQUEST_METHOD check
    $request_method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';
    if ($request_method === 'POST' && !empty($_FILES['frinext_proof'])) {

        // Sanitize and verify nonce immediately
        $nonce = isset($_POST['frinext_nonce']) ? sanitize_text_field(wp_unslash($_POST['frinext_nonce'])) : '';
        if (empty($nonce) || !wp_verify_nonce($nonce, 'frinext_upload_nonce')) {
            wp_die(esc_html__('Security check failed.', 'frinextqr'));
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';

        // Sanitize file data immediately
        $file = isset($_FILES['frinext_proof']) ? $_FILES['frinext_proof'] : [];
        $file_name = isset($file['name']) ? sanitize_file_name($file['name']) : '';
        $file_tmp = isset($file['tmp_name']) ? $file['tmp_name'] : '';
        $file_size = isset($file['size']) ? absint($file['size']) : 0;

        // Basic upload checks
        if (empty($file_name) || empty($file_tmp) || !is_uploaded_file($file_tmp)) {
            $error_html = '<p class="frinext-error">No file uploaded.</p>';
        } else {
            // Validate file type via filename (wp_check_filetype) and limit size
            $file_type = wp_check_filetype($file_name);
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];

            if (empty($file_type['type']) || !in_array($file_type['type'], $allowed_mimes, true)) {
                $error_html = '<p class="frinext-error">Only JPG, PNG or WEBP allowed.</p>';
            } elseif ($file_size > 2 * 1024 * 1024) {
                $error_html = '<p class="frinext-error">File too large. Max 2MB.</p>';
            } else {
                $overrides = ['test_form' => false];
                $uploaded = wp_handle_upload($file, $overrides);

                if (!empty($uploaded['url'])) {
                    // Only trust sanitized data
                    update_post_meta($order_id, '_frinext_proof', esc_url_raw($uploaded['url']));
                    update_post_meta($order_id, '_frinext_proof_time', absint(time()));
                    $order->add_order_note(
                        __('Payment proof uploaded via Frinext.', 'frinextqr')
                    );


                    // show animation page then redirect to standard order-received
                    $redirect_url = $order->get_checkout_order_received_url();
                    frinext_render_uploaded_animation_and_redirect($redirect_url);
                    exit;
                } else {
                    $error_html = '<p class="frinext-error">Upload failed.</p>';
                }
            }
        }
    }

    // Render the payment page (GET)
    frinext_render_payment_page($order, isset($error_html) ? $error_html : '');
    exit;
}, 0);


/**
 * Render the full-screen payment page (separate page)
 *
 * NOTE: This outputs a complete HTML document — we call wp_head()/wp_footer()
 * so enqueued scripts/styles are printed correctly.
 */
function frinext_render_payment_page($order, $error_html = '')
{

    if (!$order) {
        return;
    }

    // Settings - sanitize as early as possible
    $settings = get_option('woocommerce_frinext_scan_pay_settings', []);
    if (!is_array($settings)) {
        $settings = [];
    }

    // Use most restrictive sanitization for each field type
    $upi_id = !empty($settings['upi_id']) ? sanitize_text_field($settings['upi_id']) : 'merchant@upi';
    $brand_name = !empty($settings['brand_name']) ? sanitize_text_field($settings['brand_name']) : sanitize_text_field(get_bloginfo('name'));
    $brand_logo = !empty($settings['brand_logo']) ? esc_url_raw($settings['brand_logo']) : '';

    // Order data (sanitize / cast)
    $order_id = absint($order->get_id());
    $order_number = $order->get_order_number();
    $amount = (float) $order->get_total();

    // QR generation time (5 min expiry) - sanitize as integer
    $qr_time = absint(get_post_meta($order_id, '_frinext_qr_time', true));
    if (!$qr_time) {
        $qr_time = time();
        update_post_meta($order_id, '_frinext_qr_time', absint($qr_time));
    }
    $expires_at = absint($qr_time) + 300;

    // Ensure assets are enqueued (this guarantees payment.js is available for wp_add_inline_script)
    frinext_force_assets();

    // Inject dynamic variable for the countdown using wp_add_inline_script
    if (wp_script_is('frinext-scan-pay', 'registered') || wp_script_is('frinext-scan-pay', 'enqueued')) {
        wp_add_inline_script(
            'frinext-scan-pay',
            'window.frinextExpires = ' . ((int) $expires_at * 1000) . ';',
            'before'
        );
    }

    // UPI QR using helper functions
    $upi_string = frinext_generate_upi_intent(
        $upi_id,
        $brand_name,
        $amount,
        'Order ' . $order_number
    );

    $qr_url = frinext_get_qr_image_url($upi_string, 320);

    // Load and render the payment page template
    // All variables are properly escaped in the template file
    $template = plugin_dir_path(__FILE__) . 'templates/payment-page.php';
    if (file_exists($template)) {
        include $template;
    }
}


/**
 * Render small animation page after upload then redirect to order-received
 *
 * Note: When rendering a full HTML document we still call wp_head() / wp_footer()
 * and provide a small bridge variable window.frinextRedirect for assets in payment.js.
 */
function frinext_render_uploaded_animation_and_redirect($redirect_url)
{

    // Ensure assets loaded
    frinext_force_assets();

    // Attach redirect value as inline script to the registered script (before it runs)
    if (wp_script_is('frinext-scan-pay', 'registered') || wp_script_is('frinext-scan-pay', 'enqueued')) {
        wp_add_inline_script(
            'frinext-scan-pay',
            'window.frinextRedirect = "' . esc_js($redirect_url) . '";',
            'before'
        );
    }
    ?>
    <!doctype html>
    <html>

        <head>
            <meta charset="utf-8">
            <title><?php echo esc_html('Payment proof uploaded'); ?></title>
            <meta name="viewport" content="width=device-width,initial-scale=1">
            <?php wp_head(); ?>
            <!-- Fallback meta-refresh after 4s in case JS fails for any reason -->
            <meta http-equiv="refresh" content="4;url=<?php echo esc_url($redirect_url); ?>">
        </head>

        <body>
            <div class="box">
                <div class="check">✅</div>
                <h2><?php echo esc_html('Payment proof uploaded'); ?></h2>
                <p><?php echo esc_html('Redirecting to your order details…'); ?></p>
            </div>
            <?php wp_footer(); ?>
        </body>

    </html>
    <?php
}

/**
 * Admin: show uploaded proof in order details.
 */
add_action('woocommerce_admin_order_data_after_order_details', function ($order) {

    // Sanitize URL from database immediately
    $proof = esc_url_raw(get_post_meta($order->get_id(), '_frinext_proof', true));
    if (!$proof) {
        return;
    }

    echo '<div class="order_data_column">';
    echo '<h4>' . esc_html('UPI Payment Proof') . '</h4>';
    echo '<p><a href="' . esc_url($proof) . '" target="_blank" rel="noopener">';
    echo '<img src="' . esc_url($proof) . '" class="frinext-admin-proof">';
    echo '</a></p>';
    echo '</div>';
});
