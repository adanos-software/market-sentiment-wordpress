(function () {
    'use strict';

    if (window.__adanosWidgetsLoaded) {
        return;
    }
    window.__adanosWidgetsLoaded = true;

    var CONFIG = window.adanosRsiConfig || {};
    var REST_BASE = CONFIG.restBase || '/wp-json/adanos-rsi/v1/';
    var TEXT = CONFIG.text || {};
    var CACHE_TTL = 5 * 60 * 1000;
    var memoryCache = new Map();

    function cacheGet(key) {
        var entry = memoryCache.get(key);
        if (!entry) {
            return null;
        }
        if (Date.now() - entry.ts > CACHE_TTL) {
            memoryCache.delete(key);
            return null;
        }
        return entry.data;
    }

    function cacheSet(key, data) {
        memoryCache.set(key, { ts: Date.now(), data: data });
    }

    function escapeHtml(value) {
        if (value == null) {
            return '';
        }
        var div = document.createElement('div');
        div.textContent = String(value);
        return div.innerHTML;
    }

    function number(value, fractionDigits) {
        if (typeof value !== 'number' || !isFinite(value)) {
            return '—';
        }
        var options = { minimumFractionDigits: fractionDigits, maximumFractionDigits: fractionDigits };
        try {
            return value.toLocaleString(CONFIG.locale || 'en-US', options);
        } catch (error) {
            return value.toLocaleString('en-US', options);
        }
    }

    function text(key) {
        return escapeHtml(TEXT[key] || key);
    }

    function trendHtml(trend) {
        var symbols = { rising: ['↑', 'up'], falling: ['↓', 'down'], stable: ['→', 'flat'] };
        var info = symbols[trend];
        return info ? '<span class="' + info[1] + '">' + info[0] + ' ' + text(trend) + '</span>' : '—';
    }

    function sentimentClass(sentiment) {
        return { bullish: 'positive', bearish: 'negative' }[sentiment] || 'neutral';
    }

    // Bearish share from the left, bullish share from the right, the neutral rest in between.
    function splitBar(row) {
        if (typeof row.bullish_pct !== 'number' || typeof row.bearish_pct !== 'number') {
            return '';
        }
        return '<span class="split" aria-hidden="true"><i class="neg" style="width:' + row.bearish_pct + '%"></i><i class="pos" style="width:' + row.bullish_pct + '%"></i></span>';
    }

    function splitText(row) {
        if (typeof row.bullish_pct !== 'number' || typeof row.bearish_pct !== 'number') {
            return '';
        }
        return text('split')
            .replace('%1$s', number(row.bullish_pct, 0))
            .replace('%2$s', number(row.bearish_pct, 0))
            .replace(/%%/g, '%');
    }

    function sentimentHtml(row) {
        return row.sentiment
            ? '<span class="' + sentimentClass(row.sentiment) + '">' + text(row.sentiment) + '</span>'
            : '—';
    }

    function companyInitials(name) {
        if (!name || typeof name !== 'string') {
            return '';
        }

        var cleaned = name.trim().replace(/[^\p{L}\p{N}\s]/gu, ' ');
        if (!cleaned) {
            return '';
        }

        var parts = cleaned.split(/\s+/).filter(Boolean);
        if (!parts.length) {
            return '';
        }

        return parts.slice(0, 2).map(function (part) {
            return part.charAt(0).toUpperCase();
        }).join('');
    }

    function sparkline(values, width, height) {
        if (!Array.isArray(values) || values.length < 2) {
            return '';
        }

        var points = values.filter(function (value) {
            return typeof value === 'number' && isFinite(value);
        });
        if (points.length < 2) {
            return '';
        }

        var min = Math.min.apply(null, points);
        var max = Math.max.apply(null, points);
        var range = max - min || 1;
        var step = width / (points.length - 1);
        var line = points.map(function (value, index) {
            var x = index * step;
            var y = height - ((value - min) / range) * height;
            return x.toFixed(1) + ',' + y.toFixed(1);
        });

        var area = 'M0,' + height + ' L' + line.join(' L') + ' L' + width + ',' + height + ' Z';

        return '<svg class="line" width="' + width + '" height="' + height + '" viewBox="0 0 ' + width + ' ' + height + '" preserveAspectRatio="none" aria-hidden="true">' +
            '<path d="' + area + '" fill="currentColor" opacity=".12"></path>' +
            '<polyline points="' + line.join(' ') + '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"></polyline>' +
            '</svg>';
    }

    function buildRestUrl(path, params) {
        var base = new URL(REST_BASE, window.location.href);
        var route = base.searchParams.get('rest_route');

        if (route) {
            route = route.replace(/\/?$/, '/') + path;
            base.searchParams.set('rest_route', route);
        } else {
            var normalizedPath = base.pathname.replace(/\/?$/, '/') + path;
            base.pathname = normalizedPath;
        }

        Object.keys(params || {}).forEach(function (key) {
            if (params[key] !== undefined && params[key] !== null && params[key] !== '') {
                base.searchParams.set(key, params[key]);
            }
        });

        return base.toString();
    }

    function fetchJson(path, params) {
        var query = new URLSearchParams(params || {});
        var url = buildRestUrl(path, params || {});
        var key = path + '?' + query.toString();
        var cached = cacheGet(key);
        if (cached) {
            return Promise.resolve(cached);
        }

        return fetch(url, {
            method: 'GET',
            headers: { Accept: 'application/json' }
        }).then(function (response) {
            if (!response.ok) {
                return response.json().catch(function () {
                    return {};
                }).then(function (payload) {
                    throw new Error(payload.message || TEXT.failed);
                });
            }
            return response.json();
        }).then(function (data) {
            cacheSet(key, data);
            return data;
        });
    }

    function themeCss(theme) {
        var light = ':host{--bg:#ffffff;--bg-alt:#f8f7f4;--text:#1a1a1a;--muted:#666666;--border:#e8e8e8;--positive:#2e7d32;--negative:#c62828;}';
        var dark = ':host{--bg:#1a1a1a;--bg-alt:#222222;--text:#e0e0e0;--muted:#a3a3a3;--border:#3a3a3a;--positive:#4caf50;--negative:#ef5350;}';
        var colors = theme === 'dark' ? dark : light;
        if (theme === 'auto') {
            colors = light + '@media (prefers-color-scheme:dark){' + dark + '}';
        }
        return colors +
            ':host{display:block;font:400 16px/1.45 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;letter-spacing:normal;text-align:start;color:var(--text);}' +
            '*,*:before,*:after{box-sizing:border-box;}' +
            '.card{background:var(--bg);border:1px solid var(--border);border-radius:12px;overflow:hidden;}' +
            '.header{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;border-bottom:1px solid var(--border);gap:16px;}' +
            '.title{font-size:16px;font-weight:600;}.badge{font-size:12px;color:var(--muted);white-space:nowrap;}' +
            '.status{padding:28px 18px;text-align:center;font-size:13px;color:var(--muted);}' +
            '.num{font-variant-numeric:tabular-nums;}.muted{color:var(--muted);}' +
            '.line{color:#b9803f;}.positive,.up{color:var(--positive);}.negative,.down{color:var(--negative);}.neutral,.flat{color:var(--muted);}' +
            '.grid{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:var(--border);}' +
            '.cell{padding:14px 20px;background:var(--bg);}' +
            '.label{display:block;font-size:12px;color:var(--muted);margin-bottom:4px;}' +
            '.value{font-size:22px;font-weight:600;line-height:1.2;}' +
            '.sub{display:block;font-size:12px;color:var(--muted);margin-top:6px;}' +
            '.split{display:flex;justify-content:space-between;height:4px;background:var(--border);border-radius:99px;overflow:hidden;margin-top:8px;}' +
            '.split i{display:block;height:100%;}.split .pos{background:var(--positive);}.split .neg{background:var(--negative);}' +
            '.spark{padding:14px 20px;border-top:1px solid var(--border);}.spark svg{display:block;width:100%;}' +
            '.summary{padding:14px 20px;border-top:1px solid var(--border);background:var(--bg-alt);font-size:14px;line-height:1.6;}' +
            '@media (max-width:420px){.cell,.header,.spark,.summary{padding-left:14px;padding-right:14px;}.value{font-size:19px;}}';
    }

    var TABLE_CSS = '' +
        'table{width:100%;border-collapse:collapse;}.wrap{overflow-x:auto;}' +
        'th,td{padding:10px 14px;border:0;border-bottom:1px solid var(--border);font-size:13px;text-align:left;vertical-align:middle;}' +
        'th{font-size:12px;font-weight:500;color:var(--muted);white-space:nowrap;}tr:last-child td{border-bottom:0;}' +
        '.rank{width:30px;color:var(--muted);padding-right:0;}.ticker{font-weight:600;}.name{display:block;font-size:12px;color:var(--muted);}' +
        '.asset{display:flex;align-items:center;gap:10px;}.logo{flex:none;display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:7px;background:var(--bg-alt);border:1px solid var(--border);font-size:10px;color:var(--muted);}' +
        '.sent{min-width:110px;}.sent .split{max-width:110px;margin-top:5px;}.trend{white-space:nowrap;}.trend svg{display:block;}' +
        '@media (max-width:480px){.trend,.rank,.logo{display:none;}th,td{padding-left:12px;padding-right:6px;}.sent{min-width:76px;}}';

    // Rows of the top movers, the comparison and the drivers of the market mood.
    function assetTable(rows, activityLabel, options) {
        var body = rows.map(function (row, index) {
            var initials = options.logos ? companyInitials(row.company_name) : '';
            return '<tr>' +
                (options.rank ? '<td class="rank num">' + (index + 1) + '</td>' : '') +
                '<td><div class="asset">' + (initials ? '<span class="logo" aria-hidden="true">' + escapeHtml(initials) + '</span>' : '') +
                '<div><span class="ticker">' + escapeHtml(row.ticker) + '</span><span class="name">' + escapeHtml(row.company_name) + '</span></div></div></td>' +
                '<td class="num">' + number(row.buzz_score, 1) + '</td>' +
                '<td class="sent">' + sentimentHtml(row) + splitBar(row) + '</td>' +
                '<td class="num">' + number(row.activity_value, 0) + '</td>' +
                '<td class="trend">' + (sparkline(row.trend_history, 56, 20) || trendHtml(row.trend)) + '</td>' +
                '</tr>';
        }).join('');

        return '<div class="wrap"><table><thead><tr>' + (options.rank ? '<th class="rank">#</th>' : '') +
            '<th>' + text('asset') + '</th><th>' + text('buzz') + '</th><th>' + text('sentiment') + '</th><th>' + escapeHtml(activityLabel) + '</th><th class="trend">' + text('trend') + '</th>' +
            '</tr></thead><tbody>' + body + '</tbody></table></div>';
    }

    // Header, loading text and error text that every card widget shares.
    function cardRender(title) {
        return function () {
            renderShadowContent(
                this.shadowRoot,
                themeCss(this._attr('theme', 'light')) + TABLE_CSS,
                '<div class="card"><div class="header"><div class="title">' + text(title) + '</div><div class="badge" id="badge"></div></div>' +
                '<div id="body" aria-live="polite"><div class="status">' + text('loading') + '</div></div></div>'
            );
        };
    }

    function cardLoad(route, params, html) {
        return function () {
            var self = this;
            var query = { source: this._attr('source', 'reddit'), days: this._attr('days', '7'), sig: this._attr('sig', '') };
            params.forEach(function (name) {
                query[name] = self._attr(name.replace(/_/g, '-'), '');
            });

            fetchJson(route, query).then(function (data) {
                self.shadowRoot.getElementById('badge').textContent = data.source_label;
                self.shadowRoot.getElementById('body').innerHTML = html(data, self) || '<div class="status">' + text('empty') + '</div>';
            }).catch(function (error) {
                self.shadowRoot.getElementById('body').innerHTML = '<div class="status">' + escapeHtml(error.message || TEXT.failed) + '</div>';
            });
        };
    }

    function cell(label, value, extra) {
        return '<div class="cell"><span class="label">' + label + '</span><div class="value num">' + value + '</div>' + (extra || '') + '</div>';
    }

    function moodCells(data) {
        return cell(text('buzzScore'), number(data.buzz_score, 1)) +
            cell(text('sentiment'), sentimentHtml(data), splitBar(data) + '<span class="sub num">' + splitText(data) + '</span>') +
            cell(escapeHtml(data.activity_label), number(data.activity_value, 0)) +
            cell(text('trend'), trendHtml(data.trend));
    }

    function buzzHistory(data) {
        var spark = sparkline(data.trend_history, 360, 48);
        return spark
            ? '<div class="spark"><span class="label">' + text('buzzHistory') + '</span>' + spark + '</div>'
            : '';
    }

    function renderShadowContent(shadowRoot, css, html) {
        shadowRoot.innerHTML = html;

        var style = document.createElement('style');
        style.textContent = css;
        shadowRoot.prepend(style);
    }

    function createWidgetClass(observed, render, load) {
        function Widget() {
            return Reflect.construct(HTMLElement, [], Widget);
        }
        Widget.prototype = Object.create(HTMLElement.prototype);
        Widget.prototype.constructor = Widget;
        Widget.observedAttributes = observed;
        Widget.prototype.connectedCallback = function () {
            if (!this.shadowRoot) {
                this.attachShadow({ mode: 'open' });
            }
            this._render();
            this._load();
        };
        Widget.prototype.attributeChangedCallback = function () {
            if (!this.shadowRoot) {
                return;
            }
            this._render();
            this._load();
        };
        Widget.prototype._attr = function (name, fallback) {
            return this.getAttribute(name) || fallback;
        };
        Widget.prototype._render = render;
        Widget.prototype._load = load;
        return Widget;
    }

    var StockSentiment = createWidgetClass(
        ['ticker', 'source', 'theme', 'show-explanation', 'days'],
        function () {
            renderShadowContent(
                this.shadowRoot,
                themeCss(this._attr('theme', 'light')) + '.symbol{font-size:22px;font-weight:600;line-height:1.1;}.company{font-size:14px;margin-top:4px;color:var(--muted);}',
                '<div class="card"><div class="header"><div><div class="symbol" id="symbol">' + escapeHtml(this._attr('ticker', '')) + '</div><div class="company" id="company"></div></div><div class="badge" id="badge"></div></div>' +
                '<div id="body" aria-live="polite"><div class="status">' + text('loading') + '</div></div></div>'
            );
        },
        cardLoad('stock-sentiment', ['ticker', 'show_explanation'], function (data, self) {
            self.shadowRoot.getElementById('symbol').textContent = data.ticker;
            self.shadowRoot.getElementById('company').textContent = data.company_name;
            if (!data.found) {
                return '';
            }

            return '<div class="grid">' + moodCells(data) + '</div>' + buzzHistory(data) +
                (data.explanation ? '<div class="summary"><span class="label">' + text('summary') + '</span>' + escapeHtml(data.explanation) + '</div>' : '');
        })
    );

    var MarketMood = createWidgetClass(
        ['source', 'theme', 'days', 'show-drivers'],
        cardRender('market'),
        cardLoad('market', [], function (data, self) {
            if (data.buzz_score === null) {
                return '';
            }

            var drivers = self._attr('show-drivers', 'true') !== 'false' ? data.rows : [];
            return '<div class="grid">' + moodCells(data) + '</div>' + buzzHistory(data) +
                (drivers.length ? '<div class="summary"><span class="label">' + text('drivers') + '</span>' + drivers.map(function (row) {
                    return '<strong>' + escapeHtml(row.ticker) + '</strong> <span class="num muted">' + number(row.buzz_score, 1) + '</span>';
                }).join(' &nbsp; ') + '</div>' : '');
        })
    );

    var Compare = createWidgetClass(
        ['symbols', 'source', 'theme', 'days'],
        cardRender('compare'),
        cardLoad('compare', ['symbols'], function (data) {
            return data.rows.length ? assetTable(data.rows, data.activity_label, { logos: true }) : '';
        })
    );

    var TopMovers = createWidgetClass(
        ['source', 'theme', 'limit', 'days', 'show-logos'],
        cardRender('topMovers'),
        cardLoad('trending', ['limit'], function (data, self) {
            return data.rows.length
                ? assetTable(data.rows, data.activity_label, { rank: true, logos: self._attr('show-logos', 'true') !== 'false' })
                : '';
        })
    );

    var TickerTape = createWidgetClass(
        ['source', 'theme', 'limit', 'days', 'speed'],
        function () {
            var theme = this._attr('theme', 'light');
            renderShadowContent(
                this.shadowRoot,
                themeCss(theme) +
                '.tape{overflow:hidden;background:var(--bg);border:1px solid var(--border);border-radius:12px;height:52px;display:flex;align-items:center;}' +
                '.inner{display:flex;gap:28px;align-items:center;padding:0 18px;white-space:nowrap;width:max-content;}' +
                '.item{display:flex;gap:8px;align-items:center;font-size:13px;}' +
                '.sym{font-weight:600;}.buzz{color:var(--muted);}.dot{width:6px;height:6px;border-radius:999px;display:inline-block;}.dot.positive{background:var(--positive);}.dot.negative{background:var(--negative);}.dot.neutral{background:var(--muted);}' +
                '.sep{width:1px;height:18px;background:var(--border);}' +
                '@keyframes scroll{0%{transform:translateX(0);}100%{transform:translateX(-50%);}}' +
                '.tape:hover .inner{animation-play-state:paused;}@media (prefers-reduced-motion: reduce){.tape{overflow-x:auto;}.inner{animation:none !important;}}',
                '<div class="tape"><div class="inner status">' + text('loading') + '</div></div>'
            );
        },
        function () {
            var self = this;
            var speedMap = { slow: 42, normal: 26, fast: 16 };

            fetchJson('trending', {
                source: this._attr('source', 'reddit'),
                days: this._attr('days', '7'),
                limit: this._attr('limit', '10'),
                sig: this._attr('sig', '')
            }).then(function (data) {
                if (!data.rows || !data.rows.length) {
                    self.shadowRoot.querySelector('.inner').className = 'inner status';
                    self.shadowRoot.querySelector('.inner').textContent = TEXT.empty;
                    return;
                }

                var html = '';
                data.rows.forEach(function (row, index) {
                    var arrow = { rising: '↑', falling: '↓' }[row.trend] || '→';
                    html += '<div class="item">' +
                        '<span class="sym">' + escapeHtml(row.ticker) + '</span>' +
                        '<span class="buzz num">' + number(row.buzz_score, 1) + '</span>' +
                        '<span class="dot ' + sentimentClass(row.sentiment) + '" title="' + text(row.sentiment || 'neutral') + '"></span>' +
                        '<span class="' + ({ rising: 'up', falling: 'down' }[row.trend] || 'flat') + '">' + arrow + '</span>' +
                        '</div>';
                    if (index < data.rows.length - 1) {
                        html += '<div class="sep"></div>';
                    }
                });

                var inner = self.shadowRoot.querySelector('.inner');
                inner.className = 'inner';
                inner.innerHTML = html + html;
                inner.style.animation = 'scroll ' + (speedMap[self._attr('speed', 'normal')] || speedMap.normal) + 's linear infinite';
            }).catch(function (error) {
                var inner = self.shadowRoot.querySelector('.inner');
                inner.className = 'inner status';
                inner.textContent = error.message || TEXT.failed;
            });
        }
    );

    var widgets = {
        'adanos-stock-sentiment': StockSentiment,
        'adanos-ticker-tape': TickerTape,
        'adanos-top-movers': TopMovers,
        'adanos-market-mood': MarketMood,
        'adanos-compare': Compare
    };

    Object.keys(widgets).forEach(function (tag) {
        if (!customElements.get(tag)) {
            customElements.define(tag, widgets[tag]);
        }
    });
})();
