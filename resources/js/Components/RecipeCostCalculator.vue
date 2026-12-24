<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import axios from 'axios';
import { ChevronDown, Minus, Plus } from '@lucide/vue';
import PriceMeters from './PriceMeters.vue';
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
const buyLabel = computed(() => (props.personal ? 'Prix personnel' : 'Achat direct') + (amount.value > 1 ? ' × ' + amount.value : ''));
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
        <div class="comparison-bar">
            <div class="switcher" aria-label="Mode de calcul" role="group">
                <button :aria-pressed="!manual" @click="changeMode(false)">Optimisé</button>
                <button :aria-pressed="manual" @click="changeMode(true)">Manuel</button>
            </div>
            <div class="craft-input" role="group" aria-label="Quantité de crafts" title="Nombre de crafts">
                <button type="button" aria-label="Retirer un craft" :disabled="!validCount || count <= 1" @click="count--"><Minus :size="15" /></button>
                <input type="number" v-model.number="count" min="1" max="99999" inputmode="numeric"
                    aria-label="Nombre de crafts à comparer" :aria-invalid="!validCount">
                <button type="button" aria-label="Ajouter un craft" :disabled="!validCount || count >= 99999" @click="count++"><Plus :size="15" /></button>
            </div>
        </div>
        <div class="summary" aria-live="polite">
            <PriceMeters :purchase="purchase" :cost="total" :loading="loading && !manual && validCount" :buy-label="buyLabel"
                :craft-label="'Craft ' + (manual ? 'manuel' : 'optimisé') + (validCount && count > 1 ? ' × ' + count : '')" />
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
        <button type="button" class="details-button" :aria-expanded="details" @click="details = !details">
            {{ details ? 'Masquer le détail' : 'Détail du calcul' }} <ChevronDown :size="17" :class="{ 'rotate-180': details }" />
        </button>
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
.comparison { background: var(--surface); overflow: hidden; border-radius: 9px; border: 1px solid var(--line); }
.summary { padding: 1.3rem 1.45rem; background: var(--comparison); color: #e6e9fa; font-size: .92rem; }
.verdict { margin-top: 1.3rem; padding-top: 1rem; border-top: 1px solid #494c67; }
.verdict strong { font: 800 1.55rem/1.1 var(--title); text-transform: uppercase; color: #ffda69; }
.verdict p { font-size: .91rem; margin-top: .25rem; }
.craft-input { display: flex; align-items: center; background: var(--surface); border-radius: 5px; font-size: .9rem; color: var(--ink); }
.craft-input input { appearance: textfield; width: 4.1rem; height: 36px; text-align: center; padding: 0; background: transparent; border: none; font-size: .94rem; font-weight: 600; }
.craft-input input::-webkit-inner-spin-button, .craft-input input::-webkit-outer-spin-button { appearance: none; }
.craft-input button { display: grid; place-items: center; width: 30px; height: 36px; }
.craft-input button:hover { color: var(--pine); background: var(--tint); }
.comparison-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem; padding: 1.1rem 1.4rem; background: var(--comparison); border-bottom: 1px solid #494c67; }
.switcher { background: #121529; }
.switcher button { font-size: .83rem; color: #d3daf2; padding: .45rem .65rem; }
.switcher button[aria-pressed=true] { color: var(--midnight); background: var(--gold); }
.details-button { display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-size: .9rem; font-weight: 550; padding: .95rem 1.45rem; width: 100%; }
.details-button:hover { background: var(--hover-row); }
.calculation-detail { padding: 1rem; font-size: .89rem; border-top: 1px solid var(--line); overflow-wrap: anywhere; }
.manual-item { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; padding-block: .6rem; cursor: pointer; }
@media (max-width: 1200px) {
    .comparison-bar { padding: .85rem 1rem; }
    .summary { padding: 1rem; }
    .details-button { padding: .7rem 1rem; }
}
@media (max-width: 995px) {
    .verdict { display: flex; align-items: baseline; flex-wrap: wrap; gap: .15rem 1rem; margin-top: 1rem; padding-top: .8rem; }
    .verdict strong { font-size: 1.35rem; }
    .verdict p { font-size: .84rem; margin: 0; }
}
@media (max-width: 459px) {
    .framed .verdict > strong { flex-basis: 100%; }
}
@media (max-width: 410px) {
    .comparison-bar { padding: .7rem; gap: .3rem; }
    .switcher button { font-size: .78rem; padding: .45rem .55rem; }
    .craft-input input { width: 3.55rem; font-size: 1rem; }
}
</style>
