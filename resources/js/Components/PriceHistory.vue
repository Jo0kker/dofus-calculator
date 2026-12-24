<script setup>
import { computed, ref } from 'vue';
import { useServerSelection } from '@/Composables/useServerSelection';
import { kamas } from '@/pricing';

const props = defineProps({ item: Object });
const { selectedServerId } = useServerSelection();
const day = 86400000;
const selected = ref(null);
const date = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', timeZone: 'Europe/Paris' });
const history = computed(() => (props.item.price_histories ?? [])
    .filter(row => row.server_id === selectedServerId.value && Date.parse(row.created_at) >= Date.now() - 30 * day)
    .reverse());
const maximum = computed(() => Math.max(...history.value.map(row => row.price)));
const minimum = computed(() => Math.min(...history.value.map(row => row.price)));
const current = computed(() => history.value[selected.value] ?? history.value.at(-1));
const variation = computed(() => {
    const week = history.value.filter(row => Date.parse(row.created_at) >= Date.now() - 7 * day);
    if (week.length < 2 || !week[0].price) return '–';
    const diff = (week.at(-1).price - week[0].price) / week[0].price;
    return diff.toLocaleString('fr-FR', { style: 'percent', maximumFractionDigits: 1, signDisplay: 'exceptZero' });
});
</script>

<template>
    <p v-if="!history.length" class="text-sm muted">Aucun relevé sur les 30 derniers jours.</p>
    <div v-else class="text-sm">
        <p class="muted">30 derniers jours · {{ history.length }} relevé{{ history.length > 1 ? 's' : '' }}</p>
        <div class="history-bars" @mouseleave="selected = null">
            <button v-for="(row, index) in history" :key="row.id" type="button"
                :aria-label="date.format(new Date(row.created_at)) + ', ' + kamas(row.price)"
                :class="{ active: current.id === row.id }"
                :style="{ height: (row.price / maximum) * 100 + '%' }"
                @focus="selected = index" @blur="selected = null" @mouseenter="selected = index" @click="selected = index" />
        </div>
        <p class="flex justify-between mb-4"><span>{{ date.format(new Date(current.created_at)) }}</span><strong>{{ kamas(current.price) }}</strong></p>
        <dl class="border-t pt-3 grid grid-cols-2 gap-2">
            <dt class="muted">Minimum</dt><dd class="text-right font-semibold">{{ kamas(minimum) }}</dd>
            <dt class="muted">Maximum</dt><dd class="text-right font-semibold">{{ kamas(maximum) }}</dd>
            <dt class="muted">Variation sur 7 j</dt><dd class="text-right font-semibold">{{ variation }}</dd>
        </dl>
    </div>
</template>

<style scoped>
.history-bars { display: flex; align-items: flex-end; gap: .25rem; height: 100px; margin: 1rem 0 .4rem; border-bottom: 1px solid var(--line); }
.history-bars button { flex: 1; background: var(--control); border-radius: 3px 3px 0 0; min-height: 3px; max-width: 46px; }
.history-bars .active { background: var(--pine); }
</style>
