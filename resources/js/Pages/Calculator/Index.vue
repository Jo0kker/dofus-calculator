<script setup>
import { Link } from '@inertiajs/vue3';
import { RotateCcw } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import FilterPanel from '@/Components/FilterPanel.vue';
import ItemImage from '@/Components/ItemImage.vue';
import LevelRange from '@/Components/LevelRange.vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import { useCatalogFilters } from '@/Composables/useCatalogFilters';

const props = defineProps({ profitableRecipes: Array, professions: Array, filters: Object });
const { selectedServer } = useServerSelection();
const { filters, invalid, apply, schedule, reset } = useCatalogFilters(props, 'calculator.index', {
    profession: '', min_level: '', max_level: '', sort_by: 'profit',
});
const kamas = value => Math.round(value).toLocaleString('fr-FR') + ' K';
</script>

<template>
    <AppLayout title="Rentabilité">
        <template #header>
            <h1>Rentabilité des crafts</h1>
            <p class="muted mt-2">Comparez le coût des ingrédients au prix de vente sur {{ selectedServer?.name || 'votre serveur' }}.</p>
        </template>
        <div class="wrap pb-12">
            <FilterPanel :filters="filters" :invalid="invalid">
                <form class="filters" @submit.prevent="apply">
                    <label>Métier
                        <select v-model="filters.profession" @change="apply">
                            <option value="">Choisir un métier</option>
                            <option v-for="job in professions" :key="job">{{ job }}</option>
                        </select>
                    </label>
                    <LevelRange v-model:min="filters.min_level" v-model:max="filters.max_level" @change="schedule" />
                    <label>Trier par
                        <select v-model="filters.sort_by" @change="apply">
                            <option value="profit">Bénéfice décroissant</option>
                            <option value="profit_margin">Marge décroissante</option>
                            <option value="revenue">Vente décroissante</option>
                            <option value="cost">Coût croissant</option>
                        </select>
                    </label>
                    <button type="button" class="icon-button" aria-label="Réinitialiser les filtres" title="Réinitialiser les filtres" @click="reset"><RotateCcw :size="18" /></button>
                    <p v-if="invalid" class="col-span-full text-red-700 dark:text-red-300" role="alert">{{ invalid }}</p>
                </form>
            </FilterPanel>

            <div v-if="!selectedServer" class="panel">Aucun serveur actif pour le moment.</div>
            <section v-else-if="!props.filters.profession" class="panel">
                <div class="section-top"><h2>Choisissez un métier</h2></div>
                <div class="job-options">
                    <button v-for="job in professions" :key="job" type="button" @click="filters.profession = job; apply()">{{ job }}</button>
                    <p v-if="!professions.length">Aucun métier disponible pour le moment.</p>
                </div>
            </section>
            <div v-else-if="!profitableRecipes.length" class="panel empty-state">
                <p>Aucun craft rentable avec les prix disponibles pour ce métier.</p>
                <Link class="text-link mt-3" :href="route('items.index', { profession: props.filters.profession })">Consulter les recettes</Link>
            </div>
            <div v-else class="result-list">
                <div class="profit-cols result-labels">
                    <span>Objet</span><span>Coût</span><span>Vente</span><span>Bénéfice</span><span>Marge</span>
                </div>
                <Link v-for="result in profitableRecipes" :key="result.recipe.id" :href="route('items.show', result.item.id)" class="profit-cols result-row">
                    <div class="row-name">
                        <ItemImage :item="result.item" />
                        <div>
                            <strong>{{ result.item.name }}</strong>
                            <small>{{ result.recipe.profession }} · Niv. {{ result.recipe.profession_level }}<template v-if="result.recipe.quantity_produced > 1"> · Lot de {{ result.recipe.quantity_produced }}</template></small>
                            <small class="mobile-info">{{ kamas(result.cost) }} → {{ kamas(result.revenue) }}</small>
                        </div>
                    </div>
                    <span>{{ kamas(result.cost) }}</span>
                    <span>{{ kamas(result.revenue) }}</span>
                    <strong class="kamas">+{{ kamas(result.profit) }}</strong>
                    <span>{{ result.profit_margin.toLocaleString('fr-FR', { maximumFractionDigits: 1 }) }} %</span>
                </Link>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.filters { grid-template-columns: 1fr 1fr 1fr auto; }
.job-options { display: flex; flex-wrap: wrap; gap: .7rem; }
.job-options button { background: var(--tint); padding: .8rem 1rem; border-radius: .65rem; font-weight: 650; color: var(--pine); }
.job-options button:hover { color: white; background: var(--action); }
.profit-cols { display: grid; grid-template-columns: 2fr repeat(3, 1fr) .7fr; align-items: center; gap: 1rem; text-align: right; font-variant-numeric: tabular-nums; }
.profit-cols > :first-child { text-align: left; }
@media (max-width: 960px) {
    .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 850px) {
    .profit-cols { grid-template-columns: minmax(0, 1fr) auto; gap: 0 .4rem; }
    .profit-cols > :is(:nth-child(2), :nth-child(3)), .profit-cols.result-labels > :last-child { display: none; }
    .profit-cols > :first-child { grid-row: span 2; }
    .profit-cols .mobile-info { display: block; }
}
</style>
