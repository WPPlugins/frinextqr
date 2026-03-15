<?php
/**
 * Payment Page Template
 *
 * Available variables:
 * @var string $order_number
 * @var float  $amount
 * @var string $brand_name
 * @var string $brand_logo
 * @var string $upi_id
 * @var string $qr_url
 * @var int    $expires_at
 * @var int    $order_id
 * @var string $error_html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>
<!doctype html>
<html>

    <head>
        <meta charset="utf-8">
        <title><?php echo esc_html(sprintf(__('Complete Payment — Order %s', 'frinextqr'), $order_number)); ?></title>
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <?php wp_head(); ?>
    </head>

    <body>
        <div class="wrap">
            <div class="card">
                <div class="brand">
                    <?php if (!empty($brand_logo)): ?>
                        <img src="<?php echo esc_url($brand_logo); ?>" alt="<?php echo esc_attr($brand_name); ?>">
                    <?php endif; ?>
                    <h2><?php echo esc_html($brand_name); ?></h2>
                </div>
                <div class="order-details">
                    <p><strong><?php echo esc_html__('Order:', 'frinextqr'); ?></strong> <?php echo esc_html($order_number); ?></p>
                    <p><strong><?php echo esc_html__('Amount:', 'frinextqr'); ?></strong> <?php echo wp_kses_post(wc_price($amount)); ?></p>
                </div>
                <div class="amount"><?php echo wp_kses_post(wc_price($amount)); ?></div>
                <div class="qr">
                    <img src="<?php echo esc_url($qr_url); ?>" alt="<?php echo esc_attr__('UPI QR', 'frinextqr'); ?>">
                </div>
                <div class="upi">
                    <?php echo esc_html__('Pay to', 'frinextqr'); ?> <strong><?php echo esc_html($upi_id); ?></strong>
                </div>
                <div class="timer">
                    <?php echo esc_html__('QR expires in', 'frinextqr'); ?> <span id="frinext-countdown"></span>
                </div>
                <?php if (!empty($error_html)): ?>
                    <div class="error"><?php echo wp_kses_post($error_html); ?></div>
                <?php endif; ?>
                <div class="upload">
                    <form method="post" enctype="multipart/form-data">
                        <?php wp_nonce_field('frinext_upload_nonce', 'frinext_nonce'); ?>
                        <input type="hidden" name="order_id" value="<?php echo esc_attr($order_id); ?>">
                        <input type="file" name="frinext_proof" accept="image/*" required>
                        <button type="submit"><?php echo esc_html__('Upload Payment Proof', 'frinextqr'); ?></button>
                    </form>
                </div>
                <p class="note">
                    <?php echo esc_html__('Manual verification. Do not close this page before uploading proof.', 'frinextqr'); ?>
                </p>
            </div>
        </div>
        <?php wp_footer(); ?>
    </body>

</html>