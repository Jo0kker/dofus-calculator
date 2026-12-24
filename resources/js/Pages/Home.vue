<script setup>
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, ChevronRight } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import WorldLogo from '@/Components/WorldLogo.vue';
import GlobalSearch from '@/Components/GlobalSearch.vue';
import MarketPreview from '@/Components/MarketPreview.vue';
import PriceTrend from '@/Components/PriceTrend.vue';
import ItemImage from '@/Components/ItemImage.vue';
import JobList from '@/Components/JobList.vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import { kamas } from '@/pricing';

const props = defineProps({ recentPrices: Array, professions: Array });
const { selectedServer } = useServerSelection();
const jobs = ref(false);
const chosen = ref(null);
const preview = computed(() => props.recentPrices.find(row => row.item_id === chosen.value) || props.recentPrices[0]);
watch(selectedServer, () => { chosen.value = null; });
const dateFormat = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', timeZone: 'Europe/Paris' });
const now = ref(Date.now());
let timer;
onMounted(() => { timer = setInterval(() => { now.value = Date.now(); }, 60000); });
onBeforeUnmount(() => clearInterval(timer));
function lastUpdate(date) {
    const minutes = Math.floor((now.value - Date.parse(date)) / 60000);
    if (minutes < 1) return 'À l’instant';
    if (minutes < 60) return 'Il y a ' + minutes + ' min';
    if (minutes < 1440) return 'Il y a ' + Math.floor(minutes / 60) + ' h';
    return dateFormat.format(new Date(date));
}
</script>

<template>
    <AppLayout title="Calculateur de craft Dofus" home>
        <section class="world" aria-label="Recherche sur le serveur de jeu">
            <h1><span class="sr-only">Dofus Calculator</span><WorldLogo /></h1>
            <GlobalSearch large />
        </section>

        <div class="market wrap">
            <div class="market-head">
                <div class="market-tabs" role="group" aria-label="Explorer le marché">
                    <button :aria-pressed="!jobs" @click="jobs = false">Derniers prix</button>
                    <button :aria-pressed="jobs" @click="jobs = true">Métiers</button>
                </div>
                <Link :href="route('items.index')" class="text-link">Catalogue <ArrowUpRight :size="17" /></Link>
            </div>
            <JobList v-if="jobs" :jobs="professions" />
            <section v-else-if="recentPrices.length" class="market-grid" :aria-label="'Marché de ' + selectedServer?.name">
                <div class="market-list">
                    <div class="market-cols market-labels">
                        <span>Objet</span><span class="trend">Sur 30 j</span>
                        <span>Prix HDV</span><span class="updated">Relevé</span>
                    </div>
                    <div v-for="row in recentPrices" :key="row.item_id" class="market-entry"
                        :class="{ current: preview === row, opened: chosen === row.item_id }">
                        <div class="market-cols market-row">
                            <Link :href="route('items.show', row.item.id)" class="row-name">
                                <ItemImage :item="row.item" />
                                <div>
                                    <strong>{{ row.item.name }}</strong>
                                    <small>{{ [row.item.type, row.item.level && 'Niv. ' + row.item.level].filter(Boolean).join(' · ') }}</small>
                                </div>
                            </Link>
                            <div class="trend"><PriceTrend :values="row.trend" /></div>
                            <span class="kamas">{{ kamas(row.price) }}</span>
                            <time :datetime="row.updated_at" class="updated">{{ lastUpdate(row.updated_at) }}</time>
                            <button type="button" class="inspect" :aria-label="'Aperçu de ' + row.item.name"
                                :aria-pressed="chosen === row.item_id" @click="chosen = chosen === row.item_id ? null : row.item_id">
                                <ChevronRight :size="18" />
                            </button>
                        </div>
                        <MarketPreview v-if="chosen === row.item_id" :entry="row" class="mobile-preview" />
                    </div>
                </div>
                <aside class="market-viewer" aria-live="polite">
                    <MarketPreview :entry="preview" />
                </aside>
            </section>
            <template v-else>
                <p class="panel mb-6">Aucun prix publié pour {{ selectedServer?.name || 'ce serveur' }}. Retrouvez les recettes par métier.</p>
                <JobList :jobs="professions" />
            </template>
        </div>
    </AppLayout>
</template>

<style scoped>
.world {
    position: relative; z-index: 3; background: var(--valley) center 52% / cover;
    height: clamp(328px, calc((100vw - var(--rail)) * .304), 520px);
    display: flex; flex-direction: column; align-items: center; padding-top: clamp(1.7rem, 3.25vw, 4rem);
    gap: clamp(1.25rem, 2vw, 2.4rem); border-bottom: 4px solid #1b1b2f;
}
.world h1 { width: clamp(296px, 28vw, 500px); filter: drop-shadow(0 5px 0 #14133533); }
.world .search-bar {
    --height: 60px; flex: none; width: min(60%, 710px); max-width: none; border: 3px solid #1d2039;
    border-radius: 9px; box-shadow: 0 5px 0 #161b36, 0 12px 0 #161b3624;
}
.world :deep(.server-select select) { font-size: 1rem; }
.world :deep(.search-panel) { border: 2px solid #1d2039; top: calc(100% + .8rem); }
.market { padding-block: 1.65rem 3.6rem; }
.market-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid var(--control); }
.market-tabs { display: flex; gap: 1.7rem; }
.market-tabs button {
    color: var(--muted); font: 800 2.15rem/1.1 var(--title); text-transform: uppercase;
    padding: .25rem 0 .85rem; border-bottom: 4px solid transparent; margin-bottom: -2px;
}
.market-tabs button:hover, .market-tabs [aria-pressed=true] { color: var(--ink); }
.market-tabs [aria-pressed=true] { border-color: #edac22; }
.market-head .text-link { padding-bottom: .4rem; }
.market-grid { display: grid; align-items: start; grid-template-columns: minmax(0, 1fr) minmax(330px, 32%); gap: 2%; }
.market-list { background: var(--surface); border-radius: 9px; border: 1px solid var(--line); }
.market-cols { display: grid; grid-template-columns: minmax(0, 1fr) 16% 20% 18% 24px; align-items: center; gap: .5rem; padding: 0 1.1rem; }
.market-labels { color: var(--muted); font-size: .79rem; line-height: 1; font-weight: 550; padding-block: .9rem; }
.market-cols > :nth-child(3), .updated { text-align: right; }
.trend { display: flex; justify-content: center; }
.market-entry { border-top: 1px solid var(--line); }
.market-entry:last-child { border-radius: 0 0 8px 8px; }
.market-entry:hover { background: var(--hover-row); }
.market-entry.current { background: var(--tint); box-shadow: inset 4px 0 #eead20; }
.market-row { position: relative; min-height: 65px; padding-block: .5rem; font-size: .95rem; }
.row-name { position: relative; z-index: 1; width: fit-content; }
.row-name:hover strong { text-decoration: underline; text-underline-offset: .2em; }
.item-image { width: 44px; height: 44px; background: none; }
.updated { font-size: .83rem; color: var(--muted); }
.inspect { display: grid; place-items: center; color: var(--muted); }
.inspect::after { position: absolute; inset: 0; content: ''; }
.current .inspect { color: var(--ink); }
.mobile-preview { display: none; }
.market-viewer { position: sticky; top: 1rem; }
@media (max-width: 1150px) {
    .market-grid { grid-template-columns: minmax(0, 1fr) 300px; }
    .market-cols { grid-template-columns: minmax(0, 1fr) 23% 22% 17px; padding-inline: .85rem; }
    .trend { display: none; }
    .market-row { font-size: .89rem; }
    .row-name { gap: .5rem; }
    .updated { font-size: .78rem; }
    .world .search-bar { width: min(69%, 660px); }
}
@media (max-width: 960px) {
    .market-grid { display: block; }
    .market-cols { grid-template-columns: minmax(0, 1fr) 16% 20% 18% 24px; }
    .trend { display: flex; }
    .market-viewer { display: none; }
    .mobile-preview { display: flex; border-radius: 0; }
    .market-entry.current { background: transparent; box-shadow: none; }
    .opened .inspect svg { transform: rotate(90deg); }
    .world { height: 285px; padding-top: 1.9rem; }
    .world h1 { width: 280px; }
    .world .search-bar { --height: 54px; width: min(79%, 576px); }
}
@media (max-width: 695px) {
    .world {
        background-image: var(--valley-mobile); background-position: center 57%;
        height: clamp(260px, 75vw, 340px); padding-top: clamp(1.3rem, 7vw, 2rem); gap: 0;
    }
    .world h1 { width: min(64vw, 285px); }
    .world .search-bar { margin-top: auto; margin-bottom: -1.45rem; width: 92%; --height: 48px; border-width: 2px; box-shadow: 0 4px 0 #161b36, 0 7px 0 #161b3624; }
    .world :deep(.server-select select) { font-size: .88rem; }
    .market { padding-top: 3.2rem; }
    .market-head { margin-bottom: .95rem; }
    .market-tabs { gap: 1.05rem; }
    .market-tabs button { font-size: clamp(1.32rem, 5.85vw, 1.7rem); padding-bottom: .65rem; }
    .market-head .text-link { font-size: .8rem; gap: .2rem; }
    .market-cols { grid-template-columns: minmax(0, 1fr) auto 22px; padding-inline: .7rem; gap: .3rem; }
    .updated, .trend { display: none; }
    .item-image { width: 36px; height: 36px; }
    .market-row { min-height: 60px; font-size: .865rem; }
    .row-name small { font-size: .74rem; }
    .market-labels { padding-block: .7rem; }
}
</style>
