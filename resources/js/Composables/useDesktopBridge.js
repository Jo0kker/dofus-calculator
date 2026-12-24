import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const DESKTOP_SCALE_STORAGE_KEY = 'dofus-calculator.desktop.ui-scale.v1';
const DEFAULT_DESKTOP_SCALE = 0.9;
const MIN_DESKTOP_SCALE = 0.75;
const MAX_DESKTOP_SCALE = 1.1;

export function normalizeDesktopScale(value, fallback = DEFAULT_DESKTOP_SCALE) {
    if (value == null || value === '') return fallback;
    const numericValue = Number(value);

    if (!Number.isFinite(numericValue)) {
        return fallback;
    }

    return Math.min(Math.max(numericValue, MIN_DESKTOP_SCALE), MAX_DESKTOP_SCALE);
}

export function getStoredDesktopScale() {
    try {
        return normalizeDesktopScale(window.localStorage.getItem(DESKTOP_SCALE_STORAGE_KEY));
    } catch {
        return DEFAULT_DESKTOP_SCALE;
    }
}

export function storeDesktopScale(scale) {
    const normalized = normalizeDesktopScale(scale);
    try {
        window.localStorage.setItem(DESKTOP_SCALE_STORAGE_KEY, String(normalized));
    } catch {
        // Le réglage reste disponible pendant la session.
    }
    return normalized;
}

export function withDesktopFrame(url, options = {}) {
    if (!url) return null;

    // Les fenêtres du bureau restent sur les pages du site.
    const origin = typeof window !== 'undefined' ? window.location.origin : 'https://localhost';
    let target;
    try {
        target = new URL(url, origin);
    } catch {
        return null;
    }
    if (target.origin !== origin || !/^\/(items(\/\d+)?|calculator|favorites|api-tokens)$/.test(target.pathname)) return null;
    const path = target.pathname;
    const params = target.searchParams;
    params.set('desktop_frame', '1');
    params.set('desktop_scale', String(normalizeDesktopScale(options.scale ?? getStoredDesktopScale())));

    return `${path}?${params.toString()}`;
}

export function useDesktopBridge() {
    const page = usePage();

    const isDesktopFrame = computed(() => typeof window !== 'undefined'
        && window.self !== window.top && page.props.auth?.user?.interface_mode === 'desktop');

    function notifyDesktop(action, data = {}) {
        if (!isDesktopFrame.value) return false;
        window.parent.postMessage({ ...data, action, type: 'dofus-desktop' }, window.location.origin);
        return true;
    }

    function openDesktopWindow(options) {
        if (!withDesktopFrame(options.url)) return false;
        return notifyDesktop('open', options);
    }

    return { isDesktopFrame, openDesktopWindow, notifyDesktop };
}
