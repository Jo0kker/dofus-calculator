<script setup>
import { computed, reactive, ref } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { StarOff, RotateCcw } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import FilterPanel from '@/Components/FilterPanel.vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import FavoriteTree from '@/Components/FavoriteTree.vue';
import ItemImage from '@/Components/ItemImage.vue';
import { kamas } from '@/pricing';

const props = defineProps({
    favorites: Array,
});

const { selectedServer } = useServerSelection();
const search = ref('');
const selectedType = ref('');
const selectedProfession = ref('');
const bestOptionFilter = ref('all');
const sortBy = ref('recent');
const removingIds = reactive(new Set());

const availableTypes = computed(() => [...new Set(
    props.favorites
        .map((favorite) => favorite.item.type)
        .filter(Boolean),
)].sort((a, b) => a.localeCompare(b, 'fr')));

const availableProfessions = computed(() => [...new Set(
    props.favorites
        .map((favorite) => favorite.item.recipe?.profession)
        .filter(Boolean),
)].sort((a, b) => a.localeCompare(b, 'fr')));

const optionFilters = computed(() => [
    { value: 'all', label: 'Tous', count: props.favorites.length },
    { value: 'buy', label: 'À acheter', count: props.favorites.filter((favorite) => favorite.best_option === 'buy').length },
    { value: 'craft', label: 'À crafter', count: props.favorites.filter((favorite) => favorite.best_option === 'craft').length },
    { value: 'unavailable', label: 'Sans estimation', count: props.favorites.filter((favorite) => favorite.best_option === 'unavailable').length },
]);

const fold = value => value.normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase('fr');
const filteredFavorites = computed(() => {
    const query = fold(search.value.trim());
    const favorites = props.favorites.filter((favorite) => {
        const item = favorite.item;
        const matchesSearch = !query || [item.name, item.type, item.category, item.recipe?.profession]
            .filter(Boolean)
            .some((value) => fold(value).includes(query));
        const matchesType = !selectedType.value || item.type === selectedType.value;
        const matchesProfession = !selectedProfession.value || item.recipe?.profession === selectedProfession.value;
        const matchesOption = bestOptionFilter.value === 'all' || favorite.best_option === bestOptionFilter.value;

        return matchesSearch && matchesType && matchesProfession && matchesOption;
    });

    return favorites.sort((left, right) => {
        if (sortBy.value === 'name') {
            return left.item.name.localeCompare(right.item.name, 'fr');
        }

        if (sortBy.value === 'level') {
            return (right.item.level || 0) - (left.item.level || 0);
        }

        if (sortBy.value === 'savings') {
            return (right.savings || 0) - (left.savings || 0);
        }

        return new Date(right.item.pivot?.created_at || 0) - new Date(left.item.pivot?.created_at || 0);
    });
});

const hasActiveFilters = computed(() => search.value !== ''
    || selectedType.value !== ''
    || selectedProfession.value !== ''
    || bestOptionFilter.value !== 'all'
    || sortBy.value !== 'recent');

const resultLabel = computed(() => {
    const count = filteredFavorites.value.length;
    return `${count} favori${count > 1 ? 's' : ''} affiché${count > 1 ? 's' : ''}`;
});

const resetFilters = () => {
    search.value = '';
    selectedType.value = '';
    selectedProfession.value = '';
    bestOptionFilter.value = 'all';
    sortBy.value = 'recent';
};

const removeFavorite = (item) => {
    removingIds.add(item.id);
    router.delete(route('favorites.destroy', item.id), {
        preserveScroll: true,
        onFinish: () => removingIds.delete(item.id),
    });
};
</script>

<template>
    <AppLayout title="Mes favoris">
        <template #header>
            <h1>Mes favoris</h1>
            <p class="muted mt-2">{{ resultLabel }}<template v-if="selectedServer"> · {{ selectedServer.name }}</template></p>
        </template>

        <div class="wrap pb-12" :class="{ 'tool-layout': favorites.length }">
            <div v-if="!favorites.length" class="panel empty-state mt-6">
                <p>Utilisez l’étoile d’un objet pour suivre son prix ici.</p>
                <Link class="text-link mt-3" :href="route('items.index')">Parcourir le catalogue</Link>
            </div>
            <template v-else>
                <FilterPanel icon="favorite" :filters="{ search, type: selectedType, profession: selectedProfession, sort_by: sortBy }">
                    <div class="filters">
                        <label>Rechercher dans les favoris
                            <input v-model="search" type="search" placeholder="Nom, type, métier…">
                        </label>
                        <label>Type
                            <select v-model="selectedType">
                                <option value="">Tous</option>
                                <option v-for="type in availableTypes" :key="type">{{ type }}</option>
                            </select>
                        </label>
                        <label>Métier
                            <select v-model="selectedProfession">
                                <option value="">Tous</option>
                                <option v-for="profession in availableProfessions" :key="profession">{{ profession }}</option>
                            </select>
                        </label>
                        <label>Trier par
                            <select v-model="sortBy">
                                <option value="recent">Ajout récent</option>
                                <option value="name">Nom</option>
                                <option value="level">Niveau décroissant</option>
                                <option value="savings">Économie décroissante</option>
                            </select>
                        </label>
                        <button class="icon-button" aria-label="Réinitialiser les filtres" title="Réinitialiser les filtres"
                            :disabled="!hasActiveFilters" @click="resetFilters"><RotateCcw :size="18" /><span>Réinitialiser</span></button>
                    </div>
                </FilterPanel>
                <div class="min-w-0">
                    <div class="switcher flex-wrap mb-5" aria-label="Meilleure option" role="group">
                        <button v-for="option in optionFilters" :key="option.value" :aria-pressed="bestOptionFilter === option.value"
                            @click="bestOptionFilter = option.value">
                            {{ option.label }} · {{ option.count }}
                        </button>
                    </div>
                    <div v-if="filteredFavorites.length" class="result-list">
                        <div class="favorite-cols result-labels">
                            <span>Objet</span><span>Achat direct</span><span>Craft</span><span>Meilleure option</span>
                        </div>
                        <div v-for="favorite in filteredFavorites" :key="favorite.item.id" class="result-row">
                            <div class="favorite-cols">
                                <Link :href="route('items.show', favorite.item.id)" class="row-name hover:underline">
                                    <ItemImage :item="favorite.item" />
                                    <div><strong>{{ favorite.item.name }}</strong><small>Niv. {{ favorite.item.level }} · {{ favorite.item.type }}<template v-if="favorite.item.recipe?.quantity_produced > 1"> · Lot de {{ favorite.item.recipe.quantity_produced }}</template></small></div>
                                </Link>
                                <div><small class="mobile-info">Achat direct</small>{{ kamas(favorite.direct_price) }}</div>
                                <div><small class="mobile-info">Craft</small>{{ kamas(favorite.craft_cost) }}</div>
                                <div>
                                    <strong>{{ { craft: 'Crafter', buy: 'Acheter', unavailable: 'Sans estimation' }[favorite.best_option] }}</strong>
                                    <small v-if="favorite.savings > 0" class="block text-emerald-800 dark:text-emerald-200">{{ kamas(favorite.savings) }} d’économie</small>
                                </div>
                                <button class="icon-button" type="button" :disabled="removingIds.has(favorite.item.id)"
                                    :aria-label="'Retirer ' + favorite.item.name + ' des favoris'" @click="removeFavorite(favorite.item)">
                                    <StarOff :size="18" />
                                </button>
                            </div>
                            <details v-if="favorite.craft_tree?.length" class="mt-2">
                                <summary class="text-link cursor-pointer mb-1">Détail du craft</summary>
                                <FavoriteTree :nodes="favorite.craft_tree" />
                            </details>
                        </div>
                    </div>
                    <div v-else class="panel empty-state">
                        Aucun favori ne correspond à ces filtres.
                        <button class="text-link ml-2" @click="resetFilters">Afficher tous les favoris</button>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>

<style scoped>
.favorite-cols { display: grid; grid-template-columns: minmax(0, 2fr) 1fr 1fr 1.2fr 38px; gap: .75rem; align-items: center; font-variant-numeric: tabular-nums; }
.favorite-cols > :is(:nth-child(2), :nth-child(3)) { text-align: right; }
.favorite-cols > :nth-child(4) { padding-left: 1.2rem; }
details summary::before { content: '+'; }
details[open] summary::before { content: '−'; }
@media (max-width: 1090px) {
    .favorite-cols { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) 36px; }
    .favorite-cols.result-labels { display: none; }
    .result-row:nth-child(2) { border-top: 0; border-top-left-radius: 1rem; border-top-right-radius: 1rem; }
    .favorite-cols > :first-child { grid-column: span 2; }
    .favorite-cols > button { grid-column: 3; grid-row: 1; }
    .favorite-cols > :is(:nth-child(2), :nth-child(3)) { text-align: left; }
    .favorite-cols > :nth-child(4) { grid-column: 1/-1; padding-left: 0; }
}
</style>
