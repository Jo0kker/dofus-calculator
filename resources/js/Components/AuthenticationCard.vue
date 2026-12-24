<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import WorldLogo from './WorldLogo.vue';

defineProps({ title: String });
</script>

<template>
    <AppLayout :title="title">
        <div class="auth-layout">
            <div class="auth-form">
                <WorldLogo class="auth-logo" />
                <h1 class="display-title mb-7">{{ title }}</h1>
                <slot />
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.auth-layout { display: grid; align-items: center; padding: 3.5rem 1rem; background: var(--valley) center / cover; min-height: calc(100dvh - 80px); }
.auth-form { position: relative; margin: 3rem auto 0; width: min(460px, 100%); background: var(--surface); padding: 5rem clamp(1.2rem, 3vw, 2.4rem) 2rem; border: 3px solid #1d2039; box-shadow: 0 5px 0 #161b36; border-radius: 9px; }
.auth-form .display-title { font-size: 2rem; }
.auth-logo { position: absolute; top: -3.2rem; left: 50%; width: min(100%, 265px); transform: translateX(-50%); }
.auth-form :deep(form .flex) { flex-wrap: wrap; row-gap: .6rem; }
.auth-form :deep(form a) { color: var(--pine); font-weight: 550; }
.auth-form :deep(form a:hover) { text-decoration: underline; }
@media (max-width: 800px) {
    .auth-layout { min-height: calc(100dvh - var(--dock) - 66px); background-image: var(--valley-mobile); }
}
</style>
