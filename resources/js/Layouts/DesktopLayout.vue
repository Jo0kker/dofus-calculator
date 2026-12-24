<script setup>
import ThemeButton from '@/Components/ThemeButton.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { ArrowLeft, ChevronDown, Columns2, LayoutGrid, RotateCcw, UserRound } from '@lucide/vue';
import Brand from '@/Components/Brand.vue';
import GlobalSearch from '@/Components/GlobalSearch.vue';
import Workspace from '@/Components/Desktop/Apps/WorkspaceDeskApp.vue';
import DesktopWindow from '@/Components/Desktop/DesktopWindow.vue';
import { desktopAppRegistry } from '@/Components/Desktop/desktopApps';
import { getStoredDesktopScale, withDesktopFrame } from '@/Composables/useDesktopBridge';
import { useDesktopWindows } from '@/Composables/useDesktopWindows';
import { providePriceWatch } from '@/Composables/usePriceWatch';

const page = usePage();
const watchItem = providePriceWatch();
const searchBox = ref(null);
const isStartMenuOpen = ref(false);
const desktopScale = ref(getStoredDesktopScale());
const desktopScaleOptions = [0.75, 0.85, 0.9, 1, 1.1];

const {
    windows,
    visibleWindows,
    minimizedWindows,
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
} = useDesktopWindows();

const user = computed(() => page.props.auth?.user);
const activeWindowId = computed(() => {
    const orderedWindows = [...visibleWindows.value].sort((left, right) => right.z - left.z);

    return orderedWindows[0]?.id;
});

const openTool = (appId, item) => {
    if (appId === 'item') {
        navigate(item);
        return;
    }
    const app = desktopAppRegistry.find(entry => entry.id === appId);
    if (app) openDesktopApp(app);
    isStartMenuOpen.value = false;
};

const changeDesktopScale = (event) => {
    desktopScale.value = updateDesktopScale(event.target.value);
};

const navigate = (item, term) => {
    if (item) {
        openRouteWindow(item.name, '/items/' + item.id, { id: 'item-' + item.id });
        return;
    }
    openRouteWindow('Recherche · ' + term, '/items?search=' + encodeURIComponent(term), { id: 'catalog-search' });
};

const handleDesktopMessage = event => {
    const data = event.data;
    if (event.origin !== window.location.origin || data?.type !== 'dofus-desktop') return;
    const frame = Array.from(document.querySelectorAll('.desktop-window-wrapper iframe'))
        .find(entry => entry.contentWindow === event.source);
    if (!frame) return;

    if (data.action === 'focus' && frame.dataset.windowId !== activeWindowId.value) {
        focusWindow(frame.dataset.windowId);
    } else if (data.action === 'search') {
        searchBox.value?.focus();
    } else if (data.action === 'watch') {
        watchItem(data.itemId);
        openTool('priceWatch');
    } else if (data.action === 'open' && withDesktopFrame(data.url)) {
        openRouteWindow(data.title, data.url, { id: data.id });
    }
};

const closeStartMenu = (event) => {
    if (!event.target.closest?.('[data-start-menu]')) {
        isStartMenuOpen.value = false;
    }
};

onMounted(() => {
    fitWindows();
    window.addEventListener('resize', fitWindows);
    window.addEventListener('message', handleDesktopMessage);
    window.addEventListener('pointerdown', closeStartMenu);
});

onUnmounted(() => {
    window.removeEventListener('resize', fitWindows);
    window.removeEventListener('message', handleDesktopMessage);
    window.removeEventListener('pointerdown', closeStartMenu);
});
</script>

<template>
    <div class="workspace" @keydown.esc="isStartMenuOpen = false">
        <header class="desk-bar">
            <Brand />
            <div class="relative" data-start-menu>
                <button class="button" aria-controls="desk-menu" :aria-expanded="isStartMenuOpen" @click="isStartMenuOpen = !isStartMenuOpen">
                    <LayoutGrid :size="17" /> Outils <ChevronDown :size="15" />
                </button>
                <div v-if="isStartMenuOpen" id="desk-menu" class="account-menu">
                    <button v-for="app in desktopAppRegistry" :key="app.id" @click="openTool(app.id)">
                        <component :is="app.icon" :size="17" /> {{ app.title }}
                    </button>
                    <hr class="my-1">
                    <ThemeButton @click="isStartMenuOpen = false" />
                    <button type="button" @click="resetDesktop(); isStartMenuOpen = false">
                        <RotateCcw :size="16" /> Fermer toutes les fenêtres
                    </button>
                    <Link :href="route('logout')" method="post" as="button">Déconnexion</Link>
                </div>
            </div>
            <GlobalSearch ref="searchBox" :navigate="navigate" />
            <Link :href="route('home')" class="text-link"><ArrowLeft :size="16" /> Retour au site</Link>
        </header>

        <main class="relative min-h-0 overflow-hidden z-10" :class="{ occupied: visibleWindows.length }">
            <h1 class="sr-only">Bureau</h1>
            <Workspace v-if="!visibleWindows.length" @open-app="openTool" />
            <DesktopWindow
                v-for="windowState in windows"
                v-show="!windowState.minimized"
                :key="windowState.id"
                :is-active="windowState.id === activeWindowId"
                :desktop-scale="desktopScale"
                :window-state="windowState"
                @close="closeWindow"
                @focus="focusWindow"
                @minimize="minimizeWindow"
                @toggle-maximize="toggleMaximizeWindow"
                @update-bounds="updateWindowBounds"
                @open-app="openTool"
            />
        </main>

        <footer class="desk-bar">
            <nav aria-label="Fenêtres ouvertes" class="flex items-center overflow-x-auto gap-1">
                <button v-for="entry in [...visibleWindows, ...minimizedWindows]" :key="entry.id"
                    class="window-link truncate" :title="entry.title" :class="{ 'muted': entry.minimized }"
                    :aria-current="entry.id === activeWindowId ? 'true' : undefined" @click="focusWindow(entry.id)">
                    {{ entry.title }}
                </button>
                <span v-if="!visibleWindows.length && !minimizedWindows.length" class="text-sm muted">Aucune fenêtre ouverte</span>
            </nav>
            <button type="button" class="tile text-link shrink-0" v-if="visibleWindows.length > 1"
                title="Juxtaposer les deux dernières fenêtres actives" @click="tileWindows">
                <Columns2 :size="17" /> Côte à côte
            </button>
            <label class="text-sm ml-auto flex items-center gap-2 shrink-0">
                Zoom
                <select :value="desktopScale" class="text-sm rounded-lg border-gray-300 py-1 bg-transparent" @change="changeDesktopScale">
                    <option v-for="option in desktopScaleOptions" :key="option" :value="option">{{ Math.round(option * 100) }} %</option>
                </select>
            </label>
            <Link :href="route('profile.show')" class="text-link max-w-36">
                <UserRound :size="16" /><span class="truncate">{{ user?.name }}</span>
            </Link>
        </footer>
    </div>
</template>

<style scoped>
.workspace { display: grid; grid-template-rows: 72px 1fr 52px; height: 100dvh; background: var(--workspace); }
.desk-bar { display: flex; align-items: center; padding-inline: 1.5rem; gap: 1.2rem; position: relative; z-index: 20; background: var(--paper); }
.desk-bar .search-bar { margin-inline: auto; }
.workspace main { background: url('../../images/bureau.webp') center 53% / cover; }
:global(.dark .workspace main) { background-image: url('../../images/bureau-nuit.webp'); }
.workspace main.occupied::before { content: ''; position: absolute; inset: 0; background: #10152b73; pointer-events: none; }
.desk-bar .account-menu { top: calc(100% + .5rem); left: 0; right: auto; min-width: 265px; }
.window-link { flex: 0 0 auto; max-width: 170px; padding: .5rem .85rem; border-radius: .55rem; font-size: .88rem; font-weight: 650; }
.window-link:hover { background: var(--tint); }
.window-link[aria-current] { color: white; background: var(--action-hover); }
@media (max-width: 887px) {
    .tile { display: none; }
}
@media (max-width: 1080px) {
    .desk-bar { padding-inline: 1rem; gap: .75rem; }
    .brand :deep(span) { display: none; }
}
</style>
