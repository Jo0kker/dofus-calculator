import { computed, nextTick, reactive } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { storeDesktopScale, withDesktopFrame } from '@/Composables/useDesktopBridge';

const MIN_WIDTH = 420;
const MIN_HEIGHT = 280;
const DEFAULT_WIDTH = 900;
const DEFAULT_HEIGHT = 640;
const DESKTOP_TOP_BAR_HEIGHT = 72;
const DESKTOP_TASKBAR_HEIGHT = 52;
const DESKTOP_SAFE_MARGIN = 16;

const normalizeDesktopUrl = (url) => withDesktopFrame(url);

const getWorkspaceBounds = () => {
    const viewportWidth = globalThis.innerWidth || 1280;
    const viewportHeight = globalThis.innerHeight || 800;

    return {
        width: Math.max(viewportWidth - DESKTOP_SAFE_MARGIN * 2, MIN_WIDTH),
        height: Math.max(viewportHeight - DESKTOP_TOP_BAR_HEIGHT - DESKTOP_TASKBAR_HEIGHT - DESKTOP_SAFE_MARGIN * 2, MIN_HEIGHT),
    };
};

const normalizeWindowBounds = (windowState) => {
    const workspace = getWorkspaceBounds();
    const width = Math.min(Math.max(Number(windowState.w ?? DEFAULT_WIDTH), MIN_WIDTH), workspace.width);
    const height = Math.min(Math.max(Number(windowState.h ?? DEFAULT_HEIGHT), MIN_HEIGHT), workspace.height);
    const x = Math.min(Math.max(Number(windowState.x ?? DESKTOP_SAFE_MARGIN), 0), Math.max(workspace.width + DESKTOP_SAFE_MARGIN - width, 0));
    const y = Math.min(Math.max(Number(windowState.y ?? DESKTOP_SAFE_MARGIN), 0), Math.max(workspace.height + DESKTOP_SAFE_MARGIN - height, 0));

    return {
        x,
        y,
        w: width,
        h: height,
    };
};

const readStoredWindows = key => {
    if (typeof window === 'undefined') {
        return [];
    }

    try {
        const stored = window.localStorage.getItem(key);
        if (!stored) {
            return [];
        }

        const parsed = JSON.parse(stored);
        if (!Array.isArray(parsed)) {
            return [];
        }

        return parsed.map((windowState, index) => {
            const bounds = normalizeWindowBounds({
                x: windowState.x ?? 48 + index * 32,
                y: windowState.y ?? 48 + index * 32,
                w: windowState.w ?? DEFAULT_WIDTH,
                h: windowState.h ?? DEFAULT_HEIGHT,
            });

            return {
                id: String(windowState.id || `window-${index}`),
                title: String(windowState.title || 'Fenêtre'),
                url: windowState.url ? normalizeDesktopUrl(String(windowState.url)) : null,
                component: windowState.component || null,
                ...bounds,
                z: Number(windowState.z ?? index + 1),
                minimized: Boolean(windowState.minimized),
                maximized: Boolean(windowState.maximized),
                previousBounds: windowState.previousBounds || null,
                side: ['left', 'right'].includes(windowState.side) ? windowState.side : null,
            };
        });
    } catch (error) {
        console.warn('Impossible de charger le bureau sauvegardé', error);
        return [];
    }
};

export function useDesktopWindows() {
    const storageKey = 'dofus-calculator.desktop.windows.v2.' + usePage().props.auth.user.id;
    const initialWindows = readStoredWindows(storageKey);
    const initialNextZ = Math.max(10, ...initialWindows.map((windowState) => Number(windowState.z) || 0)) + 1;

    const state = reactive({
        windows: initialWindows,
        nextZ: initialNextZ,
    });

    const persist = () => {
        if (typeof window === 'undefined') {
            return;
        }

        try {
            window.localStorage.setItem(storageKey, JSON.stringify(state.windows));
        } catch {
            // Le déplacement et la réduction restent disponibles sans stockage local.
        }
    };

    const nextCascadePosition = () => {
        const offset = state.windows.length * 34;

        return {
            x: 48 + (offset % 260),
            y: 48 + (offset % 180),
        };
    };

    const visibleWindows = computed(() => state.windows.filter((windowState) => !windowState.minimized));
    const minimizedWindows = computed(() => state.windows.filter((windowState) => windowState.minimized));

    const focusWindow = (id) => {
        const windowState = state.windows.find((candidate) => candidate.id === id);
        if (!windowState) {
            return;
        }

        windowState.z = state.nextZ++;
        windowState.minimized = false;
        persist();
    };

    const openWindow = ({ id, title, url = null, component = null, width = DEFAULT_WIDTH, height = DEFAULT_HEIGHT }) => {
        const existingWindow = state.windows.find((candidate) => candidate.id === id);
        if (existingWindow) {
            existingWindow.title = title;
            existingWindow.url = url ? normalizeDesktopUrl(url) : null;
            existingWindow.component = component;
            Object.assign(existingWindow, normalizeWindowBounds(existingWindow));
            existingWindow.minimized = false;
            focusWindow(existingWindow.id);
            persist();
            return existingWindow;
        }

        const position = nextCascadePosition();
        const bounds = normalizeWindowBounds({
            x: position.x,
            y: position.y,
            w: width,
            h: height,
        });
        const windowState = {
            id,
            title,
            url: url ? normalizeDesktopUrl(url) : null,
            component,
            ...bounds,
            z: state.nextZ++,
            minimized: false,
            maximized: false,
            previousBounds: null,
        };

        state.windows.push(windowState);
        // Deux outils de comparaison s’ouvrent côte à côte si l’écran le permet.
        const pair = visibleWindows.value;
        if (pair.length === 2 && pair.every(entry => entry.component === 'priceWatch' || /^\/(items|favorites|calculator)\b/.test(entry.url))) {
            tileWindows();
        }
        persist();
        return windowState;
    };

    const openRouteWindow = (title, url, options = {}) => openWindow({
        id: options.id || `${title}-${url}`.toLowerCase().replace(/[^a-z0-9]+/g, '-'),
        title,
        url,
        width: options.width,
        height: options.height,
    });

    const openDesktopApp = app => openWindow(app);

    const closeWindow = (id) => {
        const index = state.windows.findIndex((candidate) => candidate.id === id);
        if (index !== -1) {
            state.windows.splice(index, 1);
            persist();
        }
    };

    const minimizeWindow = (id) => {
        const windowState = state.windows.find((candidate) => candidate.id === id);
        if (windowState) {
            windowState.minimized = true;
            persist();
        }
    };

    // Le composant de déplacement borne x et y avec la taille courante.
    // Réduire une fenêtre avant de la déplacer, puis l’agrandir si besoin.
    const placeWindow = async (entry, bounds) => {
        const workspace = getWorkspaceBounds();
        const overflowsX = entry.x + bounds.w > workspace.width + 2 * DESKTOP_SAFE_MARGIN;
        const overflowsY = entry.y + bounds.h > workspace.height + 2 * DESKTOP_SAFE_MARGIN;
        entry.w = overflowsX ? MIN_WIDTH : Math.min(entry.w, bounds.w);
        entry.h = overflowsY ? MIN_HEIGHT : Math.min(entry.h, bounds.h);
        await nextTick();
        entry.x = bounds.x;
        entry.y = bounds.y;
        await nextTick();
        entry.w = bounds.w;
        entry.h = bounds.h;
    };

    const toggleMaximizeWindow = async (id) => {
        const windowState = state.windows.find((candidate) => candidate.id === id);
        if (!windowState) {
            return;
        }

        if (windowState.maximized) {
            await placeWindow(windowState, normalizeWindowBounds(windowState.previousBounds || windowState));
            windowState.maximized = false;
            windowState.previousBounds = null;
        } else {
            windowState.previousBounds = {
                x: windowState.x,
                y: windowState.y,
                w: windowState.w,
                h: windowState.h,
            };
            const workspace = getWorkspaceBounds();
            await placeWindow(windowState, {
                x: DESKTOP_SAFE_MARGIN, y: DESKTOP_SAFE_MARGIN, w: workspace.width, h: workspace.height,
            });
            windowState.maximized = true;
        }

        focusWindow(id);
        persist();
    };

    const updateWindowBounds = (id, bounds) => {
        const windowState = state.windows.find((candidate) => candidate.id === id);
        if (!windowState || windowState.maximized) {
            return;
        }

        windowState.side = null;
        Object.assign(windowState, normalizeWindowBounds({
            ...windowState,
            ...bounds,
        }));
        persist();
    };

    const updateDesktopScale = (scale) => {
        const normalizedScale = storeDesktopScale(scale);

        state.windows.forEach((windowState) => {
            if (windowState.url) {
                windowState.url = withDesktopFrame(windowState.url, { scale: normalizedScale });
            }
        });

        persist();

        return normalizedScale;
    };

    const tiledBounds = side => {
        const { width, height } = getWorkspaceBounds();
        const half = Math.floor((width - DESKTOP_SAFE_MARGIN) / 2);
        if (!side || half < MIN_WIDTH) return null;
        return {
            x: side === 'right' ? half + 2 * DESKTOP_SAFE_MARGIN : DESKTOP_SAFE_MARGIN,
            y: DESKTOP_SAFE_MARGIN, w: half, h: height,
        };
    };

    const tileWindows = async () => {
        const pair = [...visibleWindows.value].sort((a, b) => b.z - a.z).slice(0, 2).reverse();
        if (pair.length < 2 || !tiledBounds('left')) return;
        await Promise.all(pair.map((entry, index) => {
            entry.maximized = false;
            entry.previousBounds = null;
            entry.side = index ? 'right' : 'left';
            return placeWindow(entry, tiledBounds(entry.side));
        }));
        persist();
    };

    const fitWindows = async () => {
        const { width, height } = getWorkspaceBounds();
        await Promise.all(state.windows.map(entry => {
            const bounds = entry.maximized
                ? { x: DESKTOP_SAFE_MARGIN, y: DESKTOP_SAFE_MARGIN, w: width, h: height }
                : tiledBounds(entry.side) || normalizeWindowBounds(entry);
            return placeWindow(entry, bounds);
        }));
        persist();
    };

    const resetDesktop = () => {
        state.windows.splice(0);
        state.nextZ = 10;
        persist();
    };

    return {
        windows: state.windows,
        visibleWindows,
        minimizedWindows,
        openWindow,
        openDesktopApp,
        openRouteWindow,
        closeWindow,
        minimizeWindow,
        focusWindow,
        toggleMaximizeWindow,
        updateWindowBounds,
        updateDesktopScale,
        resetDesktop,
        tileWindows,
        fitWindows,
    };
}
