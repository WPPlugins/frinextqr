<?php
if (!defined('ABSPATH'))
    exit;



/**
 * Generate UPI intent string with sanitized inputs
 * 
 * @param string $pa Payment address (UPI ID)
 * @param string $pn Payee name
 * @param float $am Amount
 * @param string $tn Transaction note
 * @return string Sanitized UPI intent URL
 */
function frinext_generate_upi_intent($pa, $pn, $am, $tn = '')
{
    // Sanitize all inputs with most restrictive functions
    $pa = sanitize_text_field($pa);
    $pn = sanitize_text_field($pn);
    $am = (float) $am; // Cast to float for amount
    $tn = sanitize_text_field($tn);

    $data = [
        'pa' => $pa,
        'pn' => $pn,
        'am' => number_format($am, 2, '.', ''),
        'cu' => 'INR'
    ];
    if ($tn)
        $data['tn'] = $tn;
    return urldecode('upi://pay?' . http_build_query($data));
}

/**
 * Get QR code image URL with sanitized inputs
 * 
 * @param string $data Data to encode in QR
 * @param int $size QR code size
 * @return string QR code image URL
 */
function frinext_get_qr_image_url($data, $size = 300)
{
    // Sanitize inputs
    $data = sanitize_text_field($data);
    $size = absint($size); // Only accept positive integers

    // Validate size range
    if ($size < 100)
        $size = 100;
    if ($size > 1000)
        $size = 1000;

    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . urlencode($data);
}
