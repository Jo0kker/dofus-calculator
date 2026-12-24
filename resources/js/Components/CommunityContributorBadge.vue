<script setup>
import { computed } from 'vue';
import { Award, BadgeCheck, Crown, Gem, Medal, ShieldCheck, UserRound } from '@lucide/vue';

const props = defineProps({ name: String, contributionCount: Number, compact: Boolean });
const tiers = [
    [5000, 'Légende de la communauté', Crown],
    [2500, 'Pilier de la communauté', Gem],
    [1000, 'Expert du marché', Award],
    [500, 'Grand contributeur', Medal],
    [200, 'Contributeur confirmé', ShieldCheck],
    [50, 'Contributeur actif', BadgeCheck],
    [0, 'Relevé par', UserRound],
];
const count = computed(() => (props.contributionCount || 0).toLocaleString('fr-FR'));
const tier = computed(() => tiers.find(([min]) => (props.contributionCount || 0) >= min));
</script>

<template>
    <span class="inline-flex max-w-full items-center gap-1 text-xs text-emerald-900 dark:text-emerald-200"
        :title="tier[1] + ' · ' + name + ' · ' + count + ' contributions'">
        <component :is="tier[2]" class="shrink-0" :size="14" aria-hidden="true" />
        <span class="truncate"><span :class="{ 'sr-only': compact }">{{ tier[1] }} · </span>{{ name }}</span>
        <span v-if="contributionCount > 0" class="whitespace-nowrap">· {{ count }} relevé{{ contributionCount > 1 ? 's' : '' }}</span>
    </span>
</template>
