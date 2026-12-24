<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import PriceMeters from './PriceMeters.vue';
import ItemImage from './ItemImage.vue';
import { kamas } from '@/pricing';

const props = defineProps({ entry: Object });
const amount = computed(() => props.entry.recipe?.quantity_produced || 1);
const direct = computed(() => props.entry.price * amount.value);
const difference = computed(() => props.entry.cost == null ? null : direct.value - props.entry.cost);
</script>

<template>
    <div class="inspector">
        <div class="preview-head">
            <ItemImage :item="entry.item" :key="entry.item.id" />
            <div class="min-w-0">
                <p>{{ [entry.item.type, entry.item.level && 'Niv. ' + entry.item.level].filter(Boolean).join(' · ') }}</p>
                <h3>{{ entry.item.name }}</h3>
                <p v-if="entry.recipe">{{ entry.recipe.profession }}<template v-if="amount > 1"> · Lot de {{ amount }}</template></p>
            </div>
        </div>
        <PriceMeters :purchase="direct" :cost="entry.cost" buy-label="Achat HDV" craft-label="Coût du craft" :single="!entry.recipe" />
        <p v-if="!entry.recipe">Cet objet n’a pas de recette connue.</p>
        <p v-else-if="difference == null">Il manque des prix pour estimer ce craft.</p>
        <p v-else-if="difference === 0">Achat et craft au même prix.</p>
        <p v-else class="saving">
            <strong>{{ difference > 0 ? 'Crafter' : 'Acheter' }}</strong>
            <span>{{ kamas(Math.abs(difference)) }} d’économie</span>
        </p>
        <Link :href="route('items.show', entry.item.id)" class="preview-link">
            {{ entry.recipe ? 'Voir la recette' : 'Voir l’objet' }} <ArrowRight :size="18" />
        </Link>
    </div>
</template>

<style scoped>
.inspector { display: flex; flex-direction: column; padding: 1.45rem 1.6rem; color: #e6e9fa; background: #232640; border-radius: 9px; font-size: .91rem; gap: 1.2rem; }
.preview-head { display: flex; gap: 1.15rem; align-items: center; padding-bottom: 1.2rem; border-bottom: 1px solid #494c67; }
.preview-head h3 { font: 800 2.1rem/1 var(--title); text-transform: uppercase; margin-block: .2rem; color: white; overflow-wrap: anywhere; }
.preview-head p { color: #ccd2ee; font-size: .83rem; }
.item-image { width: 88px; height: 88px; background: #393d60; border: 2px solid #565b82; box-shadow: inset 0 0 0 3px #303456; border-radius: 8px; }
.item-image :deep(img) { filter: drop-shadow(0 4px 1px #15162a55); }
.saving { display: flex; justify-content: space-between; align-items: center; gap: .6rem; flex-wrap: wrap; }
.saving strong { color: #ffd357; font: 800 1.55rem/1 var(--title); text-transform: uppercase; }
.preview-link { display: flex; justify-content: space-between; gap: .7rem; align-items: center; font-weight: 650; color: var(--midnight); background: var(--gold); border-radius: 5px; padding: .8rem 1rem; box-shadow: inset 0 -3px #d9922d; margin-top: auto; }
.preview-link:hover { background: #ffe178; }
@media (max-width: 1130px) {
    .inspector { padding: 1.2rem; }
    .preview-head { gap: .75rem; }
    .preview-head h3 { font-size: 1.8rem; }
    .item-image { width: 70px; height: 70px; }
}
</style>
