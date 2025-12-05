(function (global) {
    'use strict';

    const DEFAULT_BASE = '/api/';
    const utils = global.ApiUtils || {};
    let cachedBase = null;

    function ensureTrailingSlash(value) {
        return value.endsWith('/') ? value : `${value}/`;
    }

    function normalizeBase(base) {
        if (!base) {
            return DEFAULT_BASE;
        }

        let normalized = String(base).trim();
        if (normalized === '') {
            return DEFAULT_BASE;
        }

        normalized = normalized.replace(/\/+/g, '/');

        let prefix = '';
        if (/^https?:\/\//i.test(normalized)) {
            const separatorIndex = normalized.indexOf('://') + 3;
            prefix = normalized.slice(0, separatorIndex);
            normalized = normalized.slice(separatorIndex);
        }

        while (normalized.indexOf('//') !== -1) {
            normalized = normalized.replace('//', '/');
        }

        normalized = prefix + normalized;

        return ensureTrailingSlash(normalized);
    }

    function getApiBase() {
        if (!cachedBase) {
            const body = global.document && global.document.body ? global.document.body : null;
            const domBase = body ? body.getAttribute('data-api-base') : '';
            cachedBase = normalizeBase(domBase || DEFAULT_BASE);
        }

        return cachedBase;
    }

    function getApiUrl(path) {
        if (!path) {
            return getApiBase();
        }

        if (/^https?:\/\//i.test(path)) {
            return path;
        }

        let sanitizedPath = String(path);
        while (sanitizedPath.startsWith('/')) {
            sanitizedPath = sanitizedPath.slice(1);
        }

        let base = getApiBase();
        while (base.endsWith('/')) {
            base = base.slice(0, -1);
        }

        const separator = base ? '/' : '';

        return `${base}${separator}${sanitizedPath}`;
    }

    utils.getApiBase = getApiBase;
    utils.getApiUrl = getApiUrl;

    global.ApiUtils = utils;
})(window);