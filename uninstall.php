<?php
/**
 * Uninstall Adanos Market Sentiment Widgets.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// The index maps each transient to its expiry. Before 0.8.0 it was a plain list of keys.
foreach ((array) get_option('adanos_rsi_cache_keys', array()) as $adanos_rsi_key => $adanos_rsi_value) {
    delete_transient(is_int($adanos_rsi_key) ? (string) $adanos_rsi_value : $adanos_rsi_key);
}

delete_option('adanos_rsi_options');
delete_option('adanos_rsi_last_error');
delete_option('adanos_rsi_cache_keys');
