<script setup>
import { ref, computed } from 'vue';
import { SlidersHorizontal, ChevronDown } from '@lucide/vue';
import GameIcon from './GameIcon.vue';

const props = defineProps({ filters: Object, invalid: String, icon: { type: String, default: 'bag' } });
const expanded = ref(false);
const summary = computed(() => {
    const { type, profession, search, min_level: min, max_level: max, sort_by: sort } = props.filters;
    const levels = min || max ? 'Niv. ' + (min || 1) + ' à ' + (max || 200) : '';
    const order = { name: 'Nom', level: 'Niveau', savings: 'Économie', cost: 'Coût', revenue: 'Vente', profit_margin: 'Marge' }[sort];
    return [search && '« ' + search + ' »', type, profession, levels, order].filter(Boolean).join(' · ');
});
</script>

<template>
    <div class="filter-panel">
        <button type="button" class="filter-toggle" :aria-expanded="expanded || !!invalid"
            aria-controls="filter-fields" @click="expanded = !expanded">
            <SlidersHorizontal :size="17" /> Filtres
            <span class="truncate muted">{{ summary }}</span>
            <ChevronDown :size="17" :class="{ 'rotate-180': expanded || invalid }" />
        </button>
        <div id="filter-fields" :class="{ collapsed: !expanded && !invalid }">
            <div class="filter-scene" aria-hidden="true"><GameIcon :symbol="icon" /></div>
            <slot />
        </div>
    </div>
</template>

<style scoped>
.filter-toggle, .filter-scene { display: none; }
@media (min-width: 961px) {
    .filter-panel { position: sticky; top: 100px; border-radius: 9px; background: var(--surface); border: 1px solid var(--line); }
    .filter-scene { display: grid; place-items: center; height: 93px; border-bottom: 3px solid #25253f; background: var(--valley) center 57% / 185% auto; border-radius: 8px 8px 0 0; }
    .filter-scene svg { width: 68px; filter: drop-shadow(0 3px #15172d80); }
}
@media (max-height: 700px) {
    .filter-panel { position: static; }
}
@media (max-width: 960px) {
    .filter-panel { margin: 1.15rem 0; }
    .filter-toggle { display: flex; align-items: center; gap: .6rem; width: 100%; padding: .75rem; background: var(--tint); border-radius: .65rem; font-size: .9rem; font-weight: 700; color: var(--forest); }
    .filter-toggle span { margin-left: auto; font-size: .84rem; font-weight: 550; }
    .filter-toggle svg { flex-shrink: 0; }
    .collapsed { display: none; }
}
</style>
