# Adanos Market Sentiment Widgets for WordPress

WordPress plugin by [Adanos](https://adanos.com/) that shows stock and crypto sentiment from Reddit, X, news and Polymarket. It has five widgets, as blocks and as shortcodes, and three text shortcodes.

- Plugin page: [wordpress.org/plugins/adanos-market-sentiment-widgets](https://wordpress.org/plugins/adanos-market-sentiment-widgets/)
- All options, examples and the disclosure of the external service: [readme.txt](./readme.txt)
- API key: [adanos.com/register](https://adanos.com/register), API docs: [adanos.com/docs](https://adanos.com/docs)
- [Terms](https://adanos.com/terms), [privacy policy](https://adanos.com/privacy)

## How it works

- The API key stays in the WordPress options. WordPress requests the API and caches the answers in transients.
- The browser loads the widgets from the site's own REST routes under `adanos-rsi/v1`. Each rendered widget carries a signature of its parameters. A request without a valid signature only gets what is already cached, so visitors cannot spend the API quota.
- A block renders through the shortcode with the same options.

## Repository contents

- `adanos-market-sentiment-widgets.php`: settings, API requests, REST routes and shortcodes
- `includes/blocks.php`, `blocks/`, `assets/blocks.js`: the blocks
- `assets/widgets.js`: the widgets as custom elements
- `wordpress-org-assets/`: icon, banners and screenshots of the plugin page
- `tests/`: `python3 -m pytest tests/ -q` checks the release metadata. `wp eval-file tests/wp-checks.php` checks the behavior inside a WordPress with an API key; it uses about 30 API requests.

Releases: [WORDPRESS_ORG_SUBMISSION.md](./WORDPRESS_ORG_SUBMISSION.md)
