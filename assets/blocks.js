(function (blocks, blockEditor, components, element, i18n, serverSideRender) {
    'use strict';

    var el = element.createElement;
    var __ = i18n.__;
    var ServerSideRender = serverSideRender.ServerSideRender || serverSideRender.default || serverSideRender;

    function options(pairs) {
        return pairs.map(function (pair) {
            return { value: pair[0], label: pair[1] };
        });
    }

    var CONTROLS = {
        symbol: { type: 'text', label: __('Ticker or crypto symbol', 'adanos-market-sentiment-widgets') },
        symbols: {
            type: 'text',
            label: __('Symbols, comma-separated', 'adanos-market-sentiment-widgets'),
            help: __('2 to 10 symbols, for example NVDA,AMD. Use BTC,ETH with Reddit Crypto.', 'adanos-market-sentiment-widgets')
        },
        source: {
            type: 'select',
            label: __('Source', 'adanos-market-sentiment-widgets'),
            options: options([['reddit', 'Reddit'], ['x', 'X.com'], ['news', 'News'], ['polymarket', 'Polymarket'], ['crypto', 'Reddit Crypto']])
        },
        days: { type: 'range', label: __('Days', 'adanos-market-sentiment-widgets'), min: 1, max: 30 },
        period: { type: 'range', label: __('Days', 'adanos-market-sentiment-widgets'), min: 1, max: 30 },
        limit: { type: 'range', label: __('Number of assets', 'adanos-market-sentiment-widgets'), min: 5, max: 20 },
        speed: {
            type: 'select',
            label: __('Speed', 'adanos-market-sentiment-widgets'),
            options: options([
                ['slow', __('Slow', 'adanos-market-sentiment-widgets')],
                ['normal', __('Normal', 'adanos-market-sentiment-widgets')],
                ['fast', __('Fast', 'adanos-market-sentiment-widgets')]
            ])
        },
        theme: {
            type: 'select',
            label: __('Theme', 'adanos-market-sentiment-widgets'),
            options: options([
                ['light', __('Light', 'adanos-market-sentiment-widgets')],
                ['dark', __('Dark', 'adanos-market-sentiment-widgets')],
                ['auto', __('Follow the visitor’s device', 'adanos-market-sentiment-widgets')]
            ])
        },
        show_explanation: { type: 'toggle', label: __('Show trend summary', 'adanos-market-sentiment-widgets') },
        show_logos: { type: 'toggle', label: __('Show company initials', 'adanos-market-sentiment-widgets') },
        show_drivers: { type: 'toggle', label: __('Show most discussed assets', 'adanos-market-sentiment-widgets') }
    };

    // Commits on blur or Enter, so typing a ticker does not request every prefix of it.
    function CommitText(props) {
        var state = element.useState(props.value);
        element.useEffect(function () { state[1](props.value); }, [props.value]);

        return el(components.TextControl, {
            label: props.label,
            help: props.help,
            value: state[0],
            onChange: state[1],
            onBlur: function () { props.onChange(state[0]); },
            onKeyDown: function (event) { if (event.key === 'Enter') { props.onChange(state[0]); } },
            __next40pxDefaultSize: true,
            __nextHasNoMarginBottom: true
        });
    }

    function CommitRange(props) {
        var state = element.useState(props.value);
        var timer = element.useRef();
        element.useEffect(function () { state[1](props.value); }, [props.value]);

        return el(components.RangeControl, Object.assign({}, props, {
            value: state[0],
            onChange: function (value) {
                state[1](value);
                clearTimeout(timer.current);
                timer.current = setTimeout(function () { props.onChange(value); }, 600);
            },
            __next40pxDefaultSize: true,
            __nextHasNoMarginBottom: true
        }));
    }

    function control(name, attributes, setAttributes) {
        var config = CONTROLS[name];
        var props = {
            key: name,
            label: config.label,
            help: config.help,
            __next40pxDefaultSize: true,
            __nextHasNoMarginBottom: true,
            onChange: function (value) {
                var change = {};
                change[name] = value;
                setAttributes(change);
            }
        };

        if (config.type === 'toggle') {
            delete props.__next40pxDefaultSize;
            return el(components.ToggleControl, Object.assign(props, { checked: attributes[name] }));
        }
        props.value = attributes[name];
        if (config.type === 'select') {
            return el(components.SelectControl, Object.assign(props, { options: config.options }));
        }
        if (config.type === 'range') {
            return el(CommitRange, Object.assign(props, { min: config.min, max: config.max }));
        }
        return el(CommitText, props);
    }

    ['stock-card', 'top-movers', 'ticker-tape', 'market-mood', 'compare'].forEach(function (slug) {
        var name = 'adanos/' + slug;

        blocks.registerBlockType(name, {
            edit: function (props) {
                var fields = Object.keys(CONTROLS).filter(function (field) {
                    return Object.prototype.hasOwnProperty.call(props.attributes, field);
                });

                return el(
                    'div',
                    blockEditor.useBlockProps(),
                    el(
                        blockEditor.InspectorControls,
                        null,
                        el(
                            components.PanelBody,
                            { title: __('Widget', 'adanos-market-sentiment-widgets') },
                            fields.map(function (field) {
                                return control(field, props.attributes, props.setAttributes);
                            })
                        )
                    ),
                    el(components.Disabled, null, el(ServerSideRender, { block: name, attributes: props.attributes }))
                );
            },
            save: function () {
                return null;
            }
        });
    });
})(window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender);
