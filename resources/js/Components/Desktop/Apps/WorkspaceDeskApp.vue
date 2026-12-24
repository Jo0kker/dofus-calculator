<script setup>
import { ArrowUpRight } from '@lucide/vue';
import { desktopAppRegistry } from '../desktopApps';

defineEmits(['open-app']);
const tools = desktopAppRegistry;
</script>

<template>
    <section class="launcher">
        <div>
            <h2 class="display-title">Mon bureau</h2>
            <p class="muted mt-2">Ouvrez plusieurs fiches pour les comparer côte à côte.</p>
            <div class="tools mt-6">
                <button v-for="{ id, title, description, icon } in tools" :key="id" @click="$emit('open-app', id)">
                    <component :is="icon" :size="23" />
                    <span><strong>{{ title }}</strong><small class="block muted mt-1 text-sm">{{ description }}</small></span>
                    <ArrowUpRight :size="17" />
                </button>
            </div>
        </div>
    </section>
</template>

<style scoped>
.launcher { height: 100%; overflow: auto; display: grid; align-items: center; padding: 1.5rem; container-type: inline-size; }
.launcher > div { max-width: 790px; margin-inline: auto; }
.tools { display: grid; gap: 1rem; grid-template-columns: repeat(2, 1fr); }
.tools button { background: var(--surface); padding: 1.35rem; display: grid; grid-template-columns: auto 1fr auto; text-align: left; gap: .85rem; border-radius: .85rem; border: 1px solid var(--line); }
.tools button:hover { border-color: var(--pine); }
.tools svg { color: var(--pine); }
@container (max-width: 600px) {
    .tools { grid-template-columns: 1fr; }
}
</style>
