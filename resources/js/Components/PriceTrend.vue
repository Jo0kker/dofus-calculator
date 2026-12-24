<script setup>
import { computed } from 'vue';
import { kamas } from '@/pricing';

const props = defineProps({ values: { type: Array, required: true } });
const trend = computed(() => {
    const points = props.values;
    if (points.length < 2) return null;
    const min = Math.min(...points);
    const max = Math.max(...points);
    const delta = points.at(-1) - points[0];
    return {
        sign: delta > 0 ? 'up' : delta < 0 ? 'down' : 'stable',
        label: points.length + ' relevés, de ' + kamas(points[0]) + ' à ' + kamas(points.at(-1)),
        path: points.map((value, i) => {
            const x = 2 + i * 78 / (points.length - 1);
            const y = min === max ? 14 : 24 - (value - min) * 20 / (max - min);
            return x + ',' + y;
        }).join(' '),
    };
});
</script>

<template>
    <svg v-if="trend" class="spark" :class="trend.sign" viewBox="0 0 82 28" role="img" :aria-label="trend.label">
        <title>{{ trend.label }}</title>
        <polygon :points="'2,28 ' + trend.path + ' 80,28'" fill="currentColor" opacity=".1" />
        <polyline :points="trend.path" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
    </svg>
    <span v-else class="muted" aria-label="Historique insuffisant">–</span>
</template>

<style scoped>
.spark { width: 82px; height: 28px; color: var(--muted); }
.up { color: var(--positive); }
.down { color: var(--negative); }
</style>
