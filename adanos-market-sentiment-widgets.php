<?php
/**
 * Plugin Name: Adanos Market Sentiment Widgets
 * Plugin URI: https://github.com/adanos-software/market-sentiment-wordpress
 * Description: Stock and crypto sentiment from Reddit, X, news and Polymarket as blocks and shortcodes, powered by the Adanos API.
 * Version: 0.8.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: Adanos Software
 * Author URI: https://adanos.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: adanos-market-sentiment-widgets
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ADANOS_RSI_VERSION', '0.8.0');
define('ADANOS_RSI_OPTION', 'adanos_rsi_options');
define('ADANOS_RSI_CACHE_INDEX_OPTION', 'adanos_rsi_cache_keys');
define('ADANOS_RSI_TRANSIENT_PREFIX', 'adanos_rsi_');
define('ADANOS_RSI_API_BASE_URL', 'https://api.adanos.com');
define('ADANOS_RSI_CACHE_CLEAR_NONCE', 'adanos_rsi_clear_cache');
define('ADANOS_RSI_LAST_ERROR_OPTION', 'adanos_rsi_last_error');

require_once __DIR__ . '/includes/blocks.php';

function adanos_rsi_default_options() {
    return array(
        'api_key' => '',
        'cache_ttl' => 86400,
        'show_attribution' => 0,
    );
}

function adanos_rsi_get_options() {
    $saved = get_option(ADANOS_RSI_OPTION, array());

    if (!is_array($saved)) {
        $saved = array();
    }

    return wp_parse_args($saved, adanos_rsi_default_options());
}

function adanos_rsi_activate() {
    update_option(ADANOS_RSI_OPTION, adanos_rsi_get_options());
    add_option(ADANOS_RSI_CACHE_INDEX_OPTION, array(), '', false);
}

register_activation_hook(__FILE__, 'adanos_rsi_activate');

function adanos_rsi_sanitize_options($input) {
    $defaults = adanos_rsi_default_options();

    return array(
        'api_key' => isset($input['api_key']) ? trim(sanitize_text_field($input['api_key'])) : '',
        'cache_ttl' => isset($input['cache_ttl']) ? max(60, min(604800, absint($input['cache_ttl']))) : $defaults['cache_ttl'],
        'show_attribution' => empty($input['show_attribution']) ? 0 : 1,
    );
}

function adanos_rsi_register_settings() {
    register_setting(
        'adanos_rsi_settings_group',
        ADANOS_RSI_OPTION,
        array(
            'type' => 'array',
            'sanitize_callback' => 'adanos_rsi_sanitize_options',
            'default' => adanos_rsi_default_options(),
        )
    );

    add_settings_section(
        'adanos_rsi_api_section',
        '',
        function () {
            echo '<p class="adanos-rsi-section-copy">' . esc_html__('Add your Adanos API key once and WordPress will handle the cached requests for every widget and shortcode on the site.', 'adanos-market-sentiment-widgets') . '</p>';
        },
        'adanos-rsi'
    );

    add_settings_field(
        'api_key',
        __('API Key', 'adanos-market-sentiment-widgets'),
        'adanos_rsi_render_api_key_field',
        'adanos-rsi',
        'adanos_rsi_api_section'
    );

    add_settings_field(
        'cache_ttl',
        __('Cache TTL (seconds)', 'adanos-market-sentiment-widgets'),
        'adanos_rsi_render_cache_field',
        'adanos-rsi',
        'adanos_rsi_api_section'
    );

    add_settings_field(
        'show_attribution',
        __('Attribution link', 'adanos-market-sentiment-widgets'),
        'adanos_rsi_render_attribution_field',
        'adanos-rsi',
        'adanos_rsi_api_section'
    );
}

add_action('admin_init', 'adanos_rsi_register_settings');

function adanos_rsi_register_privacy_policy_content() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }

    $content =
        '<p>' . esc_html__('Adanos Market Sentiment Widgets fetches stock and crypto sentiment data from the Adanos Market Sentiment API when site owners use the plugin shortcodes or widgets.', 'adanos-market-sentiment-widgets') . '</p>' .
        '<p>' . esc_html__('To provide this functionality, the plugin sends the requested ticker or token symbol, source selection, lookback window, your site server IP address, and the configured Adanos API key to the Adanos Market Sentiment API. No visitor-entered form data is sent directly to Adanos.', 'adanos-market-sentiment-widgets') . '</p>' .
        '<p>' . esc_html__('The plugin stores the Adanos API key in the WordPress options table and stores cached API responses in WordPress transients to reduce repeated requests.', 'adanos-market-sentiment-widgets') . '</p>' .
        '<p><a href="https://adanos.com/privacy">' . esc_html__('Adanos privacy policy', 'adanos-market-sentiment-widgets') . '</a></p>';

    wp_add_privacy_policy_content(
        __('Adanos Market Sentiment Widgets', 'adanos-market-sentiment-widgets'),
        wp_kses_post($content)
    );
}

add_action('admin_init', 'adanos_rsi_register_privacy_policy_content');

function adanos_rsi_render_api_key_field() {
    $options = adanos_rsi_get_options();
    ?>
    <input type="password" class="regular-text" name="<?php echo esc_attr(ADANOS_RSI_OPTION); ?>[api_key]" value="<?php echo esc_attr($options['api_key']); ?>" autocomplete="off" />
    <p class="description">
        <?php echo esc_html__('Used by the local WordPress proxy for cached requests to the Adanos Market Sentiment API.', 'adanos-market-sentiment-widgets'); ?>
        <a href="https://adanos.com/register" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Get an API key', 'adanos-market-sentiment-widgets'); ?></a>
    </p>
    <?php
}

function adanos_rsi_render_cache_field() {
    $options = adanos_rsi_get_options();
    ?>
    <input type="number" class="adanos-rsi-ttl" min="60" max="604800" step="1" name="<?php echo esc_attr(ADANOS_RSI_OPTION); ?>[cache_ttl]" value="<?php echo esc_attr($options['cache_ttl']); ?>" />
    <p class="description"><?php echo esc_html__('Default is 86400 seconds (24 hours), which keeps daily updates practical on the free 250 requests/month API plan. Responses are cached in WordPress transients, which default to the database when no object cache is active.', 'adanos-market-sentiment-widgets'); ?></p>
    <?php
}

function adanos_rsi_render_attribution_field() {
    $options = adanos_rsi_get_options();
    ?>
    <label>
        <input type="checkbox" name="<?php echo esc_attr(ADANOS_RSI_OPTION); ?>[show_attribution]" value="1" <?php checked(!empty($options['show_attribution'])); ?> />
        <?php echo esc_html__('Show a small “Market sentiment by Adanos” link below each widget. Off by default.', 'adanos-market-sentiment-widgets'); ?>
    </label>
    <?php
}

function adanos_rsi_add_settings_page() {
    add_options_page(
        __('Adanos Market Sentiment Widgets', 'adanos-market-sentiment-widgets'),
        __('Adanos Market Sentiment Widgets', 'adanos-market-sentiment-widgets'),
        'manage_options',
        'adanos-rsi',
        'adanos_rsi_render_settings_page'
    );
}

add_action('admin_menu', 'adanos_rsi_add_settings_page');

function adanos_rsi_admin_enqueue_assets($hook_suffix) {
    if ('settings_page_adanos-rsi' !== $hook_suffix) {
        return;
    }

    wp_enqueue_style(
        'adanos-rsi-admin',
        plugins_url('assets/admin.css', __FILE__),
        array(),
        ADANOS_RSI_VERSION
    );
}

add_action('admin_enqueue_scripts', 'adanos_rsi_admin_enqueue_assets');

function adanos_rsi_render_settings_page() {
    $cache_keys = adanos_rsi_get_cache_index();
    ?>
    <div class="wrap">
        <hr class="wp-header-end" />
        <div class="adanos-rsi-admin">
            <div class="adanos-rsi-hero">
                <h1><?php echo esc_html__('Adanos Market Sentiment Widgets', 'adanos-market-sentiment-widgets'); ?></h1>
                <p><?php echo esc_html__('Turn market sentiment into publishable content in minutes. Add stock and crypto widgets as blocks or shortcodes, inline buzz values, and ready-to-use summaries to articles, watchlists, and newsletters.', 'adanos-market-sentiment-widgets'); ?></p>
            </div>

            <div class="adanos-rsi-layout">
                <div class="adanos-rsi-main">
                    <div class="adanos-rsi-card">
                        <h2><?php echo esc_html__('Connect your API key', 'adanos-market-sentiment-widgets'); ?></h2>
                        <div class="adanos-rsi-form-wrap">
                            <form method="post" action="options.php">
                                <?php
                                settings_fields('adanos_rsi_settings_group');
                                do_settings_sections('adanos-rsi');
                                submit_button();
                                ?>
                            </form>
                        </div>
                    </div>

                    <div class="adanos-rsi-card">
                        <h2><?php echo esc_html__('Widgets: blocks and shortcodes', 'adanos-market-sentiment-widgets'); ?></h2>
                        <p class="adanos-rsi-section-copy"><?php echo esc_html__('In the block editor, search for “Adanos” to insert these widgets as blocks with a live preview. The shortcodes work everywhere else.', 'adanos-market-sentiment-widgets'); ?></p>
                        <div class="adanos-rsi-grid cols-3">
                            <div class="adanos-rsi-shortcode">
                                <h3><code>[adanos]</code></h3>
                                <p><?php echo esc_html__('Single stock or crypto sentiment card with buzz, bullish percentage, trend, and source stats.', 'adanos-market-sentiment-widgets'); ?></p>
                                <code class="adanos-rsi-snippet">[adanos symbol="AAPL" source="reddit" width="100%"]</code>
                                <ul>
                                    <li><strong><?php echo esc_html__('Sources:', 'adanos-market-sentiment-widgets'); ?></strong> <code>reddit</code>, <code>x</code>, <code>news</code>, <code>polymarket</code>, <code>crypto</code></li>
                                    <li><strong><?php echo esc_html__('Theme:', 'adanos-market-sentiment-widgets'); ?></strong> <code>light</code>, <code>dark</code>, <code>auto</code></li>
                                    <li><strong><?php echo esc_html__('Other options:', 'adanos-market-sentiment-widgets'); ?></strong> <code>show_explanation</code>, <code>days</code>, <code>width</code></li>
                                </ul>
                            </div>
                            <div class="adanos-rsi-shortcode">
                                <h3><code>[adanos_ticker_tape]</code></h3>
                                <p><?php echo esc_html__('Scrolling tape for currently trending stocks or crypto tokens from one source.', 'adanos-market-sentiment-widgets'); ?></p>
                                <code class="adanos-rsi-snippet">[adanos_ticker_tape source="x" limit="10" speed="normal" width="100%"]</code>
                                <ul>
                                    <li><strong><?php echo esc_html__('Sources:', 'adanos-market-sentiment-widgets'); ?></strong> <code>reddit</code>, <code>x</code>, <code>news</code>, <code>polymarket</code>, <code>crypto</code></li>
                                    <li><strong><?php echo esc_html__('Speed:', 'adanos-market-sentiment-widgets'); ?></strong> <code>slow</code>, <code>normal</code>, <code>fast</code></li>
                                    <li><strong><?php echo esc_html__('Limit:', 'adanos-market-sentiment-widgets'); ?></strong> <?php echo esc_html__('5 to 20 rows', 'adanos-market-sentiment-widgets'); ?></li>
                                </ul>
                            </div>
                            <div class="adanos-rsi-shortcode">
                                <h3><code>[adanos_top_movers]</code></h3>
                                <p><?php echo esc_html__('Table view for the strongest current stock or crypto movers within one source.', 'adanos-market-sentiment-widgets'); ?></p>
                                <code class="adanos-rsi-snippet">[adanos_top_movers source="news" limit="8" period="7" width="100%"]</code>
                                <ul>
                                    <li><strong><?php echo esc_html__('Sources:', 'adanos-market-sentiment-widgets'); ?></strong> <code>reddit</code>, <code>x</code>, <code>news</code>, <code>polymarket</code>, <code>crypto</code></li>
                                    <li><strong><?php echo esc_html__('Period:', 'adanos-market-sentiment-widgets'); ?></strong> <?php echo esc_html__('1 to 30 days', 'adanos-market-sentiment-widgets'); ?></li>
                                    <li><strong><?php echo esc_html__('Other options:', 'adanos-market-sentiment-widgets'); ?></strong> <code>show_logos</code>, <code>theme</code>, <code>width</code></li>
                                </ul>
                            </div>
                            <div class="adanos-rsi-shortcode">
                                <h3><code>[adanos_market]</code></h3>
                                <p><?php echo esc_html__('Overall mood of one source: market buzz, bullish and bearish share, trend, and the five stocks or tokens behind it.', 'adanos-market-sentiment-widgets'); ?></p>
                                <code class="adanos-rsi-snippet">[adanos_market source="reddit" days="7"]</code>
                                <ul>
                                    <li><strong><?php echo esc_html__('Sources:', 'adanos-market-sentiment-widgets'); ?></strong> <code>reddit</code>, <code>x</code>, <code>news</code>, <code>polymarket</code>, <code>crypto</code></li>
                                    <li><strong><?php echo esc_html__('Drivers:', 'adanos-market-sentiment-widgets'); ?></strong> <code>show_drivers</code></li>
                                    <li><strong><?php echo esc_html__('Other options:', 'adanos-market-sentiment-widgets'); ?></strong> <code>days</code>, <code>theme</code>, <code>width</code></li>
                                </ul>
                            </div>
                            <div class="adanos-rsi-shortcode">
                                <h3><code>[adanos_compare]</code></h3>
                                <p><?php echo esc_html__('Side-by-side table for up to 10 stocks or tokens. One comparison needs one API request.', 'adanos-market-sentiment-widgets'); ?></p>
                                <code class="adanos-rsi-snippet">[adanos_compare symbols="NVDA,AMD,INTC" source="news"]</code>
                                <ul>
                                    <li><strong><?php echo esc_html__('Sources:', 'adanos-market-sentiment-widgets'); ?></strong> <code>reddit</code>, <code>x</code>, <code>news</code>, <code>polymarket</code>, <code>crypto</code></li>
                                    <li><strong><?php echo esc_html__('Symbols:', 'adanos-market-sentiment-widgets'); ?></strong> <?php echo esc_html__('2 to 10, comma-separated', 'adanos-market-sentiment-widgets'); ?></li>
                                    <li><strong><?php echo esc_html__('Other options:', 'adanos-market-sentiment-widgets'); ?></strong> <code>days</code>, <code>theme</code>, <code>width</code></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="adanos-rsi-card">
                        <h2><?php echo esc_html__('Text shortcodes', 'adanos-market-sentiment-widgets'); ?></h2>
                        <div class="adanos-rsi-grid cols-3">
                            <div class="adanos-rsi-shortcode">
                                <h3><code>[adanos_value]</code></h3>
                                <p><?php echo esc_html__('Drop one concrete value directly into a sentence or table cell.', 'adanos-market-sentiment-widgets'); ?></p>
                                <code class="adanos-rsi-snippet">Buzz: [adanos_value symbol="AAPL" source="news" field="buzz"]</code>
                                <ul>
                                    <li><strong><?php echo esc_html__('Fields:', 'adanos-market-sentiment-widgets'); ?></strong> <code>buzz</code>, <code>bullish</code>, <code>trend</code>, <code>mentions</code>, <code>trades</code>, <code>activity</code></li>
                                    <li><strong><?php echo esc_html__('Extra fields:', 'adanos-market-sentiment-widgets'); ?></strong> <code>company</code>, <code>ticker</code>, <code>source_label</code>, <code>summary_value</code>, <code>summary_label</code>, <code>explanation</code></li>
                                    <li><strong><?php echo esc_html__('Wrap text:', 'adanos-market-sentiment-widgets'); ?></strong> <code>prefix</code>, <code>suffix</code></li>
                                </ul>
                            </div>
                            <div class="adanos-rsi-shortcode">
                                <h3><code>[adanos_summary]</code></h3>
                                <p><?php echo esc_html__('Inline one-sentence summary for a stock or crypto token and source.', 'adanos-market-sentiment-widgets'); ?></p>
                                <code class="adanos-rsi-snippet">[adanos_summary symbol="AAPL" source="x" format="sentence"]</code>
                                <ul>
                                    <li><strong><?php echo esc_html__('Formats:', 'adanos-market-sentiment-widgets'); ?></strong> <code>sentence</code>, <code>brief</code>, <code>explanation</code></li>
                                    <li><strong><?php echo esc_html__('Sources:', 'adanos-market-sentiment-widgets'); ?></strong> <code>reddit</code>, <code>x</code>, <code>news</code>, <code>polymarket</code>, <code>crypto</code></li>
                                    <li><strong><?php echo esc_html__('Best for:', 'adanos-market-sentiment-widgets'); ?></strong> <?php echo esc_html__('article intros, asset pages, and newsletter summaries', 'adanos-market-sentiment-widgets'); ?></li>
                                </ul>
                            </div>
                            <div class="adanos-rsi-shortcode">
                                <h3><code>[adanos_trending_text]</code></h3>
                                <p><?php echo esc_html__('Plain-text list or sentence for currently trending stocks or crypto tokens.', 'adanos-market-sentiment-widgets'); ?></p>
                                <code class="adanos-rsi-snippet">[adanos_trending_text source="news" limit="3" format="sentence"]</code>
                                <ul>
                                    <li><strong><?php echo esc_html__('Formats:', 'adanos-market-sentiment-widgets'); ?></strong> <code>sentence</code>, <code>list</code>, <code>detailed</code></li>
                                    <li><strong><?php echo esc_html__('Limit:', 'adanos-market-sentiment-widgets'); ?></strong> <?php echo esc_html__('1 to 10 assets', 'adanos-market-sentiment-widgets'); ?></li>
                                    <li><strong><?php echo esc_html__('Days:', 'adanos-market-sentiment-widgets'); ?></strong> <code>days</code> or <code>period</code>, <?php echo esc_html__('1 to 30', 'adanos-market-sentiment-widgets'); ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="adanos-rsi-card">
                        <h2><?php echo esc_html__('FAQ', 'adanos-market-sentiment-widgets'); ?></h2>
                        <div class="adanos-rsi-faq">
                            <details open>
                                <summary><?php echo esc_html__('What can I actually publish with it?', 'adanos-market-sentiment-widgets'); ?></summary>
                                <p><?php echo esc_html__('Sentiment cards, ticker tapes, top movers tables, market mood panels, comparisons, inline values, and sentence summaries that stay current without manual edits.', 'adanos-market-sentiment-widgets'); ?></p>
                            </details>
                            <details>
                                <summary><?php echo esc_html__('Which shortcode should I use inside articles?', 'adanos-market-sentiment-widgets'); ?></summary>
                                <p><?php echo esc_html__('Use [adanos_value] for one metric, [adanos_summary] for a clean sentence, and [adanos_trending_text] when you want a text-only trending snippet in editorial copy.', 'adanos-market-sentiment-widgets'); ?></p>
                            </details>
                            <details>
                                <summary><?php echo esc_html__('Which sources are supported?', 'adanos-market-sentiment-widgets'); ?></summary>
                                <p><?php echo esc_html__('All shortcodes support Reddit, X.com, News, Polymarket, and Reddit Crypto.', 'adanos-market-sentiment-widgets'); ?></p>
                            </details>
                            <details>
                                <summary><?php echo esc_html__('How does the caching work?', 'adanos-market-sentiment-widgets'); ?></summary>
                                <p><?php echo esc_html__('Requests are fetched server-side through WordPress and stored in transients for the cache TTL you set above. On most standard WordPress installs, that means the cache lives in the database by default.', 'adanos-market-sentiment-widgets'); ?></p>
                            </details>
                            <details>
                                <summary><?php echo esc_html__('How do I read the bullish and bearish share?', 'adanos-market-sentiment-widgets'); ?></summary>
                                <p><?php echo esc_html__('Both are shares of all rated mentions, and most mentions are neutral. 33% bullish against 16% bearish therefore leans bullish. The widgets compare the two shares and call a gap of up to 2 points neutral.', 'adanos-market-sentiment-widgets'); ?></p>
                            </details>
                            <details>
                                <summary><?php echo esc_html__('Do visitors see my API key?', 'adanos-market-sentiment-widgets'); ?></summary>
                                <p><?php echo esc_html__('No. The API key stays server-side. Visitors only load local plugin assets and responses from your WordPress REST proxy.', 'adanos-market-sentiment-widgets'); ?></p>
                            </details>
                        </div>
                    </div>
                </div>

                <div class="adanos-rsi-sidebar">
                    <div class="adanos-rsi-card">
                        <h2><?php echo esc_html__('Quick start', 'adanos-market-sentiment-widgets'); ?></h2>
                        <ol class="adanos-rsi-steps">
                            <li><span><?php echo esc_html__('Create an API key from the Adanos registration page.', 'adanos-market-sentiment-widgets'); ?> <a href="https://adanos.com/register" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Get an API key', 'adanos-market-sentiment-widgets'); ?></a></span></li>
                            <li><span><?php echo esc_html__('Paste the key into the settings form and save changes.', 'adanos-market-sentiment-widgets'); ?></span></li>
                            <li><span><?php echo esc_html__('Insert an Adanos block, or copy a shortcode into a post or page.', 'adanos-market-sentiment-widgets'); ?></span></li>
                        </ol>
                    </div>

                    <div class="adanos-rsi-card">
                        <h2><?php echo esc_html__('Links', 'adanos-market-sentiment-widgets'); ?></h2>
                        <ul class="adanos-rsi-bullet-list">
                            <li><a href="https://adanos.com/docs" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('API documentation', 'adanos-market-sentiment-widgets'); ?></a></li>
                            <li><a href="https://adanos.com/pricing" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Plans and limits', 'adanos-market-sentiment-widgets'); ?></a></li>
                            <li><a href="https://wordpress.org/support/plugin/adanos-market-sentiment-widgets/" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Plugin support', 'adanos-market-sentiment-widgets'); ?></a></li>
                        </ul>
                    </div>

                    <div class="adanos-rsi-card">
                        <h2><?php echo esc_html__('Supported sources', 'adanos-market-sentiment-widgets'); ?></h2>
                        <div class="adanos-rsi-chips">
                            <span class="adanos-rsi-chip"><?php echo esc_html__('Reddit', 'adanos-market-sentiment-widgets'); ?></span>
                            <span class="adanos-rsi-chip"><?php echo esc_html__('Finance News', 'adanos-market-sentiment-widgets'); ?></span>
                            <span class="adanos-rsi-chip"><?php echo esc_html__('X.com', 'adanos-market-sentiment-widgets'); ?></span>
                            <span class="adanos-rsi-chip"><?php echo esc_html__('Polymarket', 'adanos-market-sentiment-widgets'); ?></span>
                            <span class="adanos-rsi-chip"><?php echo esc_html__('Reddit Crypto', 'adanos-market-sentiment-widgets'); ?></span>
                        </div>
                    </div>

                    <div class="adanos-rsi-card">
                        <h2><?php echo esc_html__('Cache tools', 'adanos-market-sentiment-widgets'); ?></h2>
                        <div class="adanos-rsi-grid">
                            <div class="adanos-rsi-stat">
                                <span class="adanos-rsi-stat-label"><?php echo esc_html__('Tracked cache entries', 'adanos-market-sentiment-widgets'); ?></span>
                                <div class="adanos-rsi-stat-value"><?php echo esc_html(number_format_i18n(count($cache_keys))); ?></div>
                            </div>
                            <form class="adanos-rsi-cache-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <input type="hidden" name="action" value="adanos_rsi_clear_cache" />
                                <?php wp_nonce_field(ADANOS_RSI_CACHE_CLEAR_NONCE); ?>
                                <?php submit_button(__('Clear cached API responses', 'adanos-market-sentiment-widgets'), 'secondary', 'submit', false); ?>
                            </form>
                            <p class="adanos-rsi-muted"><?php echo esc_html__('Use this after changing your API key, source mix, or when you want to force a fresh fetch.', 'adanos-market-sentiment-widgets'); ?></p>
                        </div>
                    </div>

                    <div class="adanos-rsi-card">
                        <h2><?php echo esc_html__('Best use cases', 'adanos-market-sentiment-widgets'); ?></h2>
                        <ul class="adanos-rsi-bullet-list">
                            <li><?php echo esc_html__('Stock and crypto profile pages with live sentiment context', 'adanos-market-sentiment-widgets'); ?></li>
                            <li><?php echo esc_html__('Earnings preview posts and post-call recap articles', 'adanos-market-sentiment-widgets'); ?></li>
                            <li><?php echo esc_html__('“Why this stock is trending” explainers', 'adanos-market-sentiment-widgets'); ?></li>
                            <li><?php echo esc_html__('Market open / market close summary posts', 'adanos-market-sentiment-widgets'); ?></li>
                            <li><?php echo esc_html__('Newsletter landing pages and daily market briefings', 'adanos-market-sentiment-widgets'); ?></li>
                            <li><?php echo esc_html__('Comparison pieces like NVDA vs AMD or TSLA vs Rivian', 'adanos-market-sentiment-widgets'); ?></li>
                            <li><?php echo esc_html__('Watchlist pages for growth, AI, EV, or meme-stock coverage', 'adanos-market-sentiment-widgets'); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}

function adanos_rsi_admin_notice_missing_key() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && 'settings_page_adanos-rsi' !== $screen->id) {
        return;
    }

    $options = adanos_rsi_get_options();
    if (!empty($options['api_key'])) {
        return;
    }

    echo '<div class="notice notice-warning"><p>' .
        esc_html__('Adanos Market Sentiment Widgets needs an API key before the widgets can load live data.', 'adanos-market-sentiment-widgets') .
        '</p></div>';
}

add_action('admin_notices', 'adanos_rsi_admin_notice_missing_key');

function adanos_rsi_admin_notice_last_error() {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!current_user_can('manage_options') || !$screen || 'settings_page_adanos-rsi' !== $screen->id) {
        return;
    }

    $error = get_option(ADANOS_RSI_LAST_ERROR_OPTION);
    if (!is_array($error) || empty($error['message']) || empty($error['time'])) {
        return;
    }

    echo '<div class="notice notice-error"><p>' . esc_html(
        sprintf(
            /* translators: 1: time since the failed request, for example "5 mins", 2: reason */
            __('The last Adanos API request failed %1$s ago: %2$s', 'adanos-market-sentiment-widgets'),
            human_time_diff((int) $error['time']),
            $error['message']
        )
    ) . '</p></div>';
}

add_action('admin_notices', 'adanos_rsi_admin_notice_last_error');

function adanos_rsi_admin_notice_cache_cleared() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    if (empty($page) || 'adanos-rsi' !== sanitize_key((string) $page)) {
        return;
    }

    $cache_cleared = filter_input(INPUT_GET, 'adanos_cache_cleared', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    if (empty($cache_cleared)) {
        return;
    }

    echo '<div class="notice notice-success is-dismissible"><p>' .
        esc_html__('Adanos widget cache cleared successfully.', 'adanos-market-sentiment-widgets') .
        '</p></div>';
}

add_action('admin_notices', 'adanos_rsi_admin_notice_cache_cleared');

function adanos_rsi_api_base_url() {
    return untrailingslashit((string) apply_filters('adanos_rsi_api_base_url', ADANOS_RSI_API_BASE_URL));
}

function adanos_rsi_cache_key($namespace, $payload) {
    return ADANOS_RSI_TRANSIENT_PREFIX . md5($namespace . ':' . wp_json_encode($payload));
}

/**
 * Cache index as key => expiry timestamp, without expired entries.
 * Versions before 0.8.0 stored a plain list of keys.
 */
function adanos_rsi_get_cache_index() {
    $stored = get_option(ADANOS_RSI_CACHE_INDEX_OPTION, array());
    $index = array();

    foreach (is_array($stored) ? $stored : array() as $key => $value) {
        if (is_int($key)) {
            $index[(string) $value] = time() + WEEK_IN_SECONDS;
        } elseif ((int) $value > time()) {
            $index[$key] = (int) $value;
        }
    }

    return $index;
}

function adanos_rsi_store($cache_key, $value, $ttl) {
    set_transient($cache_key, $value, $ttl);

    $index = adanos_rsi_get_cache_index();
    $index[$cache_key] = time() + $ttl;
    update_option(ADANOS_RSI_CACHE_INDEX_OPTION, $index, false);
}

function adanos_rsi_clear_cache() {
    foreach (array_keys(adanos_rsi_get_cache_index()) as $cache_key) {
        delete_transient($cache_key);
    }

    update_option(ADANOS_RSI_CACHE_INDEX_OPTION, array(), false);
    delete_option(ADANOS_RSI_LAST_ERROR_OPTION);
}

/**
 * A new API key must not keep showing what the old key was refused.
 */
function adanos_rsi_clear_cache_on_new_key($old, $new) {
    $old_key = is_array($old) && isset($old['api_key']) ? $old['api_key'] : '';
    $new_key = is_array($new) && isset($new['api_key']) ? $new['api_key'] : '';

    if ($old_key !== $new_key) {
        adanos_rsi_clear_cache();
    }
}

add_action('update_option_' . ADANOS_RSI_OPTION, 'adanos_rsi_clear_cache_on_new_key', 10, 2);

function adanos_rsi_handle_clear_cache() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to clear the Adanos cache.', 'adanos-market-sentiment-widgets'));
    }

    check_admin_referer(ADANOS_RSI_CACHE_CLEAR_NONCE);
    adanos_rsi_clear_cache();

    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'adanos-rsi',
                'adanos_cache_cleared' => '1',
            ),
            admin_url('options-general.php')
        )
    );
    exit;
}

add_action('admin_post_adanos_rsi_clear_cache', 'adanos_rsi_handle_clear_cache');

/**
 * Turns cache-only mode on or off. In this mode nothing is requested from the API.
 */
function adanos_rsi_cache_only($set = null) {
    static $cache_only = false;

    if (null !== $set) {
        $cache_only = (bool) $set;
    }

    return $cache_only;
}

function adanos_rsi_http_error($status) {
    switch ($status) {
        case 401:
        case 403:
            $admin = __('The API key is not valid or its plan does not cover this request.', 'adanos-market-sentiment-widgets');
            break;
        case 404:
        case 422:
            return new WP_Error('adanos_not_covered', __('No sentiment data is available for this symbol.', 'adanos-market-sentiment-widgets'));
        case 429:
            $admin = __('The request limit of the API plan is reached.', 'adanos-market-sentiment-widgets');
            break;
        default:
            /* translators: %d is the HTTP status code. */
            $admin = sprintf(__('The API answered with status %d.', 'adanos-market-sentiment-widgets'), $status);
    }

    return adanos_rsi_unavailable($admin);
}

/**
 * Visitors see a neutral message. The reason is kept for the settings page.
 */
function adanos_rsi_unavailable($admin_message) {
    update_option(
        ADANOS_RSI_LAST_ERROR_OPTION,
        array(
            'time' => time(),
            'message' => $admin_message,
        ),
        false
    );

    return new WP_Error('adanos_unavailable', __('Sentiment data is not available right now.', 'adanos-market-sentiment-widgets'));
}

function adanos_rsi_cached_get($namespace, $path, $query = array()) {
    $options = adanos_rsi_get_options();
    $cache_key = adanos_rsi_cache_key(
        $namespace,
        array(
            'path' => $path,
            'query' => $query,
        )
    );
    $cached = get_transient($cache_key);

    if (is_array($cached) && isset($cached['adanos_error'])) {
        return new WP_Error($cached['adanos_error'], $cached['message']);
    }

    if (false !== $cached) {
        return $cached;
    }

    if (adanos_rsi_cache_only()) {
        return new WP_Error('adanos_unsigned', __('Please reload the page to load this widget.', 'adanos-market-sentiment-widgets'));
    }

    if (empty($options['api_key'])) {
        return new WP_Error('adanos_missing_api_key', __('Adanos API key is not configured.', 'adanos-market-sentiment-widgets'));
    }

    $url = add_query_arg($query, adanos_rsi_api_base_url() . $path);
    $response = wp_remote_get(
        $url,
        array(
            'timeout' => 15,
            'headers' => array(
                'Accept' => 'application/json',
                'X-API-Key' => $options['api_key'],
            ),
        )
    );

    $status = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
    $body = $status >= 200 && $status < 300 ? json_decode(wp_remote_retrieve_body($response), true) : null;

    if (is_array($body)) {
        adanos_rsi_store($cache_key, $body, absint($options['cache_ttl']));
        if (false !== get_option(ADANOS_RSI_LAST_ERROR_OPTION)) {
            delete_option(ADANOS_RSI_LAST_ERROR_OPTION);
        }

        return $body;
    }

    if (is_wp_error($response)) {
        $error = adanos_rsi_unavailable($response->get_error_message());
    } else {
        $error = adanos_rsi_http_error($status);
    }

    // Remember failures for a short time, so a busy page does not repeat them on every view.
    adanos_rsi_store(
        $cache_key,
        array(
            'adanos_error' => $error->get_error_code(),
            'message' => $error->get_error_message(),
        ),
        'adanos_not_covered' === $error->get_error_code() ? HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS
    );

    return $error;
}

function adanos_rsi_source_specs() {
    return array(
        'reddit' => array(
            'label' => 'Reddit',
            'stock_path' => '/reddit/stocks/v1/stock/%s',
            'explain_path' => '/reddit/stocks/v1/stock/%s/explain',
            'trending_path' => '/reddit/stocks/v1/trending',
            'market_path' => '/reddit/stocks/v1/market-sentiment',
            'compare_path' => '/reddit/stocks/v1/compare',
            'trending_type' => 'stock',
            'activity_field' => 'mentions',
            'activity_label' => __('Mentions', 'adanos-market-sentiment-widgets'),
            'summary_field' => 'subreddit_count',
            'summary_label' => __('Subreddits', 'adanos-market-sentiment-widgets'),
        ),
        'x' => array(
            'label' => 'X.com',
            'stock_path' => '/x/stocks/v1/stock/%s',
            'explain_path' => '/x/stocks/v1/stock/%s/explain',
            'trending_path' => '/x/stocks/v1/trending',
            'market_path' => '/x/stocks/v1/market-sentiment',
            'compare_path' => '/x/stocks/v1/compare',
            'trending_type' => 'stock',
            'activity_field' => 'mentions',
            'activity_label' => __('Mentions', 'adanos-market-sentiment-widgets'),
            'summary_field' => 'total_upvotes',
            'summary_label' => __('Likes', 'adanos-market-sentiment-widgets'),
        ),
        'news' => array(
            'label' => 'News',
            'stock_path' => '/news/stocks/v1/stock/%s',
            'explain_path' => '/news/stocks/v1/stock/%s/explain',
            'trending_path' => '/news/stocks/v1/trending',
            'market_path' => '/news/stocks/v1/market-sentiment',
            'compare_path' => '/news/stocks/v1/compare',
            'trending_type' => 'stock',
            'activity_field' => 'mentions',
            'activity_label' => __('Mentions', 'adanos-market-sentiment-widgets'),
            'summary_field' => 'source_count',
            'summary_label' => __('Publishers', 'adanos-market-sentiment-widgets'),
        ),
        'polymarket' => array(
            'label' => 'Polymarket',
            'stock_path' => '/polymarket/stocks/v1/stock/%s',
            'trending_path' => '/polymarket/stocks/v1/trending',
            'market_path' => '/polymarket/stocks/v1/market-sentiment',
            'compare_path' => '/polymarket/stocks/v1/compare',
            'trending_type' => 'stock',
            'activity_field' => 'trade_count',
            'activity_label' => __('Trades', 'adanos-market-sentiment-widgets'),
            'summary_field' => 'unique_traders',
            'summary_label' => __('Traders', 'adanos-market-sentiment-widgets'),
        ),
        'crypto' => array(
            'label' => 'Reddit Crypto',
            'stock_path' => '/reddit/crypto/v1/token/%s',
            'trending_path' => '/reddit/crypto/v1/trending',
            'market_path' => '/reddit/crypto/v1/market-sentiment',
            'compare_path' => '/reddit/crypto/v1/compare',
            'activity_field' => 'mentions',
            'activity_label' => __('Mentions', 'adanos-market-sentiment-widgets'),
            'summary_field' => 'subreddit_count',
            'summary_label' => __('Subreddits', 'adanos-market-sentiment-widgets'),
        ),
    );
}

function adanos_rsi_allowed_sources() {
    return array_keys(adanos_rsi_source_specs());
}

function adanos_rsi_sanitize_source($value) {
    $source = sanitize_key($value);

    if (!in_array($source, adanos_rsi_allowed_sources(), true)) {
        return 'reddit';
    }

    return $source;
}

function adanos_rsi_sanitize_theme($value) {
    $theme = sanitize_key($value);

    return in_array($theme, array('dark', 'auto'), true) ? $theme : 'light';
}

/**
 * The API accepts letters, digits and, for stocks, a dot before the country suffix.
 */
function adanos_rsi_sanitize_symbol($value) {
    $symbol = strtoupper(ltrim(trim((string) $value), '$'));

    return preg_match('/^[A-Z0-9.]{1,32}$/', $symbol) ? $symbol : '';
}

function adanos_rsi_sanitize_symbols($value) {
    $symbols = array_map('adanos_rsi_sanitize_symbol', explode(',', (string) $value));

    return array_slice(array_values(array_unique(array_filter($symbols, 'strlen'))), 0, 10);
}

function adanos_rsi_sanitize_speed($value) {
    $speed = sanitize_key($value);
    if (!in_array($speed, array('slow', 'normal', 'fast'), true)) {
        return 'normal';
    }

    return $speed;
}

function adanos_rsi_sanitize_bool($value, $default = true) {
    if (null === $value || '' === $value) {
        return $default;
    }

    return filter_var($value, FILTER_VALIDATE_BOOLEAN);
}

function adanos_rsi_sanitize_dimension($value, $default = '100%') {
    $value = trim((string) $value);

    if ('' === $value) {
        return $default;
    }

    if (preg_match('/^\d+(?:\.\d+)?(?:px|%|vw|vh|rem|em)$/', $value)) {
        return $value;
    }

    if (in_array($value, array('auto', 'fit-content', 'max-content', 'min-content'), true)) {
        return $value;
    }

    return $default;
}

function adanos_rsi_sanitize_limit($value, $minimum, $maximum, $default) {
    $limit = absint($value);
    if ($limit < $minimum || $limit > $maximum) {
        return $default;
    }

    return $limit;
}

function adanos_rsi_sanitize_period($value) {
    $period = absint($value);
    if ($period < 1 || $period > 30) {
        return 1;
    }

    return $period;
}

function adanos_rsi_date_window_query($days) {
    $days = adanos_rsi_sanitize_period($days);
    $to = gmdate('Y-m-d');
    $from_timestamp = strtotime($to . ' 00:00:00 UTC') - (($days - 1) * DAY_IN_SECONDS);

    return array(
        'from' => gmdate('Y-m-d', $from_timestamp),
        'to' => $to,
    );
}

function adanos_rsi_extract_activity_value($data, $spec) {
    $value = isset($data[$spec['activity_field']]) ? $data[$spec['activity_field']] : null;

    return is_numeric($value) ? $value + 0 : null;
}

/**
 * Most mentions are neutral, so the bullish share is weighed against the bearish share, never
 * against 50%. A gap of up to 2 points counts as neutral, as on adanos.com.
 */
function adanos_rsi_sentiment_side($data) {
    if (!isset($data['bullish_pct'], $data['bearish_pct'])) {
        return '';
    }

    $gap = round((float) $data['bullish_pct']) - round((float) $data['bearish_pct']);
    if ($gap > 2) {
        return 'bullish';
    }

    return $gap < -2 ? 'bearish' : 'neutral';
}

function adanos_rsi_label($value) {
    $labels = array(
        'bullish' => __('Bullish', 'adanos-market-sentiment-widgets'),
        'bearish' => __('Bearish', 'adanos-market-sentiment-widgets'),
        'neutral' => __('Neutral', 'adanos-market-sentiment-widgets'),
        'rising' => __('Rising', 'adanos-market-sentiment-widgets'),
        'falling' => __('Falling', 'adanos-market-sentiment-widgets'),
        'stable' => __('Stable', 'adanos-market-sentiment-widgets'),
    );

    return isset($labels[$value]) ? $labels[$value] : '';
}

/**
 * Fields that every row and every card share.
 */
function adanos_rsi_common_fields($data, $spec) {
    return array(
        'buzz_score' => isset($data['buzz_score']) ? round((float) $data['buzz_score'], 1) : null,
        'bullish_pct' => isset($data['bullish_pct']) ? round((float) $data['bullish_pct'], 1) : null,
        'bearish_pct' => isset($data['bearish_pct']) ? round((float) $data['bearish_pct'], 1) : null,
        'sentiment' => adanos_rsi_sentiment_side($data),
        'trend' => !empty($data['trend']) ? sanitize_text_field($data['trend']) : '',
        'activity_value' => adanos_rsi_extract_activity_value($data, $spec),
        'trend_history' => adanos_rsi_extract_trend_history($data),
    );
}

function adanos_rsi_asset_row($item, $spec) {
    $symbol = !empty($item['ticker']) ? $item['ticker'] : (!empty($item['symbol']) ? $item['symbol'] : '');
    $name = !empty($item['company_name']) ? $item['company_name'] : (!empty($item['name']) ? $item['name'] : '');

    return array_merge(
        array(
            'ticker' => sanitize_text_field($symbol),
            'company_name' => sanitize_text_field($name),
        ),
        adanos_rsi_common_fields($item, $spec)
    );
}

/**
 * Daily buzz scores up to yesterday, oldest first. Today is left out because its day is not over:
 * it would make every line drop at the end. All windows end today.
 */
function adanos_rsi_extract_trend_history($data) {
    // One value per day, oldest first, the last one is today.
    if (!empty($data['trend_history']) && is_array($data['trend_history'])) {
        return array_map('floatval', array_values(array_filter(array_slice($data['trend_history'], 0, -1), 'is_numeric')));
    }

    // Newest first, and days without activity have no entry.
    $history = array();
    foreach (!empty($data['daily_trend']) && is_array($data['daily_trend']) ? $data['daily_trend'] : array() as $entry) {
        if (isset($entry['date'], $entry['buzz_score']) && is_numeric($entry['buzz_score']) && $entry['date'] < gmdate('Y-m-d')) {
            $history[(string) $entry['date']] = (float) $entry['buzz_score'];
        }
    }
    ksort($history);

    return array_values($history);
}

function adanos_rsi_build_explanation($source, $payload, $spec) {
    if (!empty($spec['explain_path'])) {
        $explain = adanos_rsi_cached_get(
            'explain_' . $source,
            sprintf($spec['explain_path'], rawurlencode($payload['ticker']))
        );

        if (!is_wp_error($explain) && !empty($explain['explanation'])) {
            return sanitize_text_field($explain['explanation']);
        }
    }

    return adanos_rsi_build_stock_summary($payload, 'sentence');
}

function adanos_rsi_get_stock_widget_payload($source, $ticker, $days, $show_explanation) {
    $specs = adanos_rsi_source_specs();
    $spec = $specs[$source];
    $detail = adanos_rsi_cached_get(
        'stock_' . $source,
        sprintf($spec['stock_path'], rawurlencode($ticker)),
        adanos_rsi_date_window_query($days)
    );

    if (is_wp_error($detail)) {
        return $detail;
    }

    $summary_value = isset($detail[$spec['summary_field']]) ? $detail[$spec['summary_field']] : null;

    // The API can answer under another symbol than the one requested, for example GOOGL for GOOG.
    $payload = adanos_rsi_asset_row($detail, $spec);
    if ('' === $payload['ticker']) {
        $payload['ticker'] = $ticker;
    }

    $payload = array_merge(
        $payload,
        array(
            'found' => !isset($detail['found']) || (bool) $detail['found'],
            'days' => $days,
            'source' => $source,
            'source_label' => $spec['label'],
            'activity_label' => $spec['activity_label'],
            'summary_label' => $spec['summary_label'],
            'summary_value' => is_numeric($summary_value) ? $summary_value + 0 : null,
            'explanation' => '',
        )
    );

    if ($show_explanation && $payload['found']) {
        $payload['explanation'] = adanos_rsi_build_explanation($source, $payload, $spec);
    }

    return $payload;
}

function adanos_rsi_get_trending_widget_payload($source, $days, $limit) {
    $specs = adanos_rsi_source_specs();
    $spec = $specs[$source];
    $query = adanos_rsi_date_window_query($days);
    $query['limit'] = $limit;

    if (!empty($spec['trending_type'])) {
        $query['type'] = $spec['trending_type'];
    }

    $payload = adanos_rsi_cached_get('trending_' . $source, $spec['trending_path'], $query);

    return is_wp_error($payload) ? $payload : adanos_rsi_rows_payload($source, $payload, $days);
}

function adanos_rsi_get_compare_widget_payload($source, $symbols, $days) {
    $specs = adanos_rsi_source_specs();
    $spec = $specs[$source];
    $list = 'crypto' === $source ? 'symbols' : 'tickers';
    $query = adanos_rsi_date_window_query($days);
    $query[$list] = implode(',', $symbols);

    $payload = adanos_rsi_cached_get('compare_' . $source, $spec['compare_path'], $query);
    if (is_wp_error($payload)) {
        return $payload;
    }

    $rows = 'crypto' === $source ? 'tokens' : 'stocks';

    return adanos_rsi_rows_payload($source, isset($payload[$rows]) ? $payload[$rows] : array(), $days);
}

function adanos_rsi_rows_payload($source, $items, $days) {
    $specs = adanos_rsi_source_specs();
    $rows = array();

    foreach ((array) $items as $item) {
        $row = adanos_rsi_asset_row((array) $item, $specs[$source]);
        if ('' !== $row['ticker']) {
            $rows[] = $row;
        }
    }

    return array(
        'source' => $source,
        'source_label' => $specs[$source]['label'],
        'activity_label' => $specs[$source]['activity_label'],
        'days' => $days,
        'rows' => $rows,
    );
}

function adanos_rsi_get_market_widget_payload($source, $days) {
    $specs = adanos_rsi_source_specs();
    $spec = $specs[$source];
    $market = adanos_rsi_cached_get('market_' . $source, $spec['market_path'], adanos_rsi_date_window_query($days));

    if (is_wp_error($market)) {
        return $market;
    }

    $drivers = isset($market['drivers']) ? $market['drivers'] : array();

    return array_merge(
        adanos_rsi_rows_payload($source, $drivers, $days),
        adanos_rsi_common_fields($market, $spec)
    );
}

function adanos_rsi_format_numeric_value($value, $decimals = 0) {
    if (!is_numeric($value)) {
        return '';
    }

    return number_format_i18n((float) $value, $decimals);
}

function adanos_rsi_numeric_decimals($value, $default_decimals = 1) {
    if (!is_numeric($value)) {
        return $default_decimals;
    }

    return floor((float) $value) === (float) $value ? 0 : $default_decimals;
}

function adanos_rsi_normalize_metric_field($field) {
    $field = sanitize_key($field);

    $aliases = array(
        'symbol' => 'ticker',
        'buzz' => 'buzz_score',
        'bullish' => 'bullish_pct',
        'bearish' => 'bearish_pct',
        'mentions' => 'activity_value',
        'trades' => 'activity_value',
        'activity' => 'activity_value',
        'summary' => 'summary_value',
        'company' => 'company_name',
    );

    return isset($aliases[$field]) ? $aliases[$field] : $field;
}

function adanos_rsi_format_stock_metric($payload, $field) {
    $field = adanos_rsi_normalize_metric_field($field);

    switch ($field) {
        case 'ticker':
            return isset($payload['ticker']) ? (string) $payload['ticker'] : '';
        case 'company_name':
            return isset($payload['company_name']) ? (string) $payload['company_name'] : '';
        case 'source_label':
            return isset($payload['source_label']) ? (string) $payload['source_label'] : '';
        case 'buzz_score':
            return isset($payload['buzz_score']) && null !== $payload['buzz_score']
                ? adanos_rsi_format_numeric_value($payload['buzz_score'], 1) . '/100'
                : '';
        case 'bullish_pct':
            return isset($payload['bullish_pct']) && null !== $payload['bullish_pct']
                ? adanos_rsi_format_numeric_value($payload['bullish_pct'], adanos_rsi_numeric_decimals($payload['bullish_pct'])) . '%'
                : '';
        case 'bearish_pct':
            return isset($payload['bearish_pct']) && null !== $payload['bearish_pct']
                ? adanos_rsi_format_numeric_value($payload['bearish_pct'], adanos_rsi_numeric_decimals($payload['bearish_pct'])) . '%'
                : '';
        case 'sentiment':
        case 'trend':
            return isset($payload[$field]) ? adanos_rsi_label($payload[$field]) : '';
        case 'activity_value':
            if (!isset($payload['activity_value'])) {
                return '';
            }

            return adanos_rsi_format_numeric_value($payload['activity_value'], adanos_rsi_numeric_decimals($payload['activity_value']));
        case 'activity_label':
            return isset($payload['activity_label']) ? (string) $payload['activity_label'] : '';
        case 'summary_label':
            return isset($payload['summary_label']) ? (string) $payload['summary_label'] : '';
        case 'summary_value':
            if (!isset($payload['summary_value']) || null === $payload['summary_value']) {
                return '';
            }

            return adanos_rsi_format_numeric_value($payload['summary_value'], adanos_rsi_numeric_decimals($payload['summary_value']));
        case 'explanation':
            return isset($payload['explanation']) ? (string) $payload['explanation'] : '';
        default:
            return isset($payload[$field]) && is_scalar($payload[$field]) ? (string) $payload[$field] : '';
    }
}

function adanos_rsi_join_text_list($items) {
    $items = array_values(array_filter(array_map('strval', (array) $items)));
    $count = count($items);

    if (0 === $count) {
        return '';
    }

    if (1 === $count) {
        return $items[0];
    }

    if (2 === $count) {
        return $items[0] . ' and ' . $items[1];
    }

    $last = array_pop($items);
    return implode(', ', $items) . ', and ' . $last;
}

function adanos_rsi_build_stock_summary($payload, $format) {
    if ('explanation' === $format && !empty($payload['explanation'])) {
        return (string) $payload['explanation'];
    }

    $ticker = adanos_rsi_format_stock_metric($payload, 'ticker');
    $source_label = adanos_rsi_format_stock_metric($payload, 'source_label');
    $buzz = adanos_rsi_format_stock_metric($payload, 'buzz_score');

    if ('' === $buzz) {
        return sprintf(
            /* translators: 1: source label, 2: ticker */
            __('There is no recent %1$s activity for %2$s.', 'adanos-market-sentiment-widgets'),
            $source_label,
            $ticker
        );
    }

    $activity = adanos_rsi_format_stock_metric($payload, 'activity_value') . ' ' . strtolower(adanos_rsi_format_stock_metric($payload, 'activity_label'));
    $trend = strtolower(adanos_rsi_format_stock_metric($payload, 'trend'));
    $bullish = adanos_rsi_format_stock_metric($payload, 'bullish_pct');
    $bearish = adanos_rsi_format_stock_metric($payload, 'bearish_pct');

    // Without a rated mention the API reports activity but no sentiment.
    $sentiment = '' === $bullish || '' === $bearish
        ? __('no rated sentiment', 'adanos-market-sentiment-widgets')
        : sprintf(
            /* translators: 1: bullish percentage, 2: bearish percentage */
            __('%1$s bullish against %2$s bearish', 'adanos-market-sentiment-widgets'),
            $bullish,
            $bearish
        );

    if ('brief' === $format) {
        return sprintf(
            /* translators: 1: buzz, 2: sentiment, 3: activity with its label, 4: trend */
            __('%1$s buzz, %2$s, %3$s, %4$s trend.', 'adanos-market-sentiment-widgets'),
            $buzz,
            $sentiment,
            $activity,
            $trend
        );
    }

    return sprintf(
        /* translators: 1: ticker, 2: buzz, 3: source label, 4: activity with its label, 5: sentiment, 6: trend */
        __('%1$s has a buzz score of %2$s on %3$s with %4$s: %5$s, and a %6$s trend.', 'adanos-market-sentiment-widgets'),
        $ticker,
        $buzz,
        $source_label,
        $activity,
        $sentiment,
        $trend
    );
}

function adanos_rsi_build_trending_text($payload, $format) {
    $rows = !empty($payload['rows']) && is_array($payload['rows']) ? $payload['rows'] : array();
    if (empty($rows)) {
        return '';
    }

    $source_label = isset($payload['source_label']) ? (string) $payload['source_label'] : __('This source', 'adanos-market-sentiment-widgets');
    $tickers = array();
    $detailed = array();

    foreach ($rows as $row) {
        if (empty($row['ticker'])) {
            continue;
        }

        $tickers[] = (string) $row['ticker'];
        $detailed[] = sprintf(
            /* translators: 1: ticker, 2: buzz */
            __('%1$s (%2$s buzz)', 'adanos-market-sentiment-widgets'),
            $row['ticker'],
            adanos_rsi_format_numeric_value(isset($row['buzz_score']) ? $row['buzz_score'] : 0, 1)
        );
    }

    if (empty($tickers)) {
        return '';
    }

    if ('list' === $format) {
        return implode(', ', $tickers);
    }

    if ('detailed' === $format) {
        return implode(', ', $detailed);
    }

    return sprintf(
        /* translators: 1: source label, 2: ticker list */
        __('%1$s is currently led by %2$s.', 'adanos-market-sentiment-widgets'),
        $source_label,
        adanos_rsi_join_text_list($tickers)
    );
}

function adanos_rsi_rest_response($payload) {
    if (!is_wp_error($payload)) {
        return rest_ensure_response($payload);
    }

    $statuses = array(
        'adanos_unsigned' => 403,
        'adanos_not_covered' => 404,
    );
    $code = $payload->get_error_code();

    return new WP_REST_Response(
        array('message' => $payload->get_error_message()),
        isset($statuses[$code]) ? $statuses[$code] : 503
    );
}

/**
 * Signature of one widget request. Only widgets that this site rendered carry it, so visitors
 * cannot spend the API quota on symbols or periods of their choice.
 */
function adanos_rsi_signature($params) {
    ksort($params);

    return substr(wp_hash('adanos_rsi|' . wp_json_encode(array_map('strval', $params)), 'nonce'), 0, 20);
}

/**
 * Cleans the parameters of one route. The renderer signs them and the REST route checks them,
 * so both must come from here.
 */
function adanos_rsi_request_params($route, $raw) {
    $raw = wp_parse_args($raw, array('source' => '', 'days' => 7, 'ticker' => '', 'symbols' => '', 'limit' => 10, 'show_explanation' => 'true'));
    $params = array(
        'route' => $route,
        'source' => adanos_rsi_sanitize_source($raw['source']),
        'days' => adanos_rsi_sanitize_period($raw['days']),
    );

    if ('stock-sentiment' === $route) {
        $params['ticker'] = adanos_rsi_sanitize_symbol($raw['ticker']);
        $params['show_explanation'] = adanos_rsi_sanitize_bool($raw['show_explanation'], true) ? 'true' : 'false';
    } elseif ('compare' === $route) {
        $params['symbols'] = implode(',', adanos_rsi_sanitize_symbols($raw['symbols']));
    } elseif ('trending' === $route) {
        $params['limit'] = adanos_rsi_sanitize_limit($raw['limit'], 5, 20, 10);
    }

    return $params;
}

function adanos_rsi_rest_handle(WP_REST_Request $request) {
    $route = substr($request->get_route(), strlen('/adanos-rsi/v1/'));
    $raw = array();
    foreach (array('source', 'days', 'ticker', 'symbols', 'limit', 'show_explanation') as $name) {
        if (is_scalar($request->get_param($name))) {
            $raw[$name] = (string) $request->get_param($name);
        }
    }

    $params = adanos_rsi_request_params($route, $raw);
    $signature = $request->get_param('sig');

    // Pages cached before 0.8.0 carry no signature. They still get what is already cached.
    adanos_rsi_cache_only(!is_string($signature) || !hash_equals(adanos_rsi_signature($params), $signature));

    switch ($route) {
        case 'stock-sentiment':
            $payload = adanos_rsi_get_stock_widget_payload($params['source'], $params['ticker'], $params['days'], 'true' === $params['show_explanation']);
            break;
        case 'compare':
            $payload = adanos_rsi_get_compare_widget_payload($params['source'], explode(',', $params['symbols']), $params['days']);
            break;
        case 'market':
            $payload = adanos_rsi_get_market_widget_payload($params['source'], $params['days']);
            break;
        default:
            $payload = adanos_rsi_get_trending_widget_payload($params['source'], $params['days'], $params['limit']);
    }

    adanos_rsi_cache_only(false);

    return adanos_rsi_rest_response($payload);
}

function adanos_rsi_register_rest_routes() {
    foreach (array('stock-sentiment', 'trending', 'market', 'compare') as $route) {
        register_rest_route(
            'adanos-rsi/v1',
            '/' . $route,
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => 'adanos_rsi_rest_handle',
                'permission_callback' => '__return_true',
            )
        );
    }
}

add_action('rest_api_init', 'adanos_rsi_register_rest_routes');

/**
 * Texts of the widget script, so translations from WordPress.org reach the widgets too.
 */
function adanos_rsi_widget_text() {
    return array(
        'loading' => __('Loading sentiment data…', 'adanos-market-sentiment-widgets'),
        'failed' => __('Sentiment data is not available right now.', 'adanos-market-sentiment-widgets'),
        'empty' => __('No recent activity.', 'adanos-market-sentiment-widgets'),
        'topMovers' => __('Top movers', 'adanos-market-sentiment-widgets'),
        'compare' => __('Sentiment comparison', 'adanos-market-sentiment-widgets'),
        'market' => __('Market mood', 'adanos-market-sentiment-widgets'),
        'drivers' => __('Most discussed', 'adanos-market-sentiment-widgets'),
        'buzz' => __('Buzz', 'adanos-market-sentiment-widgets'),
        'buzzScore' => __('Buzz score', 'adanos-market-sentiment-widgets'),
        'sentiment' => __('Sentiment', 'adanos-market-sentiment-widgets'),
        'trend' => __('Trend', 'adanos-market-sentiment-widgets'),
        'asset' => __('Asset', 'adanos-market-sentiment-widgets'),
        'summary' => __('Trend summary', 'adanos-market-sentiment-widgets'),
        'buzzHistory' => __('Buzz per day', 'adanos-market-sentiment-widgets'),
        /* translators: 1: bullish percentage, 2: bearish percentage */
        'split' => __('%1$s%% bullish, %2$s%% bearish', 'adanos-market-sentiment-widgets'),
        'bullish' => adanos_rsi_label('bullish'),
        'bearish' => adanos_rsi_label('bearish'),
        'neutral' => adanos_rsi_label('neutral'),
        'rising' => adanos_rsi_label('rising'),
        'falling' => adanos_rsi_label('falling'),
        'stable' => adanos_rsi_label('stable'),
    );
}

function adanos_rsi_register_assets() {
    wp_register_script(
        'adanos-rsi-widgets',
        plugins_url('assets/widgets.js', __FILE__),
        array(),
        ADANOS_RSI_VERSION,
        true
    );

    wp_localize_script(
        'adanos-rsi-widgets',
        'adanosRsiConfig',
        array(
            'restBase' => esc_url_raw(rest_url('adanos-rsi/v1/')),
            'locale' => str_replace('_', '-', get_locale()),
            'text' => adanos_rsi_widget_text(),
        )
    );

    wp_register_style(
        'adanos-rsi-styles',
        plugins_url('assets/style.css', __FILE__),
        array(),
        ADANOS_RSI_VERSION
    );
}

add_action('init', 'adanos_rsi_register_assets');

function adanos_rsi_enqueue_assets() {
    wp_enqueue_script('adanos-rsi-widgets');
    wp_enqueue_style('adanos-rsi-styles');
}

function adanos_rsi_render_error($message) {
    adanos_rsi_enqueue_assets();

    return '<div class="adanos-rsi-widget-error"><p>' . esc_html($message) . '</p></div>';
}

/**
 * @param string $tag_name Custom element.
 * @param string $route    REST route that feeds it.
 * @param array  $raw      Request parameters as written by the author.
 * @param array  $display  Attributes that only change the look.
 */
function adanos_rsi_render_widget($tag_name, $route, $raw, $display, $width) {
    adanos_rsi_enqueue_assets();

    $params = adanos_rsi_request_params($route, $raw);
    $attributes = array_merge($params, $display, array('sig' => adanos_rsi_signature($params)));
    unset($attributes['route']);

    $parts = array();
    foreach ($attributes as $name => $value) {
        $parts[] = sprintf('%s="%s"', esc_attr(str_replace('_', '-', $name)), esc_attr($value));
    }

    $options = adanos_rsi_get_options();
    $attribution = empty($options['show_attribution']) ? '' : sprintf(
        '<p class="adanos-rsi-attribution"><a href="https://adanos.com/" target="_blank" rel="nofollow noopener">%s</a></p>',
        esc_html__('Market sentiment by Adanos', 'adanos-market-sentiment-widgets')
    );

    return sprintf(
        '<div class="adanos-rsi-widget-wrapper" style="width:%1$s;"><%2$s %3$s></%2$s>%4$s</div>',
        esc_attr(adanos_rsi_sanitize_dimension($width)),
        $tag_name,
        implode(' ', $parts),
        $attribution
    );
}

/**
 * Text shortcodes sit inside sentences, so readers see nothing on an error. Authors see the reason.
 */
function adanos_rsi_text_error($message) {
    return current_user_can('edit_posts') ? '[' . esc_html($message) . ']' : '';
}

function adanos_rsi_shortcode_stock_sentiment($atts) {
    $atts = shortcode_atts(
        array(
            'symbol' => '',
            'ticker' => '',
            'source' => 'reddit',
            'theme' => 'light',
            'width' => '100%',
            'show_explanation' => 'true',
            'days' => 7,
        ),
        $atts,
        'adanos'
    );

    $symbol = adanos_rsi_sanitize_symbol(!empty($atts['symbol']) ? $atts['symbol'] : $atts['ticker']);

    if ('' === $symbol) {
        return adanos_rsi_render_error(__('Please provide a stock ticker or crypto symbol via symbol="AAPL" or symbol="BTC".', 'adanos-market-sentiment-widgets'));
    }

    return adanos_rsi_render_widget(
        'adanos-stock-sentiment',
        'stock-sentiment',
        array(
            'ticker' => $symbol,
            'source' => $atts['source'],
            'show_explanation' => $atts['show_explanation'],
            'days' => $atts['days'],
        ),
        array('theme' => adanos_rsi_sanitize_theme($atts['theme'])),
        $atts['width']
    );
}

function adanos_rsi_shortcode_ticker_tape($atts) {
    $atts = shortcode_atts(
        array(
            'source' => 'reddit',
            'theme' => 'light',
            'width' => '100%',
            'limit' => 10,
            'days' => 7,
            'speed' => 'normal',
        ),
        $atts,
        'adanos_ticker_tape'
    );

    return adanos_rsi_render_widget(
        'adanos-ticker-tape',
        'trending',
        $atts,
        array(
            'theme' => adanos_rsi_sanitize_theme($atts['theme']),
            'speed' => adanos_rsi_sanitize_speed($atts['speed']),
        ),
        $atts['width']
    );
}

function adanos_rsi_shortcode_top_movers($atts) {
    $atts = shortcode_atts(
        array(
            'source' => 'reddit',
            'theme' => 'light',
            'width' => '100%',
            'limit' => 10,
            'period' => 7,
            'show_logos' => 'true',
        ),
        $atts,
        'adanos_top_movers'
    );
    $atts['days'] = $atts['period'];

    return adanos_rsi_render_widget(
        'adanos-top-movers',
        'trending',
        $atts,
        array(
            'theme' => adanos_rsi_sanitize_theme($atts['theme']),
            'show-logos' => adanos_rsi_sanitize_bool($atts['show_logos']) ? 'true' : 'false',
        ),
        $atts['width']
    );
}

function adanos_rsi_shortcode_market($atts) {
    $atts = shortcode_atts(
        array(
            'source' => 'reddit',
            'theme' => 'light',
            'width' => '100%',
            'days' => 7,
            'show_drivers' => 'true',
        ),
        $atts,
        'adanos_market'
    );

    return adanos_rsi_render_widget(
        'adanos-market-mood',
        'market',
        $atts,
        array(
            'theme' => adanos_rsi_sanitize_theme($atts['theme']),
            'show-drivers' => adanos_rsi_sanitize_bool($atts['show_drivers']) ? 'true' : 'false',
        ),
        $atts['width']
    );
}

function adanos_rsi_shortcode_compare($atts) {
    $atts = shortcode_atts(
        array(
            'symbols' => '',
            'source' => 'reddit',
            'theme' => 'light',
            'width' => '100%',
            'days' => 7,
        ),
        $atts,
        'adanos_compare'
    );

    if (count(adanos_rsi_sanitize_symbols($atts['symbols'])) < 2) {
        return adanos_rsi_render_error(__('Please provide at least two symbols via symbols="NVDA,AMD".', 'adanos-market-sentiment-widgets'));
    }

    return adanos_rsi_render_widget(
        'adanos-compare',
        'compare',
        $atts,
        array('theme' => adanos_rsi_sanitize_theme($atts['theme'])),
        $atts['width']
    );
}

function adanos_rsi_shortcode_value($atts) {
    $atts = shortcode_atts(
        array(
            'symbol' => '',
            'ticker' => '',
            'source' => 'reddit',
            'field' => 'buzz',
            'days' => 7,
            'show_explanation' => 'false',
            'prefix' => '',
            'suffix' => '',
        ),
        $atts,
        'adanos_value'
    );

    $symbol = adanos_rsi_sanitize_symbol(!empty($atts['symbol']) ? $atts['symbol'] : $atts['ticker']);

    if ('' === $symbol) {
        return adanos_rsi_text_error(__('Please provide a stock ticker or crypto symbol.', 'adanos-market-sentiment-widgets'));
    }

    $payload = adanos_rsi_get_stock_widget_payload(
        adanos_rsi_sanitize_source($atts['source']),
        $symbol,
        adanos_rsi_sanitize_period($atts['days']),
        adanos_rsi_sanitize_bool($atts['show_explanation'], false)
    );

    if (is_wp_error($payload)) {
        return adanos_rsi_text_error($payload->get_error_message());
    }

    if ('explanation' === sanitize_key($atts['field']) && '' === $payload['explanation']) {
        $payload['explanation'] = adanos_rsi_build_explanation($payload['source'], $payload, adanos_rsi_source_specs()[$payload['source']]);
    }

    $value = adanos_rsi_format_stock_metric($payload, $atts['field']);
    if ('' === $value) {
        return '';
    }

    return esc_html((string) $atts['prefix'] . $value . (string) $atts['suffix']);
}

function adanos_rsi_shortcode_summary($atts) {
    $atts = shortcode_atts(
        array(
            'symbol' => '',
            'ticker' => '',
            'source' => 'reddit',
            'days' => 7,
            'format' => 'sentence',
            'show_explanation' => 'true',
        ),
        $atts,
        'adanos_summary'
    );

    $symbol = adanos_rsi_sanitize_symbol(!empty($atts['symbol']) ? $atts['symbol'] : $atts['ticker']);

    if ('' === $symbol) {
        return adanos_rsi_text_error(__('Please provide a stock ticker or crypto symbol.', 'adanos-market-sentiment-widgets'));
    }

    $format = sanitize_key($atts['format']);
    if (!in_array($format, array('sentence', 'brief', 'explanation'), true)) {
        $format = 'sentence';
    }

    $payload = adanos_rsi_get_stock_widget_payload(
        adanos_rsi_sanitize_source($atts['source']),
        $symbol,
        adanos_rsi_sanitize_period($atts['days']),
        'explanation' === $format
    );

    if (is_wp_error($payload)) {
        return adanos_rsi_text_error($payload->get_error_message());
    }

    return esc_html(adanos_rsi_build_stock_summary($payload, $format));
}

function adanos_rsi_shortcode_trending_text($atts) {
    $atts = shortcode_atts(
        array(
            'source' => 'reddit',
            'days' => 7,
            'period' => '',
            'limit' => 3,
            'format' => 'sentence',
        ),
        $atts,
        'adanos_trending_text'
    );

    $days = '' !== (string) $atts['period']
        ? adanos_rsi_sanitize_period($atts['period'])
        : adanos_rsi_sanitize_period($atts['days']);

    $format = sanitize_key($atts['format']);
    if (!in_array($format, array('sentence', 'list', 'detailed'), true)) {
        $format = 'sentence';
    }

    $payload = adanos_rsi_get_trending_widget_payload(
        adanos_rsi_sanitize_source($atts['source']),
        $days,
        adanos_rsi_sanitize_limit($atts['limit'], 1, 10, 3)
    );

    if (is_wp_error($payload)) {
        return adanos_rsi_text_error($payload->get_error_message());
    }

    return esc_html(adanos_rsi_build_trending_text($payload, $format));
}

function adanos_rsi_register_shortcodes() {
    add_shortcode('adanos', 'adanos_rsi_shortcode_stock_sentiment');
    add_shortcode('adanos_ticker_tape', 'adanos_rsi_shortcode_ticker_tape');
    add_shortcode('adanos_top_movers', 'adanos_rsi_shortcode_top_movers');
    add_shortcode('adanos_market', 'adanos_rsi_shortcode_market');
    add_shortcode('adanos_compare', 'adanos_rsi_shortcode_compare');
    add_shortcode('adanos_value', 'adanos_rsi_shortcode_value');
    add_shortcode('adanos_summary', 'adanos_rsi_shortcode_summary');
    add_shortcode('adanos_trending_text', 'adanos_rsi_shortcode_trending_text');
}

add_action('init', 'adanos_rsi_register_shortcodes');
