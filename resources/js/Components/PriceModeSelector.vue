<script setup>
import { LockKeyhole, UsersRound } from '@lucide/vue';

defineProps({ modelValue: String, disabled: Boolean });
defineEmits(['select']);
</script>

<template>
    <div class="switcher price-source" role="group" aria-label="Source du prix">
        <button type="button" :disabled="disabled" :aria-pressed="modelValue !== 'personal'"
            title="Prix HDV partagé avec la communauté" @click="$emit('select', 'community')">
            <UsersRound :size="14" aria-hidden="true" /> HDV public
        </button>
        <button type="button" :disabled="disabled" :aria-pressed="modelValue === 'personal'"
            title="Prix personnel visible uniquement par vous" @click="$emit('select', 'personal')">
            <LockKeyhole :size="13" aria-hidden="true" /> Privé
        </button>
    </div>
</template>

<style scoped>
.price-source { flex: 1; padding: 2px; gap: 2px; }
.price-source button {
    display: flex; align-items: center; justify-content: center; gap: .25rem;
    flex: 1 0 auto; padding: 0 .35rem; min-height: 26px; border-radius: 4px; font-size: .78rem;
}
.price-source button:hover { color: var(--pine); }
</style>
