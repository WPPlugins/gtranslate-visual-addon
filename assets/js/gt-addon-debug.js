/* global gtAddonDebug */

(function () {
    'use strict';

    var _gtDebugAjax = gtAddonDebug.ajaxUrl;
    var _gtDebugNonce = gtAddonDebug.nonce;
    var _i18n = gtAddonDebug.i18n;
    var _gtAutoRefreshTimer = null;

    window.gtDebugToggle = function (enable) {
        fetch(_gtDebugAjax, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'gt_addon_debug_toggle',
                nonce: _gtDebugNonce,
                enable: enable ? '1' : '0',
            }),
        })
            .then(function (r) { return r.json(); })
            .then(function () { location.reload(); });
    };

    window.gtDebugClear = function () {
        if (!confirm(_i18n.confirm_clear)) {
            return;
        }
        fetch(_gtDebugAjax, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'gt_addon_debug_clear',
                nonce: _gtDebugNonce,
            }),
        }).then(function () { window.gtDebugRefresh(); });
    };

    window.gtDebugRefresh = function () {
        fetch(_gtDebugAjax, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'gt_addon_debug_read',
                nonce: _gtDebugNonce,
            }),
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var el = document.getElementById('gt-log-output');
                if (!el) {
                    return;
                }
                var log = (data.data && data.data.log) ? data.data.log : '';
                if (!log) {
                    el.innerHTML = '<div class="gt-debug-empty">' + _i18n.no_entries + '<span class="gt-cursor">█</span></div>';
                } else {
                    el.textContent = '';
                    log.split('\n').forEach(function (line) {
                        if (!line) {
                            return;
                        }
                        var span = document.createElement('span');
                        if (line.includes('[ERROR]')) { span.className = 'gt-log-error'; }
                        else if (line.includes('[WARN]')) { span.className = 'gt-log-warn'; }
                        else if (line.includes('[OK]')) { span.className = 'gt-log-success'; }
                        else if (line.includes('[DEBUG]')) { span.className = 'gt-log-debug'; }
                        else { span.className = 'gt-log-info'; }
                        span.textContent = line + '\n';
                        el.appendChild(span);
                    });
                    el.scrollTop = el.scrollHeight;
                }
            });
    };

    window.gtAutoRefreshToggle = function (on) {
        if (_gtAutoRefreshTimer) {
            clearInterval(_gtAutoRefreshTimer);
            _gtAutoRefreshTimer = null;
        }
        if (on) {
            _gtAutoRefreshTimer = setInterval(window.gtDebugRefresh, 3000);
        }
    };

    // Scroll to bottom on load.
    (function () {
        var el = document.getElementById('gt-log-output');
        if (el) {
            el.scrollTop = el.scrollHeight;
        }
    })();

}());
