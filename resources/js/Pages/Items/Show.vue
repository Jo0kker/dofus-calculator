<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ChevronRight, ChartNoAxesCombined, PanelsTopLeft } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ItemImage from '@/Components/ItemImage.vue';
import IngredientPricing from '@/Components/IngredientPricing.vue';
import RecipeCostCalculator from '@/Components/RecipeCostCalculator.vue';
import PriceHistory from '@/Components/PriceHistory.vue';
import ResourcesCalculator from '@/Components/ResourcesCalculator.vue';
import FavoriteToggleButton from '@/Components/FavoriteToggleButton.vue';
import CopyButton from '@/Components/CopyButton.vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import { useDesktopBridge } from '@/Composables/useDesktopBridge';
import { resolvePrice } from '@/pricing';

const props = defineProps({ item: Object, usedInRecipes: Array, isFavorite: Boolean, favoriteItemIds: Array });
const { selectedServer, selectedServerId } = useServerSelection();
const direct = computed(() => resolvePrice(props.item, selectedServerId.value));
const tab = ref(props.item.recipe ? 'recipe' : 'uses');
const { isDesktopFrame, openDesktopWindow, notifyDesktop } = useDesktopBridge();
const frameParams = isDesktopFrame.value ? new URLSearchParams(window.location.search) : null;
const listOnly = !!props.item.recipe && frameParams?.get('view') === 'resources';
const count = ref(Number(frameParams?.get('crafts')) || 1);
const validCount = computed(() => Number.isSafeInteger(count.value) && count.value > 0 && count.value <= 99999);
const description = computed(() => {
    const data = props.item.metadata?.description;
    const value = typeof data === 'string' ? data : data?.fr || data?.en;
    return typeof value === 'string' ? value.replaceAll('\\n', '\n').trim() : '';
});

function detachList() {
    if (!validCount.value) return;
    openDesktopWindow({
        id: 'resources-' + props.item.id, title: 'Ressources · ' + props.item.name,
        url: route('items.show', { item: props.item.id, view: 'resources', crafts: count.value }),
    });
}
</script>

<template>
    <AppLayout :title="item.name">
        <Head>
            <meta head-key="description" name="description" :content="'Prix de ' + item.name + ' dans Dofus, ingrédients, recettes et coût de fabrication.'">
        </Head>
        <div v-if="listOnly" class="wrap py-6">
            <h1 class="display-title">{{ item.name }}</h1>
            <p class="muted mt-2">Ressources · {{ selectedServer?.name }}</p>
            <ResourcesCalculator v-model:count="count" :recipe="item.recipe" :item-name="item.name" :favorite-item-ids="favoriteItemIds" />
        </div>
        <div v-else class="wrap pt-6 pb-12">
            <div class="flex flex-wrap justify-between gap-3">
                <Link :href="route('items.index')" class="text-link"><ArrowLeft :size="16" /> Catalogue</Link>
                <template v-if="isDesktopFrame">
                    <button class="text-link ml-auto" @click="notifyDesktop('watch', { itemId: item.id })">
                        <ChartNoAxesCombined :size="16" /> Suivre le prix
                    </button>
                    <button v-if="item.recipe" class="text-link" :disabled="!validCount" @click="detachList">
                        <PanelsTopLeft :size="16" /> Détacher la liste
                    </button>
                </template>
            </div>
            <div class="item-heading">
                <ItemImage :item="item" />
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="display-title">{{ item.name }}</h1>
                        <CopyButton :text="item.name" />
                        <FavoriteToggleButton :item-id="item.id" :item-name="item.name" :initial-favorite="isFavorite" />
                    </div>
                    <p class="muted mt-2">
                        {{ [item.type, item.category, item.level && 'Niv. ' + item.level, selectedServer?.name].filter(Boolean).join(' · ') }}
                    </p>
                </div>
            </div>

            <RecipeCostCalculator v-if="item.recipe" v-model:count="count" :valid-count="validCount" :item-id="item.id" :direct-price="direct.price" :personal="direct.source?.type === 'personal'" :recipe="item.recipe" />
            <div class="item-detail">
                <section class="panel min-w-0 recipe-panel">
                    <div v-if="item.recipe || usedInRecipes.length" class="recipe-tabs">
                        <button v-if="item.recipe" :aria-pressed="tab === 'recipe'" @click="tab = 'recipe'">Recette</button>
                        <button v-if="item.recipe" :aria-pressed="tab === 'resources'" @click="tab = 'resources'">Ressources</button>
                        <button v-if="usedInRecipes.length" :aria-pressed="tab === 'uses'" @click="tab = 'uses'">Utilisé dans ({{ usedInRecipes.length }})</button>
                    </div>
                    <p v-else class="muted">Aucune recette connue pour cet objet.</p>
                    <template v-if="item.recipe">
                        <div v-show="tab === 'recipe'">
                            <div class="flex justify-between flex-wrap gap-2 muted text-sm my-4">
                                <Link class="text-link" :href="route('items.index', { profession: item.recipe.profession })">
                                    {{ item.recipe.profession }} · Niv. {{ item.recipe.profession_level }}
                                </Link>
                                <span>Quantité produite · {{ validCount ? item.recipe.quantity_produced * count : '–' }}</span>
                            </div>
                            <div v-for="ingredient in item.recipe.ingredients" :key="ingredient.id" class="ingredient">
                                <div class="flex gap-1 items-center min-w-0">
                                    <Link class="row-name hover:underline" :data-item-name="ingredient.name" :href="route('items.show', ingredient.id)">
                                        <ItemImage :item="ingredient" />
                                        <div>
                                            <strong>{{ validCount ? ingredient.pivot.quantity * count : '–' }} × {{ ingredient.name }}</strong>
                                            <small>Niv. {{ ingredient.level }}{{ ingredient.recipe ? ' · Craftable' : '' }}</small>
                                        </div>
                                    </Link>
                                    <div class="ingredient-actions">
                                        <CopyButton :text="ingredient.name" />
                                        <FavoriteToggleButton :item-id="ingredient.id" :item-name="ingredient.name" :initial-favorite="favoriteItemIds.includes(ingredient.id)" />
                                    </div>
                                </div>
                                <IngredientPricing :ingredient="ingredient" />
                            </div>
                        </div>
                        <ResourcesCalculator v-show="tab === 'resources'" v-model:count="count" :recipe="item.recipe" :item-name="item.name" :favorite-item-ids="favoriteItemIds" />
                    </template>
                    <div v-show="tab === 'uses'">
                        <div v-for="recipe in usedInRecipes" :key="recipe.id" class="flex gap-3 justify-between items-center py-3 border-b">
                            <Link class="row-name hover:underline" :href="route('items.show', recipe.item.id)">
                                <ItemImage :item="recipe.item" />
                                <div>
                                    <strong>{{ recipe.item.name }}</strong>
                                    <small>{{ recipe.profession }} · Niv. {{ recipe.profession_level }}<template v-if="recipe.quantity_produced > 1"> · Produit {{ recipe.quantity_produced }} unités</template></small>
                                </div>
                            </Link>
                            <FavoriteToggleButton :item-id="recipe.item.id" :item-name="recipe.item.name" :initial-favorite="favoriteItemIds.includes(recipe.item.id)" />
                            <ChevronRight v-if="!$page.props.auth?.user" :size="17" />
                        </div>
                    </div>
                </section>
                <section class="panel min-w-0 price-panel">
                    <h2>Prix de l’objet</h2>
                    <IngredientPricing :ingredient="item" main />
                </section>
                <section class="panel min-w-0">
                    <h2>Historique HDV</h2>
                    <PriceHistory :item="item" />
                </section>
                <section v-if="description" class="panel min-w-0">
                    <h2>Description</h2>
                    <p class="muted whitespace-pre-line">{{ description }}</p>
                </section>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.item-heading { display: flex; gap: 1.3rem; align-items: center; margin: 1.3rem 0 1.65rem; overflow-wrap: anywhere; }
.item-heading .item-image { width: 90px; height: 90px; border: 1px solid var(--line); background: var(--surface); border-radius: 1.25rem; }
.item-detail { display: grid; grid-template-columns: minmax(0, 2fr) minmax(310px, 1fr); align-items: start; gap: 1.35rem; margin-top: 1.35rem; }
.recipe-panel { grid-row: span 2; }
.item-detail { grid-template-rows: auto 1fr; }
.ingredient-actions { display: flex; align-items: center; flex-shrink: 0; }
.item-detail h2 { font: 620 1.45rem var(--title); letter-spacing: -.025em; margin-bottom: .8rem; }
.recipe-tabs { display: flex; flex-wrap: wrap; gap: .3rem 1.5rem; border-bottom: 1px solid var(--line); }
.recipe-tabs button { font-size: 1rem; font-weight: 650; color: var(--muted); padding-bottom: .85rem; border-bottom: 3px solid transparent; }
.recipe-tabs button[aria-pressed=true] { border-color: var(--pine); color: var(--pine); }
.ingredient { display: grid; grid-template-columns: 1fr minmax(0, auto); align-items: center; padding: 1rem 0; gap: .6rem; border-top: 1px solid var(--line); }
.ingredient:last-child { padding-bottom: 0; }
@media (max-width: 940px) {
    .item-detail { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto; gap: .9rem; margin-top: .9rem; }
    .recipe-panel { grid-row: auto; }
    .price-panel { order: -1; }
    .price-panel h2 { font-size: 1.15rem; margin-bottom: .35rem; }
}
@media (max-width: 620px) {
    .item-heading { gap: .8rem; margin-block: 1rem; }
    .item-heading .item-image { width: 62px; height: 62px; }
    .item-heading h1 { font-size: 1.65rem; }
    .item-heading p { font-size: .88rem; margin-top: .2rem; }
    .ingredient { grid-template-columns: minmax(0, 1fr); }
    .ingredient-actions { margin-left: auto; }
    .ingredient .row-name { font-size: .92rem; }
    .recipe-tabs { gap: .6rem; }
    .recipe-tabs button { font-size: .91rem; }
}
</style>
