=== Adanos Market Sentiment Widgets ===
Contributors: adanosorg
Tags: stocks, crypto, stock market, ticker, sentiment
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show what Reddit, X, the news and Polymarket say about a stock or crypto token. Blocks and shortcodes for finance sites.

== Description ==

Add live market sentiment to your articles, stock pages and newsletters. The data comes from the [Adanos Market Sentiment API](https://adanos.com/), which reads Reddit, X, financial news and Polymarket.

**Five widgets, as blocks and as shortcodes**

* **Stock Sentiment Card** `[adanos]`: buzz score, bullish and bearish share, trend and a short summary for one stock or token
* **Market Mood** `[adanos_market]`: the mood of a whole source and its most discussed assets
* **Sentiment Comparison** `[adanos_compare]`: up to 10 stocks or tokens side by side, such as NVDA against AMD
* **Top Movers Table** `[adanos_top_movers]`: the assets with the most buzz
* **Sentiment Ticker Tape** `[adanos_ticker_tape]`: a scrolling tape for a header or sidebar

**Three shortcodes for your sentences**

* `[adanos_value]`: one figure, such as the buzz score or the bullish share
* `[adanos_summary]`: one sentence about a stock or token
* `[adanos_trending_text]`: the trending assets as text

**Made for publishers**

* In the block editor, search for "Adanos". Every block has a live preview.
* Your API key stays on your server. Visitors never see it and cannot spend your request quota.
* The widget code runs from your own site, and answers are cached in WordPress.
* Light, dark or automatic theme.

**Sources:** `reddit` (stocks), `x`, `news`, `polymarket` and `crypto` (Reddit Crypto).

**Links:** [Get an API key](https://adanos.com/register) | [Plans and limits](https://adanos.com/pricing) | [API documentation](https://adanos.com/docs) | [Source code](https://github.com/adanos-software/market-sentiment-wordpress)

The widgets show public opinion and market activity. They are not investment advice.

== Installation ==

1. Install and activate **Adanos Market Sentiment Widgets**.
2. Create an API key at [adanos.com/register](https://adanos.com/register).
3. Paste the key under **Settings > Adanos Market Sentiment Widgets** and save.
4. Insert an Adanos block, or add a shortcode such as `[adanos symbol="AAPL" source="news"]`.

== Frequently Asked Questions ==

= Do I need an API key? =

Yes. You can create one at [adanos.com/register](https://adanos.com/register). The free plan is for non-commercial use and includes 250 requests a month. For a commercial site, see the [plans](https://adanos.com/pricing).

= How many requests does the plugin use? =

With the default cache of 24 hours, each widget with its own settings uses about one or two requests a day. The same widget on many pages counts once. The trend summary of the stock card needs one more request. A comparison needs one request for all its symbols.

= What does the buzz score mean? =

It measures attention from 0 to 100, not opinion. A stock can have a high buzz score and bearish sentiment.

= Why is a stock bullish with only 33% bullish mentions? =

Most mentions are neutral. The widgets therefore compare the bullish share with the bearish share: 33% bullish against 16% bearish leans bullish. A gap of up to 2 points counts as neutral.

= Which symbols can I use? =

Stock tickers such as `AAPL`, and crypto symbols such as `BTC` with `source="crypto"`. News and Polymarket also accept a country suffix, such as `SAP.DE`.

= Which options do the widgets have? =

* `[adanos]`: `symbol`, `source`, `days`, `show_explanation`, `theme`, `width`
* `[adanos_market]`: `source`, `days`, `show_drivers`, `theme`, `width`
* `[adanos_compare]`: `symbols`, `source`, `days`, `theme`, `width`
* `[adanos_top_movers]`: `source`, `limit` (5 to 20), `period`, `show_logos`, `theme`, `width`
* `[adanos_ticker_tape]`: `source`, `limit` (5 to 20), `days`, `speed` (`slow`, `normal`, `fast`), `theme`, `width`

`days` and `period` go from 1 to 30, the default is 7. `theme` is `light`, `dark` or `auto`.

= Which options do the text shortcodes have? =

* `[adanos_value]`: `symbol`, `source`, `field`, `days`, `prefix`, `suffix`
* `[adanos_summary]`: `symbol`, `source`, `days`, `format` (`sentence`, `brief`, `explanation`)
* `[adanos_trending_text]`: `source`, `days`, `limit` (1 to 10), `format` (`sentence`, `list`, `detailed`)

`field` is `buzz`, `bullish`, `bearish`, `sentiment`, `trend`, `mentions`, `trades`, `ticker`, `company`, `source_label`, `summary_value`, `summary_label` or `explanation`.

= Can you show some examples? =

`[adanos symbol="BTC" source="crypto"]`

`[adanos_market source="x" days="7"]`

`[adanos_compare symbols="NVDA,AMD,INTC" source="reddit"]`

`[adanos_top_movers source="news" limit="8"]`

`Buzz score: [adanos_value symbol="AAPL" source="news" field="buzz"]`

`Trending now: [adanos_trending_text source="reddit" limit="5" format="list"]`

== Screenshots ==

1. Stock sentiment card, ticker tape and comparison in an article.
2. Market mood and top movers.
3. The blocks in the block editor with a live preview.
4. Settings page with API key, cache tools and shortcode reference.

== External services ==

This plugin gets its data from the Adanos Market Sentiment API at `api.adanos.com`. Your WordPress server sends a request when a widget or shortcode is shown and its data is not in the cache.

It sends:

* the stock tickers or crypto symbols you entered
* the source, the date range and the number of results
* your Adanos API key
* the IP address of your server, as with every HTTPS request

It sends no data about your visitors.

The service is provided by Adanos Software GmbH: [website](https://adanos.com/), [terms of service](https://adanos.com/terms), [privacy policy](https://adanos.com/privacy).

== Privacy ==

The plugin stores your API key in the WordPress options table and the API answers in WordPress transients. It sets no cookies and does not track visitors. It adds a suggested text to the privacy policy guide of WordPress.

== Changelog ==

= 0.8.0 =

* Fixed: the settings page could not be saved with the default cache time, so a new API key was refused by the browser.
* Fixed: sentiment now compares the bullish with the bearish share. Before, stocks with mostly neutral mentions were shown as bearish.
* Fixed: the chart of the stock card ran backwards. It now ends with yesterday, because today is not complete yet.
* Fixed: assets without data no longer show 0%.
* New: five blocks with live preview for the block editor.
* New: `[adanos_market]` shows the mood of a whole source, `[adanos_compare]` compares up to 10 assets.
* New: `theme="auto"`, the fields `bearish` and `sentiment`, trend summaries for X, and an optional attribution link that is off by default.
* Changed: visitors can no longer spend your API quota by calling the plugin with other symbols.
* Changed: failed requests are remembered for a few minutes. The settings page shows the reason, visitors see a neutral message.
* Changed: ticker tape and top movers cover 7 days by default instead of today only.
* Changed: Polymarket cards show the number of traders instead of the liquidity.
* Changed: all links and API requests use adanos.com. WordPress 6.3 or newer is required.

= 0.7.0 =

* Added Reddit Crypto support with `source="crypto"` for cards, ticker tapes, top movers, and text shortcodes
* Updated proxy requests for the current Adanos Market Sentiment API source matrix and UTC `from`/`to` date windows
* Refreshed plugin copy and documentation for stock and crypto assets

= 0.6.2 =

* Switched key external-service URLs in the WordPress.org readme to explicit clickable links
* Simplified the readme FAQ formatting so WordPress.org renders the answer blocks cleanly

= 0.6.1 =

* Added suggested privacy-policy text for the external Adanos service
* Aligned the main plugin filename and upload package naming with the reserved slug

= 0.6.0 =

* Renamed the plugin to `Adanos Market Sentiment Widgets` and requested a new distinctive WordPress.org slug
* Moved settings-page CSS to an enqueued admin stylesheet instead of inline markup
* Updated contributor metadata for the current WordPress.org owner

= 0.5.5 =

* Refreshed the WordPress.org banner, icon, and screenshots with cleaner final assets
* Clarified the repository vs. WordPress.org SVN submission structure in the repo docs

= 0.5.4 =

* Raised the default cache TTL to 24 hours so daily refreshes fit the free 250 requests/month API plan better
* Expanded the cache setting guidance in the admin and readme

= 0.5.3 =

* Redesigned the WordPress settings page into a cleaner dashboard layout
* Grouped shortcodes into cards with clearer source, format, and option guidance
* Added a more compact FAQ and sidebar quick-start flow

= 0.5.2 =

* Renamed the plugin branding to `Adanos Market Sentiment Widgets`
* Kept Adanos as the publisher and external data provider in the readme and plugin metadata

= 0.5.1 =

* Expanded shortcode documentation in the settings page and readme
* Documented supported sources, formats, and field options more explicitly

= 0.5.0 =

* Added WordPress.org listing assets for banner, icon, and screenshots
* Added clear external-service and privacy disclosures to the readme
* Added a cache tools section and cache-clear button in the WordPress admin
* Indexed cached transient keys so cached Adanos responses can be cleared safely

= 0.4.2 =

* Replaced top movers ticker-prefix bubbles with cleaner company-initial badges
* Removed redundant ticker-derived labels like `GO` before `GOOGL`

= 0.4.1 =

* Expanded the WordPress settings page with a full FAQ and publishing guidance
* Added clearer admin explanations for widget vs text shortcode use cases

= 0.4.0 =

* Added `[adanos_value]` for inline buzz, bullish, activity, and trend values
* Added `[adanos_summary]` for sentence, brief, and explanation-based stock text
* Added `[adanos_trending_text]` for plain-text trending stock snippets
* Kept all text shortcodes on the same cached local WordPress proxy as the widgets

= 0.3.0 =

* Switched to self-hosted widget code inside the plugin
* Added a local WordPress REST proxy for Adanos data requests
* Cached widget responses via WordPress transients
* Restored a simple settings page for API key and cache TTL
* Added `[adanos]`, `[adanos_ticker_tape]`, and `[adanos_top_movers]` shortcodes

= 0.1.0 =

* Initial release

== Upgrade Notice ==

= 0.8.0 =
Fixes saving the API key and wrong bearish labels. Adds blocks, a market mood widget and a comparison widget.
