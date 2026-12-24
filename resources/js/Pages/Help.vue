<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ title: String, content: String });
</script>

<template>
    <AppLayout :title="title">
        <article class="wrap prose dark:prose-invert max-w-3xl py-10">
            <h1 class="display-title">{{ title }}</h1>
            <div v-html="content" />
        </article>
    </AppLayout>
</template>
