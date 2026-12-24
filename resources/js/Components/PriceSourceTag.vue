<script setup>
import { computed } from 'vue';
import { Store, UserRound } from '@lucide/vue';

const props = defineProps({
    source: {
        type: Object,
        default: null,
    },
});

const isPersonal = computed(() => props.source?.type === 'personal');
const contributorName = computed(() => props.source?.contributor?.name || '');
const label = computed(() => {
    if (isPersonal.value) return 'Perso';

    const prefix = props.source?.isFallback ? 'HDV (repli)' : 'HDV';
    return contributorName.value ? `${prefix} · ${contributorName.value}` : prefix;
});
const tooltip = computed(() => {
    if (isPersonal.value) return 'Votre prix personnel est utilisé pour ce calcul.';

    const contributor = contributorName.value
        ? ` Dernier relevé par ${contributorName.value}.`
        : '';
    const fallback = props.source?.isFallback
        ? ' Le prix HDV est utilisé en l’absence de prix personnel.'
        : '';

    return `Prix HDV communautaire utilisé.${contributor}${fallback}`;
});
</script>

<template>
    <span
        v-if="source"
        class="inline-flex max-w-40 shrink-0 items-center gap-1 rounded-full border px-1.5 py-0.5 text-xs font-bold leading-none"
        :class="isPersonal
            ? 'border-violet-400 bg-violet-100 text-violet-900'
            : source.isFallback
                ? 'border-amber-500 bg-amber-100 text-amber-950'
                : 'border-emerald-200 bg-emerald-50 text-emerald-900'"
        :title="tooltip"
    >
        <UserRound v-if="isPersonal" :size="10" :stroke-width="2.5" aria-hidden="true" />
        <Store v-else :size="10" :stroke-width="2.5" aria-hidden="true" />
        <span class="truncate">{{ label }}</span>
    </span>
</template>
