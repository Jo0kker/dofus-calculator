<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, RotateCcw, ChevronRight, LayoutGrid, List } from '@lucide/vue';
import { kamas } from '@/pricing';
import AppLayout from '@/Layouts/AppLayout.vue';
import FilterPanel from '@/Components/FilterPanel.vue';
import FavoriteToggleButton from '@/Components/FavoriteToggleButton.vue';
import LevelRange from '@/Components/LevelRange.vue';
import ItemImage from '@/Components/ItemImage.vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import { useCatalogFilters } from '@/Composables/useCatalogFilters';

const props = defineProps({ items: Object, filters: Object, types: Array, professions: Array, favoriteItemIds: Array });
const { selectedServer } = useServerSelection();
const inventory = ref(false);
function setView(grid) {
    inventory.value = grid;
    try { localStorage.setItem('dc.catalog', grid ? 'grid' : 'list'); } catch {}
}
onMounted(() => {
    try { inventory.value = localStorage.getItem('dc.catalog') === 'grid'; } catch {}
});
const lot = item => item.recipe?.quantity_produced || 1;
const purchase = item => item.market_price == null ? null : item.market_price * lot(item);
const best = item => {
    if (item.cost == null || item.market_price == null) return null;
    if (item.cost === purchase(item)) return 'Même prix';
    return item.cost < purchase(item) ? 'Crafter' : 'Acheter';
};
const { filters, invalid, apply, schedule, reset } = useCatalogFilters(props, 'items.index', {
    search: '', type: '', profession: '', min_level: '', max_level: '',
});
</script>

<template>
    <AppLayout title="Catalogue">
        <Head>
            <meta head-key="description" name="description" content="Retrouvez les objets Dofus par type, métier et niveau. Consultez leurs recettes et les prix de votre serveur.">
        </Head>
        <template #header>
            <div class="catalog-header">
                <h1>Catalogue</h1>
                <div class="switcher" role="group" aria-label="Affichage du catalogue">
                    <button :aria-pressed="!inventory" type="button" aria-label="Liste" @click="setView(false)">
                        <List :size="17" /><span>Liste</span>
                    </button>
                    <button :aria-pressed="inventory" type="button" aria-label="Inventaire" @click="setView(true)">
                        <LayoutGrid :size="17" /><span>Inventaire</span>
                    </button>
                </div>
            </div>
            <p class="muted mt-2" role="status">{{ items.total.toLocaleString('fr-FR') }} objet{{ items.total > 1 ? 's' : '' }}
                <template v-if="selectedServer"> · Prix HDV sur {{ selectedServer.name }}</template>
            </p>
        </template>

        <div class="wrap tool-layout pb-12">
            <FilterPanel :filters="filters" :invalid="invalid">
                <form class="filters" @submit.prevent="apply">
                    <label>Nom de l’objet
                        <input type="search" v-model="filters.search" @input="schedule" placeholder="Tous les objets" maxlength="100">
                    </label>
                    <label>Type
                        <select v-model="filters.type" @change="apply">
                            <option value="">Tous</option>
                            <option v-for="type in types" :key="type">{{ type }}</option>
                        </select>
                    </label>
                    <label>Métier
                        <select v-model="filters.profession" @change="apply">
                            <option value="">Tous</option>
                            <option v-for="job in professions" :key="job">{{ job }}</option>
                        </select>
                    </label>
                    <LevelRange v-model:min="filters.min_level" v-model:max="filters.max_level" @change="schedule" />
                    <button class="icon-button" type="button" aria-label="Réinitialiser les filtres" title="Réinitialiser les filtres" @click="reset"><RotateCcw :size="18" /><span>Réinitialiser</span></button>
                    <p v-if="invalid" class="col-span-full text-red-700 dark:text-red-300" role="alert">{{ invalid }}</p>
                </form>
            </FilterPanel>

            <div class="min-w-0">
                <div v-if="items.data.length" :class="inventory ? 'inventory' : 'result-list'">
                    <div v-if="!inventory" class="catalog-cols result-labels" aria-hidden="true">
                        <span>Objet</span><span>Métier</span><span>Prix HDV</span><span>Craft</span><span>Conseil</span>
                    </div>
                    <div v-for="item in items.data" :key="item.id" class="catalog-cols result-row">
                        <Link class="row-name result-target" :href="route('items.show', item.id)">
                            <ItemImage :item="item" />
                            <div>
                                <strong>{{ item.name }}</strong>
                                <small>{{ [item.type, item.level && 'Niv. ' + item.level, lot(item) > 1 && 'Lot de ' + lot(item)].filter(Boolean).join(' · ') }}</small>
                            </div>
                        </Link>
                        <span class="profession">{{ item.recipe?.profession || '–' }}</span>
                        <span class="buy">
                            <small class="mobile-info">HDV</small>
                            <span :class="purchase(item) !== null ? 'kamas' : 'muted'">{{ kamas(purchase(item)) }}</span>
                        </span>
                        <span class="cost">
                            <small class="mobile-info">Craft</small>
                            <span :class="item.cost == null ? 'muted' : ''">{{ kamas(item.cost) }}</span>
                        </span>
                        <span class="recommendation" :class="{ craft: best(item) === 'Crafter' }">{{ best(item) || '–' }}</span>
                        <div class="quick-actions">
                            <FavoriteToggleButton v-if="$page.props.auth?.user" class="relative" :item-id="item.id" :item-name="item.name" :initial-favorite="favoriteItemIds.includes(item.id)" />
                            <ChevronRight v-else :size="17" class="muted" />
                        </div>
                    </div>
                </div>
                <div v-else class="panel empty-state">
                    <p>Aucun objet ne correspond à ces filtres.</p>
                    <button type="button" class="text-link mt-3" @click="reset">Afficher tous les objets</button>
                </div>

                <nav v-if="items.last_page > 1" class="pagination" aria-label="Pages du catalogue">
                    <Link v-if="items.prev_page_url" :href="items.prev_page_url" aria-label="Page précédente"><ArrowLeft :size="18" /></Link>
                    <template v-for="(link, i) in items.links.slice(1, -1)" :key="i">
                        <Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined">{{ link.label }}</Link>
                        <span v-else>…</span>
                    </template>
                    <span class="page-count">Page {{ items.current_page }} sur {{ items.last_page }}</span>
                    <Link v-if="items.next_page_url" :href="items.next_page_url" aria-label="Page suivante"><ArrowRight :size="18" /></Link>
                </nav>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.catalog-header { display: flex; justify-content: space-between; align-items: center; gap: .5rem; }
.switcher button { display: flex; align-items: center; gap: .45rem; }
.catalog-cols { display: grid; align-items: center; gap: .7rem; grid-template-columns: minmax(0, 2.4fr) minmax(0, 1fr) repeat(2, minmax(0, .95fr)) minmax(0, .8fr) 36px; }
.catalog-cols > :nth-child(3), .catalog-cols > :nth-child(4) { text-align: right; font-variant-numeric: tabular-nums; }
.catalog-cols > :nth-child(5) { text-align: center; }
.profession, .recommendation { font-size: .85rem; }
.recommendation { font-weight: 550; color: var(--pine); }
.craft { color: var(--positive); }
.quick-actions { display: flex; justify-content: flex-end; }
.inventory {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(min(158px, 100%), 1fr));
    border-top: 1px solid var(--control); border-left: 1px solid var(--control); border-radius: 7px; overflow: hidden;
}
.inventory .result-row {
    display: flex; flex-direction: column; justify-content: space-between; gap: .6rem; padding: 1rem .6rem;
    background: var(--surface); border: none; border-right: 1px solid var(--control); border-bottom: 1px solid var(--control); border-radius: 0;
}
.inventory .result-row:hover { background: var(--hover-row); box-shadow: inset 0 -4px var(--gold); }
.inventory .row-name { flex-direction: column; text-align: center; gap: .4rem; font-size: .9rem; }
.inventory .item-image { width: 76px; height: 76px; background: none; transition: transform .16s ease-out; }
.inventory .result-row:hover .item-image { transform: translateY(-4px); }
.inventory .quick-actions { position: absolute; right: 3px; top: 3px; }
.inventory :is(.profession, .cost, .recommendation, .quick-actions > svg, .mobile-info) { display: none; }
@media (max-width: 1220px) {
    .catalog-cols { grid-template-columns: minmax(0, 1fr) 20% 20% 36px; }
    .catalog-cols > :nth-child(2), .recommendation, .result-labels > :nth-child(5) { display: none; }
    .result-list .result-row { font-size: .87rem; }
}
@media (max-width: 690px) {
    .switcher button span { display: none; }
    .switcher button { padding: .65rem; }
    .result-labels { display: none; }
    .result-list .catalog-cols { grid-template-columns: minmax(0, 1fr) auto 34px; gap: .1rem .35rem; padding-inline: .62rem; }
    .result-list .catalog-cols:first-of-type, .result-list .result-row:nth-child(2) { border-top: none; }
    .catalog-cols .row-name, .catalog-cols .quick-actions { grid-row: span 2; }
    .catalog-cols .row-name { gap: .5rem; }
    .catalog-cols .item-image { width: 34px; height: 34px; }
    .catalog-cols .row-name small { font-size: .73rem; }
    .catalog-cols .quick-actions { grid-column: 3; grid-row: 1/3; }
    .cost { color: var(--muted); font-size: .8rem; }
    .result-list .mobile-info { display: inline; font-weight: 500; margin-right: .25rem; font-size: .66rem; color: var(--muted); }
    .inventory { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 375px) {
    .result-list .catalog-cols { grid-template-columns: minmax(0, 1fr) auto; gap: .35rem; }
    .catalog-cols .row-name { grid-row: 1; }
    .catalog-cols .quick-actions { grid-column: 2; grid-row: 1; }
    .catalog-cols .buy { text-align: left; }
}
</style>
