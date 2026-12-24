<script setup>
import GameIcon from '@/Components/GameIcon.vue';
import WorldLogo from '@/Components/WorldLogo.vue';
import { desktopAppRegistry } from '../desktopApps';

defineEmits(['open-app']);
</script>

<template>
    <section class="launcher" aria-label="Mon bureau">
        <WorldLogo class="world-logo" />
        <div class="tools">
            <button v-for="tool in desktopAppRegistry" :key="tool.id" :title="tool.description" @click="$emit('open-app', tool.id)">
                <GameIcon :symbol="tool.sprite" />
                <span>{{ tool.title }}</span>
            </button>
        </div>
    </section>
</template>

<style scoped>
.launcher { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: space-between; padding-block: 4.5vh 6vh; }
.world-logo { width: min(390px, 42vw); min-height: 0; filter: drop-shadow(0 5px 0 #14133533); }
.tools { display: grid; width: min(820px, 92%); grid-template-columns: repeat(6, minmax(0, 1fr)); padding: .6rem; border: 3px solid #131528; border-radius: 9px; background: #232640; box-shadow: inset 0 2px #4e5575, 0 5px #121325; }
.tools button { display: grid; justify-items: center; gap: .6rem; color: white; font-weight: 500; font-size: .88rem; padding: .7rem .45rem; border-radius: 5px; }
.tools button:hover, .tools button:focus-visible { background: #383d61; color: #ffda69; }
.tools svg { width: clamp(42px, 4vw, 58px); transition: transform .16s ease-out; }
.tools button:hover svg { transform: translateY(-4px); }
@media (max-width: 930px) { .tools button { font-size: .78rem; } }
</style>
