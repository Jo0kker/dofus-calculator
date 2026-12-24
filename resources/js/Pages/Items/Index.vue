<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, RotateCcw, ChevronRight } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import FilterPanel from '@/Components/FilterPanel.vue';
import FavoriteToggleButton from '@/Components/FavoriteToggleButton.vue';
import LevelRange from '@/Components/LevelRange.vue';
import ItemImage from '@/Components/ItemImage.vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import { useCatalogFilters } from '@/Composables/useCatalogFilters';

const props = defineProps({ items: Object, filters: Object, types: Array, professions: Array, favoriteItemIds: Array });
const { selectedServer } = useServerSelection();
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
            <h1>Catalogue</h1>
            <p class="muted mt-2" role="status">{{ items.total.toLocaleString('fr-FR') }} objet{{ items.total > 1 ? 's' : '' }}
                <template v-if="selectedServer"> · Prix HDV sur {{ selectedServer.name }}</template>
            </p>
        </template>

        <div class="wrap pb-12">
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
                    <button class="icon-button" type="button" aria-label="Réinitialiser les filtres" title="Réinitialiser les filtres" @click="reset"><RotateCcw :size="18" /></button>
                    <p v-if="invalid" class="col-span-full text-red-700 dark:text-red-300" role="alert">{{ invalid }}</p>
                </form>
            </FilterPanel>

            <div v-if="items.data.length" class="result-list">
                <div class="catalog-cols result-labels" aria-hidden="true">
                    <span>Objet</span><span>Type</span><span>Niveau</span><span>Métier</span><span>Prix HDV</span>
                </div>
                <div v-for="item in items.data" :key="item.id" class="catalog-cols result-row">
                    <Link class="row-name result-target" :href="route('items.show', item.id)">
                        <ItemImage :item="item" />
                        <div>
                            <strong>{{ item.name }}</strong>
                            <small class="mobile-info">{{ item.type }} · Niv. {{ item.level ?? '–' }}{{ item.recipe ? ' · ' + item.recipe.profession : '' }}</small>
                        </div>
                    </Link>
                    <span class="wide-info">{{ item.type || '–' }}</span>
                    <span class="wide-info">{{ item.level ?? '–' }}</span>
                    <span class="wide-info">{{ item.recipe?.profession || '–' }}</span>
                    <span class="text-right">
                        <span v-if="item.market_price != null" class="kamas">{{ item.market_price.toLocaleString('fr-FR') }} K</span>
                        <span v-else class="muted" aria-label="Prix inconnu">–</span>
                    </span>
                    <div class="flex justify-end">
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
    </AppLayout>
</template>

<style scoped>
.catalog-cols { display: grid; align-items: center; gap: .75rem; grid-template-columns: minmax(0, 2fr) 17% 10% 16% 13% 36px; }
.catalog-cols > :nth-child(5) { text-align: right; }
@media (max-width: 760px) {
    .catalog-cols { grid-template-columns: minmax(0, 1fr) auto 36px; gap: .45rem; }
    .catalog-cols > :nth-child(n+2):nth-child(-n+4) { display: none; }
    .catalog-cols .item-image { width: 36px; height: 36px; }
}
</style>
