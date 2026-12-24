<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import axios from 'axios';
import { ChevronDown, Store, Hammer } from '@lucide/vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import CraftTreeNode from './CraftTreeNode.vue';
import PriceSourceTag from './PriceSourceTag.vue';
import { resolvePrice, kamas } from '@/pricing';

const props = defineProps({ recipe: Object, directPrice: Number, itemId: Number, validCount: Boolean, personal: Boolean });
const count = defineModel('count', { type: [Number, String], default: 1 });
const { selectedServerId } = useServerSelection();
const manual = ref(false);
const details = ref(false);
const excluded = ref([]);
const result = ref(null);
const loading = ref(true);
const error = ref(false);
const retry = ref(0);
const ingredients = computed(() => props.recipe.ingredients.map(item => ({
    ...item, ...resolvePrice(item, selectedServerId.value),
})));
const total = computed(() => {
    if (!props.validCount) return null;
    if (!manual.value) return result.value?.craftCost ?? null;
    if (!ingredients.value.length) return null;
    const included = ingredients.value.filter(item => !excluded.value.includes(item.id));
    if (included.some(item => item.price == null)) return null;
    return count.value * included.reduce((sum, item) => sum + item.price * item.pivot.quantity, 0);
});
const amount = computed(() => props.validCount ? count.value * props.recipe.quantity_produced : null);
const purchase = computed(() => props.directPrice == null || !amount.value ? null : props.directPrice * amount.value);
const difference = computed(() => total.value == null || purchase.value == null ? null : purchase.value - total.value);

onMounted(() => {
    watch([selectedServerId, () => props.recipe, retry, () => props.validCount ? count.value : null], ([server, , , crafts], [,,, previous], cleanup) => {
        result.value = null;
        loading.value = true;
        error.value = false;
        if (!server || !crafts) return;
        const controller = new AbortController();
        const timer = setTimeout(async () => {
            try {
                const response = await axios.get(route('items.calculate-recursive', props.itemId), {
                    params: { server_id: server, crafts }, signal: controller.signal, timeout: 20000,
                });
                if (!controller.signal.aborted) result.value = response.data;
            } catch {
                if (!controller.signal.aborted) error.value = true;
            } finally {
                if (!controller.signal.aborted) loading.value = false;
            }
        }, previous && previous !== crafts ? 180 : 0);
        cleanup(() => {
            clearTimeout(timer);
            controller.abort();
        });
    }, { immediate: true });
});

function changeMode(value) {
    manual.value = value;
    if (value) details.value = true;
}

function toggleAll() {
    excluded.value = excluded.value.length ? [] : ingredients.value.map(i => i.id);
}
</script>

<template>
    <section v-if="selectedServerId" class="comparison" aria-label="Comparaison des coûts">
        <div class="summary" aria-live="polite">
            <div>
                <span><Store :size="17" /> {{ personal ? 'Prix personnel' : 'Achat direct' }}{{ amount > 1 ? ' × ' + amount : '' }}</span>
                <strong>{{ kamas(purchase) }}</strong>
            </div>
            <div>
                <span><Hammer :size="17" /> Craft {{ manual ? 'manuel' : 'optimisé' }}</span>
                <strong>{{ loading && !manual ? 'Calcul…' : kamas(total) }}</strong>
            </div>
            <div class="verdict">
                <p v-if="!validCount" role="alert">Choisissez entre 1 et 99 999 crafts.</p>
                <template v-else-if="!manual && error">
                    <p>Calcul indisponible.</p>
                    <button class="underline" @click="retry++">Réessayer</button>
                </template>
                <span v-else-if="!manual && loading">Comparaison en cours…</span>
                <template v-else-if="difference == null">
                    <strong>Prix incomplets</strong>
                    <p>{{ total == null ? 'Il manque le prix de certains ingrédients.' : 'Le prix d’achat est inconnu.' }}</p>
                </template>
                <template v-else-if="difference === 0"><strong>Même coût</strong></template>
                <template v-else>
                    <strong>{{ difference > 0 ? 'Crafter' : 'Acheter' }} coûte moins cher</strong>
                    <p>{{ kamas(Math.abs(difference)) }} d’économie{{ manual && excluded.length ? ' avec votre sélection' : '' }}</p>
                </template>
            </div>
        </div>
        <div class="comparison-bar">
            <div class="switcher" aria-label="Mode de calcul" role="group">
                <button :aria-pressed="!manual" @click="changeMode(false)">Optimisé</button>
                <button :aria-pressed="manual" @click="changeMode(true)">Manuel</button>
            </div>
            <label class="craft-input">Crafts
                <input type="number" v-model.number="count" min="1" max="99999" inputmode="numeric"
                    aria-label="Nombre de crafts à comparer" :aria-invalid="!validCount">
            </label>
            <button type="button" class="text-link" :aria-expanded="details" @click="details = !details">
                {{ details ? 'Masquer' : 'Détail du calcul' }} <ChevronDown :size="16" :class="{ 'rotate-180': details }" />
            </button>
        </div>
        <div v-if="details && validCount" class="calculation-detail">
            <template v-if="manual">
                <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
                    <p>Décochez les ingrédients que vous possédez déjà.</p>
                    <button class="text-link" @click="toggleAll">{{ excluded.length ? 'Tout cocher' : 'Tout décocher' }}</button>
                </div>
                <label v-for="ingredient in ingredients" :key="ingredient.id" class="manual-item">
                    <input type="checkbox" class="rounded text-emerald-800" :checked="!excluded.includes(ingredient.id)"
                        @change="$event.target.checked ? excluded = excluded.filter(id => id !== ingredient.id) : excluded.push(ingredient.id)">
                    <span :class="{ 'line-through muted': excluded.includes(ingredient.id) }">
                        {{ count * ingredient.pivot.quantity }} × {{ ingredient.name }}
                    </span>
                    <PriceSourceTag :source="ingredient.source" />
                    <strong class="ml-auto whitespace-nowrap">{{ kamas(ingredient.price == null ? null : count * ingredient.price * ingredient.pivot.quantity) }}</strong>
                </label>
            </template>
            <template v-else-if="result">
                <p class="muted mb-2">Pour chaque ingrédient, le calcul compare l’achat à la fabrication par lots entiers.</p>
                <CraftTreeNode v-for="node in result.craftTree?.ingredients" :key="node.id" :node="node" />
            </template>
        </div>
    </section>
</template>

<style scoped>
.comparison { background: var(--surface); overflow: hidden; border-radius: 1.15rem; border: 1px solid var(--line); }
.summary { display: grid; grid-template-columns: 1fr 1fr 1.55fr; align-items: center; padding: 1.65rem 2rem; background: var(--comparison); color: white; }
.summary div + div { border-left: 1px solid #ffffff36; padding-left: 2rem; }
.summary span { display: flex; align-items: center; gap: .5rem; color: #d7ebe1; font-size: .94rem; font-weight: 550; }
.summary strong { font-size: clamp(1.3rem, 2vw, 1.9rem); letter-spacing: -.03em; font-weight: 700; font-variant-numeric: tabular-nums; }
.verdict strong { font-family: var(--title); color: #ffda8c; font-weight: 570; font-size: clamp(1.25rem, 1.8vw, 1.6rem); }
.verdict p { font-size: .94rem; color: #ecf5f0; }
.craft-input { display: flex; align-items: center; gap: .6rem; font-size: .9rem; font-weight: 620; }
.craft-input input { width: 5.6rem; padding: .35rem .5rem; background: var(--surface); border: 1px solid var(--control); font-size: 1rem; border-radius: .55rem; }
.comparison-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem; padding: .8rem 1.5rem; }
.calculation-detail { padding: 1rem 1.5rem; font-size: .91rem; border-top: 1px solid var(--line); }
.manual-item { display: flex; flex-wrap: wrap; align-items: center; gap: .65rem; padding-block: .6rem; cursor: pointer; }
@media (max-width: 760px) {
    .summary { grid-template-columns: 1fr 1fr; gap: 1rem .5rem; padding: 1.1rem; }
    .summary div + div { padding-left: .9rem; }
    .summary strong { font-size: 1.15rem; }
    .summary span, .summary p { font-size: .84rem; }
    .summary .verdict { grid-column: span 2; padding: .8rem 0 0; border-top: 1px solid #ffffff36; border-left: none; }
    .comparison-bar { padding: .65rem; }
    .craft-input { font-size: .8rem; gap: .35rem; }
    .craft-input input { width: 4.65rem; }
    .summary div { min-width: 0; overflow-wrap: anywhere; }
    .comparison-bar button { font-size: .8rem; }
    .calculation-detail { padding: .8rem; }
}
</style>
