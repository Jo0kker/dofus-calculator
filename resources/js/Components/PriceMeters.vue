<script setup>
import { computed } from 'vue';
import { kamas } from '@/pricing';

const props = defineProps({
    purchase: Number, cost: Number, loading: Boolean, buyLabel: String, craftLabel: String, single: Boolean,
});
const maximum = computed(() => Math.max(props.purchase || 0, props.cost || 0, 1));
</script>

<template>
    <div class="quotes">
        <div>
            <p>{{ buyLabel }} <strong>{{ kamas(purchase) }}</strong></p>
            <div class="meter"><div v-if="purchase != null" :style="{ width: 100 * purchase / maximum + '%' }" /></div>
        </div>
        <div v-if="!single">
            <p>{{ craftLabel }} <strong>{{ loading ? 'Calcul…' : kamas(cost) }}</strong></p>
            <div class="meter craft"><div v-if="cost != null" :style="{ width: 100 * cost / maximum + '%' }" /></div>
        </div>
    </div>
</template>

<style scoped>
.quotes { display: grid; gap: 1rem; }
.quotes p { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .3rem; }
.quotes strong { color: white; font-size: 1.15rem; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; min-width: 0; }
.meter { background: #44486a; height: 8px; margin-top: .33rem; }
.meter > div { background: #7bc5ff; height: 100%; transition: width .18s ease-out; }
.meter.craft > div { background: #81e3b2; }
@media (min-width: 460px) and (max-width: 995px) {
    .quotes { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.5rem; align-items: end; }
}
@media (min-width: 460px) and (max-width: 560px) {
    .quotes strong { flex-basis: 100%; }
}
</style>
