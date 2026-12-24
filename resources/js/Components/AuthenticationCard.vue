<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import atelier from '../../images/atelier.webp';
defineProps({ title: String });
</script>

<template>
    <AppLayout :title="title">
        <div class="wrap auth-layout">
            <div class="auth-form">
                <h1 class="display-title mb-7">{{ title }}</h1>
                <slot />
            </div>
            <img class="hidden md:block" :src="atelier" alt="" width="1536" height="1024">
        </div>
    </AppLayout>
</template>

<style scoped>
.auth-layout { display: grid; align-items: center; grid-template-columns: minmax(0, .9fr) 1.1fr; gap: 5%; padding-block: 4.5rem; }
.auth-form { max-width: 440px; width: 100%; margin: auto; }
.auth-form :deep(form .flex) { flex-wrap: wrap; row-gap: .6rem; }
.auth-form :deep(form a) { color: var(--pine); font-weight: 650; }
.auth-form :deep(form a:hover) { text-decoration: underline; }
@media (max-width: 767px) {
    .auth-layout { grid-template-columns: minmax(0, 1fr); padding-block: 2rem 3rem; }
}
</style>
