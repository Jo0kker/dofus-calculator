<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ terms: String });
</script>

<template>
    <AppLayout title="Conditions d’utilisation">
        <article class="wrap prose dark:prose-invert py-12 max-w-3xl" v-html="terms" />
    </AppLayout>
</template>
