<script>
import { ref } from 'vue';

const night = ref(typeof document !== 'undefined' && document.documentElement.classList.contains('dark'));

function applyTheme(enabled) {
    night.value = enabled;
    document.documentElement.classList.toggle('dark', enabled);
}

if (typeof window !== 'undefined') {
    window.addEventListener('storage', event => {
        if (event.key === 'dc.theme') applyTheme(event.newValue === 'dark');
    });
}
</script>

<script setup>
import { Moon, Sun } from '@lucide/vue';

function toggle() {
    applyTheme(!night.value);
    try {
        localStorage.setItem('dc.theme', night.value ? 'dark' : 'light');
    } catch {
        // Le choix reste actif jusqu’au prochain chargement de la page.
    }
}
</script>

<template>
    <button class="theme-button inline-flex items-center gap-2" type="button" @click="toggle">
        <Sun v-if="night" :size="17" /><Moon v-else :size="17" />
        {{ night ? 'Mode clair' : 'Mode nuit' }}
    </button>
</template>
