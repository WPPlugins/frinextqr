<?php
/**
 * Uninstall Frinext Scan & Pay
 *
 * Removes all plugin data from the database when the plugin is deleted.
 *
 * @package Frinext_Scan_Pay
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('woocommerce_frinext_scan_pay_settings');

// For multisite installations
if (is_multisite()) {
    global $wpdb;
    $blog_ids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->blogs}");

    foreach ($blog_ids as $blog_id) {
        switch_to_blog($blog_id);
        delete_option('woocommerce_frinext_scan_pay_settings');
        restore_current_blog();
    }
}

// Remove post meta from all orders
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ('_frinext_proof', '_frinext_proof_time', '_frinext_qr_time')");

// Clear any cached data
wp_cache_flush();
