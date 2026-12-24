<script setup>
import { ref, watch } from 'vue';
import { Minus, Maximize2, Minimize2, X } from '@lucide/vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import VueDraggableResizable from 'vue-draggable-resizable';
import 'vue-draggable-resizable/style.css';
import { desktopAppComponents } from '@/Components/Desktop/desktopApps';

const { selectedServerId } = useServerSelection();
const props = defineProps({
    windowState: {
        type: Object,
        required: true,
    },
    isActive: {
        type: Boolean,
        default: false,
    },
    desktopScale: {
        type: Number,
        default: 0.9,
    },
});

const emit = defineEmits([
    'close',
    'focus',
    'minimize',
    'toggle-maximize',
    'update-bounds',
    'open-app',
]);

const frame = ref(null);
const revision = ref(0);
const refreshing = ref(false);

// Laisser Inertia actualiser les prix sans perdre la quantité saisie ni les filtres.
// Une fenêtre encore en chargement ou sans écouteur sera rechargée normalement.
watch(selectedServerId, (server, _, cleanup) => {
    const child = frame.value?.contentWindow;
    if (!child) return;
    refreshing.value = true;
    const finish = () => {
        window.removeEventListener('message', ready);
        clearTimeout(timer);
        refreshing.value = false;
    };
    const ready = event => {
        if (event.origin === window.location.origin && event.source === child
            && event.data?.type === 'dofus-desktop:ready' && event.data.server === server) finish();
    };
    const timer = setTimeout(() => {
        revision.value++;
        finish();
    }, 8000);
    cleanup(finish);
    window.addEventListener('message', ready);
    child.postMessage({ type: 'dofus-desktop:refresh' }, window.location.origin);
});

const startInteraction = () => {
    emit('focus', props.windowState.id);

    if (typeof document !== 'undefined') {
        document.body.classList.add('desktop-window-is-interacting');
    }

    return true;
};

const stopInteraction = () => {
    if (typeof document !== 'undefined') {
        document.body.classList.remove('desktop-window-is-interacting');
    }
};

const updateDrag = (x, y) => {
    emit('update-bounds', props.windowState.id, { x, y });
};

const updateResize = (x, y, w, h) => {
    emit('update-bounds', props.windowState.id, { x, y, w, h });
};
</script>

<template>
    <VueDraggableResizable
        :x="windowState.x"
        :y="windowState.y"
        :w="windowState.w"
        :h="windowState.h"
        :z="windowState.z"
        :active="isActive"
        :parent="true"
        :draggable="!windowState.maximized"
        :resizable="!windowState.maximized"
        :min-width="420"
        :min-height="280"
        :on-drag-start="startInteraction"
        :on-resize-start="startInteraction"
        drag-handle=".desktop-window__drag-handle"
        class-name="desktop-window-wrapper"
        @activated="emit('focus', windowState.id)"
        @dragging="updateDrag"
        @drag-stop="stopInteraction"
        @resizing="updateResize"
        @resize-stop="stopInteraction"
    >
        <section
            class="flex h-full flex-col overflow-hidden rounded-lg border border-[var(--line)] bg-[var(--paper)] shadow-lg"
            @mousedown="emit('focus', windowState.id)"
        >
            <header class="desktop-window__drag-handle relative z-10 flex h-10 shrink-0 cursor-move select-none items-center justify-between overflow-hidden pl-4 pr-2 text-white"
                :class="isActive ? 'bg-[var(--action)]' : 'bg-[var(--window-muted)]'" @dblclick="emit('toggle-maximize', windowState.id)">
                <h3 class="truncate text-sm font-bold">{{ windowState.title }}</h3>
                <div class="flex items-center gap-1" @mousedown.stop @dblclick.stop>
                    <button class="window-control" title="Réduire" aria-label="Réduire" @click="emit('minimize', windowState.id)">
                        <Minus :size="16" />
                    </button>
                    <button class="window-control" :aria-label="windowState.maximized ? 'Restaurer' : 'Agrandir'"
                        :title="windowState.maximized ? 'Restaurer' : 'Agrandir'" @click="emit('toggle-maximize', windowState.id)">
                        <Minimize2 v-if="windowState.maximized" :size="15" /><Maximize2 v-else :size="15" />
                    </button>
                    <button class="window-control" title="Fermer" aria-label="Fermer" @click="emit('close', windowState.id)">
                        <X :size="18" />
                    </button>
                </div>
            </header>

            <div
                v-if="windowState.component && desktopAppComponents[windowState.component]"
                class="desktop-window__scaled-viewport relative min-h-0 flex-1"
                :style="{ '--desktop-window-scale': desktopScale }"
            >
                <component
                    :is="desktopAppComponents[windowState.component]"
                    class="desktop-window__scaled-content"
                    @open-app="(appId, payload) => emit('open-app', appId, payload)"
                />
            </div>
            <iframe
                v-else-if="windowState.url"
                ref="frame"
                :key="revision"
                :class="{ invisible: refreshing }"
                :data-window-id="windowState.id"
                :src="windowState.url"
                class="min-h-0 w-full flex-1 border-0 bg-[var(--paper)]"
                :title="windowState.title"
            />
            <div v-else class="grid h-full flex-1 place-items-center bg-[var(--paper)] p-6 text-center text-xs text-slate-600">
                Cet outil a changé. Retrouvez-le dans le menu Outils.
            </div>
            <p v-if="refreshing" class="absolute inset-0 grid place-items-center muted text-sm" role="status">Actualisation des prix…</p>
        </section>
    </VueDraggableResizable>
</template>

<style>
.desktop-window-wrapper {
    position: absolute;
    box-sizing: border-box;
    touch-action: none;
    border: 0 !important;
}

.desktop-window-wrapper > .handle {
    z-index: 20;
    border: none;
    border-radius: 50%;
    background: transparent;
}
.desktop-window-wrapper > .handle:hover { background: var(--pine); }
.desktop-window-wrapper > .handle-br {
    bottom: 3px;
    right: 3px;
    width: 14px;
    height: 14px;
    background: repeating-linear-gradient(-45deg, transparent 0 2px, #80968b 2px 3.5px);
    clip-path: polygon(100% 0, 100% 100%, 0 100%);
}

.desktop-window__scaled-viewport {
    overflow: hidden;
}

.desktop-window__scaled-content {
    min-width: 0;
    transform: scale(var(--desktop-window-scale));
    transform-origin: top left;
    width: calc(100% / var(--desktop-window-scale));
    height: calc(100% / var(--desktop-window-scale));
}

body.desktop-window-is-interacting .desktop-window-wrapper iframe {
    pointer-events: none;
}

.window-control {
    display: grid;
    height: 30px;
    min-width: 32px;
    place-items: center;
    border-radius: .4rem;
}

.window-control:hover { background: #ffffff30; }
</style>
