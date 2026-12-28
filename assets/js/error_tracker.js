/**
 * Rabbani AI Real-Time Frontend Error & Diagnostics Tracker
 * Captures uncaught runtime errors, unhandled promise rejections, and network failures
 */
(function() {
    'use strict';
    var reportedSignatures = {};

    function reportError(data) {
        var sig = (data.message || '') + '|' + (data.source || '') + '|' + (data.lineno || 0);
        if (reportedSignatures[sig]) return;
        reportedSignatures[sig] = true;

        try {
            var endpoint = (window.BASE_URL || '/') + 'api/qa_scanner.php?action=log_frontend_error';
            var payload = {
                message: data.message || 'Unknown JavaScript Error',
                source: data.source || window.location.pathname,
                lineno: data.lineno || 0,
                colno: data.colno || 0,
                stack: data.stack || '',
                page_url: window.location.href,
                severity: data.severity || 'high'
            };

            if (navigator.sendBeacon) {
                var blob = new Blob([JSON.stringify(payload)], { type: 'application/json' });
                navigator.sendBeacon(endpoint, blob);
            } else {
                fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                }).catch(function() {});
            }
        } catch (e) {}
    }

    // Capture standard JS errors
    window.addEventListener('error', function(e) {
        reportError({
            message: e.message || (e.error ? e.error.message : 'Script Error'),
            source: e.filename || '',
            lineno: e.lineno || 0,
            colno: e.colno || 0,
            stack: e.error ? e.error.stack : ''
        });
    });

    // Capture unhandled promise rejections
    window.addEventListener('unhandledrejection', function(e) {
        var reason = e.reason || 'Unhandled Promise Rejection';
        var msg = typeof reason === 'object' ? (reason.message || JSON.stringify(reason)) : String(reason);
        reportError({
            message: 'Unhandled Promise: ' + msg,
            source: window.location.pathname,
            lineno: 0,
            colno: 0,
            stack: reason && reason.stack ? reason.stack : ''
        });
    });
})();
