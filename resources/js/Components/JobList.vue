<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Anvil, Axe, Gem, Hammer, Wheat, FlaskConical, Scissors, Fish, Pickaxe, Wand, Footprints, Brush, Utensils } from '@lucide/vue';

defineProps({ jobs: Array, profitability: Boolean });
const icons = {
    Alchimiste: FlaskConical, Bijoutier: Gem, Bûcheron: Axe, Cordonnier: Footprints, Forgeron: Anvil,
    Paysan: Wheat, Pêcheur: Fish, Mineur: Pickaxe, Tailleur: Scissors, Sculpteur: Wand,
    Façonneur: Brush, Chasseur: Utensils,
};
</script>

<template>
    <div v-if="jobs.length" class="jobs">
        <Link v-for="job in jobs" :key="job.profession"
            :href="route(profitability ? 'calculator.index' : 'items.index', { profession: job.profession })">
            <component :is="icons[job.profession] || Hammer" :size="24" aria-hidden="true" />
            <strong>{{ job.profession }}</strong>
            <span v-if="job.total" class="muted text-sm">{{ Number(job.total).toLocaleString('fr-FR') }} recette{{ job.total > 1 ? 's' : '' }}</span>
            <ArrowUpRight :size="16" />
        </Link>
    </div>
    <p v-else class="muted p-5">Aucune recette disponible.</p>
</template>

<style scoped>
.jobs { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap: 1px; border: 1px solid var(--line); background: var(--line); overflow: hidden; border-radius: 7px; }
.jobs a { display: flex; align-items: center; gap: .85rem; background: var(--surface); padding: 1.65rem 1.3rem; }
.jobs a:hover { background: var(--hover-row); color: var(--pine); box-shadow: inset 4px 0 var(--gold); }
.jobs svg { color: var(--pine); }
.jobs strong { flex: 1; font-weight: 600; }
@media (max-width: 700px) {
    .jobs a { padding: 1rem .7rem; gap: .55rem; }
}
</style>
