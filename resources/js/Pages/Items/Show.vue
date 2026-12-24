<script setup>
import { computed, ref, toRef } from 'vue';
import { useCraftPlan } from '@/Composables/useCraftPlan';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ChevronRight, ChartNoAxesCombined, PanelsTopLeft } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ItemStand from '@/Components/ItemStand.vue';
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
const tab = ref(props.item.recipe ? 'recipe' : props.usedInRecipes.length ? 'uses' : 'history');
const { isDesktopFrame, openDesktopWindow, notifyDesktop } = useDesktopBridge();
const frameParams = isDesktopFrame.value ? new URLSearchParams(window.location.search) : null;
const listOnly = !!props.item.recipe && frameParams?.get('view') === 'resources';
const plan = useCraftPlan(toRef(props, 'item'), selectedServerId, listOnly ? frameParams : null);
const { count, validCount, manual, excluded } = plan;
const description = computed(() => {
    const data = props.item.metadata?.description;
    const value = typeof data === 'string' ? data : data?.fr || data?.en;
    return typeof value === 'string' ? value.replaceAll('\\n', '\n').trim() : '';
});

function detachList() {
    if (!validCount.value) return;
    openDesktopWindow({
        id: 'resources-' + props.item.id, title: 'Ressources · ' + props.item.name,
        url: route('items.show', {
            item: props.item.id, view: 'resources', crafts: count.value,
            mode: manual.value ? 'manual' : undefined,
            omit: manual.value && excluded.value.length ? excluded.value.join(',') : undefined,
        }),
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
            <ResourcesCalculator standalone :plan="plan" :item-name="item.name" :favorite-item-ids="favoriteItemIds" />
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
                <ItemStand :item="item" />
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
                <div class="unit-price">
                    <h2 class="unit-label">Prix unitaire</h2>
                    <IngredientPricing :ingredient="item" main />
                </div>
            </div>

            <div class="item-detail" :class="{ 'no-recipe': !item.recipe || !selectedServer }">
                <RecipeCostCalculator v-if="item.recipe" :plan="plan"
                    :direct-price="direct.price" :personal="direct.source?.type === 'personal'" />
                <section class="panel min-w-0 recipe-panel">
                    <div class="recipe-tabs" role="group" aria-label="Informations sur l’objet">
                        <button v-if="item.recipe" :aria-pressed="tab === 'recipe'" @click="tab = 'recipe'">Recette</button>
                        <button v-if="item.recipe" :aria-pressed="tab === 'resources'" @click="tab = 'resources'">Ressources</button>
                        <button v-if="usedInRecipes.length" :aria-pressed="tab === 'uses'" @click="tab = 'uses'">Utilisé dans ({{ usedInRecipes.length }})</button>
                        <button :aria-pressed="tab === 'history'" @click="tab = 'history'">Historique HDV</button>
                    </div>
                    <p v-if="!item.recipe" class="muted text-sm my-4">Aucune recette connue pour cet objet.</p>
                    <div v-if="tab === 'history'" class="mt-5">
                        <PriceHistory :item="item" />
                    </div>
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
                        <ResourcesCalculator v-show="tab === 'resources'" :plan="plan" :item-name="item.name" :favorite-item-ids="favoriteItemIds" />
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
                <p v-if="description" class="description muted whitespace-pre-line">{{ description }}</p>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.item-heading { display: grid; grid-template-columns: auto minmax(0, 1fr) minmax(225px, auto); gap: 1.15rem; align-items: center; margin: .9rem 0 1.6rem; overflow-wrap: anywhere; }
.unit-label { font-size: .79rem; font-weight: 500; color: var(--muted); }
.unit-price { max-width: 370px; border-left: 1px solid var(--control); padding-left: 1.5rem; }
/* Aligner les comparaisons, même si seul le prix public affiche un contributeur. */
.framed .unit-price { min-height: 6.75rem; display: grid; align-content: center; }
.item-detail { display: grid; grid-template-columns: minmax(0, 1fr) max(34%, 350px); align-items: start; gap: 1.4rem; }
.comparison { grid-column: 2; grid-row: 1/span 2; position: sticky; top: 100px; }
.comparison:has(.calculation-detail) { position: static; }
.recipe-panel { grid-column: 1; grid-row: 1; }
.no-recipe { grid-template-columns: minmax(0, 1fr); }
.ingredient-actions { display: flex; align-items: center; flex-shrink: 0; }
.recipe-tabs { display: flex; flex-wrap: wrap; gap: .45rem 1.3rem; border-bottom: 1px solid var(--line); }
.recipe-tabs button { font: 800 1.38rem/1.1 var(--title); text-transform: uppercase; color: var(--muted); padding-bottom: .7rem; border-bottom: 4px solid transparent; margin-bottom: -1px; }
.recipe-tabs button[aria-pressed=true] { border-color: #edac22; color: var(--ink); }
.ingredient { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, auto); align-items: center; padding: .8rem 0; gap: .5rem; border-top: 1px solid var(--line); }
.ingredient:has(.price-editor) { grid-template-columns: minmax(0, 1fr); }
.ingredient:last-child { padding-bottom: 0; }
.description { font-size: .92rem; max-width: 70ch; }
@media (min-width: 996px) and (max-width: 1170px) {
    .recipe-panel { padding: .95rem; }
    .ingredient > div:first-child { flex-wrap: wrap; }
    .ingredient .row-name { font-size: .91rem; gap: .45rem; }
    .ingredient .item-image { width: 36px; height: 36px; }
}
@media (max-width: 995px) {
    .item-detail { grid-template-columns: minmax(0, 1fr); gap: .9rem; }
    .recipe-panel, .comparison { grid-column: auto; grid-row: auto; position: static; }
    .unit-price { padding-left: 1rem; }
    .item-heading { gap: .8rem; }
    .item-heading h1 { font-size: 2rem; }
}
@media (max-height: 570px) { .comparison { position: static; } }
@media (max-width: 740px) {
    .item-heading { grid-template-columns: auto minmax(0, 1fr); gap: .75rem; margin-block: .7rem 1rem; }
    .item-heading h1 { font-size: 1.85rem; }
    .item-heading p { font-size: .85rem; margin-top: .2rem; }
    .unit-label { display: none; }
    .unit-price { max-width: none; grid-column: 1/-1; padding: .55rem .85rem; border: 1px solid var(--line); border-radius: 6px; background: var(--surface); }
    .framed .unit-price { min-height: 5.5rem; }
}
@media (max-width: 620px) {
    .ingredient { grid-template-columns: minmax(0, 1fr); }
    .ingredient-actions { margin-left: auto; }
    .ingredient .row-name { font-size: .92rem; gap: .6rem; }
    .recipe-tabs { gap: .6rem .9rem; }
    .recipe-tabs button { font-size: 1.14rem; }
}
</style>
