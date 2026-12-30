<?php
/**
 * Blocks. Each one renders through the shortcode with the same options.
 */

if (!defined('ABSPATH')) {
    exit;
}

function adanos_rsi_register_blocks() {
    $callbacks = array(
        'stock-card' => 'adanos_rsi_shortcode_stock_sentiment',
        'top-movers' => 'adanos_rsi_shortcode_top_movers',
        'ticker-tape' => 'adanos_rsi_shortcode_ticker_tape',
        'market-mood' => 'adanos_rsi_shortcode_market',
        'compare' => 'adanos_rsi_shortcode_compare',
    );

    wp_register_script(
        'adanos-rsi-blocks',
        plugins_url('assets/blocks.js', __DIR__),
        array('wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render'),
        ADANOS_RSI_VERSION,
        true
    );
    wp_set_script_translations('adanos-rsi-blocks', 'adanos-market-sentiment-widgets');

    foreach ($callbacks as $name => $shortcode) {
        register_block_type(
            dirname(__DIR__) . '/blocks/' . $name,
            array(
                'render_callback' => function ($attributes) use ($shortcode) {
                    // shortcode_atts() expects the strings an author would type.
                    $atts = array_map(
                        function ($value) {
                            return is_bool($value) ? ($value ? 'true' : 'false') : $value;
                        },
                        $attributes
                    );

                    return sprintf('<div %s>%s</div>', get_block_wrapper_attributes(), call_user_func($shortcode, $atts));
                },
            )
        );
    }
}

// After adanos_rsi_register_assets(), whose script and style handles block.json names.
add_action('init', 'adanos_rsi_register_blocks', 20);
