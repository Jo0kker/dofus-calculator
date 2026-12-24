<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { ArrowRight, Search, X } from '@lucide/vue';
import axios from 'axios';
import { useServerSelection } from '@/Composables/useServerSelection';
import ServerSelector from './ServerSelector.vue';
import ItemImage from './ItemImage.vue';

const props = defineProps({ large: Boolean, navigate: Function });
const shortcutLabel = ref('Ctrl K');
const narrow = typeof window !== 'undefined' && window.matchMedia('(max-width: 700px)');
const shortLabel = ref(false);
const resize = () => { shortLabel.value = narrow.matches; };
const { selectedServerId, selectedServer } = useServerSelection();
const input = ref(null);
const form = ref(null);
const availableHeight = ref(null);
const text = ref('');
const open = ref(false);
const term = computed(() => text.value.trim());
const matches = ref([]);
const active = ref(-1);
const status = ref('');
function syncHeight() {
    if (open.value) availableHeight.value = window.visualViewport?.height || window.innerHeight;
}
function dismiss() {
    open.value = false;
    input.value?.blur();
}
function outside(event) {
    if (open.value && !form.value?.contains(event.target)) dismiss();
}
watch(open, syncHeight);

const visible = computed(() => open.value && term.value.length > 0);

watch([term, open, selectedServerId], ([search, expanded, server], _, cleanup) => {
    matches.value = [];
    active.value = -1;
    status.value = '';
    if (!expanded || search.length < 2) return;

    const controller = new AbortController();
    status.value = 'Recherche…';
    const timer = setTimeout(async () => {
        try {
            const { data } = await axios.get(route('items.suggestions'), {
                params: { search }, signal: controller.signal, timeout: 6000,
            });
            if (controller.signal.aborted) return;
            matches.value = data.items.map(item => ({
                ...item, market_price: server === data.server_id ? item.market_price : null,
            }));
            status.value = matches.value.length ? '' : 'Aucun objet trouvé.';
        } catch {
            if (!controller.signal.aborted) status.value = 'Suggestions indisponibles. Essayez le catalogue.';
        }
    }, 220);
    cleanup(() => {
        clearTimeout(timer);
        controller.abort();
    });
});

function acceptSuggestion(event) {
    if (event.isComposing || active.value < 0) return;
    event.preventDefault();
    submit(active.value);
}

function submit(index = -1) {
    if (!term.value) return input.value.focus();
    const item = matches.value[index];
    open.value = false;
    input.value.blur();
    if (props.navigate) {
        props.navigate(item, term.value);
        text.value = '';
        return;
    }
    if (item) router.get(route('items.show', item.id));
    else router.get(route('items.index'), { search: term.value });
}

function step(direction) {
    open.value = true;
    const count = matches.value.length + 1;
    active.value = active.value < 0 && direction < 0
        ? count - 1
        : (active.value + direction + count) % count;
    document.getElementById('search-result-' + active.value)?.scrollIntoView({ block: 'nearest' });
}

function shortcut(event) {
    if (event.key.toLowerCase() !== 'k' || !(event.metaKey || event.ctrlKey)) return;
    event.preventDefault();
    focus();
}
function focus() {
    input.value.scrollIntoView({ block: 'center' });
    input.value.focus({ preventScroll: true });
    input.value.select();
    open.value = true;
}
defineExpose({ focus });
onMounted(() => {
    resize();
    narrow.addEventListener('change', resize);
    if (/Mac|iPhone|iPad/.test(navigator.platform)) shortcutLabel.value = '⌘ K';
    window.addEventListener('keydown', shortcut);
    document.addEventListener('pointerdown', outside);
    window.visualViewport?.addEventListener('resize', syncHeight);
});
onBeforeUnmount(() => {
    narrow.removeEventListener('change', resize);
    window.removeEventListener('keydown', shortcut);
    document.removeEventListener('pointerdown', outside);
    window.visualViewport?.removeEventListener('resize', syncHeight);
});
</script>

<template>
    <form ref="form" class="search-bar" role="search" @submit.prevent="submit()" @keydown.esc="dismiss"
        @focusout="!$event.currentTarget.contains($event.relatedTarget) && (open = false)">
        <ServerSelector />
        <div class="global-search" :class="{ 'search-large': large, 'search-engaged': open }">
            <Search :size="large ? 23 : 19" aria-hidden="true" />
            <input ref="input" v-model="text" type="text" enterkeyhint="search" role="combobox" autocomplete="off" maxlength="100"
                aria-label="Rechercher un objet ou une ressource" aria-autocomplete="list" aria-haspopup="listbox"
                :aria-expanded="visible" :aria-controls="visible ? 'search-results' : undefined"
                :aria-activedescendant="visible && active >= 0 ? 'search-result-' + active : undefined"
                :placeholder="shortLabel ? 'Rechercher…' : large ? 'Rechercher un objet, une ressource…' : 'Rechercher un objet…'"
                @focus="open = true" @input="open = true" @click="open = true"
                @keydown.enter="acceptSuggestion" @keydown.down.prevent="step(1)" @keydown.up.prevent="step(-1)">
            <button v-if="text" type="button" class="icon-button" aria-label="Effacer la recherche"
                @click="text = ''; input.focus()"><X :size="18" /></button>
            <button v-else-if="open && shortLabel" type="button" class="icon-button" aria-label="Fermer la recherche"
                @click="dismiss"><X :size="18" /></button>
            <kbd v-else class="hidden xl:inline-block" aria-hidden="true">{{ shortcutLabel }}</kbd>
            <button v-if="large || text" class="search-go" aria-label="Rechercher dans le catalogue" type="submit">
                <ArrowRight :size="large ? 23 : 17" />
            </button>
            <div v-if="visible" class="search-panel"
                :style="availableHeight ? { '--visible-height': availableHeight + 'px' } : undefined">
                <div class="search-context" role="status">
                    {{ term.length < 2 ? 'Saisissez au moins deux caractères.' : status || matches.length + ' résultat' + (matches.length > 1 ? 's' : '') }}
                    <span v-if="matches.length && selectedServer">HDV · {{ selectedServer.name }}</span>
                </div>
                <ul id="search-results" role="listbox" aria-label="Suggestions d’objets">
                    <li v-for="(item, i) in matches" :id="'search-result-' + i" :key="item.id"
                        role="option" :aria-selected="active === i" @pointermove="active = i"
                        @mousedown.prevent @click="submit(i)">
                        <ItemImage :item="item" />
                        <div class="min-w-0 flex-1">
                            <strong class="block truncate">{{ item.name }}</strong>
                            <span class="muted text-xs">{{ [item.type, item.level && 'Niv. ' + item.level].filter(Boolean).join(' · ') }}</span>
                        </div>
                        <span v-if="item.market_price != null" class="kamas">{{ item.market_price.toLocaleString('fr-FR') }} K</span>
                    </li>
                    <li :id="'search-result-' + matches.length" role="option" :aria-selected="active === matches.length"
                        @pointermove="active = matches.length" @mousedown.prevent @click="submit(-1)">
                        <span class="truncate">Voir « {{ term }} » dans le catalogue</span><ArrowRight :size="17" />
                    </li>
                </ul>
            </div>
        </div>
    </form>
</template>
