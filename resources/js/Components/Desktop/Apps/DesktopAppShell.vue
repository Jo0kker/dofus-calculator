<script setup>
defineProps({ title: String, subtitle: String });
</script>

<template>
    <div class="flex h-full flex-col bg-[var(--paper)]">
        <div class="relative z-20 shrink-0 border-b border-[var(--line)] px-4 py-3 bg-[var(--surface)]">
            <h2 class="text-lg font-bold">{{ title }}</h2>
            <p v-if="subtitle" class="mt-0.5 text-sm muted">{{ subtitle }}</p>
        </div>
        <div class="min-h-0 flex-1 overflow-auto overscroll-contain p-3">
            <slot />
        </div>
    </div>
</template>
