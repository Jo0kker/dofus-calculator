<script setup>
import { computed, inject, ref, watch } from 'vue';
import axios from 'axios';
import { RefreshCw, X } from '@lucide/vue';
import ItemImage from '@/Components/ItemImage.vue';
import CopyButton from '@/Components/CopyButton.vue';
import { priceWatchKey } from '@/Composables/usePriceWatch';
import { useServerSelection } from '@/Composables/useServerSelection';
import { kamas } from '@/pricing';

defineEmits(['open-app']);
const { entries, stored } = inject(priceWatchKey);
const { selectedServerId, selectedServer } = useServerSelection();
const items = ref({});
const retry = ref(0);
const loading = ref(false);
const error = ref(false);
const watchedIds = computed(() => entries.value.map(entry => entry.id).join(','));

watch([selectedServerId, watchedIds, retry], async ([server, list], _, cleanup) => {
    error.value = false;
    items.value = {};
    loading.value = !!list;
    if (!list) return;
    const controller = new AbortController();
    cleanup(() => controller.abort());
    try {
        const ids = list.split(',');
        const result = {};
        for (let i = 0; i < ids.length; i += 100) {
            const { data } = await axios.get(route('desktop.api.prices'), {
                params: { ids: ids.slice(i, i + 100) }, signal: controller.signal, timeout: 10000,
            });
            if (data.server_id !== server) throw new Error();
            for (const item of data.items) result[item.id] = item;
        }
        if (!controller.signal.aborted) items.value = result;
    } catch {
        if (!controller.signal.aborted) error.value = true;
    } finally {
        if (!controller.signal.aborted) loading.value = false;
    }
}, { immediate: true });

function gap(entry) {
    const price = items.value[entry.id]?.market_price;
    return price != null && entry.target > 0 ? price - entry.target : null;
}
</script>

<template>
    <section class="watch-desk overflow-auto p-5">
        <header class="flex justify-between gap-2 items-center mb-5">
            <h2 class="text-lg font-bold">Prix HDV · {{ selectedServer?.name || 'Aucun serveur' }}</h2>
            <button type="button" class="text-link" :disabled="loading" @click="retry++">
                <RefreshCw :size="16" :class="{ 'animate-spin': loading }" /> Actualiser
            </button>
        </header>
        <p v-if="!stored" role="alert" class="text-red-700 dark:text-red-300 text-sm mb-3">Ce navigateur bloque l’enregistrement de la liste.</p>
        <div v-if="!entries.length" class="empty-state">
            <p>Ouvrez une fiche et cliquez sur « Suivre le prix » pour choisir votre prix d’achat.</p>
            <button class="button mt-4" @click="$emit('open-app', 'itemSearch')">Ouvrir le catalogue</button>
        </div>
        <p v-else-if="error" role="alert">Les prix n’ont pas pu être actualisés. Vérifiez le serveur et réessayez.</p>
        <p v-else-if="loading" role="status">Relevé des prix…</p>
        <template v-else>
            <article v-for="(entry, index) in entries" :key="entry.id">
                <div class="flex items-center gap-2 min-w-0">
                    <template v-if="items[entry.id]">
                        <button class="row-name hover:underline text-left" @click="$emit('open-app', 'item', items[entry.id])">
                            <ItemImage :item="items[entry.id]" />
                            <div>
                                <strong>{{ items[entry.id].name }}</strong>
                                <small>{{ items[entry.id].market_price == null ? 'Prix inconnu' : kamas(items[entry.id].market_price) }}</small>
                            </div>
                        </button>
                        <CopyButton :text="items[entry.id].name" />
                    </template>
                    <span v-else class="muted">Objet indisponible</span>
                </div>
                <label class="muted text-sm">Objectif en K
                    <input type="number" min="1" step="1" v-model.number="entry.target" class="field" placeholder="Prix cible"
                        :aria-label="'Objectif en kamas pour ' + (items[entry.id]?.name || entry.id)"
                        @change="entry.target = Number.isSafeInteger(entry.target) && entry.target > 0 ? entry.target : null">
                </label>
                <span class="text-sm" :class="gap(entry) != null && gap(entry) <= 0 ? 'text-emerald-800 dark:text-emerald-200 font-bold' : 'muted'">
                    {{ gap(entry) == null ? '–' : gap(entry) <= 0 ? 'Objectif atteint' : '+' + kamas(gap(entry)) }}
                </span>
                <button class="icon-button" :aria-label="'Ne plus suivre ' + (items[entry.id]?.name || entry.id)" @click="entries.splice(index, 1)">
                    <X :size="17" />
                </button>
            </article>
            <p class="muted text-sm mt-4">Vos objectifs sont enregistrés pour ce compte sur cet appareil. Ils s’appliquent à tous les serveurs.</p>
        </template>
    </section>
</template>

<style scoped>
.watch-desk { container-type: inline-size; }
article { display: grid; grid-template-columns: minmax(0, 1fr) 8rem 8rem auto; align-items: center; gap: .85rem; padding: 1rem 0; border-top: 1px solid var(--line); }
@container (max-width: 555px) {
    article { grid-template-columns: 1fr 1fr auto; }
    article > div { grid-column: span 2; }
    article > button { grid-column: 3; grid-row: 1; }
}
</style>
